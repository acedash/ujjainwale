<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExternalHeadlineResource\Pages;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Services\HeadlineCategorizerService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ExternalHeadlineResource extends Resource
{
    protected static ?string $model = ExternalHeadline::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    /**
     * Normalize Facebook Embed snippets and backfill source URL before saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareRecordData(array $data): array
    {
        $rawEmbed = $data['embed_html'] ?? null;
        if (is_string($rawEmbed) && trim($rawEmbed) !== '') {
            $normalizedEmbed = ExternalHeadline::normalizeFacebookEmbed($rawEmbed);
            $data['embed_html'] = $normalizedEmbed;

            if (empty($data['source_url'])) {
                $data['source_url'] = ExternalHeadline::extractFacebookPostUrl($rawEmbed)
                    ?? ExternalHeadline::extractFacebookPostUrl($normalizedEmbed)
                    ?? 'https://www.facebook.com/groups/UjjainWale';
            }
        }

        if (empty($data['source_url'])) {
            $data['source_url'] = 'https://www.facebook.com/groups/UjjainWale';
        }

        return $data;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('news_source_id')
                    ->label('Source')
                    ->relationship('newsSource', 'name')
                    ->required()
                    ->default(fn (): ?int => NewsSource::where('name', 'Ujjainwale FB')->value('id'))
                    ->searchable()
                    ->preload(),
                Forms\Components\TextInput::make('author_name')
                    ->label('Posted By / Author Name (Optional)')
                    ->maxLength(255)
                    ->placeholder('e.g. Nihal Binjwa'),
                Forms\Components\DateTimePicker::make('published_at')
                    ->label('Published At')
                    ->default(fn () => now()),
                Forms\Components\TextInput::make('title')
                    ->label('Headline / Post Title')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('embed_html')
                    ->label('Facebook Embed Code or Post URL (100% Free Official Embed)')
                    ->rows(3)
                    ->placeholder('<iframe src="https://www.facebook.com/plugins/post.php?..." ...></iframe> OR https://www.facebook.com/groups/UjjainWale/posts/...')
                    ->helperText('On a public Facebook Group post: click ••• → Embed → Copy Code and paste here (or paste the post link directly).')
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('original_snippet')
                    ->label('Summary / Snippet (Optional when using FB Embed)')
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('source_url')
                    ->label('Original Post / Source URL')
                    ->url()
                    ->maxLength(255)
                    ->helperText('Auto-extracted if you pasted a Facebook Embed Code above.')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('thumbnail_url')
                    ->label('Image URL (Optional)')
                    ->url()
                    ->maxLength(500)
                    ->columnSpanFull(),
                Forms\Components\Select::make('categories')
                    ->relationship('categories', 'name')
                    ->multiple()
                    ->preload()
                    ->label('Categories'),
                Forms\Components\Toggle::make('is_featured')
                    ->label('Featured Hero Article')
                    ->helperText('If enabled, this article may be prioritized in the homepage hero section.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail_url')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=News&color=7F9CF5&background=EBF4FF'),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->limit(50),
                Tables\Columns\TextColumn::make('newsSource.name')
                    ->label('Source')
                    ->searchable()
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('author_name')
                    ->label('Posted By')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('categories.name')
                    ->label('Categories')
                    ->badge()
                    ->color('warning')
                    ->separator(', '),
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('Featured')
                    ->sortable(),
                Tables\Columns\TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('news_source_id')
                    ->relationship('newsSource', 'name')
                    ->label('Source'),
                Tables\Filters\SelectFilter::make('categories')
                    ->relationship('categories', 'name')
                    ->label('Category'),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Featured Only'),
            ])
            ->actions([
                Tables\Actions\Action::make('auto_categorize')
                    ->label('Categorize')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->tooltip('Auto-detect categories from title and snippet')
                    ->action(function (ExternalHeadline $record) {
                        $cats = app(HeadlineCategorizerService::class)->categorize($record);
                        $names = $record->fresh()->categories->pluck('name')->join(', ');
                        Notification::make()
                            ->title('Headline Categorized')
                            ->body($names ? "Assigned: {$names}" : 'No specific category matched.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('view_original')
                    ->label('Original URL')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (ExternalHeadline $record) => $record->source_url)
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(fn (array $data): array => static::prepareRecordData($data)),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('auto_categorize_selected')
                        ->label('Auto-Categorize Selected')
                        ->icon('heroicon-o-sparkles')
                        ->color('warning')
                        ->action(function (Collection $records) {
                            $service = app(HeadlineCategorizerService::class);
                            $count = 0;
                            foreach ($records as $record) {
                                $service->categorize($record);
                                $count++;
                            }
                            Notification::make()
                                ->title('Bulk Categorization Complete')
                                ->body("Successfully categorized {$count} headlines.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageExternalHeadlines::route('/'),
        ];
    }
}

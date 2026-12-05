<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArticleResource\Pages;
use App\Models\Article;
use App\Services\ArticleCategorizerService;
use App\Services\FacebookService;
use Filament\Forms;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Content')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state) {
                                        if (($get('slug') ?? '') !== Str::slug($old)) {
                                            return;
                                        }
                                        $set('slug', Str::slug($state));
                                    }),
                                Forms\Components\Textarea::make('dek')
                                    ->label('Subtitle / Summary')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                Forms\Components\RichEditor::make('body')
                                    ->columnSpanFull()
                                    ->toolbarButtons([
                                        'attachFiles',
                                        'blockquote',
                                        'bold',
                                        'bulletList',
                                        'codeBlock',
                                        'h2',
                                        'h3',
                                        'italic',
                                        'link',
                                        'orderedList',
                                        'redo',
                                        'strike',
                                        'undo',
                                    ]),
                            ]),

                        Forms\Components\Section::make('Media')
                            ->schema([
                                Forms\Components\SpatieMediaLibraryFileUpload::make('featured_image')
                                    ->collection('featured_image')
                                    ->customProperties(fn (Get $get) => ['alt' => $get('featured_image_alt')])
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('featured_image_alt')
                                    ->label('Featured Image Alt Text')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('SEO')
                            ->schema([
                                Forms\Components\TextInput::make('slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(Article::class, 'slug', ignoreRecord: true),
                                Forms\Components\TextInput::make('meta_title')
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('meta_description')
                                    ->maxLength(255),
                            ])
                            ->collapsed(),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Publishing')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'in_review' => 'In Review',
                                        'scheduled' => 'Scheduled',
                                        'published' => 'Publish',
                                    ])
                                    ->required()
                                    ->default('draft')
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                        if ($state === 'published' && empty($get('published_at'))) {
                                            $set('published_at', now()->toDateTimeString());
                                        } elseif (in_array($state, ['draft', 'in_review'])) {
                                            $set('published_at', null);
                                        }
                                    }),
                                Forms\Components\DateTimePicker::make('published_at')
                                    ->required(fn (Get $get) => $get('status') === 'scheduled')
                                    ->visible(fn (Get $get) => $get('status') === 'scheduled'),
                                Forms\Components\Placeholder::make('published_at_static')
                                    ->label('Published at')
                                    ->content('Will be published immediately when saved')
                                    ->visible(fn (Get $get) => $get('status') === 'published'),
                                Forms\Components\Toggle::make('post_to_facebook')
                                    ->label('Post to Facebook Page')
                                    ->default(false)
                                    ->helperText('Posts to your connected Facebook Page(s) from Settings → Social Accounts when published.'),
                                Forms\Components\Placeholder::make('posted_to_facebook_status')
                                    ->label('Facebook Status')
                                    ->content('Already shared to Facebook')
                                    ->visible(fn (?Article $record): bool => (bool) $record?->posted_to_facebook),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label('Featured Hero Article')
                                    ->helperText('If enabled, this article may be prioritized in the homepage hero section.'),
                                Forms\Components\Select::make('author_id')
                                    ->label('Author')
                                    ->relationship('author', 'name', function (Builder $query) {
                                        if (auth()->user()->hasRole(['Admin', 'Editor'])) {
                                            return $query->role(['Admin', 'Editor', 'Author']); // Only show staff, not business owners
                                        }

                                        return $query->where('id', auth()->id());
                                    })
                                    ->default(fn () => auth()->id())
                                    ->required(),
                                Forms\Components\Select::make('categories')
                                    ->relationship('categories', 'name')
                                    ->multiple()
                                    ->preload(),
                                SpatieTagsInput::make('tags')
                                    ->label('Tags (e.g. blog, news, politics)'),
                                Forms\Components\Select::make('neighborhoods')
                                    ->relationship('neighborhoods', 'name')
                                    ->multiple()
                                    ->preload(),
                            ]),

                        Forms\Components\Section::make('Mentions')
                            ->description('Tag local businesses mentioned in this article.')
                            ->schema([
                                Forms\Components\Select::make('mentionedBusinesses')
                                    ->label('Businesses')
                                    ->relationship('mentionedBusinesses', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('featured_image')
                    ->collection('featured_image')
                    ->circular()
                    ->label(''),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->limit(50),
                Tables\Columns\TextColumn::make('categories.name')
                    ->label('Categories')
                    ->badge()
                    ->separator(', ')
                    ->limitList(2)
                    ->color('warning')
                    ->searchable(),
                Tables\Columns\TextColumn::make('author.name')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'in_review' => 'warning',
                        'scheduled' => 'info',
                        'published' => 'success',
                        default => 'gray',
                    })
                    ->searchable(),
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('Featured')
                    ->sortable(),
                Tables\Columns\IconColumn::make('posted_to_facebook')
                    ->label('FB')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('categories')
                    ->relationship('categories', 'name')
                    ->multiple()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'in_review' => 'In Review',
                        'scheduled' => 'Scheduled',
                        'published' => 'Published',
                    ]),
                Tables\Filters\SelectFilter::make('author_id')
                    ->relationship('author', 'name')
                    ->label('Author'),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Featured Only'),
            ])
            ->actions([
                Tables\Actions\Action::make('share_to_facebook')
                    ->label('Post to FB')
                    ->icon('heroicon-o-share')
                    ->color('info')
                    ->visible(fn (Article $record): bool => $record->status === 'published')
                    ->requiresConfirmation(fn (Article $record): bool => (bool) $record->posted_to_facebook)
                    ->modalHeading('Re-post this article to Facebook?')
                    ->action(fn (Article $record) => static::shareRecordToFacebook($record)),
                Tables\Actions\Action::make('auto_categorize')
                    ->label('Categorize')
                    ->icon('heroicon-o-sparkles')
                    ->color('warning')
                    ->tooltip('Auto-detect category from content')
                    ->action(function (Article $record) {
                        $cats = app(ArticleCategorizerService::class)->categorize($record);
                        $names = $record->fresh()->categories->pluck('name')->join(', ');
                        Notification::make()
                            ->title('Article Categorized')
                            ->body($names ? "Assigned: {$names}" : 'No specific category matched (assigned default).')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('auto_categorize_selected')
                        ->label('Auto-Categorize Selected')
                        ->icon('heroicon-o-sparkles')
                        ->color('warning')
                        ->action(function (Collection $records) {
                            $service = app(ArticleCategorizerService::class);
                            $count = 0;
                            foreach ($records as $record) {
                                $service->categorize($record);
                                $count++;
                            }
                            Notification::make()
                                ->title('Bulk Categorization Complete')
                                ->body("Successfully categorized {$count} articles.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function shareRecordToFacebook(Article $record): void
    {
        if ($record->status !== 'published') {
            Notification::make()
                ->title('Publish Required')
                ->body('Set the article status to Publish before sharing to Facebook.')
                ->warning()
                ->send();

            return;
        }

        $success = app(FacebookService::class)->postArticle($record);

        if ($success) {
            $record->forceFill([
                'post_to_facebook' => true,
                'posted_to_facebook' => true,
            ])->saveQuietly();

            Notification::make()
                ->title('Posted to Facebook')
                ->body('This article has been shared to your connected Facebook Page(s).')
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title('Facebook Post Failed')
            ->body('Connect a Facebook Page in Settings -> Social Accounts (with pages_manage_posts permission) or add an active Facebook Page under News Sources.')
            ->danger()
            ->send();
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->user()->hasRole('Author') && ! auth()->user()->hasRole(['Admin', 'Editor'])) {
            $query->where('author_id', auth()->id());
        }

        return $query;
    }
}

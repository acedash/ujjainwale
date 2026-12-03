<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsSourceResource\Pages;
use App\Models\NewsSource;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;

class NewsSourceResource extends Resource
{
    protected static ?string $model = NewsSource::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function canViewAny(): bool
    {
        return auth()->user()->hasRole('Admin');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g. Ujjain734 Facebook Page or Bhaskar Ujjain'),

                Forms\Components\Select::make('source_type')
                    ->label('Source Type')
                    ->options([
                        NewsSource::TYPE_RSS => 'RSS / Atom Feed (or Public Facebook Group RSS)',
                        NewsSource::TYPE_FACEBOOK_PAGE => 'Facebook Page (Official Graph API)',
                    ])
                    ->default(NewsSource::TYPE_RSS)
                    ->required()
                    ->live(),

                Forms\Components\TextInput::make('feed_url')
                    ->label('RSS Feed URL')
                    ->required(fn (Get $get): bool => $get('source_type') !== NewsSource::TYPE_FACEBOOK_PAGE)
                    ->visible(fn (Get $get): bool => $get('source_type') !== NewsSource::TYPE_FACEBOOK_PAGE)
                    ->url()
                    ->maxLength(255)
                    ->helperText('Paste any RSS URL, or an RSS feed generated for a public Facebook Group via RSS.app / FetchRSS.'),

                Forms\Components\TextInput::make('facebook_page_id')
                    ->label('Facebook Page ID')
                    ->required(fn (Get $get): bool => $get('source_type') === NewsSource::TYPE_FACEBOOK_PAGE)
                    ->visible(fn (Get $get): bool => $get('source_type') === NewsSource::TYPE_FACEBOOK_PAGE)
                    ->maxLength(255)
                    ->helperText('Numeric Page ID (or sync automatically from Settings → Social Accounts).'),

                Forms\Components\TextInput::make('facebook_page_token')
                    ->label('Page Access Token (Optional)')
                    ->password()
                    ->revealable()
                    ->visible(fn (Get $get): bool => $get('source_type') === NewsSource::TYPE_FACEBOOK_PAGE)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText('Optional: leave empty to automatically use your connected Facebook account token from Settings → Social Accounts.'),

                Forms\Components\TextInput::make('website_url')
                    ->label('Website / Facebook URL')
                    ->url()
                    ->maxLength(255),

                Forms\Components\SpatieMediaLibraryFileUpload::make('logo')
                    ->collection('logo')
                    ->image()
                    ->maxSize(1024),

                Forms\Components\Select::make('default_category_id')
                    ->relationship('defaultCategory', 'name')
                    ->label('Default Category')
                    ->nullable()
                    ->helperText('All headlines from this source will be automatically assigned to this category (e.g. उज्जैन समाचार).'),

                Forms\Components\Toggle::make('active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('logo')
                    ->collection('logo')
                    ->circular()
                    ->label('')
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=News&color=7F9CF5&background=EBF4FF'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('source_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === NewsSource::TYPE_FACEBOOK_PAGE ? 'Facebook Page' : 'RSS Feed')
                    ->color(fn (?string $state): string => $state === NewsSource::TYPE_FACEBOOK_PAGE ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('feed_url')
                    ->label('Feed / Page ID')
                    ->getStateUsing(fn (NewsSource $record): string => $record->source_type === NewsSource::TYPE_FACEBOOK_PAGE ? ('Page ID: '.($record->facebook_page_id ?? 'N/A')) : ($record->feed_url ?? ''))
                    ->limit(50)
                    ->color('gray'),
                Tables\Columns\TextColumn::make('defaultCategory.name')
                    ->label('Default Category')
                    ->badge()
                    ->color('success')
                    ->placeholder('Smart Keyword Tagging'),
                Tables\Columns\ToggleColumn::make('active'),
            ])
            ->defaultSort('name', 'asc')
            ->filters([
                Tables\Filters\TernaryFilter::make('active')
                    ->label('Active Only'),
            ])
            ->actions([
                Tables\Actions\Action::make('fetch_now')
                    ->label('Fetch')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(function (NewsSource $record): void {
                        Artisan::call('app:fetch-headlines', ['--source' => $record->id]);
                        $output = trim(Artisan::output());

                        if (preg_match('/Added\s+(\d+)\s+new headlines?/i', $output, $matches)) {
                            $count = (int) $matches[1];
                            $body = $count > 0
                                ? "Added {$count} new headline(s) from {$record->name}."
                                : "No new items found in {$record->name} yet (feed had no newer posts since last fetch).";
                        } else {
                            $body = "Completed fetch check for {$record->name}.";
                        }

                        Notification::make()
                            ->title('Feed Checked')
                            ->body($body)
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListNewsSources::route('/'),
            'create' => Pages\CreateNewsSource::route('/create'),
            'edit' => Pages\EditNewsSource::route('/{record}/edit'),
        ];
    }
}

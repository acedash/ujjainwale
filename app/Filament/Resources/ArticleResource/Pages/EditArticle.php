<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label(function () {
                $status = $this->data['status'] ?? 'draft';
                $publishedAt = $this->data['published_at'] ?? null;

                if ($status === 'published') {
                    return 'Publish Now';
                }

                if ($status === 'scheduled' && $publishedAt) {
                    return 'Schedule for '.Carbon::parse($publishedAt)->format('M j, Y g:i A');
                }

                if ($status === 'scheduled') {
                    return 'Schedule';
                }

                if ($status === 'in_review') {
                    return 'Submit for Review';
                }

                return 'Save Draft';
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('share_to_facebook')
                ->label('Post to FB')
                ->icon('heroicon-o-share')
                ->color('info')
                ->visible(fn (): bool => $this->record->status === 'published')
                ->requiresConfirmation(fn (): bool => (bool) $this->record->posted_to_facebook)
                ->modalHeading('Re-post this article to Facebook?')
                ->action(fn () => ArticleResource::shareRecordToFacebook($this->record)),
            Actions\DeleteAction::make(),
        ];
    }
}

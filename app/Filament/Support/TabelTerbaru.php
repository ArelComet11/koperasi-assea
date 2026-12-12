<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Enums\IconPosition;

/** Bagian yang sama untuk tabel "terbaru" di dasbor. */
class TabelTerbaru
{
    /** @param class-string<resource> $resource */
    public static function lihatSemua(string $resource): Action
    {
        return Action::make('lihatSemua')
            ->label('Lihat semua')
            ->link()
            ->icon('heroicon-m-arrow-right')
            ->iconPosition(IconPosition::After)
            ->url(fn (): string => $resource::getUrl('index'))
            ->visible(fn (): bool => $resource::canViewAny());
    }
}

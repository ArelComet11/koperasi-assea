<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\PenerimaanBbmResource;
use App\Filament\Support\TabelTerbaru;
use App\Models\PenerimaanBbm;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Actions\Action;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PenerimaanTerbaru extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Otorisasi::bisa('penerimaan.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Penerimaan BBM terbaru')
            ->query(fn () => PenerimaanBbm::query()->latest('id')->limit(5))
            ->headerActions([TabelTerbaru::lihatSemua(PenerimaanBbmResource::class)])
            ->columns([
                TextColumn::make('nomor_penerimaan')->label('No.')->fontFamily(FontFamily::Mono),
                TextColumn::make('tanggal_penerimaan')->label('Tanggal')->date('d/m/Y'),
                TextColumn::make('nama_pemasok')->label('Pemasok'),
                TextColumn::make('liter')->alignEnd()->formatStateUsing(fn ($state) => Format::liter($state)),
                TextColumn::make('status')->badge(),
            ])
            ->emptyStateIcon('heroicon-o-arrow-down-tray')
            ->emptyStateHeading('Belum ada penerimaan BBM')
            ->emptyStateDescription('Penerimaan BBM yang dicatat akan muncul di sini.')
            ->emptyStateActions([
                Action::make('catatPenerimaan')->label('Catat penerimaan BBM')
                    ->url(fn (): string => PenerimaanBbmResource::getUrl('create'))
                    ->visible(fn (): bool => PenerimaanBbmResource::canCreate()),
            ])
            ->paginated(false);
    }
}

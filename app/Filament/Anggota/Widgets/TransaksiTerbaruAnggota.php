<?php

namespace App\Filament\Anggota\Widgets;

use App\Filament\Anggota\Resources\PengajuanSayaResource;
use App\Filament\Support\TabelTerbaru;
use App\Models\PengajuanPembelian;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Actions\Action;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TransaksiTerbaruAnggota extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) Otorisasi::user()?->hasRole('anggota');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pengajuan dan transaksi terbaru')
            ->query(fn () => PengajuanPembelian::query()->with('kapal')->latest('id')->limit(5))
            ->headerActions([TabelTerbaru::lihatSemua(PengajuanSayaResource::class)])
            ->columns([
                TextColumn::make('nomor_pengajuan')->label('No.')->fontFamily(FontFamily::Mono),
                TextColumn::make('created_at')->label('Diajukan')->date('d/m/Y'),
                TextColumn::make('kapal.nama_kapal')->label('Kapal'),
                TextColumn::make('liter_diminta')->label('Liter')->alignEnd()->formatStateUsing(fn ($state) => Format::liter($state)),
                TextColumn::make('status_label')->label('Status')->badge()->color(fn ($record) => $record->statusTampil()[1]),
            ])
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->emptyStateHeading('Belum ada pengajuan')
            ->emptyStateDescription('Pengajuan pembelian BBM Anda akan muncul di sini.')
            ->emptyStateActions([
                Action::make('ajukan')->label('Ajukan sekarang')
                    ->url(fn (): string => PengajuanSayaResource::getUrl('create'))
                    ->visible(fn (): bool => PengajuanSayaResource::canCreate()),
            ])
            ->paginated(false);
    }
}

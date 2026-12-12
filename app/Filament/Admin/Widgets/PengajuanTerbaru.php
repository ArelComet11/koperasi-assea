<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\PengajuanPembelianResource;
use App\Filament\Support\AvatarInisial;
use App\Filament\Support\TabelTerbaru;
use App\Models\PengajuanPembelian;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PengajuanTerbaru extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Otorisasi::bisa('pengajuan.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pengajuan terbaru')
            ->query(fn () => PengajuanPembelian::query()->with(['anggota', 'kapal'])->latest('id')->limit(6))
            ->headerActions([TabelTerbaru::lihatSemua(PengajuanPembelianResource::class)])
            ->columns([
                TextColumn::make('nomor_pengajuan')->label('No.')->fontFamily(FontFamily::Mono),
                TextColumn::make('anggota.nama_lengkap')->label('Anggota')
                    ->formatStateUsing(fn ($state, PengajuanPembelian $record) => AvatarInisial::sel($state, $record->kapal?->nama_kapal))
                    ->html(),
                TextColumn::make('liter_diminta')->label('Liter')->alignEnd()->formatStateUsing(fn ($state) => Format::liter($state)),
                TextColumn::make('created_at')->label('Diajukan')->since(),
                TextColumn::make('status_label')->label('Status')->badge()->color(fn ($record) => $record->statusTampil()[1]),
            ])
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->emptyStateHeading('Belum ada pengajuan')
            ->emptyStateDescription('Pengajuan pembelian BBM dari anggota akan muncul di sini.')
            ->paginated(false);
    }
}

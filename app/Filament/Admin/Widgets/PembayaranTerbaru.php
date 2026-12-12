<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\PembayaranResource;
use App\Filament\Admin\Resources\TagihanResource;
use App\Filament\Support\AvatarInisial;
use App\Filament\Support\TabelTerbaru;
use App\Models\Pembayaran;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Actions\Action;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PembayaranTerbaru extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Otorisasi::bisa('tagihan.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Transaksi pembayaran terbaru')
            ->query(fn () => Pembayaran::query()->with('tagihan.anggota')->latest('id')->limit(6))
            ->headerActions([TabelTerbaru::lihatSemua(PembayaranResource::class)])
            ->columns([
                TextColumn::make('nomor_pembayaran')->label('No.')->fontFamily(FontFamily::Mono),
                TextColumn::make('tagihan.anggota.nama_lengkap')->label('Anggota')
                    ->formatStateUsing(fn ($state) => AvatarInisial::sel($state))
                    ->html(),
                TextColumn::make('jumlah')->alignEnd()->formatStateUsing(fn ($state) => Format::rupiah($state)),
                TextColumn::make('metode')->badge(),
                TextColumn::make('tanggal_pembayaran')->label('Tanggal')->dateTime('d/m/Y H:i'),
                TextColumn::make('status')->badge(),
            ])
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('Belum ada pembayaran')
            ->emptyStateDescription('Pembayaran tagihan yang dicatat akan muncul di sini.')
            ->emptyStateActions([
                Action::make('catatPembayaran')->label('Catat pembayaran')
                    ->url(fn (): string => TagihanResource::getUrl('index'))
                    ->visible(fn (): bool => Otorisasi::bisa('pembayaran.create')),
            ])
            ->paginated(false);
    }
}

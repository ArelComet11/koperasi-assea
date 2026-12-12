<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\AktivitasAdminResource;
use App\Filament\Support\AvatarInisial;
use App\Filament\Support\TabelTerbaru;
use App\Models\AktivitasAdmin;
use App\Support\Otorisasi;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AktivitasTerbaru extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 11;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Otorisasi::bisa('audit.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Aktivitas admin terbaru')
            ->query(fn () => AktivitasAdmin::query()->latest('id')->limit(8))
            ->headerActions([TabelTerbaru::lihatSemua(AktivitasAdminResource::class)])
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d/m/Y H:i'),
                TextColumn::make('nama_pengguna')->label('Pengguna')
                    ->formatStateUsing(fn ($state) => AvatarInisial::sel($state))
                    ->html()
                    ->placeholder('-'),
                TextColumn::make('jenis')->badge(),
                TextColumn::make('keterangan')->limit(50)->placeholder('-'),
            ])
            ->emptyStateIcon('heroicon-o-clock')
            ->emptyStateHeading('Belum ada aktivitas')
            ->emptyStateDescription('Aktivitas admin akan tercatat di sini.')
            ->paginated(false);
    }
}

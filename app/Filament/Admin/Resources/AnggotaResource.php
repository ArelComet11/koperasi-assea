<?php

namespace App\Filament\Admin\Resources;

use App\Enums\StatusAktif;
use App\Filament\Admin\Resources\AnggotaResource\Pages;
use App\Filament\Admin\Resources\AnggotaResource\RelationManagers;
use App\Filament\Concerns\Bisnis;
use App\Filament\Concerns\DenganIzin;
use App\Models\Anggota;
use App\Services\AnggotaService;
use App\Support\Otorisasi;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AnggotaResource extends Resource
{
    use DenganIzin;

    protected static ?string $model = Anggota::class;
    protected static ?string $slug = 'anggota';
    protected static string $izinLihat = 'anggota.view';
    protected static ?string $izinBuat = 'anggota.create';
    protected static ?string $izinUbah = 'anggota.update';

    protected static ?string $modelLabel = 'Anggota';
    protected static ?string $pluralModelLabel = 'Anggota';
    protected static string|\UnitEnum|null $navigationGroup = 'Data Induk';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'nama_lengkap';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Akun login')->description('Akun anggota hanya dibuat oleh admin. Username tidak dapat diubah setelah dibuat.')
                ->icon(Heroicon::OutlinedKey)->iconColor('primary')
                ->schema([
                    TextInput::make('username')->required()->maxLength(50)->alphaDash()->unique('users', 'username')
                        ->prefixIcon(Heroicon::OutlinedAtSymbol),
                    TextInput::make('password')->label('Kata sandi')->password()->revealable()->required()->minLength(8)
                        ->prefixIcon(Heroicon::OutlinedLockClosed),
                ])->columns(2)->columnSpanFull()->visibleOn('create'),
            Section::make('Data anggota')->description('Identitas, kontak, dan catatan anggota koperasi.')
                ->icon(Heroicon::OutlinedIdentification)->iconColor('primary')
                ->schema([
                    TextInput::make('username_tampil')->label('Username')->disabled()->dehydrated(false)->visibleOn('edit')
                        ->prefixIcon(Heroicon::OutlinedAtSymbol),
                    TextInput::make('kode_anggota')->required()->maxLength(30)->unique(ignoreRecord: true)
                        ->prefixIcon(Heroicon::OutlinedHashtag)
                        ->default(fn () => 'ANG-'.str_pad((string) ((Anggota::withTrashed()->max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT)),
                    TextInput::make('nama_lengkap')->required()->maxLength(150)
                        ->prefixIcon(Heroicon::OutlinedUser),
                    TextInput::make('telepon')->tel()->maxLength(30)
                        ->prefixIcon(Heroicon::OutlinedPhone),
                    TextInput::make('email')->email()->maxLength(150)
                        ->prefixIcon(Heroicon::OutlinedEnvelope)
                        ->unique(table: 'users', column: 'email', ignorable: fn (?Anggota $record) => $record?->user),
                    DatePicker::make('tanggal_bergabung')->default(today())
                        ->prefixIcon(Heroicon::OutlinedCalendarDays),
                    Textarea::make('alamat')->rows(3)->columnSpanFull(),
                    Textarea::make('keterangan')->rows(3)->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profil anggota')
                ->icon(Heroicon::OutlinedIdentification)->iconColor('primary')
                ->schema([
                    TextEntry::make('kode_anggota')->label('Kode')->badge()->color('gray')->fontFamily(FontFamily::Mono),
                    TextEntry::make('nama_lengkap')->label('Nama')->weight(FontWeight::Bold)->size(TextSize::Large),
                    TextEntry::make('user.username')->label('Username')->icon(Heroicon::OutlinedAtSymbol)->iconColor('gray'),
                    TextEntry::make('telepon')->placeholder('-')->icon(Heroicon::OutlinedPhone)->iconColor('primary'),
                    TextEntry::make('email')->placeholder('-')->icon(Heroicon::OutlinedEnvelope)->iconColor('primary'),
                    TextEntry::make('status')->badge()
                        ->icon(fn (StatusAktif $state): Heroicon => $state === StatusAktif::Aktif ? Heroicon::CheckCircle : Heroicon::MinusCircle),
                    TextEntry::make('tanggal_bergabung')->date('d F Y')->placeholder('-')->icon(Heroicon::OutlinedCalendarDays)->iconColor('gray'),
                    TextEntry::make('alamat')->placeholder('-')->icon(Heroicon::OutlinedMapPin)->iconColor('gray')->columnSpan(2),
                    TextEntry::make('keterangan')->placeholder('-')->columnSpanFull(),
                ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_anggota')->label('Kode')->searchable()->sortable()
                    ->badge()->color('gray')->fontFamily(FontFamily::Mono),
                TextColumn::make('nama_lengkap')->label('Nama')->searchable()->sortable()
                    ->weight(FontWeight::SemiBold)->wrap(),
                TextColumn::make('user.username')->label('Username')->searchable()
                    ->icon(Heroicon::OutlinedAtSymbol)->iconColor('gray')->color('gray'),
                TextColumn::make('telepon')->searchable()
                    ->icon(Heroicon::OutlinedPhone)->iconColor('primary')->placeholder('-'),
                TextColumn::make('kapal_count')->counts('kapal')->label('Kapal')->alignCenter()
                    ->badge()->color(fn (int $state): string => $state > 0 ? 'info' : 'gray'),
                TextColumn::make('status')->badge()->sortable()
                    ->icon(fn (StatusAktif $state): Heroicon => $state === StatusAktif::Aktif ? Heroicon::CheckCircle : Heroicon::MinusCircle),
                TextColumn::make('tanggal_bergabung')->label('Bergabung')->date('d M Y')->sortable()->toggleable()
                    ->icon(Heroicon::OutlinedCalendarDays)->iconColor('gray')->color('gray'),
            ])
            ->striped()
            ->defaultSort('kode_anggota')
            ->filters([SelectFilter::make('status')->options(StatusAktif::opsi())])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat'),
                EditAction::make()->iconButton()->tooltip('Ubah'),
                ActionGroup::make([
                    Action::make('resetPassword')->label('Reset kata sandi')->icon('heroicon-o-key')
                        ->visible(fn () => Otorisasi::bisa('anggota.reset_password'))
                        ->schema([TextInput::make('password')->label('Kata sandi baru')->password()->revealable()->required()->minLength(8)])
                        ->action(fn (Anggota $record, array $data) => Bisnis::jalankan(
                            fn () => app(AnggotaService::class)->resetPassword($record, $data['password'], Otorisasi::userWajib()), 'Kata sandi berhasil diatur ulang.')),
                    Action::make('ubahStatus')
                        ->label(fn (Anggota $r) => $r->isAktif() ? 'Nonaktifkan akun' : 'Aktifkan akun')
                        ->icon(fn (Anggota $r) => $r->isAktif() ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                        ->color(fn (Anggota $r) => $r->isAktif() ? 'danger' : 'success')
                        ->visible(fn () => Otorisasi::bisa('anggota.nonaktif'))
                        ->requiresConfirmation()
                        ->modalDescription('Anggota nonaktif tidak dapat login. Seluruh riwayat transaksi tetap tersimpan.')
                        ->action(fn (Anggota $record) => Bisnis::jalankan(
                            fn () => app(AnggotaService::class)->setStatus($record, $record->isAktif() ? StatusAktif::Nonaktif : StatusAktif::Aktif, Otorisasi::userWajib()), 'Status anggota diperbarui.')),
                ])->tooltip('Lainnya'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\KapalRelationManager::class,
            RelationManagers\SuratRelationManager::class,
            RelationManagers\PengajuanRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnggota::route('/'),
            'create' => Pages\CreateAnggota::route('/create'),
            'view' => Pages\ViewAnggota::route('/{record}'),
            'edit' => Pages\EditAnggota::route('/{record}/edit'),
        ];
    }
}

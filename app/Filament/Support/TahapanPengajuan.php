<?php

namespace App\Filament\Support;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPenyaluran;
use App\Models\PengajuanPembelian;

/** Menerjemahkan status pengajuan yang sudah ada menjadi urutan tahapan untuk ditampilkan. Tidak mengubah status apa pun. */
class TahapanPengajuan
{
    /**
     * @return array<int, array{label: string, keadaan: 'selesai'|'aktif'|'gagal'|'menunggu'}>
     */
    public static function langkah(PengajuanPembelian $pengajuan): array
    {
        $status = $pengajuan->status;
        $sudahBayar = $pengajuan->status_pembayaran === StatusPembayaran::Lunas;
        $sudahSalur = $pengajuan->status_penyaluran === StatusPenyaluran::Selesai;

        $gagal = in_array($status, [StatusPengajuan::Ditolak, StatusPengajuan::Dibatalkan], true);
        $disetujui = in_array($status, [StatusPengajuan::Disetujui, StatusPengajuan::Selesai], true);
        $selesai = $status === StatusPengajuan::Selesai;

        $keputusan = match (true) {
            $gagal => ['label' => $status->getLabel(), 'keadaan' => 'gagal'],
            $disetujui => ['label' => 'Disetujui', 'keadaan' => 'selesai'],
            default => ['label' => 'Menunggu persetujuan', 'keadaan' => 'aktif'],
        };

        $bayar = match (true) {
            $selesai || $sudahBayar => 'selesai',
            $disetujui => 'aktif',
            default => 'menunggu',
        };

        $salur = match (true) {
            $selesai || $sudahSalur => 'selesai',
            $disetujui && $sudahBayar => 'aktif',
            default => 'menunggu',
        };

        return [
            ['label' => 'Diajukan', 'keadaan' => 'selesai'],
            $keputusan,
            ['label' => 'Dibayar', 'keadaan' => $gagal ? 'menunggu' : $bayar],
            ['label' => 'BBM disalurkan', 'keadaan' => $gagal ? 'menunggu' : $salur],
        ];
    }
}

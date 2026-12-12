@php
    $langkah = \App\Filament\Support\TahapanPengajuan::langkah($getRecord());
    $warna = ['selesai' => '#078B4B', 'aktif' => '#E5B51B', 'gagal' => '#D71920', 'menunggu' => '#9CA3AF'];
    $ikon = ['selesai' => '✓', 'aktif' => '•', 'gagal' => '✕', 'menunggu' => ''];
@endphp

<div class="tahapan-pengajuan">
    <style>
        .tahapan-pengajuan ol { display: flex; gap: .5rem; margin: 0; padding: 0; list-style: none; }
        .tahapan-pengajuan li { position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; gap: .5rem; font-size: .875rem; }
        .tahapan-pengajuan li:not(:last-child)::after { content: ''; position: absolute; top: 1rem; left: calc(50% + 1.25rem); right: calc(-50% + 1.25rem); height: 2px; background: var(--garis); }
        .tahapan-pengajuan__titik { display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 9999px; border: 2px solid var(--warna); color: #fff; font-weight: 700; background: var(--isi); }
        .tahapan-pengajuan__label { font-weight: 600; }
        .tahapan-pengajuan__label[data-keadaan="menunggu"] { opacity: .55; font-weight: 500; }
        @media (max-width: 640px) {
            .tahapan-pengajuan ol { flex-direction: column; align-items: stretch; }
            .tahapan-pengajuan li { flex-direction: row; text-align: left; }
            .tahapan-pengajuan li:not(:last-child)::after { display: none; }
        }
    </style>

    <ol aria-label="Tahapan pengajuan">
        @foreach ($langkah as $i => $item)
            @php
                $berikut = $langkah[$i + 1] ?? null;
                $garis = $berikut && $berikut['keadaan'] !== 'menunggu' ? '#078B4B' : 'rgba(156,163,175,.4)';
            @endphp
            <li style="--warna: {{ $warna[$item['keadaan']] }}; --isi: {{ $item['keadaan'] === 'menunggu' ? 'transparent' : $warna[$item['keadaan']] }}; --garis: {{ $garis }}">
                <span class="tahapan-pengajuan__titik" aria-hidden="true">{{ $ikon[$item['keadaan']] }}</span>
                <span class="tahapan-pengajuan__label" data-keadaan="{{ $item['keadaan'] }}">{{ $item['label'] }}</span>
            </li>
        @endforeach
    </ol>
</div>

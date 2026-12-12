<x-filament-widgets::widget class="sapaan-anggota">
    <style>
        .sapaan-anggota .fi-section { border-left: 4px solid #078B4B; }
        .sapaan-anggota__atas { display: flex; align-items: center; gap: 1rem; }
        .sapaan-anggota__judul { font-size: 1.375rem; line-height: 1.875rem; font-weight: 700; letter-spacing: -.01em; color: #075B37; }
        .dark .sapaan-anggota__judul { color: #fff; }
        .sapaan-anggota__sub { margin-top: .125rem; font-size: .875rem; color: rgb(107 114 128); }
        .dark .sapaan-anggota__sub { color: rgb(156 163 175); }
        .sapaan-anggota__baris { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .875rem; }
        .sapaan-anggota__tombol { margin-top: 1.125rem; }
        @media (max-width: 640px) {
            .sapaan-anggota__logo { display: none; }
            .sapaan-anggota__tombol .fi-btn { width: 100%; justify-content: center; }
        }
    </style>

    <x-filament::section>
        <div class="sapaan-anggota__atas">
            <span class="sapaan-anggota__logo"><x-logo :size="56" /></span>
            <div>
                <div class="sapaan-anggota__judul">{{ $salam }}, {{ $nama }}</div>
                <div class="sapaan-anggota__sub">Kode anggota {{ $kode }} · {{ $tanggal }}</div>
            </div>
        </div>

        <div class="sapaan-anggota__baris">
            @foreach ($info as $item)
                <x-filament::badge :color="$item['warna']">{{ $item['teks'] }}</x-filament::badge>
            @endforeach
        </div>

        @if ($ajukanUrl)
            <div class="sapaan-anggota__baris sapaan-anggota__tombol">
                <x-filament::button tag="a" :href="$ajukanUrl" icon="heroicon-m-plus-circle">
                    Ajukan pembelian BBM
                </x-filament::button>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

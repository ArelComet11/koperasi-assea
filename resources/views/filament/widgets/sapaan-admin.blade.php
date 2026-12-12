<x-filament-widgets::widget class="sapaan-admin">
    <style>
        .sapaan-admin .fi-section { border-left: 4px solid #078B4B; }
        .sapaan-admin__judul { font-size: 1.5rem; line-height: 2rem; font-weight: 700; letter-spacing: -.01em; color: #075B37; }
        .dark .sapaan-admin__judul { color: #fff; }
        .sapaan-admin__tanggal { margin-top: .125rem; font-size: .875rem; color: rgb(107 114 128); }
        .dark .sapaan-admin__tanggal { color: rgb(156 163 175); }
        .sapaan-admin__baris { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .875rem; }
        .sapaan-admin__tombol { margin-top: 1.125rem; }
    </style>

    <x-filament::section>
        <div class="sapaan-admin__judul">{{ $salam }}, {{ $nama }}</div>
        <div class="sapaan-admin__tanggal">{{ $tanggal }}</div>

        @if ($info !== [])
            <div class="sapaan-admin__baris">
                @foreach ($info as $item)
                    <x-filament::badge :color="$item['warna']">{{ $item['teks'] }}</x-filament::badge>
                @endforeach
            </div>
        @endif

        @if ($tombol !== [])
            <div class="sapaan-admin__baris sapaan-admin__tombol">
                @foreach ($tombol as $aksi)
                    <x-filament::button
                        tag="a"
                        :href="$aksi['url']"
                        :icon="$aksi['ikon']"
                        :color="$aksi['utama'] ? 'primary' : 'gray'"
                        :outlined="! $aksi['utama']"
                    >
                        {{ $aksi['label'] }}
                    </x-filament::button>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

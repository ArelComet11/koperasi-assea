<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as KontrakLoginResponse;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Livewire\Features\SupportRedirects\Redirector;
use Throwable;

/**
 * Setelah login, kembali ke halaman yang tadi dituju hanya bila pengguna ini boleh membukanya.
 * Contoh: sesi admin berakhir di menu Anggota lalu yang login akun finance; tanpa pemeriksaan ini
 * finance diarahkan ke halaman yang menolaknya (403). Bila tidak boleh, arahkan ke dasbor panel.
 */
class LoginResponse implements KontrakLoginResponse
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $dasbor = Filament::getUrl();
        $tujuan = session()->pull('url.intended');

        return redirect()->to($tujuan && $this->bolehDibuka($tujuan) ? $tujuan : $dasbor);
    }

    private function bolehDibuka(string $url): bool
    {
        try {
            $rute = Route::getRoutes()->match(Request::create($url, 'GET'));
            $halaman = $rute->getControllerClass();

            if (! $halaman || ! method_exists($halaman, 'canAccess')) {
                return true;
            }

            // Halaman resource diperiksa juga lewat resource-nya (izin viewAny), seperti saat halaman dibuka.
            if (method_exists($halaman, 'getResource') && ! $halaman::getResource()::canAccess()) {
                return false;
            }

            return (bool) $halaman::canAccess($rute->parameters());
        } catch (Throwable) {
            return false;
        }
    }
}

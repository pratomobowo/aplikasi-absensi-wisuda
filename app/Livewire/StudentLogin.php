<?php

namespace App\Livewire;

use App\Services\SsoService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Halaman masuk wisudawan. Wisudawan hanya masuk lewat SSO USB YPKP;
 * login NPM + password aplikasi sudah ditiadakan.
 */
class StudentLogin extends Component
{
    #[Layout('layouts.student')]
    public function render()
    {
        return view('livewire.student-login', ['ssoAktif' => app(SsoService::class)->aktif()])
            ->title('Masuk Wisudawan - E-Wisuda');
    }
}

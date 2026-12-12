<?php

namespace App\Livewire;

use App\Models\GraduationEvent;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Dashboard wisudawan hanya untuk melihat data. Akun mengikuti SSO kampus (password tidak
 * diubah di sini) dan foto wisuda diambil dari SIFORTER atau diunggah panitia, bukan wisudawan.
 */
class StudentDashboard extends Component
{
    #[Locked]
    public $mahasiswa;

    public $activeMenu = 'informasi'; // Default active menu

    #[Locked]
    public $undanganWisuda;

    public function mount()
    {
        $this->mahasiswa = Auth::guard('mahasiswa')->user();

        if (!$this->mahasiswa) {
            return redirect()->route('student.login');
        }

        // Load undangan wisuda if exists
        $this->loadUndangan();
    }

    public function loadUndangan()
    {
        // Get the latest graduation ticket for this mahasiswa
        $this->undanganWisuda = $this->mahasiswa->graduationTickets()->latest()->first();
    }

    public function setActiveMenu($menu)
    {
        if (in_array($menu, ['informasi', 'undangan', 'buku-wisuda', 'keamanan'], true)) {
            $this->activeMenu = $menu;
        }
    }

    #[Layout('layouts.student')]
    public function render()
    {
        // Acara milik wisudawan ini; bila belum terhubung ke acara mana pun, pakai acara yang sedang aktif.
        $acara = $this->undanganWisuda?->graduationEvent
            ?? $this->mahasiswa->graduationEvent
            ?? GraduationEvent::where('status', 'active')->first();

        return view('livewire.student-dashboard', [
            'acara' => $acara,
            'bukuWisuda' => $acara?->bukuWisuda()->first(),
        ])->title('Dashboard Wisudawan - E-Wisuda');
    }
}

<?php

namespace App\Livewire;

use App\Models\GraduationEvent;
use App\Models\LayoutWisuda;
use Livewire\Component;

/**
 * Halaman publik Layout Wisuda: layout (PDF atau gambar) milik acara terdekat.
 */
class HelpDesk extends Component
{
    public ?GraduationEvent $acara = null;

    public ?LayoutWisuda $layout = null;

    public function mount(): void
    {
        $this->acara = GraduationEvent::publik();
        $this->layout = $this->acara?->layoutWisuda;
    }

    public function render()
    {
        return view('livewire.help-desk')
            ->layout('layouts.public')
            ->layoutData(['bodyClass' => 'bg-white', 'footerClass' => ''])
            ->title('Layout Wisuda - E-Wisuda '.config('kampus.nama'));
    }
}

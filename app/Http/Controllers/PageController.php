<?php

namespace App\Http\Controllers;

use App\Models\GraduationEvent;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Display the welcome page.
     */
    public function welcome(): View
    {
        // Tanpa acara publik halaman depan tampil umum.
        return view('welcome', ['acara' => GraduationEvent::publik()]);
    }

    /**
     * Display the alur wisuda page.
     */
    public function alurWisuda(): View
    {
        return view('alur-wisuda', ['acara' => GraduationEvent::publik()]);
    }

    /**
     * Display the help desk page.
     */
    public function helpDesk(): View
    {
        return view('coming-soon', [
            'title' => 'QnA',
            'description' => 'Halaman QnA sedang dalam pengembangan. Kami akan menampilkan pertanyaan dan jawaban yang sering diajukan untuk membantu Anda mengenai wisuda.',
            'message' => 'Fitur ini akan segera tersedia. Terima kasih atas kesabaran Anda.'
        ]);
    }
}

<?php

namespace App\Livewire;

use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use Livewire\Component;
use Livewire\WithPagination;

class DataWisudawan extends Component
{
    use WithPagination;

    protected $layout = null;

    /** ID acara wisuda yang ditampilkan; kosong berarti acara utama. */
    public $acara = '';

    public $search = '';
    public $programStudi = '';
    public $yudisium = '';
    public $sortIpk = '';

    protected $queryString = [
        'acara' => ['except' => ''],
        'search' => ['except' => ''],
        'programStudi' => ['except' => ''],
        'yudisium' => ['except' => ''],
        'sortIpk' => ['except' => ''],
    ];

    public function paginationView()
    {
        return 'vendor.pagination.tailwind';
    }

    public function pilihAcara($id)
    {
        $this->acara = (string) (int) $id;

        // Prodi dan yudisium berbeda tiap acara, jadi filternya ikut dikosongkan.
        $this->programStudi = '';
        $this->yudisium = '';
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingProgramStudi()
    {
        $this->resetPage();
    }

    public function updatingYudisium()
    {
        $this->resetPage();
    }

    public function updatingSortIpk()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->programStudi = '';
        $this->yudisium = '';
        $this->sortIpk = '';
        $this->resetPage();
    }

    public function render()
    {
        // Wisudawan dipisah per acara wisuda. Tanpa pilihan, yang tampil adalah acara
        // utama (aktif / terdekat). Bila belum ada acara berpeserta, tampilkan semua.
        $acaraList = GraduationEvent::punyaPeserta()->get();
        $acaraDipilih = $acaraList->firstWhere('id', (int) $this->acara) ?? GraduationEvent::utamaDari($acaraList);

        $dasar = fn () => $acaraDipilih
            ? Mahasiswa::query()->pesertaAcara($acaraDipilih)
            : Mahasiswa::query();

        $query = $dasar();

        // Search filter
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('nama', 'like', '%' . $this->search . '%')
                  ->orWhere('npm', 'like', '%' . $this->search . '%');
            });
        }

        // Program Studi filter
        if ($this->programStudi) {
            $query->where('program_studi', $this->programStudi);
        }

        // Yudisium filter
        if ($this->yudisium) {
            $query->where('yudisium', $this->yudisium);
        }

        // Sort by IPK
        if ($this->sortIpk === 'tertinggi') {
            $query->orderBy('ipk', 'desc')->orderBy('nama', 'asc');
        } elseif ($this->sortIpk === 'terendah') {
            $query->orderBy('ipk', 'asc')->orderBy('nama', 'asc');
        } else {
            $query->orderBy('nama', 'asc');
        }

        $mahasiswa = $query->paginate(20);

        // Get unique program studi for filters
        $programStudiList = $dasar()->distinct()->pluck('program_studi')->filter()->sort()->values();

        // Get unique yudisium for filters
        $yudisiumList = $dasar()->distinct()->pluck('yudisium')->filter()->sort()->values();

        return view('livewire.data-wisudawan', [
            'mahasiswa' => $mahasiswa,
            'programStudiList' => $programStudiList,
            'yudisiumList' => $yudisiumList,
            'acaraList' => $acaraList,
            'acaraDipilih' => $acaraDipilih,
        ])->layout('layouts.public')->title('Data Wisudawan');
    }
}

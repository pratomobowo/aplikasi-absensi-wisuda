<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BukuWisudaController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GraduationEventController;
use App\Http\Controllers\Admin\GraduationTicketController;
use App\Http\Controllers\Admin\KonsumsiController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\PesertaSusulanController;
use App\Http\Controllers\Admin\SiakadSyncController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BukuWisudaController as PublicBukuWisudaController;
use App\Http\Controllers\GambarSosialController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\StudentAuthController;
use App\Livewire\Scanner;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'welcome'])->name('welcome');

// Gambar pratinjau tautan (Open Graph) untuk WhatsApp dan media sosial.
// Tanpa ekstensi .jpg: nginx menyajikan URL .jpg sebagai berkas statis dan membalas 404.
Route::get('/gambar-sosial/{acara}/{versi}', GambarSosialController::class)
    ->where(['acara' => 'umum|[0-9]+(-undangan)?', 'versi' => '[a-f0-9]{12}'])
    ->name('gambar-sosial');

// Public pages
Route::get('/data-wisudawan', App\Livewire\DataWisudawan::class)->name('data-wisudawan');
Route::get('/alur-wisuda', [PageController::class, 'alurWisuda'])->name('alur-wisuda');
Route::get('/layout-wisuda', App\Livewire\HelpDesk::class)->name('layout-wisuda');
Route::get('/layout-wisuda/3d', [PageController::class, 'denah3d'])->name('layout-wisuda.3d');
Route::get('/layout-wisuda/3d/cari', [PageController::class, 'cariKursi'])->middleware('throttle:120,1')->name('layout-wisuda.3d.cari');
Route::permanentRedirect('/help-desk', '/layout-wisuda');

// Invitation routes with rate limiting (10 requests per minute per IP)
Route::middleware(['throttle:invitation'])->group(function () {
    Route::get('/invitation/{token}', [InvitationController::class, 'show'])
        ->name('invitation.show');
    Route::get('/invitation/{token}/download', [InvitationController::class, 'downloadPDF'])
        ->name('invitation.download');

    // Undangan tamu resmi (pejabat, senat, mitra): terpisah dari undangan wisudawan
    Route::get('/undangan-tamu/{token}', [\App\Http\Controllers\TamuInvitationController::class, 'show'])
        ->name('tamu-invitation.show');
    Route::get('/undangan-tamu/{token}/download', [\App\Http\Controllers\TamuInvitationController::class, 'downloadPDF'])
        ->name('tamu-invitation.download');
});

// Scanner route - protected with authentication and rate limiting (30 requests per minute per user)
Route::get('/scanner', Scanner::class)
    ->middleware(['auth', 'throttle:scanner'])
    ->name('scanner');

// Absen manual hari-H: cari nama/NPM lalu tandai hadir (admin dan petugas scan)
Route::get('/scanner/manual', App\Livewire\AbsenManual::class)
    ->middleware(['auth', 'throttle:scanner'])
    ->name('scanner.manual');

// Buku Wisuda routes - specific routes first to avoid conflicts
Route::get('/buku-wisuda', App\Livewire\BukuWisuda::class)->name('buku-wisuda');
Route::get('/buku-wisuda/viewer/{slug}', App\Livewire\BukuWisudaViewer::class)->name('buku-wisuda.viewer');
Route::get('/buku-wisuda/pdf/{slug}', [PublicBukuWisudaController::class, 'getPdf'])
    ->name('buku-wisuda.get-pdf');
Route::get('/buku-wisuda/download/{slug}', [PublicBukuWisudaController::class, 'download'])
    ->name('buku-wisuda.download');
// Generic content route must be LAST
Route::get('/buku-wisuda/{slug}', App\Livewire\BukuWisudaWebViewer::class)->name('buku-wisuda.content');

// Buku Wisuda admin routes - protected with admin authentication
Route::middleware(['auth', 'admin.only'])->group(function () {
    Route::get('/admin/buku-wisuda/viewer/{slug}', App\Livewire\BukuWisudaAdminViewer::class)->name('buku-wisuda.admin-viewer');
    Route::get('/admin/buku-wisuda/pdf/{slug}', [PublicBukuWisudaController::class, 'getAdminPdf'])
        ->name('buku-wisuda.admin-pdf');
    Route::get('/admin/buku-wisuda/download/{slug}', [PublicBukuWisudaController::class, 'downloadAdmin'])
        ->name('buku-wisuda.admin-download');
});

// Login lewat SSO USB YPKP (wisudawan dan panitia)
Route::prefix('sso')->name('sso.')->middleware('throttle:30,1')->group(function () {
    Route::get('/login', [\App\Http\Controllers\SsoController::class, 'masuk'])->name('masuk');
    Route::get('/callback', [\App\Http\Controllers\SsoController::class, 'callback'])->name('callback');
    Route::post('/pilih', [\App\Http\Controllers\SsoController::class, 'pilih'])->name('pilih');
});

// Student authentication routes
Route::prefix('student')->name('student.')->group(function () {
    // Guest routes (not authenticated)
    Route::middleware('guest:mahasiswa')->group(function () {
        // Wisudawan hanya masuk lewat SSO; halaman ini cuma berisi tombol menuju SSO.
        Route::get('/login', App\Livewire\StudentLogin::class)->name('login');
    });

    // Protected routes (authenticated students only)
    Route::middleware('auth:mahasiswa')->group(function () {
        Route::get('/dashboard', App\Livewire\StudentDashboard::class)->name('dashboard');

        // Password wisudawan mengikuti akun SSO kampus, jadi tidak bisa diubah di aplikasi ini.
        // Alamat lama tetap ada supaya tautan atau bookmark lama tidak berakhir di halaman galat.
        Route::redirect('/change-password', '/student/dashboard')->name('change-password');

        Route::post('/logout', [StudentAuthController::class, 'logout'])->name('logout');
    });
});

// Admin routes
Route::prefix('admin')->name('admin.')->group(function () {
    // /admin: yang sudah masuk langsung ke halaman kerjanya, yang belum ke halaman login.
    Route::get('/', function () {
        return redirect()->to(auth()->user()?->urlPanel() ?? route('admin.login'));
    })->name('index');

    // Auth routes
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

    // Protected admin routes
    Route::middleware(['auth', 'admin.only'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Mahasiswa
        Route::get('/mahasiswa/export', [MahasiswaController::class, 'export'])->name('mahasiswa.export');
        Route::get('/mahasiswa/susulan', [PesertaSusulanController::class, 'create'])->name('mahasiswa.susulan.create');
        Route::post('/mahasiswa/susulan', [PesertaSusulanController::class, 'store'])->name('mahasiswa.susulan.store');
        Route::get('/mahasiswa/template', [MahasiswaController::class, 'downloadTemplate'])->name('mahasiswa.template');
        Route::post('/mahasiswa/import', [MahasiswaController::class, 'import'])->name('mahasiswa.import');
        Route::post('/mahasiswa/{mahasiswa}/reset-password', [MahasiswaController::class, 'resetPassword'])->name('mahasiswa.reset-password');
        Route::delete('/mahasiswa/bulk-delete', [MahasiswaController::class, 'bulkDelete'])->name('mahasiswa.bulk-delete');
        Route::resource('mahasiswa', MahasiswaController::class);

        // Graduation Events
        Route::post('/graduation-events/{graduation_event}/set-active', [GraduationEventController::class, 'setActive'])->name('graduation-events.set-active');
        Route::post('/graduation-events/{graduation_event}/set-status', [GraduationEventController::class, 'setStatus'])->name('graduation-events.set-status');
        Route::post('/graduation-events/{graduation_event}/generate-tickets', [GraduationEventController::class, 'generateTickets'])->name('graduation-events.generate-tickets');
        Route::get('/graduation-events/{graduation_event}/export-tickets', [GraduationEventController::class, 'exportTickets'])->name('graduation-events.export-tickets');
        Route::get('/graduation-events/{graduation_event}/konten', [GraduationEventController::class, 'konten'])->name('graduation-events.konten');
        Route::resource('graduation-events', GraduationEventController::class);

        // Graduation Tickets
        Route::post('/graduation-tickets/bulk-create', [GraduationTicketController::class, 'bulkCreate'])->name('graduation-tickets.bulk-create');
        Route::resource('graduation-tickets', GraduationTicketController::class);

        // Buku Wisuda
        Route::get('/buku-wisuda/preview/{event}', [BukuWisudaController::class, 'preview'])->name('buku-wisuda.preview');
        Route::post('/buku-wisuda/generate/{event}', [BukuWisudaController::class, 'generate'])->name('buku-wisuda.generate');
        Route::patch('/buku-wisuda/{bukuWisuda}/publish', [BukuWisudaController::class, 'publish'])->name('buku-wisuda.publish');
        Route::post('/buku-wisuda/{id}/upload-initial-pages', [BukuWisudaController::class, 'uploadInitialPages'])->name('buku-wisuda.upload-initial-pages');
        Route::delete('/buku-wisuda/{id}/delete-initial-page', [BukuWisudaController::class, 'deleteInitialPage'])->name('buku-wisuda.delete-initial-page');
        Route::delete('/buku-wisuda/{id}/delete-all-initial-pages', [BukuWisudaController::class, 'deleteAllInitialPages'])->name('buku-wisuda.delete-all-initial-pages');
        Route::post('/buku-wisuda/{id}/reorder-initial-pages', [BukuWisudaController::class, 'reorderInitialPages'])->name('buku-wisuda.reorder-initial-pages');
        Route::resource('buku-wisuda', BukuWisudaController::class);

        // Layout Wisuda
        Route::get('/layout-wisuda', [App\Http\Controllers\Admin\LayoutWisudaController::class, 'index'])->name('layout-wisuda.index');
        Route::post('/layout-wisuda', [App\Http\Controllers\Admin\LayoutWisudaController::class, 'store'])->name('layout-wisuda.store');
        Route::delete('/layout-wisuda/{layout}', [App\Http\Controllers\Admin\LayoutWisudaController::class, 'destroy'])->name('layout-wisuda.destroy');

        // Attendance
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/manual', [AttendanceController::class, 'manual'])->name('attendance.manual');
        Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

        // Konsumsi
        Route::post('/konsumsi/{ticket}/toggle', [KonsumsiController::class, 'toggle'])->name('konsumsi.toggle');
        Route::post('/konsumsi/{ticket}/reset/{type}', [KonsumsiController::class, 'reset'])->name('konsumsi.reset');
        Route::post('/konsumsi/bulk-mark-received', [KonsumsiController::class, 'bulkMarkReceived'])->name('konsumsi.bulk-mark-received');
        Route::post('/konsumsi/bulk-mark-not-received', [KonsumsiController::class, 'bulkMarkNotReceived'])->name('konsumsi.bulk-mark-not-received');
        Route::get('/konsumsi', [KonsumsiController::class, 'index'])->name('konsumsi.index');

        // Users
        Route::resource('users', UserController::class);

        // Activity Logs
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/activity-logs/{activity_log}', [ActivityLogController::class, 'show'])->name('activity-logs.show');

        // Laporan per acara: wisudawan, tamu undangan, dan konsumsi dalam satu tempat
        Route::get('/laporan', [\App\Http\Controllers\Admin\LaporanAcaraController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export', [\App\Http\Controllers\Admin\LaporanAcaraController::class, 'export'])->name('laporan.export');
        Route::get('/laporan/pdf', [\App\Http\Controllers\Admin\LaporanAcaraController::class, 'pdf'])->name('laporan.pdf');

        // Panitia per acara (dipilih dari SIAKAD, masuk lewat SSO)
        Route::get('/panitia', [\App\Http\Controllers\Admin\PanitiaController::class, 'index'])->name('panitia.index');
        Route::put('/panitia/{panitia}', [\App\Http\Controllers\Admin\PanitiaController::class, 'update'])->name('panitia.update');
        Route::delete('/panitia/{panitia}', [\App\Http\Controllers\Admin\PanitiaController::class, 'destroy'])->name('panitia.destroy');

        // Tamu undangan
        Route::get('/tamu-undangan/template', [\App\Http\Controllers\Admin\TamuUndanganController::class, 'template'])->name('tamu-undangan.template');
        Route::get('/tamu-undangan/export', [\App\Http\Controllers\Admin\TamuUndanganController::class, 'export'])->name('tamu-undangan.export');
        Route::post('/tamu-undangan/import', [\App\Http\Controllers\Admin\TamuUndanganController::class, 'import'])->name('tamu-undangan.import');
        Route::post('/tamu-undangan/{tamu}/hadir', [\App\Http\Controllers\Admin\TamuUndanganController::class, 'hadir'])->name('tamu-undangan.hadir');
        Route::resource('tamu-undangan', \App\Http\Controllers\Admin\TamuUndanganController::class)
            ->except('show')
            ->parameters(['tamu-undangan' => 'tamu']);

        // Kado kebermanfaatan: donasi masuk, program, dan rekening
        Route::get('/donasi', [\App\Http\Controllers\Admin\DonasiController::class, 'index'])->name('donasi.index');
        Route::get('/donasi/{donasi}', [\App\Http\Controllers\Admin\DonasiController::class, 'show'])->name('donasi.show');
        Route::get('/donasi/{donasi}/bukti', [\App\Http\Controllers\Admin\DonasiController::class, 'bukti'])->name('donasi.bukti');
        Route::post('/donasi/{donasi}/status', [\App\Http\Controllers\Admin\DonasiController::class, 'status'])->name('donasi.status');
        Route::post('/donasi/{donasi}/ucapan', [\App\Http\Controllers\Admin\DonasiController::class, 'ucapan'])->name('donasi.ucapan');
        Route::put('/program-donasi/pengaturan', [\App\Http\Controllers\Admin\ProgramDonasiController::class, 'pengaturan'])->name('program-donasi.pengaturan');
        Route::resource('program-donasi', \App\Http\Controllers\Admin\ProgramDonasiController::class)
            ->only(['index', 'create', 'edit', 'destroy'])
            ->parameters(['program-donasi' => 'program']);

        // Siakad Sync
        Route::get('/siakad-sync', [SiakadSyncController::class, 'index'])->name('siakad-sync.index');
        Route::post('/siakad-sync/preview', [SiakadSyncController::class, 'preview'])->name('siakad-sync.preview');
        Route::get('/siakad-sync/pratinjau/{job_id}', [SiakadSyncController::class, 'pratinjau'])->name('siakad-sync.pratinjau');
        Route::post('/siakad-sync/sync', [SiakadSyncController::class, 'sync'])->name('siakad-sync.sync');
        Route::post('/siakad-sync/sync-single', [SiakadSyncController::class, 'syncSingle'])->name('siakad-sync.sync-single');
        Route::post('/siakad-sync/referensi', [SiakadSyncController::class, 'syncReferensi'])->name('siakad-sync.referensi');
        Route::put('/siakad-sync/otomatis', [SiakadSyncController::class, 'otomatis'])->name('siakad-sync.otomatis');
        Route::get('/siakad-sync/progress/{job_id}', [SiakadSyncController::class, 'progress'])->name('siakad-sync.progress');
    });
});
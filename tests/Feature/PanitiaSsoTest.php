<?php

namespace Tests\Feature;

use App\Livewire\Admin\TambahPanitia;
use App\Models\GraduationEvent;
use App\Models\Mahasiswa;
use App\Models\Panitia;
use App\Models\User;
use App\Services\SsoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Panitia per acara (dipilih dari SIAKAD) dan login SSO: hanya wisudawan dan panitia
 * acara yang belum selesai yang boleh masuk.
 */
class PanitiaSsoTest extends TestCase
{
    use RefreshDatabase;

    private const SSO = 'https://sso.test';

    private const SIAKAD = 'https://siakad.test/v1';

    private GraduationEvent $event;

    private User $admin;

    /** @var \OpenSSLAsymmetricKey */
    private $kunci;

    private ?string $idToken = null;

    private array $profil = [];

    private bool $siakadDibatasi = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::flush();

        config([
            'services.sso.issuer' => self::SSO,
            'services.sso.client_id' => 'wisuda',
            'services.sso.client_secret' => 'rahasia/+ uji',
            'services.sso.redirect' => null,
            'services.sso.auth_method' => 'client_secret_basic',
            'services.siakad.url' => self::SIAKAD,
            'services.siakad.app_key' => 'app',
            'services.siakad.secret_key' => 'secret',
            'services.siakad.retry_delay_ms' => 0,
            'services.siakad.max_attempts' => 1,
        ]);

        $this->kunci = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->event = $this->event('Wisuda XXIII Gelombang II', 'upcoming');

        $this->palsukanHttp();
    }

    // ------------------------------------------------------------------
    // Halaman panitia dan pencarian SIAKAD
    // ------------------------------------------------------------------

    public function test_halaman_panitia_hanya_untuk_admin(): void
    {
        $this->get(route('admin.panitia.index'))->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'scanner']))->get(route('admin.panitia.index'))->assertStatus(403);

        $this->actingAs($this->admin)->get(route('admin.panitia.index'))
            ->assertOk()
            ->assertSee('Tambah Panitia dari SIAKAD')
            ->assertSee('Belum ada panitia untuk acara ini')
            // Skrip Livewire ikut dimuat di halaman admin, supaya pencarian berfungsi.
            ->assertSee('livewire', false)
            ->assertSee('data-update-uri', false);
    }

    public function test_cari_dosen_di_siakad_lalu_tambahkan_sebagai_panitia(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(TambahPanitia::class, ['eventId' => $this->event->id])
            ->set('jenis', 'dosen')
            ->set('kata', 'ahmad')
            ->call('cari')
            ->assertSee('Dr. Ahmad Contoh, M.T.')
            ->assertSee('Teknik Sipil')
            ->assertSet('hasil.0.nomor_induk', '198001012005011001')
            ->set('peran', 'admin')
            ->set('tugas', 'Koordinator acara')
            ->call('tambah', 0)
            ->assertRedirect(route('admin.panitia.index', ['graduation_event_id' => $this->event->id]));

        Http::assertSent(fn (HttpRequest $r) => str_starts_with($r->url(), self::SIAKAD.'/dosen') && $r['f-nama'] === 'ahmad' && (int) $r['limit'] === 15);

        $panitia = Panitia::sole();
        $this->assertSame(
            ['dosen', '198001012005011001', '0401018001', 'Dr. Ahmad Contoh, M.T.', 'ahmad@usbypkp.ac.id', 'Teknik Sipil', 'admin', 'Koordinator acara'],
            [$panitia->jenis, $panitia->nomor_induk, $panitia->nidn, $panitia->nama, $panitia->email, $panitia->unit, $panitia->peran, $panitia->tugas]
        );
    }

    public function test_cari_mahasiswa_dengan_nim_dan_tidak_menggandakan_panitia(): void
    {
        $this->actingAs($this->admin);

        $komponen = fn () => Livewire::test(TambahPanitia::class, ['eventId' => $this->event->id])
            ->set('kata', '2113201001')
            ->call('cari')
            ->assertSee('SITI PANITIA');

        $komponen()->call('tambah', 0);
        $komponen()->assertSee('Sudah panitia')->set('peran', 'admin')->call('tambah', 0);

        Http::assertSent(fn (HttpRequest $r) => str_starts_with($r->url(), self::SIAKAD.'/mahasiswa') && $r['f-nim'] === '2113201001');
        $this->assertSame(1, Panitia::count());
        $this->assertSame('admin', Panitia::sole()->peran);
        $this->assertSame('mahasiswa', Panitia::sole()->jenis);
    }

    public function test_tendik_dicari_di_endpoint_pegawai_dan_kata_kunci_minimal_tiga_huruf(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(TambahPanitia::class, ['eventId' => $this->event->id])
            ->set('jenis', 'tendik')
            ->set('kata', 'ab')
            ->call('cari')
            ->assertHasErrors('kata')
            ->set('kata', 'rina')
            ->call('cari')
            ->assertSee('Rina Tendik, S.E.')
            ->assertSee('Biro Akademik');

        Http::assertSent(fn (HttpRequest $r) => str_starts_with($r->url(), self::SIAKAD.'/pegawai'));
    }

    public function test_siakad_membatasi_request_ditampilkan_sebagai_pesan(): void
    {
        $this->siakadDibatasi = true;
        $this->actingAs($this->admin);

        Livewire::test(TambahPanitia::class, ['eventId' => $this->event->id])
            ->set('kata', 'siapa saja')
            ->call('cari')
            ->assertSee('membatasi jumlah request');
    }

    public function test_komponen_tambah_panitia_menolak_bukan_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'scanner']));

        Livewire::test(TambahPanitia::class, ['eventId' => $this->event->id])->assertStatus(403);
    }

    public function test_ubah_peran_dan_hapus_panitia(): void
    {
        $panitia = $this->panitia('mahasiswa', '2113201001');

        $this->actingAs($this->admin)
            ->put(route('admin.panitia.update', $panitia), ['peran' => 'admin', 'tugas' => 'Meja registrasi'])
            ->assertRedirect();
        $this->assertSame(['admin', 'Meja registrasi'], [$panitia->fresh()->peran, $panitia->fresh()->tugas]);

        $this->actingAs($this->admin)->put(route('admin.panitia.update', $panitia), ['peran' => 'pemilik'])->assertSessionHasErrors('peran');

        $this->actingAs($this->admin)->delete(route('admin.panitia.destroy', $panitia))->assertRedirect();
        $this->assertSame(0, Panitia::count());
    }

    // ------------------------------------------------------------------
    // Login SSO
    // ------------------------------------------------------------------

    public function test_tombol_dan_rute_sso_mati_bila_belum_dikonfigurasi(): void
    {
        config(['services.sso.client_id' => null]);

        $this->get(route('admin.login'))->assertOk()->assertDontSee('Masuk dengan SSO');
        $this->get(route('sso.masuk'))->assertNotFound();
        $this->get(route('sso.callback', ['code' => 'x', 'state' => 'y']))->assertNotFound();
    }

    public function test_tombol_sso_tampil_dan_mengarah_ke_sso_dengan_pkce(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('Masuk dengan SSO USB YPKP');
        $this->get(route('student.login'))->assertOk()->assertSee('Masuk dengan SSO USB YPKP');

        $lokasi = $this->get(route('sso.masuk'))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($lokasi, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith(self::SSO.'/oidc/auth?', $lokasi);
        $this->assertSame('code', $q['response_type']);
        $this->assertSame('wisuda', $q['client_id']);
        $this->assertSame(route('sso.callback'), $q['redirect_uri']);
        $this->assertSame('openid profile email kampus', $q['scope']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame(43, strlen($q['code_challenge']));
        $this->assertNotEmpty($q['state']);
        $this->assertNotEmpty($q['nonce']);
    }

    public function test_wisudawan_masuk_lewat_sso_tanpa_diminta_ganti_password(): void
    {
        $mahasiswa = $this->mahasiswa('2001', 'CITRA WISUDAWAN');

        $this->masukSso(['sub' => 'u-1', 'name' => 'Citra', 'nim' => '2001'])
            ->assertRedirect(route('student.dashboard'));

        $this->assertTrue(auth('mahasiswa')->check());
        $this->assertTrue($mahasiswa->is(auth('mahasiswa')->user()));
        $this->assertFalse(auth('web')->check());
        $this->assertNull($mahasiswa->fresh()->password_changed_at);
        $this->get(route('student.dashboard'))->assertOk();

        // Penukaran kode memakai PKCE verifier dan client_secret_basic yang di-urlencode.
        Http::assertSent(function (HttpRequest $r) {
            return $r->url() === self::SSO.'/oidc/token'
                && $r['grant_type'] === 'authorization_code'
                && strlen((string) $r['code_verifier']) >= 43
                && $r->header('Authorization')[0] === 'Basic '.base64_encode('wisuda:'.rawurlencode('rahasia/+ uji'));
        });
    }

    public function test_panitia_mahasiswa_masuk_sebagai_petugas_scan(): void
    {
        $panitia = $this->panitia('mahasiswa', '2113201001', ['nama' => 'SITI PANITIA']);

        $this->masukSso(['sub' => 'u-2', 'name' => 'Siti', 'nim' => '2113201001', 'email' => 'siti@usbypkp.ac.id', 'email_verified' => true])
            ->assertRedirect(route('scanner'));

        $user = auth('web')->user();
        $this->assertSame(['scanner', 'u-2', true, 'SITI PANITIA', 'siti@usbypkp.ac.id'], [$user->role, $user->sso_sub, $user->khusus_panitia, $user->name, $user->email]);
        $this->assertSame($user->id, $panitia->fresh()->user_id);
        $this->assertNotNull($panitia->fresh()->terakhir_masuk_at);
        $this->assertFalse(auth('mahasiswa')->check());

        // Petugas scan tidak bisa membuka panel admin.
        $this->get(route('admin.dashboard'))->assertStatus(403);

        // Login berikutnya memakai akun yang sama.
        auth('web')->logout();
        $this->masukSso(['sub' => 'u-2', 'name' => 'Siti', 'nim' => '2113201001'])->assertRedirect(route('scanner'));
        $this->assertSame(2, User::count());
    }

    public function test_panitia_dosen_berperan_admin_masuk_ke_panel_admin(): void
    {
        $this->panitia('dosen', '198001012005011001', ['peran' => 'admin', 'nidn' => '0401018001']);

        $this->masukSso(['sub' => 'u-3', 'name' => 'Ahmad', 'nip' => '198001012005011001'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame('admin', auth('web')->user()->role);
        $this->assertStringEndsWith('@panitia.invalid', auth('web')->user()->email);
        $this->get(route('admin.panitia.index'))->assertOk();
    }

    public function test_dosen_dicocokkan_juga_lewat_nidn(): void
    {
        $this->panitia('dosen', '198001012005011001', ['nidn' => '0401018001']);

        $this->masukSso(['sub' => 'u-4', 'nidn' => '0401018001'])->assertRedirect(route('scanner'));
    }

    public function test_identitas_kedua_dari_klaim_identitas_ikut_dicocokkan(): void
    {
        // Pegawai yang juga wisudawan: NIM-nya hanya ada di daftar identitas, bukan di klaim utama.
        $mahasiswa = $this->mahasiswa('2001', 'CITRA WISUDAWAN');

        $this->masukSso(['sub' => 'u-20', 'name' => 'Citra', 'jenis' => 'pegawai', 'nip' => '777', 'identitas' => [
            ['jenis' => 'pegawai', 'nip' => '777'],
            ['jenis' => 'mahasiswa', 'nim' => '2001'],
        ]])->assertRedirect(route('student.dashboard'));

        $this->assertTrue(auth('mahasiswa')->user()->is($mahasiswa));
    }

    public function test_panitia_dikenali_lewat_identitas_kedua(): void
    {
        $this->panitia('tendik', '777');

        $this->masukSso(['sub' => 'u-21', 'jenis' => 'mahasiswa', 'nim' => '5555', 'identitas' => [
            ['jenis' => 'mahasiswa', 'nim' => '5555'],
            ['jenis' => 'pegawai', 'nip' => '777'],
        ]])->assertRedirect(route('scanner'));
    }

    public function test_klaim_identitas_berbentuk_lain_tidak_merusak_login(): void
    {
        $this->panitia('mahasiswa', '2113201001');

        $this->masukSso(['sub' => 'u-22', 'nim' => '2113201001', 'identitas' => ['mahasiswa', ['nim' => ['bersarang']], null]])
            ->assertRedirect(route('scanner'));
        $this->masukSso(['sub' => 'u-23', 'nim' => '9999', 'identitas' => 'mahasiswa'])->assertStatus(403);
    }

    public function test_admin_sso_otomatis_menjadi_admin_walau_bukan_panitia(): void
    {
        $this->masukSso(['sub' => 'a-1', 'name' => 'Admin Kampus', 'jenis' => 'pegawai', 'nip' => '4242', 'peran_sso' => 'superadmin'])
            ->assertRedirect(route('admin.dashboard'));

        $user = auth('web')->user();
        $this->assertSame('admin', $user->role);
        $this->assertSame('Admin Kampus', $user->name);
        $this->assertTrue($user->khusus_panitia);
        $this->assertSame('a-1', $user->sso_sub);

        // Tidak diusir walau tidak terdaftar sebagai panitia, selama sesinya dari login admin SSO.
        $this->get(route('admin.panitia.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_dan_superadmin_sso_otomatis_jadi_admin(): void
    {
        $this->masukSso(['sub' => 'a-2', 'peran_sso' => 'SuperAdmin'])->assertRedirect(route('admin.dashboard'));
        auth('web')->logout();
        $this->masukSso(['sub' => 'a-2b', 'peran_sso' => ' admin '])->assertRedirect(route('admin.dashboard'));
        $this->assertSame('admin', auth('web')->user()->role);
        auth('web')->logout();

        // Pengguna biasa, peran mirip, bentuk tak dikenal, dan peran Sevima tidak ikut.
        $this->masukSso(['sub' => 'a-3', 'peran_sso' => 'pengguna'])->assertStatus(403);
        $this->masukSso(['sub' => 'a-3', 'peran_sso' => 'admin_prodi'])->assertStatus(403);
        $this->masukSso(['sub' => 'a-3', 'peran_sso' => 'superadmin_prodi'])->assertStatus(403);
        $this->masukSso(['sub' => 'a-4', 'peran_sso' => ['pengguna', ['superadmin']]])->assertStatus(403);
        $this->masukSso(['sub' => 'a-5', 'peran_sevima' => 'superadmin'])->assertStatus(403);
        $this->assertGuest('web');
    }

    public function test_peran_admin_sso_bisa_diatur_atau_dimatikan(): void
    {
        config(['services.sso.admin_roles' => 'superadmin']);
        $this->masukSso(['sub' => 'a-6', 'peran_sso' => 'admin'])->assertStatus(403);
        $this->masukSso(['sub' => 'a-6', 'peran_sso' => 'superadmin'])->assertRedirect(route('admin.dashboard'));
        auth('web')->logout();

        config(['services.sso.admin_roles' => '']);
        $this->masukSso(['sub' => 'a-7', 'peran_sso' => ''])->assertStatus(403);
        $this->masukSso(['sub' => 'a-7', 'peran_sso' => 'superadmin'])->assertStatus(403);
    }

    public function test_admin_sso_yang_panitia_scanner_tetap_admin(): void
    {
        $panitia = $this->panitia('tendik', '4242');

        $this->masukSso(['sub' => 'a-8', 'nip' => '4242', 'peran_sso' => 'superadmin'])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.panitia.index'))->assertOk();

        $this->assertSame('admin', auth('web')->user()->fresh()->role);
        $this->assertSame(auth('web')->id(), $panitia->fresh()->user_id);
    }

    public function test_hak_admin_sso_dinilai_ulang_tiap_login(): void
    {
        $this->panitia('tendik', '4242');

        $this->masukSso(['sub' => 'a-9', 'nip' => '4242', 'peran_sso' => 'superadmin'])->assertRedirect(route('admin.dashboard'));
        $idAkun = auth('web')->id();
        auth('web')->logout();

        // Sudah bukan admin SSO: kembali ke peran panitianya, memakai akun yang sama.
        $this->masukSso(['sub' => 'a-9', 'nip' => '4242'])->assertRedirect(route('scanner'));
        $this->assertSame($idAkun, auth('web')->id());
        $this->get(route('admin.panitia.index'))->assertForbidden();
        $this->assertSame('scanner', auth('web')->user()->fresh()->role);
        auth('web')->logout();

        // Bukan admin SSO dan bukan panitia lagi: ditolak.
        Panitia::query()->delete();
        $this->masukSso(['sub' => 'a-9', 'nip' => '4242'])->assertStatus(403);
        $this->assertGuest('web');
    }

    public function test_akun_admin_sso_tanpa_sesi_admin_sso_tidak_berlaku(): void
    {
        $this->masukSso(['sub' => 'a-10', 'peran_sso' => 'superadmin'])->assertRedirect(route('admin.dashboard'));
        $user = auth('web')->user();

        // Sesi lain atas akun yang sama (bukan hasil login admin SSO) tidak mewarisi hak admin.
        $this->flushSession();
        $this->actingAs($user, 'web')->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_admin_sso_yang_juga_wisudawan_memilih_peran(): void
    {
        $this->mahasiswa('2001', 'CITRA WISUDAWAN');

        $this->masukSso(['sub' => 'a-11', 'name' => 'Citra', 'nim' => '2001', 'peran_sso' => 'superadmin'])
            ->assertOk()
            ->assertSee('Masuk sebagai apa?')
            ->assertSee('admin SSO')
            ->assertSee('Panel admin E-Wisuda');

        $this->post(route('sso.pilih'), ['sebagai' => 'panitia'])->assertRedirect(route('admin.dashboard'));
        $this->assertSame('admin', auth('web')->user()->role);
    }

    public function test_akun_lama_bukan_admin_tidak_dinaikkan_oleh_admin_sso(): void
    {
        $lama = User::create(['name' => 'Scanner Bersama', 'email' => 'petugas@usbypkp.ac.id', 'password' => 'rahasia-lama', 'role' => 'scanner']);

        $this->masukSso(['sub' => 'a-12', 'email' => 'petugas@usbypkp.ac.id', 'email_verified' => true, 'peran_sso' => 'superadmin'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertFalse(auth('web')->user()->is($lama));
        $this->assertTrue(auth('web')->user()->khusus_panitia);
        $this->assertSame('scanner', $lama->fresh()->role);
        $this->assertNull($lama->fresh()->sso_sub);
    }

    public function test_akun_admin_lama_dipakai_oleh_admin_sso_beremail_sama(): void
    {
        $this->masukSso(['sub' => 'a-13', 'email' => strtoupper($this->admin->email), 'email_verified' => true, 'peran_sso' => 'superadmin'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(auth('web')->user()->is($this->admin));
        $this->assertFalse($this->admin->fresh()->khusus_panitia);
    }

    public function test_nim_tidak_cocok_dengan_panitia_dosen_bernomor_sama(): void
    {
        $this->panitia('dosen', '12345');

        $this->masukSso(['sub' => 'u-5', 'nim' => '12345'])->assertStatus(403);
        $this->assertGuest('web');
    }

    public function test_bukan_wisudawan_atau_panitia_ditolak(): void
    {
        $this->mahasiswa('2001', 'CITRA WISUDAWAN');
        $this->panitia('mahasiswa', '2113201001');

        $this->masukSso(['sub' => 'u-6', 'name' => 'Orang Lain', 'nim' => '9999', 'email' => 'lain@usbypkp.ac.id', 'email_verified' => true])
            ->assertStatus(403)
            ->assertSee('Akun Anda tidak terdaftar di E-Wisuda')
            ->assertSee('Orang Lain')
            ->assertSee(self::SSO.'/oidc/session/end', false);

        $this->assertGuest('web');
        $this->assertGuest('mahasiswa');
        $this->assertSame(1, User::count());
    }

    public function test_panitia_acara_yang_sudah_selesai_ditolak(): void
    {
        $selesai = $this->event('Wisuda XXII', 'completed');
        $this->panitia('mahasiswa', '2113201001', ['graduation_event_id' => $selesai->id]);

        $this->masukSso(['sub' => 'u-7', 'nim' => '2113201001'])->assertStatus(403);
    }

    public function test_email_hanya_dipakai_bila_terverifikasi(): void
    {
        $this->panitia('tendik', '777', ['email' => 'Rina@USBYPKP.ac.id']);

        $this->masukSso(['sub' => 'u-8', 'email' => 'rina@usbypkp.ac.id', 'email_verified' => false])->assertStatus(403);
        $this->masukSso(['sub' => 'u-8', 'email' => 'rina@usbypkp.ac.id', 'email_verified' => true])->assertRedirect(route('scanner'));
    }

    public function test_akun_admin_lama_dengan_email_sama_dipakai_dan_tidak_diturunkan(): void
    {
        $lama = User::factory()->create(['role' => 'admin', 'email' => 'ahmad@usbypkp.ac.id']);
        $this->panitia('dosen', '198001012005011001');

        $this->masukSso(['sub' => 'u-9', 'nip' => '198001012005011001', 'email' => 'ahmad@usbypkp.ac.id', 'email_verified' => true])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame($lama->id, auth('web')->id());
        $this->assertSame(['admin', 'u-9', false], [$lama->fresh()->role, $lama->fresh()->sso_sub, $lama->fresh()->khusus_panitia]);
        $this->assertSame(2, User::count());

        // Akun lama tidak ikut diputus saat panitianya dihapus.
        Panitia::query()->delete();
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_akses_berakhir_begitu_dihapus_dari_panitia(): void
    {
        $panitia = $this->panitia('mahasiswa', '2113201001', ['peran' => 'admin']);
        $this->masukSso(['sub' => 'u-10', 'nim' => '2113201001'])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();

        // Peran diturunkan: langsung berlaku.
        $panitia->update(['peran' => 'scanner']);
        $this->get(route('admin.dashboard'))->assertStatus(403);
        $this->assertSame('scanner', auth('web')->user()->role);

        // Dihapus: sesi diakhiri.
        $panitia->delete();
        $this->get(route('scanner'))->assertRedirect(route('admin.login'))->assertSessionHas('sso_error');
        $this->assertGuest('web');
    }

    public function test_akses_berakhir_saat_acara_selesai(): void
    {
        $this->panitia('mahasiswa', '2113201001');
        $this->masukSso(['sub' => 'u-11', 'nim' => '2113201001'])->assertRedirect(route('scanner'));

        $this->event->update(['status' => 'completed']);

        $this->get(route('scanner'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_wisudawan_yang_juga_panitia_memilih_peran(): void
    {
        $this->mahasiswa('2001', 'CITRA WISUDAWAN');
        $this->panitia('mahasiswa', '2001');

        $this->masukSso(['sub' => 'u-12', 'name' => 'Citra', 'nim' => '2001'])
            ->assertOk()
            ->assertSee('Masuk sebagai apa?')
            ->assertSee('Wisuda XXIII Gelombang II');
        $this->assertGuest('web');
        $this->assertGuest('mahasiswa');

        $this->post(route('sso.pilih'), ['sebagai' => 'panitia'])->assertRedirect(route('scanner'));
        $this->assertTrue(auth('web')->check());

        // Pilihan hanya berlaku sekali.
        $this->post(route('sso.pilih'), ['sebagai' => 'wisudawan'])->assertRedirect(route('student.login'));
    }

    public function test_state_salah_ditolak(): void
    {
        $this->panitia('mahasiswa', '2113201001');
        $this->get(route('sso.masuk', ['dari' => 'admin']))->assertRedirect();

        $this->get(route('sso.callback', ['code' => 'abc', 'state' => 'palsu']))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('sso_error');
        $this->assertGuest('web');

        // Callback tanpa memulai login juga ditolak.
        $this->get(route('sso.callback', ['code' => 'abc', 'state' => 'apa-saja']))->assertRedirect(route('student.login'));
    }

    public function test_id_token_bertanda_tangan_kunci_lain_ditolak(): void
    {
        $this->panitia('mahasiswa', '2113201001');
        $kunciLain = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        $this->masukSso(['sub' => 'u-13', 'nim' => '2113201001'], kunci: $kunciLain)
            ->assertRedirect(route('student.login'))
            ->assertSessionHas('sso_error');
        $this->assertGuest('web');
    }

    public function test_id_token_dengan_nonce_atau_penerima_salah_ditolak(): void
    {
        $this->panitia('mahasiswa', '2113201001');

        $this->masukSso(['sub' => 'u-14', 'nim' => '2113201001'], token: ['nonce' => 'bukan-nonce-kita'])->assertSessionHas('sso_error');
        $this->masukSso(['sub' => 'u-14', 'nim' => '2113201001'], token: ['aud' => 'aplikasi-lain'])->assertSessionHas('sso_error');
        $this->masukSso(['sub' => 'u-14', 'nim' => '2113201001'], token: ['exp' => time() - 3600])->assertSessionHas('sso_error');
        $this->masukSso(['sub' => 'u-14', 'nim' => '2113201001'], token: ['sub' => 'orang-lain'])->assertSessionHas('sso_error');
        $this->assertGuest('web');
    }

    public function test_keluar_ikut_mengakhiri_sesi_sso(): void
    {
        $this->panitia('mahasiswa', '2113201001');
        $this->masukSso(['sub' => 'u-15', 'nim' => '2113201001'])->assertRedirect(route('scanner'));

        $lokasi = $this->post(route('admin.logout'))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($lokasi, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith(self::SSO.'/oidc/session/end?', $lokasi);
        $this->assertSame($this->idToken, $q['id_token_hint']);
        $this->assertSame(url('/'), $q['post_logout_redirect_uri']);
        $this->assertGuest('web');
    }

    public function test_login_password_admin_tetap_keluar_biasa(): void
    {
        $this->actingAs($this->admin)->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    }

    public function test_kunci_publik_jwk_diubah_ke_pem_yang_benar(): void
    {
        $detail = openssl_pkey_get_details($this->kunci);
        $pem = SsoService::pemDariJwk(SsoService::base64Url($detail['rsa']['n']), SsoService::base64Url($detail['rsa']['e']));

        $this->assertSame(trim($detail['key']), trim((string) $pem));
    }

    // ------------------------------------------------------------------
    // Alat bantu
    // ------------------------------------------------------------------

    /**
     * Jalankan login SSO utuh: mulai dari /sso/login, lalu callback dengan token yang dibuat di sini.
     *
     * @param  array<string, mixed>  $profil  klaim yang dikembalikan userinfo
     * @param  array<string, mixed>  $token  klaim ID token yang ditimpa
     */
    private function masukSso(array $profil, array $token = [], $kunci = null)
    {
        $lokasi = $this->get(route('sso.masuk'))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($lokasi, PHP_URL_QUERY), $q);

        $this->profil = $profil;
        $this->idToken = $this->jwt($token + [
            'iss' => self::SSO, 'aud' => 'wisuda', 'sub' => $profil['sub'], 'nonce' => $q['nonce'],
            'iat' => time(), 'exp' => time() + 300,
        ], $kunci ?? $this->kunci);

        return $this->get(route('sso.callback', ['code' => 'kode-uji', 'state' => $q['state']]));
    }

    private function jwt(array $klaim, $kunci): string
    {
        $isi = SsoService::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'kunci-1']))
            .'.'.SsoService::base64Url(json_encode($klaim));
        openssl_sign($isi, $tandaTangan, $kunci, OPENSSL_ALGO_SHA256);

        return $isi.'.'.SsoService::base64Url($tandaTangan);
    }

    private function palsukanHttp(): void
    {
        $detail = openssl_pkey_get_details($this->kunci);
        $orang = fn (array $atribut) => Http::response(['data' => [['id' => 1, 'attributes' => $atribut]], 'meta' => ['last_page' => 1, 'total' => 1]]);

        Http::fake([
            self::SSO.'/.well-known/openid-configuration' => Http::response([
                'issuer' => self::SSO,
                'authorization_endpoint' => self::SSO.'/oidc/auth',
                'token_endpoint' => self::SSO.'/oidc/token',
                'userinfo_endpoint' => self::SSO.'/oidc/me',
                'end_session_endpoint' => self::SSO.'/oidc/session/end',
                'jwks_uri' => self::SSO.'/oidc/jwks',
            ]),
            self::SSO.'/oidc/jwks' => Http::response(['keys' => [[
                'kty' => 'RSA', 'use' => 'sig', 'kid' => 'kunci-1', 'alg' => 'RS256',
                'n' => SsoService::base64Url($detail['rsa']['n']), 'e' => SsoService::base64Url($detail['rsa']['e']),
            ]]]),
            self::SSO.'/oidc/token' => fn () => Http::response(['id_token' => $this->idToken, 'access_token' => 'akses-uji', 'token_type' => 'Bearer']),
            self::SSO.'/oidc/me' => fn () => Http::response($this->profil),
            self::SIAKAD.'/dosen*' => $orang([
                'nip' => '198001012005011001', 'nidn' => '0401018001', 'nama' => 'Ahmad Contoh', 'gelar_depan' => 'Dr.', 'gelar_belakang' => 'M.T.',
                'email' => 'ahmad@gmail.com', 'email_kampus' => 'Ahmad@usbypkp.ac.id', 'home_base' => 'Teknik Sipil', 'satuan_kerja' => 'Fakultas Teknik',
                'status_aktif' => 'Aktif', 'is_deleted' => 0,
            ]),
            self::SIAKAD.'/pegawai*' => $orang([
                'nip' => '777', 'nidn' => '-', 'nama' => 'Rina Tendik', 'gelar_belakang' => 'S.E.', 'email' => 'rina@usbypkp.ac.id',
                'satuan_kerja' => 'Biro Akademik', 'status_aktif' => 'Aktif', 'is_deleted' => 0,
            ]),
            self::SIAKAD.'/mahasiswa*' => fn () => $this->siakadDibatasi ? Http::response([], 429) : $orang([
                'nim' => '2113201001', 'nama' => 'SITI PANITIA', 'program_studi' => 'Manajemen', 'email_kampus' => 'siti@usbypkp.ac.id',
                'status_mahasiswa' => 'Aktif', 'is_deleted' => 0,
            ]),
        ]);
    }

    private function event(string $name, string $status): GraduationEvent
    {
        return GraduationEvent::create([
            'name' => $name, 'date' => now()->addDays(11)->toDateString(), 'time' => '08:00:00', 'location_name' => 'Harris Hotel',
            'location_address' => 'Bandung', 'is_active' => $status === 'active', 'status' => $status,
        ]);
    }

    private function mahasiswa(string $npm, string $nama): Mahasiswa
    {
        return Mahasiswa::create([
            'npm' => $npm, 'nama' => $nama, 'program_studi' => 'Manajemen', 'ipk' => 3.5,
            'password' => 'rahasia', 'graduation_event_id' => $this->event->id,
        ]);
    }

    private function panitia(string $jenis, string $nomor, array $extra = []): Panitia
    {
        return Panitia::create($extra + [
            'graduation_event_id' => $this->event->id, 'jenis' => $jenis, 'nomor_induk' => $nomor,
            'nama' => 'Panitia '.$nomor, 'peran' => 'scanner',
        ]);
    }
}

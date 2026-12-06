<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    private User $admin;

    private User $petugas;

    private User $peminjam;

    private int $kategoriId;

    private int $alatId;

    private static bool $databaseTesSiap = false;

    private static bool $databaseSudahDimigrasi = false;

    /**
     * Tes ini memakai database MySQL terpisah (inventaris2_testing) karena
     * kueri aplikasi memakai GROUP_CONCAT dan tipe enum MySQL.
     */
    public static function setUpBeforeClass(): void
    {
        self::$databaseTesSiap = getenv('DB_DATABASE') === 'inventaris2_testing';

        parent::setUpBeforeClass();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$databaseTesSiap) {
            $this->markTestSkipped(
                'Jalankan dengan DB_CONNECTION=mysql dan DB_DATABASE=inventaris2_testing.'
            );
        }

        if (! self::$databaseSudahDimigrasi) {
            Artisan::call('migrate:fresh');
            self::$databaseSudahDimigrasi = true;
        }

        DB::beginTransaction();

        $this->admin = $this->buatPengguna('admin@audit.test', 'admin', 'AUD-ADM');
        $this->petugas = $this->buatPengguna('petugas@audit.test', 'petugas', 'AUD-PTG');
        $this->peminjam = $this->buatPengguna('peminjam@audit.test', 'peminjam', 'AUD-PMJ');

        DB::table('pengaturan')->insert([
            'nama_sekolah' => 'SMK Audit',
            'nama_aplikasi' => 'Inventaris Audit',
            'warna_tema' => '#1746C5',
            'denda_per_hari' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->kategoriId = DB::table('kategori')->insertGetId([
            'kode_kategori' => 'AUD',
            'nama_kategori' => 'Audit',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->alatId = DB::table('alat')->insertGetId([
            'kode_alat' => 'AUD-001',
            'nama_alat' => 'Alat Audit',
            'kategori_id' => $this->kategoriId,
            'kondisi' => 'baik',
            'stok_total' => 5,
            'stok_tersedia' => 5,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        if (self::$databaseTesSiap && DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_stok_total_tidak_boleh_kurang_dari_unit_yang_sedang_dipinjam(): void
    {
        // 3 unit sedang dipinjam: total 5, tersedia 2.
        DB::table('alat')->where('id', $this->alatId)->update([
            'stok_total' => 5,
            'stok_tersedia' => 2,
        ]);

        $this->actingAs($this->admin)
            ->put("/inventaris/{$this->alatId}", [
                'kode_alat' => 'AUD-001',
                'nama_alat' => 'Alat Audit',
                'kategori_id' => $this->kategoriId,
                'kondisi' => 'baik',
                'stok_total' => 1,
            ])
            ->assertSessionHasErrors('stok_total');

        $alat = DB::table('alat')->where('id', $this->alatId)->first();

        $this->assertSame(5, (int) $alat->stok_total);
        $this->assertSame(2, (int) $alat->stok_tersedia);
    }

    public function test_no_induk_duplikat_ditolak_validasi_bukan_error_server(): void
    {
        $this->actingAs($this->admin)
            ->post('/users', [
                'name' => 'Petugas Kembar',
                'email' => 'kembar@audit.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'petugas',
                'no_induk' => $this->peminjam->no_induk,
            ])
            ->assertSessionHasErrors('no_induk');

        $this->assertDatabaseMissing('pengguna', ['email' => 'kembar@audit.test']);
    }

    public function test_no_induk_duplikat_pada_profil_ditolak_validasi(): void
    {
        $this->actingAs($this->peminjam)
            ->put('/profil', [
                'name' => $this->peminjam->name,
                'email' => $this->peminjam->email,
                'no_induk' => $this->petugas->no_induk,
            ])
            ->assertSessionHasErrors('no_induk');

        $this->assertSame(
            'AUD-PMJ',
            DB::table('pengguna')->where('id', $this->peminjam->id)->value('no_induk')
        );
    }

    public function test_dashboard_menghitung_peminjaman_disetujui_sebagai_aktif(): void
    {
        $this->buatPeminjaman('disetujui', 2);

        // Stok sudah dikurangi saat persetujuan: 5 total, 2 dipinjam.
        DB::table('alat')->where('id', $this->alatId)->update(['stok_tersedia' => 3]);

        $response = $this->actingAs($this->admin)->get('/');

        $response->assertOk();

        $this->assertSame(1, $response->viewData('peminjamanAktif'));
        $this->assertSame(1, $response->viewData('peminjamanTerlambat'));
        $this->assertSame(3, (int) $response->viewData('stokTersedia'));
    }

    public function test_pengguna_yang_dinonaktifkan_tidak_dapat_memakai_sesi_lama(): void
    {
        DB::table('pengguna')->where('id', $this->peminjam->id)->update(['is_active' => false]);

        // Sesi lama memuat ulang pengguna dari database, jadi gunakan data terbaru.
        $this->actingAs($this->peminjam->fresh())
            ->get('/')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_peminjam_tidak_dapat_mengajukan_peminjaman_ganda_untuk_alat_sama(): void
    {
        $peminjamanLama = $this->buatPeminjaman('menunggu', 1);

        // Pengajuan identik: alat, tanggal, dan jumlah sama, masih menunggu.
        DB::table('peminjaman')->where('id', $peminjamanLama)->update([
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($this->peminjam)
            ->post('/peminjaman/ajukan', [
                'alat_id' => $this->alatId,
                'jumlah' => 1,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
                'foto_kondisi' => UploadedFile::fake()->image('kondisi.jpg'),
            ])
            ->assertSessionHas('error');

        $this->assertSame(
            1,
            DB::table('peminjaman')
                ->where('pengguna_id', $this->peminjam->id)
                ->where('status', 'menunggu')
                ->count()
        );
    }

    public function test_pengajuan_dengan_tanggal_berbeda_untuk_alat_sama_tetap_diperbolehkan(): void
    {
        $peminjamanLama = $this->buatPeminjaman('menunggu', 1);

        DB::table('peminjaman')->where('id', $peminjamanLama)->update([
            'tanggal_pinjam' => now()->addDays(5)->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($this->peminjam)
            ->post('/peminjaman/ajukan', [
                'alat_id' => $this->alatId,
                'jumlah' => 1,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
                'foto_kondisi' => UploadedFile::fake()->image('kondisi.jpg'),
            ])
            ->assertRedirect(route('peminjaman.index'));

        $this->assertSame(
            2,
            DB::table('peminjaman')
                ->where('pengguna_id', $this->peminjam->id)
                ->where('status', 'menunggu')
                ->count()
        );
    }

    public function test_unggahan_dengan_nama_berkas_skrip_ditolak(): void
    {
        $this->actingAs($this->peminjam)
            ->post('/peminjaman/ajukan', [
                'alat_id' => $this->alatId,
                'jumlah' => 1,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
                'foto_kondisi' => UploadedFile::fake()->image('shell.php'),
            ])
            ->assertSessionHasErrors('foto_kondisi');

        $this->assertSame(
            0,
            DB::table('peminjaman')->where('pengguna_id', $this->peminjam->id)->count()
        );
    }

    public function test_tanggal_pengembalian_di_masa_depan_ditolak(): void
    {
        $peminjamanId = $this->buatPeminjaman('disetujui', 1);
        $detailId = DB::table('detail_peminjaman')->where('peminjaman_id', $peminjamanId)->value('id');

        $this->actingAs($this->petugas)
            ->post("/peminjaman/{$peminjamanId}/pengembalian", [
                'tanggal_pengembalian' => now()->addDays(3)->toDateString(),
                'detail' => [
                    $detailId => ['jumlah' => 1, 'kondisi' => 'baik'],
                ],
            ])
            ->assertSessionHasErrors('tanggal_pengembalian');

        $this->assertSame(
            0,
            DB::table('pengembalian')->where('peminjaman_id', $peminjamanId)->count()
        );
    }

    public function test_perubahan_email_profil_memerlukan_password_saat_ini(): void
    {
        $this->actingAs($this->peminjam)
            ->put('/profil', [
                'name' => $this->peminjam->name,
                'email' => 'email.baru@audit.test',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame(
            'peminjam@audit.test',
            DB::table('pengguna')->where('id', $this->peminjam->id)->value('email')
        );
    }

    public function test_perubahan_email_profil_berhasil_dengan_password_benar(): void
    {
        $this->actingAs($this->peminjam)
            ->put('/profil', [
                'name' => $this->peminjam->name,
                'email' => 'email.baru@audit.test',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('profil.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $this->peminjam->id,
            'email' => 'email.baru@audit.test',
        ]);
    }

    public function test_login_dibatasi_setelah_enam_percobaan_gagal(): void
    {
        for ($percobaan = 1; $percobaan <= 6; $percobaan++) {
            $this->post('/login', [
                'email' => $this->peminjam->email,
                'password' => 'password-salah',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => $this->peminjam->email,
            'password' => 'password-salah',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_batas_login_tidak_mengunci_pengguna_lain_dari_ip_yang_sama(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.1']);

        // Enam percobaan gagal untuk peminjam dari satu IP sekolah.
        for ($percobaan = 1; $percobaan <= 6; $percobaan++) {
            $this->post('/login', [
                'email' => $this->peminjam->email,
                'password' => 'password-salah',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => $this->peminjam->email,
            'password' => 'password-salah',
        ])->assertStatus(429);

        // Pengguna lain dari IP yang sama tetap dapat masuk.
        $this->post('/login', [
            'email' => $this->petugas->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->petugas);
    }

    public function test_batas_login_terpisah_untuk_setiap_ip_pada_email_yang_sama(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.2']);

        for ($percobaan = 1; $percobaan <= 6; $percobaan++) {
            $this->post('/login', [
                'email' => $this->peminjam->email,
                'password' => 'password-salah',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => $this->peminjam->email,
            'password' => 'password-salah',
        ])->assertStatus(429);

        // Alamat IP berbeda tidak mewarisi hitungan IP lain.
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.3']);

        $this->post('/login', [
            'email' => $this->peminjam->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->peminjam);
    }

    private function buatPengguna(string $email, string $role, string $noInduk): User
    {
        return User::create([
            'name' => ucfirst($role).' Audit',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'no_induk' => $noInduk,
            'is_active' => true,
        ]);
    }

    private function buatPeminjaman(string $status, int $jumlah): int
    {
        $peminjamanId = DB::table('peminjaman')->insertGetId([
            'kode_peminjaman' => 'AUD-PJM-'.strtoupper($status).'-'.$jumlah,
            'pengguna_id' => $this->peminjam->id,
            'tanggal_pinjam' => now()->subDays(5)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDay()->toDateString(),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('detail_peminjaman')->insert([
            'peminjaman_id' => $peminjamanId,
            'alat_id' => $this->alatId,
            'jumlah' => $jumlah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $peminjamanId;
    }
}

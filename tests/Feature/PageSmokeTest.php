<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    private User $admin;

    private User $petugas;

    private User $peminjam;

    private int $alatId;

    private int $peminjamanId;

    private static bool $databaseTesSiap = false;

    private static bool $databaseSudahDimigrasi = false;

    /**
     * Tes ini memakai database MySQL sungguhan karena beberapa kueri aplikasi
     * memakai GROUP_CONCAT. Jalankan dengan DB_DATABASE=inventaris2_testing;
     * di luar itu seluruh tes dilewati agar database lain tidak tersentuh.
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

        $this->admin = $this->buatPengguna('admin@contoh.test', 'admin');
        $this->petugas = $this->buatPengguna('petugas@contoh.test', 'petugas');
        $this->peminjam = $this->buatPengguna('peminjam@contoh.test', 'peminjam');

        DB::table('pengaturan')->insert([
            'nama_sekolah' => 'SMK Contoh',
            'nama_aplikasi' => 'Inventaris Sekolah',
            'warna_tema' => '#1746C5',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kategoriId = DB::table('kategori')->insertGetId([
            'kode_kategori' => 'ELK',
            'nama_kategori' => 'Elektronik',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->alatId = DB::table('alat')->insertGetId([
            'kode_alat' => 'ELK-001',
            'nama_alat' => 'Kamera Canon',
            'kategori_id' => $kategoriId,
            'merk' => 'Canon',
            'kondisi' => 'baik',
            'stok_total' => 5,
            'stok_tersedia' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('log_login')->insert([
            'pengguna_id' => $this->admin->id,
            'nama_pengguna' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'admin',
            'ip_address' => '127.0.0.1',
            'login_at' => now(),
        ]);

        $this->peminjamanId = $this->buatPeminjaman('dipinjam');

        $this->buatPeminjaman('menunggu');
        $this->buatPeminjaman('disetujui');
        $this->buatPeminjaman('ditolak');
        $this->buatPeminjaman('selesai');
        $this->buatPeminjaman('dibatalkan');

        $this->buatPengembalian();

        DB::table('pengelolaan_stok')->insert([
            'alat_id' => $this->alatId,
            'jumlah' => 1,
            'kondisi_awal' => 'rusak_ringan',
            'status_penanganan' => 'menunggu',
            'catatan' => 'Menunggu pemeriksaan petugas.',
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

    private function buatPengguna(string $email, string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Contoh',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'no_induk' => 'NIS-'.$role,
            'is_active' => true,
        ]);
    }

    private function buatPeminjaman(string $status): int
    {
        $peminjamanId = DB::table('peminjaman')->insertGetId([
            'kode_peminjaman' => 'PJM-'.strtoupper($status),
            'pengguna_id' => $this->peminjam->id,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(3)->toDateString(),
            'status' => $status,
            'alasan_penolakan' => $status === 'ditolak' ? 'Stok dialihkan.' : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('detail_peminjaman')->insert([
            'peminjaman_id' => $peminjamanId,
            'alat_id' => $this->alatId,
            'jumlah' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $peminjamanId;
    }

    private function buatPengembalian(): void
    {
        $detailId = DB::table('detail_peminjaman')
            ->where('peminjaman_id', $this->peminjamanId)
            ->value('id');

        $pengembalianId = DB::table('pengembalian')->insertGetId([
            'kode_pengembalian' => 'KMB-001',
            'peminjaman_id' => $this->peminjamanId,
            'tanggal_pengembalian' => now()->toDateString(),
            'catatan' => 'Kembali lengkap.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('detail_pengembalian')->insert([
            'pengembalian_id' => $pengembalianId,
            'detail_peminjaman_id' => $detailId,
            'jumlah_dikembalikan' => 1,
            'kondisi_setelah' => 'rusak_ringan',
            'denda' => 5000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function halamanAdmin(): array
    {
        return [
            'dashboard' => ['/'],
            'inventaris' => ['/inventaris'],
            'inventaris create' => ['/inventaris/create'],
            'kategori' => ['/kategori'],
            'peminjaman' => ['/peminjaman'],
            'pengembalian' => ['/pengembalian'],
            'kelola stok' => ['/pengelolaan-stok'],
            'pengguna' => ['/users'],
            'pengguna create' => ['/users/create'],
            'laporan' => ['/laporan'],
            'pengaturan' => ['/pengaturan'],
            'profil' => ['/profil'],
            'riwayat' => ['/riwayat'],
        ];
    }

    public static function halamanPetugas(): array
    {
        return [
            'dashboard' => ['/'],
            'inventaris' => ['/inventaris'],
            'inventaris create' => ['/inventaris/create'],
            'kategori' => ['/kategori'],
            'peminjaman' => ['/peminjaman'],
            'pengembalian' => ['/pengembalian'],
            'kelola stok' => ['/pengelolaan-stok'],
            'profil' => ['/profil'],
            'riwayat' => ['/riwayat'],
        ];
    }

    public static function halamanPeminjam(): array
    {
        return [
            'dashboard' => ['/'],
            'inventaris' => ['/inventaris'],
            'peminjaman' => ['/peminjaman'],
            'profil' => ['/profil'],
            'riwayat' => ['/riwayat'],
        ];
    }

    #[DataProvider('halamanAdmin')]
    public function test_halaman_admin_dapat_dibuka(string $url): void
    {
        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk();
    }

    #[DataProvider('halamanPetugas')]
    public function test_halaman_petugas_dapat_dibuka(string $url): void
    {
        $this->actingAs($this->petugas)
            ->get($url)
            ->assertOk();
    }

    #[DataProvider('halamanPeminjam')]
    public function test_halaman_peminjam_dapat_dibuka(string $url): void
    {
        $this->actingAs($this->peminjam)
            ->get($url)
            ->assertOk();
    }

    public function test_halaman_detail_alat_dapat_dibuka(): void
    {
        $this->actingAs($this->admin)
            ->get("/inventaris/{$this->alatId}")
            ->assertOk();

        $this->actingAs($this->admin)
            ->get("/inventaris/{$this->alatId}/edit")
            ->assertOk();

        $this->actingAs($this->admin)
            ->get("/users/{$this->peminjam->id}")
            ->assertOk();

        $this->actingAs($this->admin)
            ->get("/users/{$this->peminjam->id}/edit")
            ->assertOk();

        $this->actingAs($this->petugas)
            ->get("/users/{$this->peminjam->id}")
            ->assertForbidden();
    }

    public function test_peminjam_hanya_dapat_melihat_inventaris_tanpa_tombol_kelola(): void
    {
        $this->actingAs($this->peminjam)
            ->get("/inventaris/{$this->alatId}")
            ->assertOk()
            ->assertDontSee("/inventaris/{$this->alatId}/edit", false)
            ->assertDontSee('/pengelolaan-stok', false);

        $this->actingAs($this->peminjam)
            ->get('/inventaris')
            ->assertOk()
            ->assertDontSee('Tambah alat')
            ->assertDontSee('/inventaris/create', false);

        foreach (['/inventaris/create', "/inventaris/{$this->alatId}/edit", '/kategori'] as $url) {
            $this->actingAs($this->peminjam)
                ->get($url)
                ->assertForbidden();
        }

        $this->actingAs($this->peminjam)
            ->post('/inventaris', [
                'kode_alat' => 'ELK-999',
                'nama_alat' => 'Alat Tidak Sah',
                'kategori_id' => DB::table('kategori')->value('id'),
                'kondisi' => 'baik',
                'stok_total' => 1,
            ])
            ->assertForbidden();
    }

    public function test_halaman_kelola_pengembalian_dapat_dibuka(): void
    {
        $this->actingAs($this->petugas)
            ->get("/peminjaman/{$this->peminjamanId}/pengembalian")
            ->assertOk();
    }

    public function test_peminjam_tidak_dapat_membuka_halaman_administrasi(): void
    {
        foreach (['/users', '/laporan', '/pengaturan'] as $url) {
            $this->actingAs($this->peminjam)
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_peminjam_tidak_dapat_menyetujui_atau_menolak_peminjaman(): void
    {
        $id = DB::table('peminjaman')->where('status', 'menunggu')->value('id');

        $this->actingAs($this->peminjam)
            ->post("/peminjaman/{$id}/setujui")
            ->assertForbidden();

        $this->actingAs($this->peminjam)
            ->post("/peminjaman/{$id}/tolak", ['alasan_penolakan' => 'Coba tolak'])
            ->assertForbidden();

        $this->assertDatabaseHas('peminjaman', [
            'id' => $id,
            'status' => 'menunggu',
        ]);
    }

    public function test_peminjam_tidak_dapat_memproses_pengembalian_dan_stok(): void
    {
        $id = DB::table('peminjaman')->where('status', 'dipinjam')->value('id');
        $stokId = DB::table('pengelolaan_stok')->value('id');

        $this->actingAs($this->peminjam)
            ->get('/pengembalian')
            ->assertForbidden();

        $this->actingAs($this->peminjam)
            ->get("/peminjaman/{$id}/pengembalian")
            ->assertForbidden();

        $this->actingAs($this->peminjam)
            ->get('/pengelolaan-stok')
            ->assertForbidden();

        $this->actingAs($this->peminjam)
            ->post("/pengelolaan-stok/{$stokId}/mulai-perbaikan")
            ->assertForbidden();
    }

    public function test_petugas_dapat_menyetujui_peminjaman(): void
    {
        $id = DB::table('peminjaman')->where('status', 'menunggu')->value('id');
        $stokAwal = (int) DB::table('alat')->where('id', $this->alatId)->value('stok_tersedia');

        $this->actingAs($this->petugas)
            ->post("/peminjaman/{$id}/setujui")
            ->assertRedirect();

        $this->assertDatabaseHas('peminjaman', [
            'id' => $id,
            'status' => 'disetujui',
            'disetujui_oleh' => $this->petugas->id,
        ]);

        $this->assertDatabaseHas('alat', [
            'id' => $this->alatId,
            'stok_tersedia' => $stokAwal - 1,
        ]);
    }

    public function test_petugas_dapat_menolak_peminjaman(): void
    {
        $id = DB::table('peminjaman')->where('status', 'menunggu')->value('id');

        $this->actingAs($this->petugas)
            ->post("/peminjaman/{$id}/tolak", ['alasan_penolakan' => 'Alat sudah dipesan kelas lain.'])
            ->assertRedirect();

        $this->assertDatabaseHas('peminjaman', [
            'id' => $id,
            'status' => 'ditolak',
            'alasan_penolakan' => 'Alat sudah dipesan kelas lain.',
        ]);
    }

    public function test_peminjam_dapat_mengajukan_dan_membatalkan_peminjaman(): void
    {
        $berkas = UploadedFile::fake()->image('kondisi.jpg');

        $this->actingAs($this->peminjam)
            ->post('/peminjaman/ajukan', [
                'alat_id' => $this->alatId,
                'jumlah' => 1,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
                'catatan' => 'Untuk kegiatan kelas.',
                'foto_kondisi' => $berkas,
            ])
            ->assertRedirect(route('peminjaman.index'));

        $baru = DB::table('peminjaman')
            ->where('pengguna_id', $this->peminjam->id)
            ->where('status', 'menunggu')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($baru);
        $this->assertDatabaseHas('detail_peminjaman', [
            'peminjaman_id' => $baru->id,
            'alat_id' => $this->alatId,
        ]);

        $this->actingAs($this->peminjam)
            ->post("/peminjaman/{$baru->id}/batalkan")
            ->assertRedirect(route('peminjaman.index'));

        $this->assertDatabaseHas('peminjaman', [
            'id' => $baru->id,
            'status' => 'dibatalkan',
        ]);
    }

    public function test_petugas_dapat_memproses_pengembalian_dan_denda_tercatat(): void
    {
        $peminjaman = DB::table('peminjaman')->where('status', 'disetujui')->first();
        $detailId = DB::table('detail_peminjaman')
            ->where('peminjaman_id', $peminjaman->id)
            ->value('id');

        // Tenggat dimundurkan 3 hari agar denda otomatis terhitung.
        DB::table('peminjaman')->where('id', $peminjaman->id)->update([
            'tanggal_kembali_rencana' => now()->subDays(3)->toDateString(),
        ]);
        DB::table('pengaturan')->update(['denda_per_hari' => 1000]);

        $this->actingAs($this->petugas)
            ->post("/peminjaman/{$peminjaman->id}/pengembalian", [
                'tanggal_pengembalian' => now()->toDateString(),
                'catatan' => 'Dikembalikan dengan catatan.',
                'detail' => [
                    $detailId => [
                        'jumlah' => 1,
                        'kondisi' => 'rusak_ringan',
                        // Nilai dari klien harus diabaikan: denda dihitung server.
                        'denda' => 999999,
                        'catatan' => 'Lensa tergores.',
                    ],
                ],
            ])
            ->assertRedirect(route('pengembalian.index'));

        $this->assertDatabaseHas('peminjaman', [
            'id' => $peminjaman->id,
            'status' => 'selesai',
        ]);

        $this->assertDatabaseHas('detail_pengembalian', [
            'detail_peminjaman_id' => $detailId,
            'jumlah_dikembalikan' => 1,
            'kondisi_setelah' => 'rusak_ringan',
            'denda' => 3000,
        ]);

        $pengembalian = DB::table('pengembalian')
            ->where('peminjaman_id', $peminjaman->id)
            ->first();

        $this->assertSame(3000, (int) $pengembalian->denda);
        $this->assertDatabaseHas('pengelolaan_stok', [
            'alat_id' => $this->alatId,
            'detail_pengembalian_id' => DB::table('detail_pengembalian')
                ->where('pengembalian_id', $pengembalian->id)
                ->value('id'),
        ]);
    }

    public function test_petugas_dapat_memproses_pengelolaan_stok(): void
    {
        $stok = DB::table('pengelolaan_stok')->where('status_penanganan', 'menunggu')->first();
        $stokAwal = (int) DB::table('alat')->where('id', $stok->alat_id)->value('stok_tersedia');

        $this->actingAs($this->petugas)
            ->post("/pengelolaan-stok/{$stok->id}/mulai-perbaikan")
            ->assertRedirect();

        $this->assertDatabaseHas('pengelolaan_stok', [
            'id' => $stok->id,
            'status_penanganan' => 'dalam_perbaikan',
        ]);

        $this->actingAs($this->petugas)
            ->post("/pengelolaan-stok/{$stok->id}/selesai-perbaikan")
            ->assertRedirect();

        $this->assertDatabaseHas('pengelolaan_stok', [
            'id' => $stok->id,
            'status_penanganan' => 'selesai',
        ]);

        $this->assertDatabaseHas('alat', [
            'id' => $stok->alat_id,
            'stok_tersedia' => $stokAwal + (int) $stok->jumlah,
        ]);
    }

    public function test_admin_dapat_mengelola_kategori(): void
    {
        $this->actingAs($this->admin)
            ->post('/kategori', [
                'kode_kategori' => 'KMP',
                'nama_kategori' => 'Komputer',
                'deskripsi' => 'Perangkat komputer.',
            ])
            ->assertRedirect(route('kategori.index'));

        $this->assertDatabaseHas('kategori', ['kode_kategori' => 'KMP']);

        $id = DB::table('kategori')->where('kode_kategori', 'KMP')->value('id');

        $this->actingAs($this->admin)
            ->put("/kategori/{$id}", [
                'kode_kategori' => 'KMP',
                'nama_kategori' => 'Komputer dan Laptop',
                'deskripsi' => 'Perangkat komputer.',
            ])
            ->assertRedirect(route('kategori.index'));

        $this->assertDatabaseHas('kategori', [
            'id' => $id,
            'nama_kategori' => 'Komputer dan Laptop',
        ]);

        $this->actingAs($this->admin)
            ->delete("/kategori/{$id}")
            ->assertRedirect(route('kategori.index'));

        $this->assertDatabaseMissing('kategori', ['id' => $id]);
    }

    public function test_admin_dapat_mengekspor_laporan_excel(): void
    {
        $folderSementara = sys_get_temp_dir().DIRECTORY_SEPARATOR.'inventaris-excel-'.uniqid();

        if (! is_dir($folderSementara)) {
            mkdir($folderSementara, 0777, true);
        }

        config(['excel.temporary_files.local_path' => $folderSementara]);

        $this->actingAs($this->admin)
            ->get('/laporan/export-excel')
            ->assertOk();
    }

    public function test_pengguna_dapat_memperbarui_profil(): void
    {
        $this->actingAs($this->peminjam)
            ->put('/profil', [
                'name' => 'Nama Baru',
                'email' => 'peminjam.baru@contoh.test',
                'no_induk' => 'NIS-999',
                'kelas' => 'XII RPL 1',
                'no_hp' => '08123456789',
                'alamat' => 'Jalan Contoh 1',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('profil.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $this->peminjam->id,
            'name' => 'Nama Baru',
            'email' => 'peminjam.baru@contoh.test',
        ]);
    }

    public function test_admin_dapat_menyimpan_pengaturan(): void
    {
        $this->actingAs($this->admin)
            ->put('/pengaturan', [
                'nama_sekolah' => 'SMK Baru',
                'nama_aplikasi' => 'Inventaris Baru',
                'warna_tema' => '#1746C5',
                'denda_per_hari' => 2500,
                'alamat' => 'Jalan Sekolah 1',
                'email' => 'sekolah@contoh.test',
                'telepon' => '021123456',
                'website' => 'https://sekolah.contoh.test',
                'deskripsi' => 'Sistem inventaris.',
            ])
            ->assertRedirect(route('pengaturan.index'));

        $this->assertDatabaseHas('pengaturan', [
            'nama_sekolah' => 'SMK Baru',
            'nama_aplikasi' => 'Inventaris Baru',
            'denda_per_hari' => 2500,
        ]);
    }

    public function test_logo_sekolah_yang_diunggah_dipakai_di_sidebar_dan_favicon(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put('/pengaturan', [
                'nama_sekolah' => 'SMK Contoh',
                'nama_aplikasi' => 'Inventaris Sekolah',
                'warna_tema' => '#1746C5',
                'denda_per_hari' => 1000,
                'logo' => UploadedFile::fake()->image('logo-baru.png', 128, 128),
            ])
            ->assertRedirect(route('pengaturan.index'));

        $logo = DB::table('pengaturan')->value('logo');

        $this->assertNotNull($logo);
        Storage::disk('public')->assertExists($logo);

        $urlLogo = asset('storage/'.$logo);

        $this->actingAs($this->admin)
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee($urlLogo, false)
            ->assertSee('Logo ini dipakai di sidebar, halaman masuk, dan favicon tab browser.');

        $this->get('/')
            ->assertOk()
            ->assertSee($urlLogo, false)
            ->assertSee('rel="icon"', false);
    }

    public function test_pengguna_dapat_masuk_dan_keluar(): void
    {
        $this->post('/login', [
            'email' => $this->peminjam->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->peminjam);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_dapat_mengelola_data_alat(): void
    {
        $kategoriId = DB::table('kategori')->value('id');

        $this->actingAs($this->admin)
            ->post('/inventaris', [
                'kode_alat' => 'ELK-100',
                'nama_alat' => 'Proyektor',
                'kategori_id' => $kategoriId,
                'kondisi' => 'baik',
                'stok_total' => 4,
                'lokasi' => 'Lab 1',
            ])
            ->assertRedirect(route('inventaris.index'));

        $alat = DB::table('alat')->where('kode_alat', 'ELK-100')->first();
        $this->assertNotNull($alat);
        $this->assertSame(4, (int) $alat->stok_tersedia);

        $this->actingAs($this->admin)
            ->put("/inventaris/{$alat->id}", [
                'kode_alat' => 'ELK-100',
                'nama_alat' => 'Proyektor HDMI',
                'kategori_id' => $kategoriId,
                'kondisi' => 'rusak_ringan',
                'stok_total' => 5,
                'lokasi' => 'Lab 2',
            ])
            ->assertRedirect(route('inventaris.index'));

        $this->assertDatabaseHas('alat', [
            'id' => $alat->id,
            'nama_alat' => 'Proyektor HDMI',
            'kondisi' => 'rusak_ringan',
            'stok_total' => 5,
        ]);

        $this->actingAs($this->admin)
            ->delete("/inventaris/{$alat->id}")
            ->assertRedirect(route('inventaris.index'));

        $this->assertDatabaseMissing('alat', ['id' => $alat->id]);
    }

    public function test_admin_dapat_mengelola_pengguna(): void
    {
        $this->actingAs($this->admin)
            ->post('/users', [
                'name' => 'Petugas Baru',
                'email' => 'petugas.baru@contoh.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'petugas',
                'jabatan' => 'Wakil Kepala Sarana',
            ])
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'petugas.baru@contoh.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('petugas', $user->role);

        $this->actingAs($this->admin)
            ->post("/users/{$user->id}/status")
            ->assertRedirect();

        $this->assertDatabaseHas('pengguna', [
            'id' => $user->id,
            'is_active' => false,
        ]);

        $this->actingAs($this->admin)
            ->delete("/users/{$user->id}")
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('pengguna', ['id' => $user->id]);
    }

    public function test_petugas_dapat_mengubah_kondisi_rusak_ringan_menjadi_rusak_berat(): void
    {
        $stok = DB::table('pengelolaan_stok')
            ->where('kondisi_awal', 'rusak_ringan')
            ->where('status_penanganan', 'menunggu')
            ->first();

        $this->actingAs($this->petugas)
            ->post("/pengelolaan-stok/{$stok->id}/ubah-rusak-berat")
            ->assertRedirect();

        $this->assertDatabaseHas('pengelolaan_stok', [
            'id' => $stok->id,
            'kondisi_awal' => 'rusak_berat',
            'keputusan' => 'ubah_rusak_berat',
        ]);
    }

    public function test_halaman_memakai_aset_hasil_build(): void
    {
        $response = $this->actingAs($this->admin)->get('/');

        $response->assertOk()
            ->assertSee('/build/assets/', false)
            ->assertDontSee(':5173', false);
    }

    public function test_pengunjung_dapat_mendaftar_sebagai_peminjam(): void
    {
        $this->post('/register', [
            'name' => 'Siswa Baru',
            'email' => 'siswa.baru@contoh.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'siswa.baru@contoh.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('peminjam', $user->role);
        $this->assertAuthenticatedAs($user);
    }
}

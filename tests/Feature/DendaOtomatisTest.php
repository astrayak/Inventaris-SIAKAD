<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DendaOtomatisTest extends TestCase
{
    private User $petugas;

    private int $kategoriId;

    private int $alatId;

    private static bool $databaseTesSiap = false;

    private static bool $databaseSudahDimigrasi = false;

    /**
     * Tes ini memakai database MySQL sungguhan karena kolom dan tipe datanya
     * mengikuti MySQL. Jalankan dengan DB_DATABASE=inventaris2_testing; di luar
     * itu seluruh tes dilewati agar database lain tidak tersentuh.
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
    }

    protected function tearDown(): void
    {
        if (self::$databaseTesSiap && DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_pengembalian_terlambat_menghitung_denda_dari_hari_tarif_dan_jumlah(): void
    {
        $this->freezeTime();
        $this->siapkanDataDasar(1000);

        $peminjamanId = $this->buatPeminjaman(now()->subDays(3)->toDateString());
        $detailId = $this->buatDetailPeminjaman($peminjamanId, $this->alatId, 2);

        $this->prosesPengembalian($peminjamanId, now()->toDateString(), [
            $detailId => ['jumlah' => 2, 'kondisi' => 'baik'],
        ])->assertRedirect(route('pengembalian.index'));

        $detailPengembalian = DB::table('detail_pengembalian')
            ->where('detail_peminjaman_id', $detailId)
            ->first();

        $pengembalian = DB::table('pengembalian')
            ->where('peminjaman_id', $peminjamanId)
            ->first();

        $this->assertNotNull($detailPengembalian);
        $this->assertSame(6000, (int) $detailPengembalian->denda);
        $this->assertSame(6000, (int) $pengembalian->denda);
    }

    public function test_pengembalian_tepat_waktu_tidak_menghasilkan_denda(): void
    {
        $this->freezeTime();
        $this->siapkanDataDasar(1000);

        $peminjamanId = $this->buatPeminjaman(now()->addDays(3)->toDateString());
        $detailId = $this->buatDetailPeminjaman($peminjamanId, $this->alatId, 1);

        $this->prosesPengembalian($peminjamanId, now()->toDateString(), [
            $detailId => ['jumlah' => 1, 'kondisi' => 'baik'],
        ])->assertRedirect(route('pengembalian.index'));

        $detailPengembalian = DB::table('detail_pengembalian')
            ->where('detail_peminjaman_id', $detailId)
            ->first();

        $pengembalian = DB::table('pengembalian')
            ->where('peminjaman_id', $peminjamanId)
            ->first();

        $this->assertNotNull($detailPengembalian);
        $this->assertSame(0, (int) $detailPengembalian->denda);
        $this->assertSame(0, (int) $pengembalian->denda);
    }

    public function test_nilai_denda_yang_dikirim_klien_diabaikan(): void
    {
        $this->freezeTime();
        $this->siapkanDataDasar(1000);

        $peminjamanId = $this->buatPeminjaman(now()->subDay()->toDateString());
        $detailId = $this->buatDetailPeminjaman($peminjamanId, $this->alatId, 1);

        $this->prosesPengembalian($peminjamanId, now()->toDateString(), [
            $detailId => ['jumlah' => 1, 'kondisi' => 'baik', 'denda' => 999999],
        ])->assertRedirect(route('pengembalian.index'));

        $detailPengembalian = DB::table('detail_pengembalian')
            ->where('detail_peminjaman_id', $detailId)
            ->first();

        $pengembalian = DB::table('pengembalian')
            ->where('peminjaman_id', $peminjamanId)
            ->first();

        $this->assertNotNull($detailPengembalian);
        $this->assertSame(1000, (int) $detailPengembalian->denda);
        $this->assertSame(1000, (int) $pengembalian->denda);
    }

    public function test_total_denda_header_sama_dengan_jumlah_denda_rincian(): void
    {
        $this->freezeTime();
        $this->siapkanDataDasar(2000);

        $alatKeduaId = $this->buatAlat('ELK-002', 'Proyektor Epson');

        $peminjamanId = $this->buatPeminjaman(now()->subDays(2)->toDateString());
        $detailPertamaId = $this->buatDetailPeminjaman($peminjamanId, $this->alatId, 2);
        $detailKeduaId = $this->buatDetailPeminjaman($peminjamanId, $alatKeduaId, 1);

        $this->prosesPengembalian($peminjamanId, now()->toDateString(), [
            $detailPertamaId => ['jumlah' => 2, 'kondisi' => 'baik'],
            $detailKeduaId => ['jumlah' => 1, 'kondisi' => 'rusak_ringan'],
        ])->assertRedirect(route('pengembalian.index'));

        $pengembalian = DB::table('pengembalian')
            ->where('peminjaman_id', $peminjamanId)
            ->first();

        $this->assertNotNull($pengembalian);

        $totalRincian = (int) DB::table('detail_pengembalian')
            ->where('pengembalian_id', $pengembalian->id)
            ->sum('denda');

        $this->assertSame(12000, $totalRincian);
        $this->assertSame($totalRincian, (int) $pengembalian->denda);
    }

    public function test_tarif_denda_bawaan_pengaturan_adalah_seribu_rupiah(): void
    {
        DB::table('pengaturan')->insert([
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1000, (int) DB::table('pengaturan')->value('denda_per_hari'));
    }

    public function test_admin_dapat_menyimpan_tarif_denda_harian(): void
    {
        $admin = $this->buatAdmin();

        $this->buatPengaturan(1000);

        $this->actingAs($admin)
            ->put('/pengaturan', [
                'nama_sekolah' => 'SMK Contoh',
                'nama_aplikasi' => 'Inventaris Sekolah',
                'warna_tema' => '#1746C5',
                'denda_per_hari' => 2500,
            ])
            ->assertRedirect(route('pengaturan.index'));

        $this->assertSame(2500, (int) DB::table('pengaturan')->value('denda_per_hari'));
    }

    public function test_tarif_denda_harian_wajib_diisi_saat_menyimpan_pengaturan(): void
    {
        $admin = $this->buatAdmin();

        $this->buatPengaturan(1000);

        $this->actingAs($admin)
            ->from(route('pengaturan.index'))
            ->put('/pengaturan', [
                'nama_sekolah' => 'SMK Contoh',
                'nama_aplikasi' => 'Inventaris Sekolah',
                'warna_tema' => '#1746C5',
            ])
            ->assertSessionHasErrors('denda_per_hari');

        $this->assertSame(1000, (int) DB::table('pengaturan')->value('denda_per_hari'));
    }

    private function siapkanDataDasar(int $tarif): void
    {
        $this->petugas = $this->buatPengguna('petugas@contoh.test', 'petugas', 'NIS-PETUGAS');

        $this->buatPengaturan($tarif);

        $this->kategoriId = DB::table('kategori')->insertGetId([
            'kode_kategori' => 'ELK',
            'nama_kategori' => 'Elektronik',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->alatId = $this->buatAlat('ELK-001', 'Kamera Canon');
    }

    private function buatPengguna(string $email, string $role, string $noInduk): User
    {
        return User::create([
            'name' => ucfirst($role).' Contoh',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'no_induk' => $noInduk,
            'is_active' => true,
        ]);
    }

    private function buatAdmin(): User
    {
        return $this->buatPengguna('admin@contoh.test', 'admin', 'NIS-ADMIN');
    }

    private function buatPengaturan(int $tarif): void
    {
        DB::table('pengaturan')->insert([
            'nama_sekolah' => 'SMK Contoh',
            'nama_aplikasi' => 'Inventaris Sekolah',
            'warna_tema' => '#1746C5',
            'denda_per_hari' => $tarif,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatAlat(string $kode, string $nama): int
    {
        return DB::table('alat')->insertGetId([
            'kode_alat' => $kode,
            'nama_alat' => $nama,
            'kategori_id' => $this->kategoriId,
            'kondisi' => 'baik',
            'stok_total' => 5,
            'stok_tersedia' => 5,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatPeminjaman(string $tanggalKembaliRencana): int
    {
        return DB::table('peminjaman')->insertGetId([
            'kode_peminjaman' => 'PJM-001',
            'pengguna_id' => $this->petugas->id,
            'tanggal_pinjam' => now()->subWeek()->toDateString(),
            'tanggal_kembali_rencana' => $tanggalKembaliRencana,
            'status' => 'disetujui',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatDetailPeminjaman(int $peminjamanId, int $alatId, int $jumlah): int
    {
        return DB::table('detail_peminjaman')->insertGetId([
            'peminjaman_id' => $peminjamanId,
            'alat_id' => $alatId,
            'jumlah' => $jumlah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<int, array<string, int|string>>  $detail
     */
    private function prosesPengembalian(int $peminjamanId, string $tanggalPengembalian, array $detail): TestResponse
    {
        return $this->actingAs($this->petugas)
            ->post("/peminjaman/{$peminjamanId}/pengembalian", [
                'tanggal_pengembalian' => $tanggalPengembalian,
                'detail' => $detail,
            ]);
    }
}

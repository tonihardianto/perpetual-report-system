<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\StockOpname;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use App\Models\User;
use App\Services\HapusTransaksiBulanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HapusTransaksiBulananTest extends TestCase
{
    use RefreshDatabase;

    private Obat $obat;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        foreach (['perform stock-opname', 'process mutasi', 'truncate transactions'] as $p) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
        }
        $this->actingAs($user);

        // Oktober: stok awal 100
        $this->obat = Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        $this->masuk('2026-10-01', 'B-OKT', 100);

        // November: beli 50, pakai 30, SO (120 -> 110), tutup bulan
        $this->masuk('2026-11-05', 'B-NOV', 50);
        $this->keluar('2026-11-10', 30);
        $this->post(route('transaksi.stock-opname.process'), [
            'periode_so' => '2026-11',
            'opname_data' => [['obat_id' => $this->obat->id, 'stok_tercatat_sistem' => 120, 'stok_fisik' => 110, 'catatan' => 'rusak']],
        ])->assertSessionHas('success');
        $this->post(route('transaksi.stock-opname.closeMonth'), ['periode' => '2026-11']);

        // Desember: beli 20, pakai 5
        $this->masuk('2026-12-03', 'B-DES', 20);
        $this->keluar('2026-12-04', 5);
        $this->assertSame(125, $this->stok());
    }

    private function masuk(string $tgl, string $batch, int $qty): void
    {
        $this->post(route('transaksi.masuk.store'), [
            'tanggal_masuk' => $tgl, 'referensi' => "PO-$batch",
            'items' => [['obat_id' => $this->obat->id, 'nomor_batch' => $batch, 'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'jumlah_unit' => $qty]],
        ])->assertSessionHas('success');
    }

    private function keluar(string $tgl, int $qty): void
    {
        Carbon::setTestNow("$tgl 10:00:00"); // transaksi keluar memakai tanggal hari ini
        $this->post(route('transaksi.keluar.store'), [
            'obat_id' => $this->obat->id, 'jumlah_unit' => $qty, 'referensi' => 'RSP', 'unit_penerima' => 'Poli',
        ])->assertSessionHas('success');
        Carbon::setTestNow();
    }

    private function stok(): int
    {
        return (int) BatchObat::where('obat_id', $this->obat->id)->sum('sisa_stok');
    }

    private function hapus(string $periode, ?string $konfirmasi = null)
    {
        return $this->post(route('admin.maintenance.hapus.bulan'), ['periode' => $periode, 'confirmation' => $konfirmasi ?? "HAPUS $periode"]);
    }

    public function test_daftar_bulan_terbaru_dulu_dan_jurnal_pembuka_ikut_bulan_so(): void
    {
        $daftar = app(HapusTransaksiBulanan::class)->daftarBulan();

        $this->assertSame(['2026-12', '2026-11', '2026-10'], $daftar->keys()->all());
        $this->assertSame('Desember 2026', $daftar['2026-12']['label']);
        $this->assertTrue($daftar['2026-11']['so']);
        $this->assertSame(2, $daftar['2026-12']['transaksi']); // jurnal pembuka 1 Des milik SO November
    }

    public function test_bulan_lama_tidak_bisa_dihapus_sebelum_bulan_terbaru(): void
    {
        $this->hapus('2026-11')->assertSessionHas('error', fn ($m) => str_contains($m, 'Desember 2026'));

        $this->assertSame(125, $this->stok());
        $this->assertSame(1, StockOpnameHeader::count());
    }

    public function test_hapus_mundur_mengembalikan_stok_tiap_akhir_bulan(): void
    {
        $this->hapus('2026-12')->assertSessionHas('success');
        $this->assertSame(110, $this->stok());                       // hasil SO November
        $this->assertFalse(BatchObat::where('nomor_batch', 'B-DES')->exists());
        $this->assertSame(1, StockOpnameHeader::count());           // SO November tetap ada

        $this->hapus('2026-11')->assertSessionHas('success');
        $this->assertSame(100, $this->stok());                       // akhir Oktober
        $this->assertFalse(BatchObat::where('nomor_batch', 'B-NOV')->exists());
        $this->assertSame(0, StockOpnameHeader::count());
        $this->assertSame(0, StockOpname::count());
        $this->assertSame(0, DB::table('stock_opname_snapshots')->count());
        $this->assertSame(1, TransaksiMutasi::count());              // hanya pembelian Oktober
        $this->assertSame(['2026-10'], app(HapusTransaksiBulanan::class)->daftarBulan()->keys()->all());
    }

    public function test_halaman_maintenance_menampilkan_pilihan_bulan(): void
    {
        auth()->user()->givePermissionTo(Permission::firstOrCreate(['name' => 'view database-maintenance', 'guard_name' => 'web']));

        $this->get(route('admin.maintenance.index'))->assertOk()
            ->assertSee('Hapus Data Transaksi per Bulan')
            ->assertSeeInOrder(['Desember 2026', '(terbaru)', 'November 2026', 'sudah SO', 'Oktober 2026'])
            ->assertSee('HAPUS 2026-12');
    }

    public function test_pesan_penolakan_tampil_setelah_sweetalert_dimuat(): void
    {
        auth()->user()->givePermissionTo(Permission::firstOrCreate(['name' => 'view database-maintenance', 'guard_name' => 'web']));

        $this->from(route('admin.maintenance.index'))->followingRedirects()->post(route('admin.maintenance.hapus.bulan'), [
            'periode' => '2026-11', 'confirmation' => 'HAPUS 2026-11',
        ])->assertOk()->assertSeeInOrder(['sweetalert2@11"></script>', 'Swal.fire', 'Hapus dulu data Desember 2026'], false);
    }

    public function test_konfirmasi_salah_tidak_menghapus(): void
    {
        $this->hapus('2026-12', 'HAPUS 2026-11')->assertSessionHas('error');

        $this->assertSame(125, $this->stok());
    }

    public function test_hapus_semua_transaksi_lama_kini_berhasil_dan_reset_stok(): void
    {
        $this->post(route('admin.maintenance.truncate.all'), ['confirmation' => 'HAPUS SEMUA DATA'])->assertSessionHas('success');

        $this->assertSame(0, TransaksiMutasi::count());
        $this->assertSame(0, StockOpnameHeader::count());
        $this->assertSame(0, DB::table('stock_opname_snapshots')->count());
        $this->assertSame(170, $this->stok()); // sisa_stok = stok_awal semua batch
    }
}

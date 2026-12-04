<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

// Setelah bulan X di-SO, tidak boleh ada transaksi bertanggal di bulan X.
class PeriodeTerkunciSetelahSoTest extends TestCase
{
    use RefreshDatabase;

    private Obat $obat;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        foreach (['perform stock-opname', 'process mutasi'] as $p) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
        }
        $this->actingAs($user);

        $this->obat = Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        $batch = BatchObat::create([
            'obat_id' => $this->obat->id, 'nomor_batch' => 'B1', 'tanggal_masuk' => '2026-10-01',
            'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'stok_awal' => 10, 'sisa_stok' => 10,
        ]);
        TransaksiMutasi::create([
            'batch_id' => $batch->id, 'tanggal_transaksi' => '2026-10-01', 'tipe_transaksi' => 'MASUK',
            'jumlah_unit' => 10, 'harga_pokok_unit' => 100, 'total_hpp' => 1000,
        ]);

        // SO November: stok 10 -> 8 (jurnal SO sendiri tetap boleh di bulan itu)
        $this->post(route('transaksi.stock-opname.process'), [
            'periode_so' => '2026-11',
            'opname_data' => [['obat_id' => $this->obat->id, 'stok_tercatat_sistem' => 10, 'stok_fisik' => 8, 'catatan' => 'x']],
        ])->assertSessionHas('success');
    }

    private function masuk(string $tanggal)
    {
        return $this->post(route('transaksi.masuk.store'), [
            'tanggal_masuk' => $tanggal, 'referensi' => 'PO-1',
            'items' => [['obat_id' => $this->obat->id, 'nomor_batch' => 'B2', 'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'jumlah_unit' => 5]],
        ]);
    }

    public function test_transaksi_masuk_di_bulan_yang_sudah_di_so_ditolak(): void
    {
        $this->masuk('2026-11-15')->assertSessionHas('error', fn ($m) => str_contains($m, 'sudah di-SO'));

        $this->assertSame(0, BatchObat::where('nomor_batch', 'B2')->count()); // batch ikut batal
        $this->assertSame(8, (int) $this->obat->batches()->sum('sisa_stok'));
    }

    public function test_transaksi_masuk_di_bulan_lain_tetap_bisa(): void
    {
        $this->masuk('2026-12-02')->assertSessionHas('success');

        $this->assertSame(13, (int) $this->obat->batches()->sum('sisa_stok'));
    }

    public function test_transaksi_keluar_di_bulan_yang_sudah_di_so_ditolak(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00'); // transaksi keluar memakai tanggal hari ini

        $this->post(route('transaksi.keluar.store'), [
            'obat_id' => $this->obat->id, 'jumlah_unit' => 2, 'referensi' => 'RSP-1', 'unit_penerima' => 'Poli',
        ])->assertSessionHas('error', fn ($m) => str_contains($m, 'sudah di-SO'));

        $this->assertSame(8, (int) $this->obat->batches()->sum('sisa_stok'));
        Carbon::setTestNow();
    }
}

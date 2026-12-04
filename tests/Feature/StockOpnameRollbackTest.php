<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\StockOpname;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StockOpnameRollbackTest extends TestCase
{
    use RefreshDatabase;

    private BatchObat $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        $user->givePermissionTo(Permission::create(['name' => 'perform stock-opname', 'guard_name' => 'web']));
        $this->actingAs($user);

        $obat = Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT']);
        $this->batch = BatchObat::create([
            'obat_id' => $obat->id, 'nomor_batch' => 'B1', 'tanggal_masuk' => '2026-09-01',
            'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'stok_awal' => 10, 'sisa_stok' => 10,
        ]);
    }

    private function doSo(int $fisik = 6): StockOpnameHeader
    {
        $this->post(route('transaksi.stock-opname.process'), [
            'periode_so' => '2026-10',
            'opname_data' => [[
                'obat_id' => $this->batch->obat_id, 'stok_tercatat_sistem' => 10, 'stok_fisik' => $fisik, 'catatan' => 'x',
            ]],
        ])->assertSessionHas('success');

        return StockOpnameHeader::firstOrFail();
    }

    public function test_rollback_restores_stock_and_removes_journals(): void
    {
        $header = $this->doSo();
        $this->assertSame(6, $this->batch->fresh()->sisa_stok);
        $this->assertGreaterThan(0, TransaksiMutasi::where('stock_opname_header_id', $header->id)->count());

        $this->post(route('transaksi.stock-opname.rollback', $header))->assertSessionHas('success');

        $this->assertSame(10, $this->batch->fresh()->sisa_stok);
        $this->assertSame(0, TransaksiMutasi::count());
        $this->assertSame(0, StockOpname::count());
        $this->assertSame(0, StockOpnameHeader::count());
    }

    public function test_rollback_blocked_when_transaction_after_period(): void
    {
        $header = $this->doSo();
        TransaksiMutasi::create([
            'batch_id' => $this->batch->id, 'tanggal_transaksi' => '2026-11-05', 'tipe_transaksi' => 'KELUAR',
            'jumlah_unit' => -1, 'harga_pokok_unit' => 100, 'total_hpp' => -100,
        ]);

        $this->post(route('transaksi.stock-opname.rollback', $header))->assertSessionHas('error');

        $this->assertSame(6, $this->batch->fresh()->sisa_stok);
        $this->assertSame(1, StockOpnameHeader::count());
    }

    public function test_rollback_blocked_when_backdated_transaction_added_after_so(): void
    {
        $header = $this->doSo();
        Carbon::setTestNow(now()->addMinute());
        // Aplikasi kini menolak transaksi di bulan yang sudah di-SO; simulasikan data lama yang sudah terlanjur ada.
        \Illuminate\Support\Facades\DB::table('transaksi_mutasi')->insert([
            'batch_id' => $this->batch->id, 'tanggal_transaksi' => '2026-10-20', 'tipe_transaksi' => 'KELUAR',
            'jumlah_unit' => -1, 'harga_pokok_unit' => 100, 'total_hpp' => -100, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post(route('transaksi.stock-opname.rollback', $header))->assertSessionHas('error');
        $this->assertSame(1, StockOpnameHeader::count());
        Carbon::setTestNow();
    }

    public function test_legacy_so_without_journal_link_cannot_be_rolled_back(): void
    {
        $header = StockOpnameHeader::create(['bulan' => 1, 'tahun' => 2026, 'status' => 'Selesai', 'tanggal_so_dilakukan' => now()]);

        $this->post(route('transaksi.stock-opname.rollback', $header))->assertSessionHas('error');
        $this->assertSame(1, StockOpnameHeader::count());
    }
}

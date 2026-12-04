<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

// Detail riwayat SO harus menampilkan stok sebelum SO, stok fisik, dan selisih yang sebenarnya.
class StockOpnameAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        $user->givePermissionTo(Permission::create(['name' => 'perform stock-opname', 'guard_name' => 'web']));
        $this->actingAs($user);
    }

    private function obat(string $kode, array $batches): Obat
    {
        $obat = Obat::create(['kode_obat' => $kode, 'nama_obat' => $kode, 'satuan_terkecil' => 'PCS', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        foreach ($batches as $i => [$stokAwal, $sisa]) {
            BatchObat::create([
                'obat_id' => $obat->id, 'nomor_batch' => "{$kode}-{$i}", 'tanggal_masuk' => '2026-0' . ($i + 1) . '-01',
                'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 1000, 'stok_awal' => $stokAwal, 'sisa_stok' => $sisa,
            ]);
        }

        return $obat;
    }

    private function so(Obat $obat, int $sistem, int $fisik): void
    {
        $this->post(route('transaksi.stock-opname.process'), [
            'periode_so' => '2026-11',
            'opname_data' => [['obat_id' => $obat->id, 'stok_tercatat_sistem' => $sistem, 'stok_fisik' => $fisik, 'catatan' => 'Rusak']],
        ])->assertSessionHas('success');
    }

    private function audit(Obat $obat)
    {
        return StockOpname::whereIn('batch_id', $obat->batches()->pluck('id'))->get();
    }

    public function test_audit_mencatat_stok_sebelum_fisik_dan_selisih_sebenarnya(): void
    {
        // Kasus nyata Fentanil: sistem 269 (dua batch), fisik 245
        $obat = $this->obat('FEN', [[200, 169], [100, 100]]);

        $this->so($obat, 269, 245);

        $audit = $this->audit($obat);
        $this->assertSame(269, (int) $audit->sum('stok_tercatat_sistem'));
        $this->assertSame(245, (int) $audit->sum('stok_fisik'));
        $this->assertSame(-24, (int) $audit->sum('selisih'));
        $this->assertEquals(-24000, $audit->sum('nilai_selisih'));
        $this->assertSame(245, (int) $obat->batches()->sum('sisa_stok'));
        $this->assertSame('Rusak', $audit->first()->catatan);
    }

    public function test_stok_fisik_nol_tetap_tercatat(): void
    {
        $obat = $this->obat('NOL', [[50, 30]]);

        $this->so($obat, 30, 0);

        $audit = $this->audit($obat);
        $this->assertCount(1, $audit);
        $this->assertSame([30, 0, -30], [$audit[0]->stok_tercatat_sistem, $audit[0]->stok_fisik, $audit[0]->selisih]);
    }

    public function test_tutup_bulan_mencatat_obat_cocok_dengan_selisih_nol(): void
    {
        $berubah = $this->obat('UBAH', [[50, 40]]);
        $cocok = $this->obat('COCOK', [[50, 20], [30, 30]]);
        $this->so($berubah, 40, 35);

        $this->post(route('transaksi.stock-opname.closeMonth'), ['periode' => '2026-11'])->assertSessionHas('success');

        $audit = $this->audit($cocok);
        $this->assertSame(50, (int) $audit->sum('stok_tercatat_sistem'));
        $this->assertSame(50, (int) $audit->sum('stok_fisik'));
        $this->assertSame(0, (int) $audit->sum('selisih'));
        $this->assertSame(50, (int) $cocok->batches()->sum('sisa_stok'));
        // Obat yang sudah di-SO tidak dicatat ulang oleh Tutup Bulan
        $this->assertSame(-5, (int) $this->audit($berubah)->sum('selisih'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TutupBulanPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        foreach (['perform stock-opname', 'process mutasi'] as $p) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
        }
        $this->actingAs($user);

        foreach ([['OB1', 'Paracetamol', 40], ['OB2', 'Amoxicillin', 60]] as [$kode, $nama, $qty]) {
            $o = Obat::create(['kode_obat' => $kode, 'nama_obat' => $nama, 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
            $this->post(route('transaksi.masuk.store'), [
                'tanggal_masuk' => '2026-10-05', 'referensi' => "PO-$kode",
                'items' => [['obat_id' => $o->id, 'nomor_batch' => "B-$kode", 'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'jumlah_unit' => $qty]],
            ])->assertSessionHas('success');
        }
    }

    public function test_pratinjau_menampilkan_obat_dan_total_tanpa_mengubah_data(): void
    {
        $mutasi = TransaksiMutasi::count();

        $this->get(route('transaksi.stock-opname.closeMonthPreview', ['periode' => '2026-10']))
            ->assertOk()
            ->assertSee('Pratinjau Tutup Bulan')
            ->assertSee('2 obat')
            ->assertSeeInOrder(['Sudah di-SO', '0 obat', 'Akan difinalkan', '2 obat', 'Total', '2 obat'])
            ->assertSee('total 100 unit')
            ->assertSeeInOrder(['Amoxicillin', 'Paracetamol']) // urut nama
            ->assertSee(route('transaksi.stock-opname.closeMonth'));

        $this->assertSame(0, StockOpnameHeader::count());
        $this->assertSame($mutasi, TransaksiMutasi::count());
    }

    public function test_pratinjau_hanya_obat_yang_belum_di_so(): void
    {
        $this->post(route('transaksi.stock-opname.process'), [
            'periode_so' => '2026-10',
            'opname_data' => [['obat_id' => Obat::where('kode_obat', 'OB1')->value('id'), 'stok_tercatat_sistem' => 40, 'stok_fisik' => 30, 'catatan' => '']],
        ])->assertSessionHas('success');

        $this->get(route('transaksi.stock-opname.closeMonthPreview', ['periode' => '2026-10']))
            ->assertOk()->assertSeeInOrder(['Sudah di-SO', '1 obat', 'Akan difinalkan', '1 obat', 'Total', '2 obat'])->assertSee('Amoxicillin')->assertDontSee('Paracetamol');
    }

    public function test_pratinjau_kosong_kembali_ke_halaman_pilih_periode(): void
    {
        $this->post(route('transaksi.stock-opname.closeMonth'), ['periode' => '2026-10'])->assertSessionHas('success');

        $this->get(route('transaksi.stock-opname.closeMonthPreview', ['periode' => '2026-10']))
            ->assertRedirect(route('transaksi.stock-opname.create'))->assertSessionHas('info');
    }
}

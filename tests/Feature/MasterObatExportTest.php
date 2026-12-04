<?php

namespace Tests\Feature;

use App\Exports\MasterObatExport;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MasterObatExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_download_master_obat_mengikuti_filter_pencarian(): void
    {
        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        $user->givePermissionTo(Permission::create(['name' => 'manage obat', 'guard_name' => 'web']));

        Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        Obat::create(['kode_obat' => 'BM1', 'nama_obat' => 'Kasa Steril', 'satuan_terkecil' => 'PCS', 'tipe' => 'BMHP', 'is_aktif' => 0]);

        Excel::fake();

        $this->actingAs($user)->get(route('master-obat.export', ['search' => 'kasa']))->assertOk();

        Excel::assertDownloaded('master-obat-' . now()->format('Ymd-His') . '.xlsx', function (MasterObatExport $export) {
            $rows = $export->query()->get()->map(fn ($o) => $export->map($o))->all();

            return $rows === [['BM1', 'Kasa Steril', 'PCS', 'BMHP', 0]];
        });
    }

    public function test_tanpa_permission_tidak_bisa_download(): void
    {
        $user = User::factory()->create(['username' => 'viewer', 'avatar' => '']);

        $this->actingAs($user)->get(route('master-obat.export'))->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DaftarPeriodeSoTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_periode_tidak_dobel_di_tanggal_31(): void
    {
        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'perform stock-opname', 'guard_name' => 'web']));
        $this->actingAs($user);
        Carbon::setTestNow('2026-12-31 10:00:00');

        foreach (['transaksi.stock-opname.create', 'transaksi.stock-opname.import'] as $route) {
            preg_match_all('/<option value="[^"]+"[^>]*>\s*(\w+ \d{4})/', $this->get(route($route))->assertOk()->getContent(), $m);
            $daftar = array_values(array_unique($m[1]));
            $this->assertContains('November 2026', $daftar, $route);
            // create.blade punya dua dropdown, jadi tiap periode boleh muncul maksimal sebanyak jumlah dropdown
            $this->assertSame(1, count(array_unique(array_count_values($m[1]))), "$route: ada periode dobel");
        }
        Carbon::setTestNow();
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['username' => 'boss', 'avatar' => '', 'password' => Hash::make('rahasia123')]);
        $this->admin->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
        foreach (['process mutasi', 'manage users', 'perform stock-opname'] as $p) {
            $this->admin->givePermissionTo(Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']));
        }
    }

    public function test_login_gagal_dan_berhasil_tercatat_tanpa_password(): void
    {
        $this->post('/login', ['username' => 'boss', 'password' => 'salah-sekali']);
        $this->post('/login', ['username' => 'boss', 'password' => 'rahasia123']);

        $gagal = AuditLog::where('aksi', 'auth.gagal')->first();
        $this->assertStringContainsString('boss', $gagal->deskripsi);
        $this->assertStringNotContainsString('salah-sekali', AuditLog::all()->toJson());
        $this->assertSame($this->admin->id, AuditLog::where('aksi', 'auth.login')->value('user_id'));
    }

    public function test_ubah_obat_menyimpan_sebelum_sesudah(): void
    {
        $this->actingAs($this->admin);
        $obat = Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        $obat->update(['nama_obat' => 'Paracetamol 500']);

        $log = AuditLog::where('aksi', 'obat.ubah')->firstOrFail();
        $this->assertEquals(['nama_obat' => ['lama' => 'Paracetamol', 'baru' => 'Paracetamol 500']], $log->perubahan);
        $this->assertSame('boss', $log->user_name);
    }

    public function test_ganti_password_user_tidak_menyimpan_hash(): void
    {
        $this->actingAs($this->admin);
        Role::firstOrCreate(['name' => 'apoteker', 'guard_name' => 'web']);
        $user = User::factory()->create(['username' => 'ani', 'avatar' => '']);
        $user->assignRole('apoteker');

        $this->put(route('admin.users.update', $user), [
            'name' => $user->name, 'username' => 'ani', 'role' => 'apoteker',
            'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHas('success');

        $log = AuditLog::where('aksi', 'user.ubah')->latest('id')->firstOrFail();
        $this->assertSame('(diubah)', $log->perubahan['password']['baru']);
        $this->assertStringNotContainsString('$2y$', AuditLog::all()->toJson());
    }

    public function test_transaksi_masuk_tercatat(): void
    {
        $this->actingAs($this->admin);
        $obat = Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);

        $this->post(route('transaksi.masuk.store'), [
            'tanggal_masuk' => '2026-12-01', 'referensi' => 'PO-1',
            'items' => [['obat_id' => $obat->id, 'nomor_batch' => 'B1', 'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'jumlah_unit' => 40]],
        ])->assertSessionHas('success');

        $this->assertStringContainsString('PO-1', AuditLog::where('aksi', 'transaksi.masuk')->value('deskripsi'));
    }

    public function test_halaman_hanya_untuk_super_admin_dan_bisa_difilter(): void
    {
        AuditLog::create(['user_name' => 'boss', 'aksi' => 'obat.tambah', 'deskripsi' => 'Tambah obat: OB1']);
        AuditLog::create(['user_name' => 'boss', 'aksi' => 'auth.login', 'deskripsi' => 'Login berhasil']);

        $biasa = User::factory()->create(['username' => 'staf', 'avatar' => '']);
        $biasa->givePermissionTo('manage users');
        $this->actingAs($biasa)->get(route('admin.audit-log.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertDontSee('Audit Log');

        $this->actingAs($this->admin)->get(route('admin.audit-log.index', ['kategori' => 'obat']))
            ->assertOk()->assertSee('Tambah obat: OB1')->assertDontSee('Login berhasil');
        $this->get(route('admin.users.index'))->assertSee('Audit Log');
    }

    public function test_so_membedakan_input_manual_dan_import_excel(): void
    {
        $this->actingAs($this->admin);
        $obat = Obat::create(['kode_obat' => 'OB1', 'nama_obat' => 'Paracetamol', 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        $this->post(route('transaksi.masuk.store'), [
            'tanggal_masuk' => '2026-10-01', 'referensi' => 'PO-1',
            'items' => [['obat_id' => $obat->id, 'nomor_batch' => 'B1', 'tanggal_ed' => '2028-01-01', 'harga_beli_per_satuan' => 100, 'jumlah_unit' => 40]],
        ]);

        $this->post(route('transaksi.stock-opname.process'), [
            'periode_so' => '2026-10', 'opname_data' => [['obat_id' => $obat->id, 'stok_tercatat_sistem' => 40, 'stok_fisik' => 35, 'catatan' => '']],
        ])->assertSessionHas('success');
        $data = [['obat_id' => $obat->id, 'stok_tercatat_sistem' => 35, 'stok_fisik' => 30, 'catatan' => '']];
        $this->post(route('transaksi.stock-opname.processImport'), [
            'periode' => '2026-11', 'encoded_data' => base64_encode(json_encode($data)), 'nama_file' => 'SO_Nov.xlsx',
        ])->assertSessionHas('success');

        $log = AuditLog::where('aksi', 'so.input')->orderBy('id')->pluck('deskripsi');
        $this->assertStringContainsString('(input manual)', $log[0]);
        $this->assertStringContainsString('(import Excel: SO_Nov.xlsx)', $log[1]);
        $this->assertEquals(['lama' => 35, 'baru' => 30], AuditLog::where('aksi', 'so.input')->latest('id')->first()->perubahan['OB1 - Paracetamol']);
    }
}

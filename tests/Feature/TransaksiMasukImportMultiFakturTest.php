<?php

namespace Tests\Feature;

use App\Exports\TransaksiMasukTemplateExport;
use App\Models\AuditLog;
use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TransaksiMasukImportMultiFakturTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create(['username' => 'tester', 'avatar' => '']);
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'process mutasi', 'guard_name' => 'web']));
        $this->actingAs($user);
        foreach (['OB1', 'OB2'] as $kode) {
            Obat::create(['kode_obat' => $kode, 'nama_obat' => "Obat $kode", 'satuan_terkecil' => 'Tablet', 'tipe' => 'OBAT', 'is_aktif' => 1]);
        }
    }

    /** Bentuk file sesuai template: baris 1-3 judul, baris 4 header. */
    private function xlsx(array $header, array $baris): UploadedFile
    {
        $x = new Spreadsheet();
        $x->getActiveSheet()->fromArray(array_merge([['JUDUL'], [''], [''], $header], $baris), null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'tm') . '.xlsx';
        (new Xlsx($x))->save($path);

        return new UploadedFile($path, 'masuk.xlsx', null, null, true);
    }

    private const HEADER = ['No', 'Kode Obat *', 'Nama Obat', 'Satuan', 'Nomor Batch *', 'Tanggal ED * (YYYY-MM-DD)', 'Jumlah *', 'Harga per Unit *', 'Tanggal Masuk (YYYY-MM-DD)', 'No. Faktur'];

    private function preview(UploadedFile $file, array $bawaan = [])
    {
        return $this->post(route('transaksi.masuk.previewImport'), ['file' => $file] + $bawaan);
    }

    private function proses($preview)
    {
        preg_match('/name="encoded_data" value="([^"]+)"/', $preview->getContent(), $m);

        return $this->post(route('transaksi.masuk.processImport'), ['encoded_data' => html_entity_decode($m[1])]);
    }

    public function test_satu_file_memuat_beberapa_faktur_dan_tanggal(): void
    {
        $file = $this->xlsx(self::HEADER, [
            [1, 'OB1', '', '', 'B1', '2028-01-01', 10, 100, '2026-12-01', 'FAK-A'],
            [2, 'OB2', '', '', 'B2', '2028-01-01', 20, 200, '2026-12-01', 'FAK-A'],
            [3, 'OB1', '', '', 'B3', '2028-01-01', 30, 100, '2026-12-05', 'FAK-B'],
        ]);

        $preview = $this->preview($file)->assertOk()->assertSee('FAK-A')->assertSee('FAK-B')->assertSee('2 faktur');
        $this->proses($preview)->assertSessionHas('success');

        $this->assertSame(3, TransaksiMutasi::count());
        $this->assertSame(['FAK-A', 'FAK-A', 'FAK-B'], TransaksiMutasi::orderBy('id')->pluck('referensi')->all());
        $this->assertSame('2026-12-05', TransaksiMutasi::latest('id')->first()->tanggal_transaksi->toDateString());
        $this->assertSame('2026-12-05', BatchObat::where('nomor_batch', 'B3')->first()->tanggal_masuk->toDateString());
        $this->assertStringContainsString('FAK-A, FAK-B', AuditLog::where('aksi', 'transaksi.masuk_import')->value('deskripsi'));
    }

    public function test_kolom_kosong_memakai_isian_form_dan_file_lama_tetap_bisa(): void
    {
        // Template lama (8 kolom, tanpa Tanggal Masuk / No. Faktur): sepenuhnya dari isian form
        $lama = $this->xlsx(array_slice(self::HEADER, 0, 8), [[1, 'OB1', '', '', 'B1', '2028-01-01', 10, 100]]);
        $this->proses($this->preview($lama, ['tanggal_masuk' => '2026-12-02', 'referensi' => 'FAK-FORM']))->assertSessionHas('success');
        $this->assertSame('FAK-FORM', TransaksiMutasi::first()->referensi);

        // Template baru dengan sel kosong: ikut isian form; sel terisi menang
        $baru = $this->xlsx(self::HEADER, [
            [1, 'OB2', '', '', 'B2', '2028-01-01', 5, 100, '', ''],
            [2, 'OB2', '', '', 'B3', '2028-01-01', 5, 100, '2026-12-09', 'FAK-X'],
        ]);
        $this->proses($this->preview($baru, ['tanggal_masuk' => '2026-12-03', 'referensi' => 'FAK-FORM2']))->assertSessionHas('success');
        $this->assertEquals(['FAK-FORM2' => '2026-12-03', 'FAK-X' => '2026-12-09'],
            TransaksiMutasi::whereIn('referensi', ['FAK-FORM2', 'FAK-X'])->get()->mapWithKeys(fn ($t) => [$t->referensi => $t->tanggal_transaksi->toDateString()])->all());
    }

    public function test_tanggal_atau_faktur_kosong_di_kedua_tempat_jadi_error(): void
    {
        $file = $this->xlsx(self::HEADER, [[1, 'OB1', '', '', 'B1', '2028-01-01', 10, 100, '', '']]);

        $this->preview($file)->assertRedirect()->assertSessionHas('import_errors', fn ($e) => str_contains(json_encode($e), 'Tanggal masuk kosong') && str_contains(json_encode($e), 'No. Faktur kosong'));
        $this->assertSame(0, BatchObat::count());
    }

    public function test_baris_di_bulan_yang_sudah_so_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        StockOpnameHeader::create(['bulan' => 11, 'tahun' => 2026]);
        $file = $this->xlsx(self::HEADER, [
            [1, 'OB1', '', '', 'B1', '2028-01-01', 10, 100, '2026-12-01', 'FAK-A'],
            [2, 'OB2', '', '', 'B2', '2028-01-01', 10, 100, '2026-11-20', 'FAK-B'],
        ]);

        $this->preview($file)->assertRedirect()->assertSessionHas('import_errors', fn ($e) => $e[0]['row'] === 6 && str_contains(json_encode($e), 'sudah di-SO'));
        $this->assertSame(0, TransaksiMutasi::count());
    }

    public function test_tanggal_masuk_berupa_tanggal_excel_dikenali(): void
    {
        $serial = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(gmmktime(0, 0, 0, 12, 7, 2026));
        $file = $this->xlsx(self::HEADER, [[1, 'OB1', '', '', 'B1', '2028-01-01', 10, 100, $serial, 'FAK-S']]);

        $this->proses($this->preview($file))->assertSessionHas('success');
        $this->assertSame('2026-12-07', TransaksiMutasi::first()->tanggal_transaksi->toDateString());
    }

    public function test_jumlah_hampir_bulat_dibulatkan_dan_harga_tampil_dua_desimal(): void
    {
        $file = $this->xlsx(self::HEADER, [[1, 'OB1', 'obat ob1', '', 'B1', '2028-01-01', 107.999999921, 103013.2392, '2026-12-01', 'FAK-A']]);

        $preview = $this->preview($file)->assertOk()->assertSee('103.013,24')->assertDontSee('berbeda dengan master');
        $this->proses($preview)->assertSessionHas('success');
        $this->assertSame(108, (int) TransaksiMutasi::first()->jumlah_unit);
    }

    public function test_jumlah_pecahan_ditolak(): void
    {
        $file = $this->xlsx(self::HEADER, [[1, 'OB1', '', '', 'B1', '2028-01-01', 4.99, 100, '2026-12-01', 'FAK-A']]);

        $this->preview($file)->assertRedirect()->assertSessionHas('import_errors', fn ($e) => $e[0]['row'] === 5 && str_contains(json_encode($e), 'bilangan bulat (di file: 4,99)'));
        $this->assertSame(0, BatchObat::count());
    }

    public function test_nama_berbeda_dari_master_diperingatkan(): void
    {
        $file = $this->xlsx(self::HEADER, [[1, 'OB1', 'Kertas EKG', '', 'B1', '2028-01-01', 1, 100, '2026-12-01', 'FAK-A']]);

        $this->preview($file)->assertOk()->assertSee('berbeda dengan master')->assertSee('Kertas EKG');
    }

    public function test_template_punya_kolom_tanggal_masuk_dan_no_faktur(): void
    {
        $header = (new TransaksiMasukTemplateExport())->headings()[3];

        $this->assertSame(['Tanggal Masuk (YYYY-MM-DD)', 'No. Faktur'], array_slice($header, -2));
    }
}

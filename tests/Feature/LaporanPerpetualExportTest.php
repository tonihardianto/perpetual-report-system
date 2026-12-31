<?php

namespace Tests\Feature;

use App\Exports\LaporanPerpetualExport;
use Maatwebsite\Excel\Excel as Format;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanPerpetualExportTest extends TestCase
{
    public function test_angka_ribuan_diexport_sebagai_angka_bukan_teks(): void
    {
        $bulan = ['masuk_qty' => 1500, 'masuk_value' => 69930000.5, 'keluar_qty' => 0, 'keluar_value' => 0, 'penyesuaian_qty' => -1200, 'penyesuaian_value' => -5594400.0, 'saldo_akhir_qty' => 300];
        $data = [[
            'obat_nama' => 'Obat', 'obat_tipe' => 'OBAT', 'batch_no' => '1', 'ed' => '2028-01-01', 'tanggal_masuk' => '2026-01-01',
            'hpp_unit' => '46620.00', 'saldo_awal_qty' => 2000, 'saldo_awal_value' => 93240000, 'months' => [1 => $bulan],
        ]];

        $path = tempnam(sys_get_temp_dir(), 'lp');
        file_put_contents($path, Excel::raw(new LaporanPerpetualExport($data, 2026), Format::XLSX));
        $s = IOFactory::load($path)->getActiveSheet();

        foreach (['F4' => 46620, 'G4' => 2000, 'H4' => 93240000, 'I4' => 1500, 'J4' => 69930000.5, 'M4' => -1200, 'N4' => -5594400] as $sel => $nilai) {
            $this->assertSame('n', $s->getCell($sel)->getDataType(), $sel);
            $this->assertEquals($nilai, $s->getCell($sel)->getValue(), $sel);
        }
        $this->assertSame('#,##0.00', $s->getStyle('J4')->getNumberFormat()->getFormatCode());
        $this->assertSame('#,##0', $s->getStyle('I4')->getNumberFormat()->getFormatCode());
        $this->assertSame('n', $s->getCell('CB4')->getDataType()); // bulan tanpa mutasi
        unlink($path);
    }
}

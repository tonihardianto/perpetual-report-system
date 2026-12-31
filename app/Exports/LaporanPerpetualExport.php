<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanPerpetualExport implements FromView, ShouldAutoSize, WithStyles
{
    protected $reportData;
    protected $tahun;

    public function __construct($reportData, $tahun)
    {
        $this->reportData = $reportData;
        $this->tahun = $tahun;
    }

    /**
     * @return View
     */
    public function view(): View
    {
        return view('laporan.perpetual.export', [
            'reportData' => $this->reportData,
            'tahun' => $this->tahun,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        // Sel berisi angka asli; Excel menampilkan pemisah ribuan/desimal sesuai pengaturan komputer user
        $akhir = max(4, $sheet->getHighestRow());
        $format = fn (string $kolom, string $kode) => $sheet->getStyle("{$kolom}4:{$kolom}{$akhir}")->getNumberFormat()->setFormatCode($kode);
        $format('F', '#,##0.00'); // HPP satuan
        for ($k = 7; $k <= 80; $k += 2) { // G..CB: pasangan Qty, Value
            $format(Coordinate::stringFromColumnIndex($k), '#,##0');
            $format(Coordinate::stringFromColumnIndex($k + 1), '#,##0.00');
        }

        // Membuat header menjadi bold
        $sheet->getStyle('A1:CL3')->getFont()->setBold(true);
        // Tengahkan header
        $sheet->getStyle('A1:CL3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    }
}
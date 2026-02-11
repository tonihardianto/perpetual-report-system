<?php

namespace App\Exports;

use App\Models\Obat;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Carbon\Carbon;

class StockOpnameTemplateExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    protected $periode;

    public function __construct($periode)
    {
        $this->periode = $periode; // Format: 'YYYY-MM'
    }

    /**
     * Isi template dengan daftar obat yang belum di-SO
     */
    public function collection()
    {
        $periode = Carbon::createFromFormat('Y-m', $this->periode);
        $bulan = $periode->month;
        $tahun = $periode->year;

        // Ambil ID obat yang sudah di-SO pada periode ini
        $processedObatIds = \App\Models\StockOpname::whereYear('tanggal_opname', $tahun)
            ->whereMonth('tanggal_opname', $bulan)
            ->join('batch_obat', 'stock_opname.batch_id', '=', 'batch_obat.id')
            ->distinct()
            ->pluck('batch_obat.obat_id');

        // Ambil obat yang aktif, punya stok, dan belum di-SO
        $obats = Obat::where('is_aktif', true)
            ->whereNotIn('id', $processedObatIds)
            ->withSum(['batches as total_sisa_stok' => function($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->having('total_sisa_stok', '>', 0)
            ->orderBy('nama_obat')
            ->get();

        // Format data untuk Excel
        return $obats->map(function ($obat, $index) {
            return [
                'no' => $index + 1,
                'kode_obat' => $obat->kode_obat,
                'nama_obat' => $obat->nama_obat,
                'satuan' => $obat->satuan_terkecil,
                'stok_sistem' => $obat->total_sisa_stok ?? 0,
                'stok_fisik' => '', // User akan isi ini
                'catatan' => '',
            ];
        });
    }

    /**
     * Header untuk template
     */
    public function headings(): array
    {
        $periodeName = Carbon::createFromFormat('Y-m', $this->periode)->translatedFormat('F Y');
        
        return [
            ['TEMPLATE IMPORT STOCK OPNAME'],
            ['Periode: ' . $periodeName],
            [''],
            [
                'No',
                'Kode Obat',
                'Nama Obat',
                'Satuan',
                'Stok Sistem',
                'Stok Fisik *',
                'Catatan',
            ],
        ];
    }

    /**
     * Styling untuk template
     */
    public function styles(Worksheet $sheet)
    {
        // Merge cells untuk judul
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');

        // Style judul
        $sheet->getStyle('A1:A2')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        // Style header tabel (row 4)
        $sheet->getStyle('A4:G4')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        // Border untuk data
        $lastRow = $sheet->getHighestRow();
        if ($lastRow > 4) {
            $sheet->getStyle('A5:G' . $lastRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);
        }

        // Background kuning untuk kolom yang harus diisi
        $sheet->getStyle('F5:F' . $lastRow)->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFF00'],
            ],
        ]);

        return [];
    }

    /**
     * Column widths
     */
    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 15,
            'C' => 40,
            'D' => 10,
            'E' => 12,
            'F' => 12,
            'G' => 30,
        ];
    }
}

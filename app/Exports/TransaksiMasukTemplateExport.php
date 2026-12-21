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

class TransaksiMasukTemplateExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    /**
     * Isi template dengan sample data dan empty rows
     */
    public function collection()
    {
        // Ambil beberapa obat aktif untuk sample
        $obats = Obat::where('is_aktif', true)
            ->orderBy('nama_obat')
            ->limit(10) // 10 obat pertama untuk sample
            ->get();

        $rows = collect();

        // 3 baris pertama dengan sample data lengkap (untuk contoh)
        if ($obats->count() >= 3) {
            for ($i = 0; $i < 3 && $i < $obats->count(); $i++) {
                $obat = $obats[$i];
                $rows->push([
                    'no' => $i + 1,
                    'kode_obat' => $obat->kode_obat,
                    'nama_obat' => $obat->nama_obat,
                    'satuan' => $obat->satuan_terkecil,
                    'nomor_batch' => 'SAMPLE-BATCH-' . ($i + 1),
                    'tanggal_ed' => date('Y-m-d', strtotime('+2 years')), // 2 tahun dari sekarang
                    'jumlah' => ($i + 1) * 10, // Sample: 10, 20, 30
                    'harga_per_unit' => ($i + 1) * 5000, // Sample: 5000, 10000, 15000
                    'tanggal_masuk' => date('Y-m-d'),
                    'no_faktur' => 'FAK-CONTOH-' . ($i < 2 ? 1 : 2), // contoh: beberapa faktur dalam satu file
                ]);
            }
        }

        // Sisa baris kosong untuk user isi
        for ($i = 3; $i < 10 && $i < $obats->count(); $i++) {
            $obat = $obats[$i];
            $rows->push([
                'no' => $i + 1,
                'kode_obat' => $obat->kode_obat,
                'nama_obat' => $obat->nama_obat,
                'satuan' => $obat->satuan_terkecil,
                'nomor_batch' => '', // User akan isi
                'tanggal_ed' => '', // User akan isi (format: YYYY-MM-DD)
                'jumlah' => '', // User akan isi
                'harga_per_unit' => '', // User akan isi
                'tanggal_masuk' => '', // Opsional: kosong = pakai isian form
                'no_faktur' => '', // Opsional: kosong = pakai isian form
            ]);
        }

        return $rows;
    }

    /**
     * Header untuk template
     */
    public function headings(): array
    {
        return [
            ['TEMPLATE IMPORT TRANSAKSI MASUK (PEMBELIAN)'],
            ['Petunjuk: 3 baris pertama adalah CONTOH. Anda bisa edit/hapus sample data, lalu isi data baru. Kolom kuning WAJIB diisi. Kolom hijau (Tanggal Masuk, No. Faktur) opsional: jika kosong dipakai isian di form import, jika terisi dipakai per baris sehingga satu file bisa memuat beberapa faktur/tanggal. Hapus baris yang tidak digunakan.'],
            [''],
            [
                'No',
                'Kode Obat *',
                'Nama Obat',
                'Satuan',
                'Nomor Batch *',
                'Tanggal ED * (YYYY-MM-DD)',
                'Jumlah *',
                'Harga per Unit *',
                'Tanggal Masuk (YYYY-MM-DD)',
                'No. Faktur',
            ],
        ];
    }

    /**
     * Styling untuk template
     */
    public function styles(Worksheet $sheet)
    {
        // Merge cells untuk judul
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->getRowDimension(2)->setRowHeight(45);
        $sheet->getStyle('A2')->getAlignment()->setWrapText(true);

        // Style judul
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0070C0'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 10,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D9E1F2'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        // Style header tabel (row 4)
        $sheet->getStyle('A4:J4')->applyFromArray([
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
            $sheet->getStyle('A5:J' . $lastRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);

            // Background kuning untuk kolom yang harus diisi
            // Kolom E (Nomor Batch), F (Tgl ED), G (Jumlah), H (Harga)
            $sheet->getStyle('E5:H' . $lastRow)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFFF00'],
                ],
            ]);

            // Kolom hijau muda: opsional (Tanggal Masuk, No. Faktur)
            $sheet->getStyle('I5:J' . $lastRow)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'C6EFCE'],
                ],
            ]);
        }

        // Freeze panes
        $sheet->freezePane('A5');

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
            'E' => 18,
            'F' => 20,
            'G' => 10,
            'H' => 15,
            'I' => 26,
            'J' => 20,
        ];
    }
}

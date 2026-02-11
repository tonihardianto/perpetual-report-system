<?php

namespace App\Imports;

use App\Models\Obat;
use App\Models\StockOpname;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Carbon\Carbon;

class StockOpnameImport implements ToCollection, WithHeadingRow
{
    protected $periode;
    protected $errors = [];
    protected $parsedData = [];

    public function __construct($periode)
    {
        $this->periode = $periode; // Format: 'YYYY-MM'
    }

    /**
     * Tentukan baris header di Excel
     */
    public function headingRow(): int
    {
        return 4; // Header ada di baris 4 (baris 1-3 adalah title/info)
    }

    /**
     * Parse Excel dan validasi data
     */
    public function collection(Collection $rows)
    {
        $periode = Carbon::createFromFormat('Y-m', $this->periode);
        $bulan = $periode->month;
        $tahun = $periode->year;

        // Ambil ID obat yang sudah di-SO pada periode ini untuk validasi
        $processedObatIds = StockOpname::whereYear('tanggal_opname', $tahun)
            ->whereMonth('tanggal_opname', $bulan)
            ->join('batch_obat', 'stock_opname.batch_id', '=', 'batch_obat.id')
            ->distinct()
            ->pluck('batch_obat.obat_id')
            ->toArray();

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 karena row 1 adalah header, Excel start dari 1

            // Skip empty rows
            if (empty($row['kode_obat']) && empty($row['stok_fisik'])) {
                continue;
            }

            $error = [];
            
            // Validasi: Kode Obat wajib ada
            if (empty($row['kode_obat'])) {
                $error[] = "Kode obat kosong";
            }

            // Validasi: Stok Fisik wajib ada dan harus angka
            if (!isset($row['stok_fisik']) || !is_numeric($row['stok_fisik'])) {
                $error[] = "Stok fisik harus berupa angka";
            }

            if (isset($row['stok_fisik']) && $row['stok_fisik'] < 0) {
                $error[] = "Stok fisik tidak boleh negatif";
            }

            // Cari Obat berdasarkan kode
            $obat = Obat::where('kode_obat', $row['kode_obat'])
                ->where('is_aktif', true)
                ->first();

            if (!$obat) {
                $error[] = "Obat dengan kode '{$row['kode_obat']}' tidak ditemukan atau tidak aktif";
            } else {
                // Validasi: Obat sudah di-SO di periode ini?
                if (in_array($obat->id, $processedObatIds)) {
                    $error[] = "Obat '{$obat->nama_obat}' sudah di-SO pada periode ini";
                }

                // Ambil stok tercatat sistem
                $stokSistem = $obat->batches()->sum('sisa_stok');

                // Validasi: Stok fisik tidak boleh melebihi stok sistem
                if (isset($row['stok_fisik']) && $row['stok_fisik'] > $stokSistem) {
                    $error[] = "Stok fisik ({$row['stok_fisik']}) melebihi stok sistem ({$stokSistem})";
                }

                // Jika tidak ada error, tambahkan ke parsed data
                if (empty($error)) {
                    $this->parsedData[] = [
                        'row_number' => $rowNumber,
                        'obat_id' => $obat->id,
                        'kode_obat' => $obat->kode_obat,
                        'nama_obat' => $obat->nama_obat,
                        'stok_tercatat_sistem' => $stokSistem,
                        'stok_fisik' => (int) $row['stok_fisik'],
                        'selisih' => (int) $row['stok_fisik'] - $stokSistem,
                        'catatan' => $row['catatan'] ?? 'Import dari Excel',
                    ];
                }
            }

            // Simpan error jika ada
            if (!empty($error)) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'kode_obat' => $row['kode_obat'] ?? '-',
                    'errors' => $error,
                ];
            }
        }
    }

    /**
     * Mendapatkan data yang berhasil di-parse
     */
    public function getParsedData(): array
    {
        return $this->parsedData;
    }

    /**
     * Mendapatkan errors jika ada
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Cek apakah ada error
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }
}

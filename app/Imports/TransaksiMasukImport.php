<?php

namespace App\Imports;

use App\Models\Obat;
use App\Models\BatchObat;
use App\Models\StockOpnameHeader;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TransaksiMasukImport implements ToCollection, WithHeadingRow
{
    protected $errors = [];
    protected $parsedData = [];
    protected $tanggalMasuk;
    protected $referensi;

    // Nilai bawaan dari form; dipakai untuk baris yang kolom Tanggal Masuk / No. Faktur-nya kosong
    public function __construct($tanggalMasuk = null, $referensi = null)
    {
        $this->tanggalMasuk = $tanggalMasuk;
        $this->referensi = $referensi;
    }

    /**
     * Specify yang baris ke berapa adalah header
     * Row 1-3: Title & Petunjuk
     * Row 4: Header (No, Kode Obat, Nama Obat, dst)
     * Row 5+: Data
     */
    public function headingRow(): int
    {
        return 4;
    }

    /**
     * Parse Excel dan validasi data
     */
    public function collection(Collection $rows)
    {
        // Debug: Log first row to see actual keys
        if ($rows->count() > 0) {
            $firstRow = $rows->first();
            Log::info('Excel First Row Keys', ['keys' => array_keys($firstRow->toArray())]);
        }

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 5; // Row number in Excel (starting from row 5 for data)

            // Normalize keys - Laravel Excel converts headers to slugs
            // "Kode Obat *" becomes "kode_obat"
            // "Nomor Batch *" becomes "nomor_batch"
            // "Tanggal ED * (YYYY-MM-DD)" becomes "tanggal_ed_yyyy_mm_dd"
            // "Harga per Unit *" becomes "harga_per_unit"
            
            // Get values with multiple possible key names
            $kodeObat = $row['kode_obat'] ?? $row['kode_obat_'] ?? null;
            $nomorBatch = $row['nomor_batch'] ?? $row['nomor_batch_'] ?? null;
            $tanggalED = $row['tanggal_ed_yyyy_mm_dd'] ?? $row['tanggal_ed'] ?? null;
            $jumlah = $row['jumlah'] ?? $row['jumlah_'] ?? null;
            $hargaPerUnit = $row['harga_per_unit'] ?? $row['harga_per_unit_'] ?? null;
            $tanggalMasukRaw = $row['tanggal_masuk_yyyy_mm_dd'] ?? $row['tanggal_masuk'] ?? null;
            $noFaktur = trim((string) ($row['no_faktur'] ?? ''));

            // Skip empty rows - cek jika semua kolom penting kosong
            if (empty($kodeObat) && empty($nomorBatch) && empty($jumlah)) {
                continue;
            }

            // Skip jika hanya kode_obat yang terisi tapi kolom lain kosong (template yang belum diisi)
            if (!empty($kodeObat) && empty($nomorBatch) && empty($jumlah)) {
                continue;
            }

            $error = [];
            
            // Validasi: Kode Obat wajib ada
            if (empty($kodeObat)) {
                $error[] = "Kode obat kosong";
            }

            // Validasi: Nomor Batch wajib ada
            if (empty($nomorBatch)) {
                $error[] = "Nomor batch kosong";
            }

            // Validasi: Tanggal ED wajib ada
            if (empty($tanggalED)) {
                $error[] = "Tanggal ED kosong";
            }

            // Validasi: Jumlah wajib ada dan harus angka
            if (!isset($jumlah) || !is_numeric($jumlah)) {
                $error[] = "Jumlah harus berupa angka";
            }

            if (isset($jumlah) && $jumlah <= 0) {
                $error[] = "Jumlah harus lebih dari 0";
            } elseif (is_numeric($jumlah)) {
                // Sisa hitungan rumus Excel (107,999999921) dibulatkan; pecahan asli (4,99) ditolak, jangan dipotong
                if (abs($jumlah - round($jumlah)) < 0.001 && round($jumlah) >= 1) {
                    $jumlah = (int) round($jumlah);
                } else {
                    $error[] = "Jumlah harus bilangan bulat (di file: " . str_replace('.', ',', (string) (float) $jumlah) . ")";
                }
            }

            // Validasi: Harga wajib ada dan harus angka
            if (!isset($hargaPerUnit) || !is_numeric($hargaPerUnit)) {
                $error[] = "Harga per unit harus berupa angka";
            }

            if (isset($hargaPerUnit) && $hargaPerUnit < 0) {
                $error[] = "Harga per unit tidak boleh negatif";
            }

            // Tanggal masuk & No. Faktur: kolom Excel, jika kosong pakai isian form
            $tanggalMasukParsed = null;
            $tanggalMasukInput = ($tanggalMasukRaw !== null && $tanggalMasukRaw !== '') ? $tanggalMasukRaw : $this->tanggalMasuk;
            if ($tanggalMasukInput === null || $tanggalMasukInput === '') {
                $error[] = "Tanggal masuk kosong (isi kolom Tanggal Masuk atau isian tanggal di form)";
            } else {
                try {
                    $tanggalMasukParsed = is_numeric($tanggalMasukInput)
                        ? Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalMasukInput))
                        : Carbon::parse($tanggalMasukInput);
                } catch (\Exception $e) {
                    $error[] = "Format tanggal masuk tidak valid";
                }
            }
            if ($tanggalMasukParsed && StockOpnameHeader::where('bulan', $tanggalMasukParsed->month)->where('tahun', $tanggalMasukParsed->year)->exists()) {
                $error[] = "Periode {$tanggalMasukParsed->translatedFormat('F Y')} sudah di-SO, tidak boleh ada transaksi di bulan tersebut";
            }

            $referensi = $noFaktur !== '' ? $noFaktur : trim((string) $this->referensi);
            if ($referensi === '') {
                $error[] = "No. Faktur kosong (isi kolom No. Faktur atau isian referensi di form)";
            } elseif (mb_strlen($referensi) > 100) {
                $error[] = "No. Faktur maksimal 100 karakter";
            }

            // Cari Obat berdasarkan kode
            $obat = Obat::where('kode_obat', $kodeObat)
                ->where('is_aktif', true)
                ->first();

            if (!$obat) {
                $error[] = "Obat dengan kode '{$kodeObat}' tidak ditemukan atau tidak aktif";
            } else {
                // Parse tanggal ED
                $tanggalEDParsed = null;
                try {
                    // Support berbagai format tanggal
                    if (is_numeric($tanggalED)) {
                        // Excel date serial number
                        $tanggalEDParsed = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalED));
                    } else {
                        $tanggalEDParsed = Carbon::parse($tanggalED);
                    }
                } catch (\Exception $e) {
                    $error[] = "Format tanggal ED tidak valid";
                }

                // Validasi: Tanggal ED harus setelah tanggal masuk
                if ($tanggalEDParsed && $tanggalMasukParsed && $tanggalEDParsed->lt($tanggalMasukParsed->copy()->startOfDay())) {
                    $error[] = "Tanggal ED ({$tanggalEDParsed->format('Y-m-d')}) tidak boleh sebelum tanggal masuk ({$tanggalMasukParsed->format('Y-m-d')})";
                }

                // Validasi: Batch sudah ada untuk obat ini?
                $existingBatch = BatchObat::where('obat_id', $obat->id)
                    ->where('nomor_batch', $nomorBatch)
                    ->first();

                if ($existingBatch) {
                    $error[] = "Batch '{$nomorBatch}' untuk obat ini sudah ada di sistem";
                }

                // Jika tidak ada error, tambahkan ke parsed data
                if (empty($error) && $tanggalEDParsed && $tanggalMasukParsed) {
                    $this->parsedData[] = [
                        'row_number' => $rowNumber,
                        'obat_id' => $obat->id,
                        'kode_obat' => $obat->kode_obat,
                        'nama_obat' => $obat->nama_obat,
                        // Terisi hanya jika nama di Excel berbeda dari master (kemungkinan salah kode)
                        'nama_beda' => $this->namaBeda((string) ($row['nama_obat'] ?? ''), $obat->nama_obat),
                        'satuan' => $obat->satuan_terkecil,
                        'nomor_batch' => $nomorBatch,
                        'tanggal_masuk' => $tanggalMasukParsed->format('Y-m-d'),
                        'referensi' => $referensi,
                        'tanggal_ed' => $tanggalEDParsed->format('Y-m-d'),
                        'jumlah_unit' => (int) $jumlah,
                        'harga_beli_per_satuan' => (float) $hargaPerUnit,
                        'total_hpp' => (int) $jumlah * (float) $hargaPerUnit,
                    ];
                }
            }

            // Simpan error jika ada
            if (!empty($error)) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'kode_obat' => $kodeObat ?? '-',
                    'batch' => $nomorBatch ?? '-',
                    'errors' => $error,
                ];
            }
        }
    }

    // Beda huruf besar, spasi, dan tanda baca diabaikan
    private function namaBeda(string $diFile, string $master): ?string
    {
        $rapikan = fn ($s) => preg_replace('/[^a-z0-9]/', '', strtolower($s));

        return $rapikan($diFile) === '' || $rapikan($diFile) === $rapikan($master) ? null : trim($diFile);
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

<?php

namespace App\Http\Controllers;
use App\Models\Obat;
use App\Models\BatchObat;
use App\Models\TransaksiMutasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Imports\TransaksiMasukImport;
use App\Exports\TransaksiMasukTemplateExport;
use Maatwebsite\Excel\Facades\Excel;

class TransaksiMasukController extends Controller
{
    /**
     * Menampilkan form input Transaksi Masuk (Pembelian).
     */
    public function create()
    {
        return view('transaksi.masuk.create');
    }

    /**
     * Menyimpan Transaksi Masuk dan memperbarui stok perpetual.
     */
    public function store(Request $request)
    {
        $request->validate([
            'tanggal_masuk' => 'required|date',
            'referensi' => 'required|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.obat_id' => 'required|exists:obat,id',
            'items.*.nomor_batch' => 'required|string|max:100',
            'items.*.tanggal_ed' => 'required|date|after_or_equal:tanggal_masuk',
            'items.*.harga_beli_per_satuan' => 'required|numeric|min:0',
            'items.*.jumlah_unit' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->items as $item) {
                // 1. Buat atau Update Batch Obat untuk setiap item
                $batch = BatchObat::create([
                    'obat_id' => $item['obat_id'],
                    'nomor_batch' => $item['nomor_batch'],
                    'tanggal_masuk' => $request->tanggal_masuk,
                    'tanggal_ed' => $item['tanggal_ed'],
                    'harga_beli_per_satuan' => $item['harga_beli_per_satuan'],
                    'stok_awal' => $item['jumlah_unit'],
                    'sisa_stok' => $item['jumlah_unit'], // Stok langsung bertambah
                ]);

                // 2. Catat Transaksi Mutasi untuk setiap item
                $totalHpp = $item['jumlah_unit'] * $item['harga_beli_per_satuan'];
                
                TransaksiMutasi::create([
                    'batch_id' => $batch->id,
                    'tanggal_transaksi' => $request->tanggal_masuk,
                    'tipe_transaksi' => 'MASUK',
                    'jumlah_unit' => $item['jumlah_unit'],
                    'harga_pokok_unit' => $item['harga_beli_per_satuan'],
                    'total_hpp' => $totalHpp,
                    'referensi' => $request->referensi,
                    'keterangan' => 'Pembelian/Penerimaan',
                ]);
            }

            DB::commit();
            \App\Models\AuditLog::catat('transaksi.masuk', "Transaksi masuk {$request->referensi} tgl {$request->tanggal_masuk}: " . count($request->items) . ' item, total ' . array_sum(array_column($request->items, 'jumlah_unit')) . ' unit');
            return redirect()->route('transaksi.masuk.create')
                ->with('success', 'Semua transaksi masuk berhasil dicatat. Stok bertambah.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Download template Excel untuk import transaksi masuk
     */
    public function downloadTemplate()
    {
        $filename = 'Template_Transaksi_Masuk_' . date('Y-m-d') . '.xlsx';
        return Excel::download(new TransaksiMasukTemplateExport(), $filename);
    }

    /**
     * Form untuk upload file Excel import transaksi masuk
     */
    public function importForm()
    {
        return view('transaksi.masuk.import');
    }

    /**
     * Preview data dari Excel sebelum diproses
     */
    public function previewImport(Request $request)
    {
        $request->validate([
            'tanggal_masuk' => 'nullable|date', // bawaan untuk baris yang kolom Tanggal Masuk-nya kosong
            'referensi' => 'nullable|string|max:100', // bawaan untuk baris yang kolom No. Faktur-nya kosong
            'file' => 'required|mimes:xlsx,xls|max:5120', // Max 5MB
        ]);

        try {
            $tanggalMasuk = $request->tanggal_masuk;
            $referensi = $request->referensi;
            $file = $request->file('file');

            // Parse Excel
            $import = new TransaksiMasukImport($tanggalMasuk, $referensi);
            Excel::import($import, $file);

            // Debug: Log untuk melihat apa yang terjadi
            Log::info('Import Preview Debug', [
                'has_errors' => $import->hasErrors(),
                'error_count' => count($import->getErrors()),
                'parsed_count' => count($import->getParsedData()),
            ]);

            // Cek apakah ada error
            if ($import->hasErrors()) {
                $errors = $import->getErrors();
                Log::warning('Import has errors', ['errors' => $errors]);
                return redirect()->back()
                    ->withInput()
                    ->with('import_errors', $errors)
                    ->with('error', 'Ditemukan ' . count($errors) . ' baris dengan kesalahan. Perbaiki dan upload ulang.');
            }

            $parsedData = $import->getParsedData();

            if (empty($parsedData)) {
                Log::warning('No valid data found in Excel');
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Tidak ada data valid yang ditemukan di file Excel. Pastikan Anda mengisi kolom Nomor Batch, Tanggal ED, Jumlah, dan Harga.');
            }

            // Hitung total nilai
            $totalNilai = array_sum(array_column($parsedData, 'total_hpp'));
            $totalQty = array_sum(array_column($parsedData, 'jumlah_unit'));

            // Encode data untuk pass via form (alternative to session)
            $encodedData = base64_encode(json_encode($parsedData));

            return view('transaksi.masuk.preview-import', [
                'data' => $parsedData,
                'jumlahFaktur' => count(array_unique(array_column($parsedData, 'referensi'))),
                'tanggalAwal' => min(array_column($parsedData, 'tanggal_masuk')),
                'tanggalAkhir' => max(array_column($parsedData, 'tanggal_masuk')),
                'totalNilai' => $totalNilai,
                'totalQty' => $totalQty,
                'encodedData' => $encodedData,
            ]);

        } catch (\Exception $e) {
            Log::error('Error preview import transaksi masuk: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }
    }

    /**
     * Proses import transaksi masuk dari data yang sudah di-preview
     */
    public function processImport(Request $request)
    {
        // Validasi input
        $request->validate([
            'encoded_data' => 'required|string',
        ]);

        try {
            // Decode data dari form
            $parsedData = json_decode(base64_decode($request->encoded_data), true);

            // Tiap item membawa tanggal_masuk & referensi dari preview (kolom Excel atau isian form)
            if (!$parsedData || !is_array($parsedData) || collect($parsedData)->contains(fn ($i) => empty($i['tanggal_masuk']) || empty($i['referensi']))) {
                return redirect()->route('transaksi.masuk.import')
                    ->with('error', 'Data tidak valid. Silakan upload ulang file Excel.');
            }

            Log::info('Processing import', ['count' => count($parsedData)]);

            // Proses menggunakan logic yang sama dengan store()
            DB::beginTransaction();
            try {
                $successCount = 0;
                
                foreach ($parsedData as $item) {
                    // 1. Buat Batch Obat
                    $batch = BatchObat::create([
                        'obat_id' => $item['obat_id'],
                        'nomor_batch' => $item['nomor_batch'],
                        'tanggal_masuk' => $item['tanggal_masuk'],
                        'tanggal_ed' => $item['tanggal_ed'],
                        'harga_beli_per_satuan' => $item['harga_beli_per_satuan'],
                        'stok_awal' => $item['jumlah_unit'],
                        'sisa_stok' => $item['jumlah_unit'],
                    ]);

                    // 2. Catat Transaksi Mutasi
                    $totalHpp = $item['jumlah_unit'] * $item['harga_beli_per_satuan'];
                    
                    TransaksiMutasi::create([
                        'batch_id' => $batch->id,
                        'tanggal_transaksi' => $item['tanggal_masuk'],
                        'tipe_transaksi' => 'MASUK',
                        'jumlah_unit' => $item['jumlah_unit'],
                        'harga_pokok_unit' => $item['harga_beli_per_satuan'],
                        'total_hpp' => $totalHpp,
                        'referensi' => $item['referensi'],
                        'keterangan' => 'Pembelian/Penerimaan (Import Excel)',
                    ]);
                    
                    $successCount++;
                }

                DB::commit();
                \App\Models\AuditLog::catat('transaksi.masuk_import', 'Import transaksi masuk ' . implode(', ', array_slice(array_unique(array_column($parsedData, 'referensi')), 0, 5))
                    . ' tgl ' . min(array_column($parsedData, 'tanggal_masuk')) . ' s/d ' . max(array_column($parsedData, 'tanggal_masuk'))
                    . ": {$successCount} item, total " . array_sum(array_column($parsedData, 'jumlah_unit')) . ' unit');
                return redirect()->route('transaksi.masuk.create')
                    ->with('success', 'Import berhasil! Total ' . $successCount . ' item transaksi masuk telah dicatat. Stok bertambah.');

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Error during transaction: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
                return redirect()->route('transaksi.masuk.import')
                    ->with('error', 'Gagal memproses import: ' . $e->getMessage());
            }

        } catch (\Exception $e) {
            Log::error('Error process import transaksi masuk: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return redirect()->route('transaksi.masuk.import')
                ->with('error', 'Gagal memproses import: ' . $e->getMessage());
        }
    }
}
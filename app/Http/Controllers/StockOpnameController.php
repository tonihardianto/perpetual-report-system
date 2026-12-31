<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\BatchObat;
use App\Models\StockOpname;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Imports\StockOpnameImport;
use App\Exports\StockOpnameTemplateExport;
use Maatwebsite\Excel\Facades\Excel;

class StockOpnameController extends Controller
{
    // Diisi processImport sebelum memanggil process(); bukan dari input form agar tidak bisa dipalsukan
    private string $sumberAudit = ' (input manual)';

    /**
     * Menampilkan riwayat Input Sisa Stock yang sudah dilakukan.
     */
    public function index()
    {
        $riwayatHeaders = StockOpnameHeader::orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->paginate(15);

        // Ambil ID semua obat yang aktif dan memiliki stok (master list)
        $totalAvailableObatIds = Obat::where('is_aktif', true)
            ->withSum(['batches as total_sisa_stok' => function($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->having('total_sisa_stok', '>', 0)
            ->pluck('id');

        // Tambahkan status dinamis ke setiap header
        $riwayatHeaders->getCollection()->transform(function ($header) use ($totalAvailableObatIds) {
            $bulan = $header->bulan;
            $tahun = $header->tahun;

            // Hitung obat yang sudah di-SO pada periode ini
            $processedObatCount = StockOpname::whereYear('tanggal_opname', $tahun)
                ->whereMonth('tanggal_opname', $bulan)
                ->join('batch_obat', 'stock_opname.batch_id', '=', 'batch_obat.id')
                ->whereIn('batch_obat.obat_id', $totalAvailableObatIds)
                ->distinct('batch_obat.obat_id')
                ->count('batch_obat.obat_id');

            if ($processedObatCount >= $totalAvailableObatIds->count()) {
                $header->dynamic_status = 'Selesai Penuh';
            } else {
                $header->dynamic_status = 'Selesai Sebagian';
            }
            $header->rollback_blocker = $header->rollbackBlocker();
            return $header;
        });

        return view('transaksi.stock-opname.index', ['riwayatSO' => $riwayatHeaders]);
    }

    /**
     * Menampilkan form untuk memilih periode Input Sisa Stock.
     */
    public function create()
    {
        // Ambil semua ID obat yang aktif dan memiliki stok. Ini adalah daftar master obat yang harus di-SO.
        $allAvailableObatIds = Obat::where('is_aktif', true)
            ->withSum(['batches as total_sisa_stok' => function($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->having('total_sisa_stok', '>', 0)
            ->pluck('id');

        $donePeriods = StockOpnameHeader::select('bulan', 'tahun')->get();

        $bulanTahun = [];
        $currentDate = Carbon::now()->startOfMonth(); // tgl 29-31 dikurangi bulan bisa meluber: dobel & ada bulan hilang

        // Generate 12 bulan ke belakang dari sekarang
        for ($i = 0; $i <= 12; $i++) {
            $date = $currentDate->copy()->subMonths($i);
            $bulan = $date->month;
            $tahun = $date->year;
            $value = $date->format('Y-m');
            $label = $date->translatedFormat('F Y');

            $isPartiallyDone = $donePeriods->where('bulan', $bulan)->where('tahun', '==', $tahun)->isNotEmpty();
            $isFullyDone = false;

            if ($isPartiallyDone) {
                // Cek apakah semua obat yang tersedia sudah di-SO pada periode ini.
                $remainingObatCount = Obat::whereIn('id', $allAvailableObatIds)
                    ->whereDoesntHave('batches.stockOpnames', function ($query) use ($tahun, $bulan) {
                        $query->whereYear('tanggal_opname', $tahun)->whereMonth('tanggal_opname', $bulan);
                    })
                    ->count();

                if ($remainingObatCount === 0) {
                    $isFullyDone = true;
                }
            }

            $bulanTahun[] = [
                'value' => $value,
                'label' => $label,
                'is_done' => $isPartiallyDone,
                'is_fully_done' => $isFullyDone,
                'disabled' => $isFullyDone, // Nonaktifkan jika sudah selesai penuh
            ];
        }

        return view('transaksi.stock-opname.create', compact('bulanTahun'));
    }

    /**
     * Menampilkan form SO parsial berdasarkan periode yang dipilih.
     */
    public function showForm(Request $request)
    {
        $validated = $request->validate(['periode' => 'required|date_format:Y-m']);

        $periode = Carbon::createFromFormat('Y-m', $validated['periode']);
        $bulan = $periode->month;
        $tahun = $periode->year;

        // Hanya menampilkan view kosong dengan informasi periode.
        // Data obat akan dimuat melalui AJAX.
        return view('transaksi.stock-opname.form-process', compact('bulan', 'tahun'));
    }

    /**
     * Menampilkan detail riwayat Input Sisa Stock untuk periode tertentu.
     */
    public function show(StockOpnameHeader $stockOpnameHeader)
    {
        $bulan = $stockOpnameHeader->bulan;
        $tahun = $stockOpnameHeader->tahun;

        // Ambil semua detail SO pada periode tersebut
        $detailSO = StockOpname::with(['batch.obat'])
            ->whereHas('batch.obat') // Pastikan relasi ada
            ->whereYear('tanggal_opname', $tahun)
            ->whereMonth('tanggal_opname', $bulan)
            ->orderBy('created_at', 'desc')
            ->get()
            // Group berdasarkan obat untuk menyederhanakan tampilan
            ->groupBy('batch.obat.nama_obat');

        $rollbackBlocker = $stockOpnameHeader->rollbackBlocker();

        return view('transaksi.stock-opname.show', compact('stockOpnameHeader', 'detailSO', 'rollbackBlocker'));
    }

    /**
     * Menangani pencarian obat (AJAX) yang tersedia untuk SO pada periode tertentu.
     */
    public function searchObatForSo(Request $request)
    {
        $validated = $request->validate([
            'term' => 'nullable|string',
            'periode' => 'required|date_format:Y-m',
        ]);

        $searchTerm = $validated['term'] ?? '';
        $periode = Carbon::createFromFormat('Y-m', $validated['periode']);
        $bulan = $periode->month;
        $tahun = $periode->year;

        // 1. Ambil ID obat yang sudah di-SO pada periode ini untuk di-exclude
        $processedObatIds = StockOpname::whereYear('tanggal_opname', $tahun)
            ->whereMonth('tanggal_opname', $bulan)
            ->join('batch_obat', 'stock_opname.batch_id', '=', 'batch_obat.id')
            ->distinct()
            ->pluck('batch_obat.obat_id');

        // 2. Query dasar untuk mencari obat
        $query = Obat::where('is_aktif', true)
            ->whereNotIn('id', $processedObatIds) // <-- Filter utama: Jangan tampilkan yang sudah di-SO
            ->withSum(['batches as total_sisa_stok' => function ($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->orderBy('nama_obat');

        // 3. Terapkan filter pencarian
        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama_obat', 'like', '%' . $searchTerm . '%')
                  ->orWhere('kode_obat', 'like', '%' . $searchTerm . '%');
            });
        }

        $obats = $query->limit(20)->get();

        // 4. Format hasil untuk Select2
        $results = $obats->map(function ($obat) {
            return [
                'id' => $obat->id,
                'text' => '[' . $obat->kode_obat . '] ' . $obat->nama_obat,
                // Kirim data tambahan yang akan digunakan oleh JavaScript
                'kode_obat' => $obat->kode_obat,
                'nama_obat' => $obat->nama_obat,
                'total_sisa_stok' => $obat->total_sisa_stok ?? 0,
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Memproses hasil Input Sisa Stock dengan Jurnal Penutup/Pembuka.
     */
    public function process(Request $request)
    {
        $data = $request->validate([
            'periode_so' => 'required|string', // Format 'YYYY-MM'
            'opname_data' => 'required|array',
            'opname_data.*.obat_id' => 'required|exists:obat,id',
            'opname_data.*.stok_tercatat_sistem' => 'required|integer', 
            'opname_data.*.stok_fisik' => 'required|integer', 
            'opname_data.*.catatan' => 'nullable|string',
        ]);

        $periode = Carbon::createFromFormat('Y-m', $data['periode_so']);
        $bulanSO = $periode->month;
        $tahunSO = $periode->year;

        // Validasi stok fisik tidak boleh melebihi stok tercatat
        foreach ($data['opname_data'] as $index => $item) {
            if ($item['stok_fisik'] > $item['stok_tercatat_sistem']) {
                $obat = Obat::find($item['obat_id']);
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', "Input Sisa Stock gagal: Stok fisik ({$item['stok_fisik']}) untuk obat {$obat->nama_obat} tidak boleh melebihi stok tercatat sistem ({$item['stok_tercatat_sistem']})");
            }
        }

        $transactionsCount = 0;
        
        // Tanggal krusial berdasarkan periode yang dipilih
        $closingDate = Carbon::create($tahunSO, $bulanSO)->endOfMonth()->endOfDay();
        $openingDate = $closingDate->copy()->addDay()->startOfDay(); // Contoh: 01 Nov 2025 00:00:00

        DB::beginTransaction();
        try {
            $processedObatIdsForHeader = [];
            $auditStok = [];
            $header = null;
            foreach ($data['opname_data'] as $item) {
                $obat = Obat::find($item['obat_id']);
                
                // 1. Validasi Keamanan & Persiapan Data
                $currentTotalStock = $obat->batches()->sum('sisa_stok');
                $stokTercatatDariForm = $item['stok_tercatat_sistem'];
                $stokFisik = $item['stok_fisik'];

                if ($stokTercatatDariForm != $currentTotalStock) {
                     DB::rollBack();
                     return redirect()->back()->with('error', 'Stok sistem untuk obat ' . $obat->nama_obat . ' telah berubah sejak Anda memulai SO. Mohon ulangi proses.')->withInput();
                }

                if ($stokTercatatDariForm == $stokFisik) continue;
                $processedObatIdsForHeader[] = $obat->id;
                $auditStok["{$obat->kode_obat} - {$obat->nama_obat}"] = ['lama' => $currentTotalStock, 'baru' => $stokFisik];
                $header ??= $this->findOrCreateHeader($bulanSO, $tahunSO);
                $this->snapshotBatches($header, $obat);
                $sisaSebelum = $obat->batches()->pluck('sisa_stok', 'id');

                $totalReduksi = $currentTotalStock - $stokFisik; 
                
                $batchesFIFO = $obat->batches()->where('sisa_stok', '>', 0)->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
                $batchesLIFO = $obat->batches()->orderBy('created_at', 'desc')->orderBy('id', 'desc')->get(); 
                
                
                // --- FASE 1: MENCATAT KELUAR (KERUGIAN/KONSUMSI) ---
                $qtySisaReduksi = $totalReduksi;
                foreach ($batchesFIFO as $batch) {
                    if ($qtySisaReduksi <= 0) break; 
                    
                    $qtyKurangi = min($batch->sisa_stok, $qtySisaReduksi);
                    
                    if ($qtyKurangi > 0) {
                        // Gunakan $closingDate (Akhir Bulan Ini)
                        $transactionsCount += $this->createConsumptionEntries($batch, $qtyKurangi, $item['catatan'], $closingDate, $header->id);
                        
                        $batch->sisa_stok -= $qtyKurangi;
                        $batch->save();
                        
                        $qtySisaReduksi -= $qtyKurangi;
                    }
                }
                
                // --- FASE 2 & 3 & 4: JURNAL PENUTUP & PEMBUKA (ROLLING) ---
                
                // 2a. Tentukan Alokasi Akhir 
                $alokasiAkhir = [];
                $sisaAlokasi = $stokFisik;
                
                foreach ($batchesLIFO as $batch) {
                    if ($sisaAlokasi <= 0) {
                        $alokasiAkhir[$batch->id] = 0;
                    } else {
                        $maksAlokasi = $batch->stok_awal;
                        $dialokasikan = min($sisaAlokasi, $maksAlokasi);
                        $alokasiAkhir[$batch->id] = $dialokasikan;
                        $sisaAlokasi -= $dialokasikan;
                    }
                }
                
                // Iterasi untuk semua batch yang mendapatkan alokasi
                foreach ($batchesLIFO as $batch) {
                    $targetFinal = $alokasiAkhir[$batch->id] ?? 0;
                    
                    if ($targetFinal > 0) {
                        // FASE 2: Mencatat PENYESUAIAN MASUK (Laporan Excel Bulan Ini). Gunakan $closingDate
                        $transactionsCount += $this->createAdjustmentEntries($batch, $targetFinal, $item['catatan'], $closingDate, $header->id);
                        
                        // FASE 3: Mencatat PENYESUAIAN KELUAR (Jurnal Penutup). Gunakan $closingDate
                        $transactionsCount += $this->createAdjustmentEntries($batch, $targetFinal * -1, $item['catatan'], $closingDate, $header->id, 'Jurnal Penutup (Reversal)');
                        
                        // FASE 4: Mencatat MASUK (Jurnal Pembuka Bulan Depan). Gunakan $openingDate
                        $transactionsCount += $this->createOpeningPurchaseEntries($batch, $targetFinal, $item['catatan'], $openingDate, $header->id);
                    }
                }
                
                // --- KOREKSI FINAL SISA STOK DI DATABASE ---
                foreach ($obat->batches()->get() as $batch) {
                    $batch->sisa_stok = $alokasiAkhir[$batch->id] ?? 0;
                    $batch->save();
                }

                $this->recordAudit($obat, $sisaSebelum, $item['catatan'], $closingDate, $header->id);
            }
            
            DB::commit();
            \App\Models\AuditLog::catat('so.input', "Input Sisa Stock periode {$periode->translatedFormat('F Y')}" . $this->sumberAudit . ': ' . count($auditStok) . ' obat berubah dari ' . count($data['opname_data']) . ' obat diinput', $header, $auditStok);
            return redirect()->route('transaksi.stock-opname.index')->with('success', "Proses Input Sisa Stock periode {$periode->translatedFormat('F Y')} selesai. Total {$transactionsCount} transaksi mutasi dicatat.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saat memproses SO: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            return redirect()->back()->withInput()->with('error', 'Gagal memproses SO: ' . $e->getMessage());
        }
    }
    
    // Helper function untuk FASE 1: KELUAR (Konsumsi)
    private function createConsumptionEntries($batch, $qtyKeluar, $catatan, $date, $headerId)
    {
        $hppUnit = $batch->harga_beli_per_satuan;
        $totalHpp = $qtyKeluar * $hppUnit;
        
        TransaksiMutasi::create([
            'batch_id' => $batch->id,
            'tanggal_transaksi' => $date,
            'tipe_transaksi' => 'KELUAR',
            'jumlah_unit' => $qtyKeluar * -1,
            'harga_pokok_unit' => $hppUnit,
            'total_hpp' => $totalHpp * -1,
            'referensi' => 'SO-' . $date->format('YmdHi'),
            'keterangan' => 'Konsumsi (Kerugian/Loss) dari SO: ' . $catatan,
            'stock_opname_header_id' => $headerId,
        ]);
        return 1;
    }
    
    // Helper function untuk FASE 2 & 3: PENYESUAIAN (MASUK & KELUAR)
    private function createAdjustmentEntries($batch, $qty, $catatan, $date, $headerId, $tipe = 'Sisa Fisik untuk Reporting')
    {
        $nilai = $qty * $batch->harga_beli_per_satuan;
        $referensi = 'SO-' . $date->format('YmdHi');

        TransaksiMutasi::create([
            'batch_id' => $batch->id,
            'tanggal_transaksi' => $date,
            'tipe_transaksi' => 'PENYESUAIAN',
            'jumlah_unit' => $qty, 
            'harga_pokok_unit' => $batch->harga_beli_per_satuan,
            'total_hpp' => $nilai,
            'referensi' => $referensi,
            'keterangan' => 'Sisa Stok Stok (' . $tipe . '): ' . $catatan,
            'stock_opname_header_id' => $headerId,
        ]);
        return 1;
    }
    
    // Helper function untuk FASE 4: MASUK (Jurnal Pembuka)
    private function createOpeningPurchaseEntries($batch, $qtyMasuk, $catatan, $date, $headerId)
    {
        $hppUnit = $batch->harga_beli_per_satuan;
        $totalHpp = $qtyMasuk * $hppUnit;
        
        TransaksiMutasi::create([
            'batch_id' => $batch->id,
            'tanggal_transaksi' => $date,
            'tipe_transaksi' => 'MASUK',
            'jumlah_unit' => $qtyMasuk,
            'harga_pokok_unit' => $hppUnit,
            'total_hpp' => $totalHpp,
            'referensi' => 'OP-SO-' . $date->format('YmdHi'),
            'keterangan' => 'Pembelian Awal (Stok Awal Bulan) dari SO sebelumnya: ' . $catatan,
            'stock_opname_header_id' => $headerId,
        ]);
        return 1;
    }

    // Audit trail SO per batch: stok sebelum vs sesudah SO. Dipakai halaman detail,
    // status periode, template, dan Tutup Bulan untuk tahu obat mana yang sudah di-SO.
    private function recordAudit(Obat $obat, $sisaSebelum, $catatan, Carbon $date, int $headerId): void
    {
        foreach ($obat->batches()->get() as $batch) {
            $sebelum = (int) ($sisaSebelum[$batch->id] ?? 0);
            $sesudah = (int) $batch->sisa_stok;
            if ($sebelum === 0 && $sesudah === 0) continue;

            StockOpname::create([
                'batch_id' => $batch->id,
                'tanggal_opname' => $date->toDateString(),
                'stok_tercatat_sistem' => $sebelum,
                'stok_fisik' => $sesudah,
                'selisih' => $sesudah - $sebelum,
                'nilai_selisih' => ($sesudah - $sebelum) * $batch->harga_beli_per_satuan,
                'catatan' => $catatan,
                'stock_opname_header_id' => $headerId,
            ]);
        }
    }

    private function findOrCreateHeader(int $bulan, int $tahun): StockOpnameHeader
    {
        return StockOpnameHeader::firstOrCreate(
            ['bulan' => $bulan, 'tahun' => $tahun],
            ['status' => 'Selesai', 'tanggal_so_dilakukan' => now()]
        );
    }

    private function snapshotBatches(StockOpnameHeader $header, Obat $obat): void
    {
        foreach ($obat->batches()->get() as $batch) {
            DB::table('stock_opname_snapshots')->insertOrIgnore([
                'stock_opname_header_id' => $header->id,
                'batch_id' => $batch->id,
                'sisa_stok_sebelum' => $batch->sisa_stok,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Batalkan seluruh SO satu periode: hapus jurnal & riwayat, kembalikan sisa_stok batch.
     */
    public function rollback(StockOpnameHeader $stockOpnameHeader)
    {
        $label = Carbon::create($stockOpnameHeader->tahun, $stockOpnameHeader->bulan)->translatedFormat('F Y');

        try {
            DB::transaction(function () use ($stockOpnameHeader) {
                $header = StockOpnameHeader::lockForUpdate()->findOrFail($stockOpnameHeader->id);

                if ($reason = $header->rollbackBlocker()) {
                    throw new \DomainException($reason);
                }

                $snapshots = DB::table('stock_opname_snapshots')->where('stock_opname_header_id', $header->id)->get();
                foreach ($snapshots as $snap) {
                    BatchObat::where('id', $snap->batch_id)->update(['sisa_stok' => $snap->sisa_stok_sebelum]);
                }

                TransaksiMutasi::where('stock_opname_header_id', $header->id)->delete();
                StockOpname::where('stock_opname_header_id', $header->id)->delete();
                DB::table('stock_opname_snapshots')->where('stock_opname_header_id', $header->id)->delete();
                $header->delete();
            });
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', "Rollback SO {$label} ditolak: " . $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Error rollback SO: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Gagal rollback SO: ' . $e->getMessage());
        }

        Log::info("SO {$label} di-rollback oleh " . auth()->user()->name);
        \App\Models\AuditLog::catat('so.rollback', "Rollback SO periode {$label}: stok dikembalikan ke sebelum SO");
        return redirect()->route('transaksi.stock-opname.index')->with('success', "SO periode {$label} berhasil dibatalkan. Stok dikembalikan.");
    }

    /**
     * Obat aktif berstok yang belum di-SO pada periode (dasar Tutup Bulan dan pratinjaunya).
     */
    private function obatSisaTutupBulan(Carbon $periode)
    {
        $bulanSO = $periode->month;
        $tahunSO = $periode->year;

        // 1. Dapatkan semua obat yang aktif dan punya stok
        $allAvailableObatIds = Obat::where('is_aktif', true)
            ->withSum(['batches as total_sisa_stok' => function($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->having('total_sisa_stok', '>', 0)
            ->pluck('id');

        // 2. Dapatkan obat yang sudah di-SO di periode ini
        $processedObatIds = StockOpname::whereYear('tanggal_opname', $tahunSO)
            ->whereMonth('tanggal_opname', $bulanSO)
            ->join('batch_obat', 'stock_opname.batch_id', '=', 'batch_obat.id')
            ->distinct()
            ->pluck('batch_obat.obat_id');

        // 3. Dapatkan obat yang tersisa untuk diproses (yang belum di-SO)
        $remainingObats = Obat::whereIn('id', $allAvailableObatIds)
            ->whereNotIn('id', $processedObatIds)
            ->with('batches') // Eager load batches
            ->get();

        return $remainingObats;
    }

    /**
     * Pratinjau Tutup Bulan: daftar obat yang akan difinalkan, tanpa mengubah data.
     */
    public function closeMonthPreview(Request $request)
    {
        $data = $request->validate(['periode' => 'required|date_format:Y-m']);
        $periode = Carbon::createFromFormat('Y-m', $data['periode']);

        $obats = $this->obatSisaTutupBulan($periode)->each(fn ($o) => $o->total_stok = $o->batches->sum('sisa_stok'))->sortBy('nama_obat');
        if ($obats->isEmpty()) {
            return redirect()->route('transaksi.stock-opname.create')->with('info', 'Tidak ada obat sisa untuk diproses. Semua obat pada periode ini sudah di-Input Sisa Stock.');
        }

        $sudahSo = StockOpname::whereYear('tanggal_opname', $periode->year)->whereMonth('tanggal_opname', $periode->month)
            ->join('batch_obat', 'stock_opname.batch_id', '=', 'batch_obat.id')->distinct()->count('batch_obat.obat_id');

        return view('transaksi.stock-opname.preview-close-month', [
            'sudahSo' => $sudahSo,
            'periode' => $data['periode'],
            'periodeName' => $periode->translatedFormat('F Y'),
            'obats' => $obats,
        ]);
    }

    /**
     * Memproses "Tutup Bulan", yaitu melakukan SO otomatis untuk semua obat yang belum diproses.
     */
    public function closeMonth(Request $request)
    {
        $data = $request->validate([
            'periode' => 'required|date_format:Y-m',
        ]);

        $periode = Carbon::createFromFormat('Y-m', $data['periode']);
        $bulanSO = $periode->month;
        $tahunSO = $periode->year;

        $remainingObats = $this->obatSisaTutupBulan($periode);

        if ($remainingObats->isEmpty()) {
            return redirect()->route('transaksi.stock-opname.create')->with('info', 'Tidak ada obat sisa untuk diproses. Semua obat pada periode ini sudah di-Input Sisa Stock.');
        }

        $transactionsCount = 0;
        $closingDate = $periode->copy()->endOfMonth()->endOfDay();
        $openingDate = $closingDate->copy()->addDay()->startOfDay();

        DB::beginTransaction();
        try {
            $header = $this->findOrCreateHeader($bulanSO, $tahunSO);

            foreach ($remainingObats as $obat) {
                $stokFisik = $obat->batches()->sum('sisa_stok');

                // Jika tidak ada stok, lewati (seharusnya tidak terjadi karena query awal)
                if ($stokFisik <= 0) continue;
                $sisaSebelum = $obat->batches()->pluck('sisa_stok', 'id');

                // Karena tidak ada selisih, FASE 1 (Konsumsi) tidak ada.
                // Langsung ke FASE 2, 3, 4 (Rolling Stok)

                $batchesLIFO = $obat->batches()->orderBy('tanggal_ed', 'desc')->get();
                
                // Tentukan Alokasi Akhir (sama dengan stok saat ini)
                $alokasiAkhir = [];
                $sisaAlokasi = $stokFisik;
                
                foreach ($batchesLIFO as $batch) {
                    if ($sisaAlokasi <= 0) {
                        $alokasiAkhir[$batch->id] = 0;
                    } else {
                        $maksAlokasi = $batch->stok_awal;
                        $dialokasikan = min($sisaAlokasi, $maksAlokasi);
                        $alokasiAkhir[$batch->id] = $dialokasikan;
                        $sisaAlokasi -= $dialokasikan;
                    }
                }
                
                // Iterasi untuk semua batch yang mendapatkan alokasi
                foreach ($batchesLIFO as $batch) {
                    $targetFinal = $alokasiAkhir[$batch->id] ?? 0;
                    
                    if ($targetFinal > 0) {
                        // FASE 2: Mencatat PENYESUAIAN MASUK (Laporan Excel Bulan Ini).
                        $transactionsCount += $this->createAdjustmentEntries($batch, $targetFinal, 'Tutup Bulan Otomatis', $closingDate, $header->id);
                        
                        // FASE 3: Mencatat PENYESUAIAN KELUAR (Jurnal Penutup).
                        $transactionsCount += $this->createAdjustmentEntries($batch, $targetFinal * -1, 'Tutup Bulan Otomatis', $closingDate, $header->id, 'Jurnal Penutup (Reversal)');
                        
                        // FASE 4: Mencatat MASUK (Jurnal Pembuka Bulan Depan).
                        $transactionsCount += $this->createOpeningPurchaseEntries($batch, $targetFinal, 'Tutup Bulan Otomatis', $openingDate, $header->id);
                    }
                }

                $this->recordAudit($obat, $sisaSebelum, 'Tutup Bulan Otomatis', $closingDate, $header->id);
            }

            DB::commit();
            \App\Models\AuditLog::catat('so.tutup_bulan', "Tutup Bulan periode {$periode->translatedFormat('F Y')}: {$remainingObats->count()} obat difinalkan tanpa perubahan stok", $header);
            return redirect()->route('transaksi.stock-opname.index')->with('success', "Tutup bulan untuk periode {$periode->translatedFormat('F Y')} berhasil. " . $remainingObats->count() . " obat sisa telah diproses secara otomatis.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saat proses Tutup Bulan SO: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            return redirect()->back()->withInput()->with('error', 'Gagal memproses Tutup Bulan: ' . $e->getMessage());
        }
    }

    /**
     * Download template Excel untuk import SO
     */
    public function downloadTemplate(Request $request)
    {
        $validated = $request->validate([
            'periode' => 'required|date_format:Y-m',
        ]);

        $periode = $validated['periode'];
        $periodeName = Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y');
        $filename = 'Template_Stock_Opname_' . str_replace(' ', '_', $periodeName) . '.xlsx';

        return Excel::download(new StockOpnameTemplateExport($periode), $filename);
    }

    /**
     * Form untuk upload file Excel import SO
     */
    public function importForm()
    {
        // Generate list periode seperti di create()
        $allAvailableObatIds = Obat::where('is_aktif', true)
            ->withSum(['batches as total_sisa_stok' => function($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->having('total_sisa_stok', '>', 0)
            ->pluck('id');

        $donePeriods = StockOpnameHeader::select('bulan', 'tahun')->get();
        $bulanTahun = [];
        $currentDate = Carbon::now()->startOfMonth(); // tgl 29-31 dikurangi bulan bisa meluber: dobel & ada bulan hilang

        for ($i = 0; $i <= 12; $i++) {
            $date = $currentDate->copy()->subMonths($i);
            $bulan = $date->month;
            $tahun = $date->year;
            $value = $date->format('Y-m');
            $label = $date->translatedFormat('F Y');

            $isPartiallyDone = $donePeriods->where('bulan', $bulan)->where('tahun', '==', $tahun)->isNotEmpty();
            $isFullyDone = false;

            if ($isPartiallyDone) {
                $remainingObatCount = Obat::whereIn('id', $allAvailableObatIds)
                    ->whereDoesntHave('batches.stockOpnames', function ($query) use ($tahun, $bulan) {
                        $query->whereYear('tanggal_opname', $tahun)->whereMonth('tanggal_opname', $bulan);
                    })
                    ->count();

                if ($remainingObatCount === 0) {
                    $isFullyDone = true;
                }
            }

            $bulanTahun[] = [
                'value' => $value,
                'label' => $label,
                'is_done' => $isPartiallyDone,
                'is_fully_done' => $isFullyDone,
                'disabled' => false, // Tetap bisa import meski sudah ada SO parsial
            ];
        }

        return view('transaksi.stock-opname.import', compact('bulanTahun'));
    }

    /**
     * Preview data dari Excel sebelum diproses
     */
    public function previewImport(Request $request)
    {
        $request->validate([
            'periode' => 'required|date_format:Y-m',
            'file' => 'required|mimes:xlsx,xls|max:5120', // Max 5MB
        ]);

        try {
            $periode = $request->periode;
            $file = $request->file('file');

            // Parse Excel
            $import = new StockOpnameImport($periode);
            Excel::import($import, $file);

            // Cek apakah ada error
            if ($import->hasErrors()) {
                $errors = $import->getErrors();
                return redirect()->back()
                    ->withInput()
                    ->with('import_errors', $errors)
                    ->with('error', 'Ditemukan ' . count($errors) . ' baris dengan kesalahan. Perbaiki dan upload ulang.');
            }

            $parsedData = $import->getParsedData();

            if (empty($parsedData)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Tidak ada data valid yang ditemukan di file Excel.');
            }

            // Encode data untuk pass via form (alternative to session)
            $encodedData = base64_encode(json_encode($parsedData));

            return view('transaksi.stock-opname.preview-import', [
                'data' => $parsedData,
                'periode' => $periode,
                'periodeName' => Carbon::createFromFormat('Y-m', $periode)->translatedFormat('F Y'),
                'encodedData' => $encodedData,
                'namaFile' => $file->getClientOriginalName(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error preview import SO: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }
    }

    /**
     * Proses import SO dari data yang sudah di-preview
     */
    public function processImport(Request $request)
    {
        // Validasi input
        $request->validate([
            'encoded_data' => 'required|string',
            'periode' => 'required|string',
        ]);

        try {
            // Decode data dari form
            $parsedData = json_decode(base64_decode($request->encoded_data), true);
            $periode = $request->periode;

            if (!$parsedData || !is_array($parsedData)) {
                return redirect()->route('transaksi.stock-opname.import')
                    ->with('error', 'Data tidak valid. Silakan upload ulang file Excel.');
            }
        } catch (\Exception $e) {
            return redirect()->route('transaksi.stock-opname.import')
                ->with('error', 'Data tidak valid. Silakan upload ulang file Excel.');
        }

        try {
            // Format data sesuai dengan format yang diharapkan oleh method process()
            $opnameData = [];
            foreach ($parsedData as $item) {
                $opnameData[] = [
                    'obat_id' => $item['obat_id'],
                    'stok_tercatat_sistem' => $item['stok_tercatat_sistem'],
                    'stok_fisik' => $item['stok_fisik'],
                    'catatan' => $item['catatan'],
                ];
            }

            // Buat request object untuk method process()
            $processRequest = new Request([
                'periode_so' => $periode,
                'opname_data' => $opnameData,
            ]);
            $this->sumberAudit = ' (import Excel: ' . (\Illuminate\Support\Str::limit((string) $request->nama_file, 150) ?: 'tanpa nama') . ')';

            // Panggil method process() yang sudah ada
            return $this->process($processRequest);

        } catch (\Exception $e) {
            Log::error('Error process import SO: ' . $e->getMessage());
            return redirect()->route('transaksi.stock-opname.import')
                ->with('error', 'Gagal memproses import: ' . $e->getMessage());
        }
    }
}
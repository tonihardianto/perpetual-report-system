<?php

namespace App\Services;

use App\Models\BatchObat;
use App\Models\StockOpname;
use App\Models\StockOpnameHeader;
use App\Models\TransaksiMutasi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Hapus semua data transaksi satu bulan (masuk, keluar, SO) dan kembalikan stok batch
 * ke kondisi akhir bulan sebelumnya. Harus urut mundur: hanya bulan terbaru yang boleh dihapus.
 */
class HapusTransaksiBulanan
{
    /**
     * Bulan yang punya data, terbaru dulu: ['2026-12' => ['label' => 'Desember 2026', 'transaksi' => 120, 'so' => true]].
     * Jurnal SO dihitung ke bulan SO-nya (jurnal pembuka bertanggal 1 bulan berikutnya).
     */
    public function daftarBulan(): Collection
    {
        $bulan = $this->mutasiNonSo()
            ->selectRaw("DATE_FORMAT(tanggal_transaksi, '%Y-%m') as ym, COUNT(*) as n")
            ->groupBy('ym')->pluck('n', 'ym')
            ->map(fn ($n) => ['transaksi' => (int) $n, 'so' => false]);

        $soMutasi = TransaksiMutasi::whereNotNull('stock_opname_header_id')
            ->selectRaw('stock_opname_header_id, COUNT(*) as n')->groupBy('stock_opname_header_id')->pluck('n', 'stock_opname_header_id');

        foreach (StockOpnameHeader::all() as $h) {
            $ym = sprintf('%04d-%02d', $h->tahun, $h->bulan);
            $bulan[$ym] = [
                'transaksi' => ($bulan[$ym]['transaksi'] ?? 0) + (int) ($soMutasi[$h->id] ?? 0),
                'so' => true,
            ];
        }

        return $bulan->sortKeysDesc()
            ->map(fn ($v, $ym) => $v + ['label' => Carbon::createFromFormat('Y-m-d', "$ym-01")->locale('id')->translatedFormat('F Y')]);
    }

    // Transaksi biasa, termasuk jurnal SO yang header-nya sudah tidak ada (mis. dihapus lewat "Hapus Stock Opname Saja").
    private function mutasiNonSo()
    {
        $headerIds = StockOpnameHeader::pluck('id');

        return TransaksiMutasi::where(fn ($q) => $q->whereNull('stock_opname_header_id')->orWhereNotIn('stock_opname_header_id', $headerIds));
    }

    /**
     * @return array{transaksi:int, batch:int, so:bool}
     */
    public function hapus(string $periode): array
    {
        $daftar = $this->daftarBulan();
        if (!$daftar->has($periode)) {
            throw new \DomainException('Tidak ada data transaksi pada periode tersebut.');
        }
        if ($daftar->keys()->first() !== $periode) {
            throw new \DomainException('Penghapusan harus urut dari bulan terbaru. Hapus dulu data ' . $daftar->first()['label'] . '.');
        }

        $awal = Carbon::createFromFormat('Y-m-d', "$periode-01")->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        return DB::transaction(function () use ($awal, $akhir) {
            $hasil = ['transaksi' => 0, 'batch' => 0, 'so' => false];
            $batchTersentuh = collect();

            // 1. SO bulan ini: kembalikan stok ke sebelum SO, hapus jurnal & riwayatnya (seperti rollback)
            $header = StockOpnameHeader::where('bulan', $awal->month)->where('tahun', $awal->year)->lockForUpdate()->first();
            if ($header) {
                $snapshots = DB::table('stock_opname_snapshots')->where('stock_opname_header_id', $header->id)->get();
                foreach ($snapshots as $snap) {
                    BatchObat::whereKey($snap->batch_id)->update(['sisa_stok' => $snap->sisa_stok_sebelum]);
                }
                $batchTersentuh = $batchTersentuh->merge($snapshots->pluck('batch_id'));
                $hasil['transaksi'] += TransaksiMutasi::where('stock_opname_header_id', $header->id)->delete();
                StockOpname::where('stock_opname_header_id', $header->id)->delete();
                DB::table('stock_opname_snapshots')->where('stock_opname_header_id', $header->id)->delete();
                $header->delete();
                $hasil['so'] = true;
            }
            // Riwayat SO lama (sebelum ada header) di bulan ini
            StockOpname::whereBetween('tanggal_opname', [$awal->toDateString(), $akhir->toDateString()])->delete();

            // 2. Transaksi masuk/keluar bulan ini: balik efeknya ke stok batch, lalu hapus
            $mutasi = $this->mutasiNonSo()
                ->whereBetween('tanggal_transaksi', [$awal, $akhir->copy()->endOfDay()]);
            foreach ((clone $mutasi)->selectRaw('batch_id, SUM(jumlah_unit) as total')->groupBy('batch_id')->get() as $row) {
                BatchObat::whereKey($row->batch_id)->decrement('sisa_stok', (int) $row->total);
                $batchTersentuh->push($row->batch_id);
            }
            $hasil['transaksi'] += $mutasi->delete();

            // 3. Stok tidak boleh negatif; batch tanpa transaksi tersisa (pembelian bulan ini) ikut dihapus
            $batchTersentuh = $batchTersentuh->unique()->values();
            $negatif = BatchObat::whereIn('id', $batchTersentuh)->where('sisa_stok', '<', 0)->with('obat')->first();
            if ($negatif) {
                throw new \DomainException("Stok batch {$negatif->nomor_batch} ({$negatif->obat?->nama_obat}) menjadi negatif. Data tidak konsisten, penghapusan dibatalkan.");
            }
            $hasil['batch'] = BatchObat::whereIn('id', $batchTersentuh)->where('sisa_stok', 0)->doesntHave('transaksiMutasi')->delete();

            return $hasil;
        });
    }
}

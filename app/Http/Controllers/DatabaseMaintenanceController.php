<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseMaintenanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        
        // Permission-based access control
        $this->middleware('permission:view database-maintenance')->only(['index']);
        $this->middleware('permission:backup database')->only(['backup']);
        $this->middleware('permission:delete backup')->only(['deleteBackup']);
        $this->middleware('permission:truncate transactions')->only(['truncateTransactions', 'truncateMutasiOnly', 'truncateStockOpnameOnly', 'hapusBulan']);
        $this->middleware('permission:truncate master-data')->only(['truncateMasterObat']);
        $this->middleware('permission:reset all-data')->only(['truncateAll']);
    }

    /**
     * Menampilkan halaman konfirmasi truncate
     */
    public function index()
    {
        // Hitung jumlah record di setiap tabel
        $stats = [
            'transaksi_mutasi' => DB::table('transaksi_mutasi')->count(),
            'stock_opname' => DB::table('stock_opname')->count(),
            'stock_opname_header' => DB::table('stock_opname_headers')->count(),
            'batch_obat' => DB::table('batch_obat')->count(),
            'obat' => DB::table('obat')->count(),
        ];

        // List backup files yang tersedia
        $backupPath = storage_path('app/backups');
        $backups = [];
        
        if (file_exists($backupPath)) {
            $files = glob($backupPath . '/*.sql');
            foreach ($files as $file) {
                $backups[] = [
                    'name' => basename($file),
                    'path' => $file,
                    'size' => $this->formatBytes(filesize($file)),
                    'date' => date('Y-m-d H:i:s', filemtime($file)),
                ];
            }
            // Sort by date descending
            usort($backups, function($a, $b) {
                return strtotime($b['date']) - strtotime($a['date']);
            });
        }

        $bulanTransaksi = app(\App\Services\HapusTransaksiBulanan::class)->daftarBulan();

        return view('admin.maintenance.index', compact('stats', 'backups', 'bulanTransaksi'));
    }

    /**
     * Helper untuk format ukuran file
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Backup database ke file SQL
     */
    public function backup(Request $request)
    {
        try {
            // Create backup directory if not exists
            $backupPath = storage_path('app/backups');
            if (!file_exists($backupPath)) {
                mkdir($backupPath, 0755, true);
            }

            $filename = 'backup_' . date('Y-m-d_His') . '.sql';
            $filepath = $backupPath . '/' . $filename;

            // Get database config
            $dbHost = config('database.connections.mysql.host');
            $dbName = config('database.connections.mysql.database');
            $dbUser = config('database.connections.mysql.username');
            $dbPass = config('database.connections.mysql.password');

            // Build mysqldump command with GTID disabled for portability
            $command = sprintf(
                'mysqldump --host=%s --user=%s --password=%s --set-gtid-purged=OFF --single-transaction --no-tablespaces %s > %s',
                escapeshellarg($dbHost),
                escapeshellarg($dbUser),
                escapeshellarg($dbPass),
                escapeshellarg($dbName),
                escapeshellarg($filepath)
            );

            // Execute backup
            exec($command, $output, $returnVar);

            if ($returnVar !== 0 || !file_exists($filepath)) {
                throw new \Exception('Backup failed. Command returned: ' . $returnVar);
            }

            Log::info('Database backup created by user: ' . auth()->user()->name . ' - File: ' . $filename);
            \App\Models\AuditLog::catat('maintenance.backup', "Backup database dibuat: $filename");

            // Check if request expects JSON (AJAX)
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Backup database berhasil dibuat!',
                    'filename' => $filename,
                    'size' => $this->formatBytes(filesize($filepath))
                ]);
            }

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ Backup database berhasil dibuat: ' . $filename . ' (' . $this->formatBytes(filesize($filepath)) . ')');

        } catch (\Exception $e) {
            Log::error('Error creating backup: ' . $e->getMessage());
            
            // Check if request expects JSON (AJAX)
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal membuat backup: ' . $e->getMessage());
        }
    }

    /**
     * Download backup file
     */
    public function downloadBackup($filename)
    {
        $filepath = storage_path('app/backups/' . $filename);
        
        if (!file_exists($filepath)) {
            return redirect()
                ->back()
                ->with('error', '❌ File backup tidak ditemukan!');
        }

        Log::info('Backup downloaded by user: ' . auth()->user()->name . ' - File: ' . $filename);

        return response()->download($filepath);
    }

    /**
     * Delete backup file
     */
    public function deleteBackup($filename)
    {
        try {
            $filepath = storage_path('app/backups/' . $filename);
            
            if (!file_exists($filepath)) {
                throw new \Exception('File backup tidak ditemukan!');
            }

            unlink($filepath);
            
            Log::info('Backup deleted by user: ' . auth()->user()->name . ' - File: ' . $filename);
            \App\Models\AuditLog::catat('maintenance.hapus_backup', "File backup dihapus: $filename");

            // Check if request expects JSON (AJAX)
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'File backup berhasil dihapus!'
                ]);
            }

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ File backup berhasil dihapus!');

        } catch (\Exception $e) {
            Log::error('Error deleting backup: ' . $e->getMessage());
            
            // Check if request expects JSON (AJAX)
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus backup: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal menghapus backup: ' . $e->getMessage());
        }
    }

    /**
     * Melakukan truncate semua tabel transaksi
     */
    public function truncateTransactions(Request $request)
    {
        // Validasi konfirmasi dari user
        $request->validate([
            'confirmation' => 'required|in:HAPUS SEMUA DATA',
        ], [
            'confirmation.required' => 'Anda harus mengetik konfirmasi untuk melanjutkan.',
            'confirmation.in' => 'Konfirmasi tidak sesuai. Ketik "HAPUS SEMUA DATA" dengan benar.',
        ]);

        DB::beginTransaction();
        try {
            // Disable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // Truncate tabel-tabel transaksi secara berurutan
            DB::table('transaksi_mutasi')->delete();
            Log::info('Table transaksi_mutasi truncated by user: ' . auth()->user()->name);

            DB::table('stock_opname')->delete();
            Log::info('Table stock_opname truncated by user: ' . auth()->user()->name);

            DB::table('stock_opname_headers')->delete();
            DB::table('stock_opname_snapshots')->delete();
            Log::info('Table stock_opname_header truncated by user: ' . auth()->user()->name);

            // Reset stok di batch_obat (set sisa_stok = stok_awal)
            DB::table('batch_obat')->update([
                'sisa_stok' => DB::raw('stok_awal'),
                'updated_at' => now()
            ]);
            Log::info('Batch obat stock reset by user: ' . auth()->user()->name);
            \App\Models\AuditLog::catat('maintenance.hapus_semua_transaksi', 'Semua data transaksi & SO dihapus, stok batch direset ke stok awal');

            // Enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            DB::commit();

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ Semua data transaksi berhasil dihapus dan stok batch direset ke stok awal!');

        } catch (\Exception $e) {
            DB::rollBack();
            
            // Enable foreign key checks jika terjadi error
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            Log::error('Error truncating transactions: ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal menghapus data: ' . $e->getMessage());
        }
    }

    /**
     * Hapus semua data transaksi satu bulan (urut dari bulan terbaru) dan kembalikan stok.
     */
    public function hapusBulan(Request $request, \App\Services\HapusTransaksiBulanan $service)
    {
        $request->validate(['periode' => 'required|date_format:Y-m']);
        $periode = $request->periode;

        if ($request->confirmation !== "HAPUS $periode") {
            return back()->with('error', "Konfirmasi tidak sesuai. Ketik \"HAPUS $periode\" dengan benar.");
        }

        try {
            $hasil = $service->hapus($periode);
        } catch (\DomainException $e) {
            return back()->with('error', '❌ ' . $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Error hapus transaksi bulan ' . $periode . ': ' . $e->getMessage());
            return back()->with('error', '❌ Gagal menghapus data: ' . $e->getMessage());
        }

        Log::info("Transaksi periode $periode dihapus oleh " . auth()->user()->name, $hasil);
        \App\Models\AuditLog::catat('maintenance.hapus_bulan', "Data periode $periode dihapus: {$hasil['transaksi']} transaksi, {$hasil['batch']} batch" . ($hasil['so'] ? ', termasuk SO' : ''));

        return redirect()->route('admin.maintenance.index')->with('success', "✅ Data periode $periode dihapus: {$hasil['transaksi']} transaksi, {$hasil['batch']} batch"
            . ($hasil['so'] ? ', termasuk Stock Opname' : '') . '. Stok dikembalikan ke kondisi akhir bulan sebelumnya.');
    }

    /**
     * Truncate hanya tabel transaksi mutasi
     */
    public function truncateMutasiOnly(Request $request)
    {
        $request->validate([
            'confirmation' => 'required|in:HAPUS MUTASI',
        ], [
            'confirmation.required' => 'Anda harus mengetik konfirmasi untuk melanjutkan.',
            'confirmation.in' => 'Konfirmasi tidak sesuai. Ketik "HAPUS MUTASI" dengan benar.',
        ]);

        DB::beginTransaction();
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            
            DB::table('transaksi_mutasi')->delete();
            Log::info('Table transaksi_mutasi truncated (only) by user: ' . auth()->user()->name);
            \App\Models\AuditLog::catat('maintenance.hapus_mutasi', 'Semua transaksi mutasi dihapus');
            
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            DB::commit();

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ Data transaksi mutasi berhasil dihapus!');

        } catch (\Exception $e) {
            DB::rollBack();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            Log::error('Error truncating mutasi: ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal menghapus data: ' . $e->getMessage());
        }
    }

    /**
     * Truncate hanya tabel stock opname
     */
    public function truncateStockOpnameOnly(Request $request)
    {
        $request->validate([
            'confirmation' => 'required|in:HAPUS STOCK OPNAME',
        ], [
            'confirmation.required' => 'Anda harus mengetik konfirmasi untuk melanjutkan.',
            'confirmation.in' => 'Konfirmasi tidak sesuai. Ketik "HAPUS STOCK OPNAME" dengan benar.',
        ]);

        DB::beginTransaction();
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            
            DB::table('stock_opname')->delete();
            DB::table('stock_opname_headers')->delete();
            DB::table('stock_opname_snapshots')->delete();
            Log::info('Stock opname tables truncated by user: ' . auth()->user()->name);
            \App\Models\AuditLog::catat('maintenance.hapus_so', 'Semua data stock opname dihapus');
            
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            DB::commit();

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ Data stock opname berhasil dihapus!');

        } catch (\Exception $e) {
            DB::rollBack();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            Log::error('Error truncating stock opname: ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal menghapus data: ' . $e->getMessage());
        }
    }

    /**
     * Truncate tabel master obat dan batch obat
     */
    public function truncateMasterObat(Request $request)
    {
        $request->validate([
            'confirmation' => 'required|in:HAPUS MASTER OBAT',
        ], [
            'confirmation.required' => 'Anda harus mengetik konfirmasi untuk melanjutkan.',
            'confirmation.in' => 'Konfirmasi tidak sesuai. Ketik "HAPUS MASTER OBAT" dengan benar.',
        ]);

        DB::beginTransaction();
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            
            // Truncate batch obat terlebih dahulu (foreign key)
            DB::table('batch_obat')->delete();
            Log::info('Table batch_obat truncated by user: ' . auth()->user()->name);
            
            // Truncate master obat
            DB::table('obat')->delete();
            Log::info('Table obat (master) truncated by user: ' . auth()->user()->name);
            \App\Models\AuditLog::catat('maintenance.hapus_master', 'Semua master obat & batch dihapus');
            
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            DB::commit();

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ Data master obat dan batch obat berhasil dihapus!');

        } catch (\Exception $e) {
            DB::rollBack();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            Log::error('Error truncating master obat: ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal menghapus data: ' . $e->getMessage());
        }
    }

    /**
     * Truncate semua tabel (Full Reset) - untuk implementasi client baru
     */
    public function truncateAll(Request $request)
    {
        $request->validate([
            'confirmation' => 'required|in:RESET SEMUA',
        ], [
            'confirmation.required' => 'Anda harus mengetik konfirmasi untuk melanjutkan.',
            'confirmation.in' => 'Konfirmasi tidak sesuai. Ketik "RESET SEMUA" dengan benar.',
        ]);

        DB::beginTransaction();
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            
            // Truncate semua tabel transaksi
            DB::table('transaksi_mutasi')->delete();
            DB::table('stock_opname')->delete();
            DB::table('stock_opname_headers')->delete();
            DB::table('stock_opname_snapshots')->delete();
            
            // Truncate batch obat dan master obat
            DB::table('batch_obat')->delete();
            DB::table('obat')->delete();
            
            Log::info('Full database reset (all tables) by user: ' . auth()->user()->name);
            \App\Models\AuditLog::catat('maintenance.reset_total', 'Reset total: semua obat, batch, transaksi & SO dihapus');
            
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            DB::commit();

            return redirect()
                ->route('admin.maintenance.index')
                ->with('success', '✅ Semua data berhasil dihapus! Sistem siap untuk implementasi client baru.');

        } catch (\Exception $e) {
            DB::rollBack();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            
            Log::error('Error full reset: ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', '❌ Gagal melakukan reset: ' . $e->getMessage());
        }
    }
}

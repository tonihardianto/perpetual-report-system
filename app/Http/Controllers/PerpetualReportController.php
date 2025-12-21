<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\TransaksiMutasi;
use App\Exports\LaporanPerpetualExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerpetualReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function index(Request $request)
    {
        $tahun = $request->input('tahun', date('Y'));
        $obatIds = $request->input('obat_id', []);
        
        // Get selected obats for displaying in select2
        $selectedObats = [];
        if (!empty($obatIds)) {
            $selectedObats = Obat::whereIn('id', $obatIds)->get();
        }
        
        $obats = Obat::orderBy('nama_obat')->get();
        $reportData = [];

        // Generate report jika ada parameter tahun atau obat_id
        if ($request->has('tahun') || $request->has('obat_id')) {
            $reportData = $this->reportService->generatePerpetualReport((int)$tahun, $obatIds);
            \Log::info('Report Data:', ['count' => count($reportData), 'sample' => !empty($reportData) ? $reportData[0] : null]);
        }

        // Generate years dynamically from earliest to latest transaction year
        $minYear = TransaksiMutasi::selectRaw('MIN(YEAR(tanggal_transaksi)) as min_year')->value('min_year') ?? date('Y');
        $maxYear = TransaksiMutasi::selectRaw('MAX(YEAR(tanggal_transaksi)) as max_year')->value('max_year') ?? date('Y');
        $years = range($maxYear, $minYear); // Descending order (newest first)
        
        return view('laporan.perpetual.index', compact('reportData', 'obats', 'tahun', 'years', 'obatIds', 'selectedObats'));
    }

    public function export(Request $request)
    {
        $tahun = $request->input('tahun', date('Y'));
        $obatIds = $request->input('obat_id', []);

        // Ambil data yang sama dengan yang ditampilkan di halaman
        $reportData = $this->reportService->generatePerpetualReport((int)$tahun, $obatIds);

        $fileName = 'Laporan_Perpetual_' . $tahun . '.xlsx';
        return Excel::download(new LaporanPerpetualExport($reportData, $tahun), $fileName);
    }
}
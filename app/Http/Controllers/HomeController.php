<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        if (view()->exists($request->path())) {
            return view($request->path());
        }
        return abort(404);
    }

    public function root()
    {
        // Key Metrics
        $totalObatAktif = \App\Models\Obat::where('is_aktif', true)->count();
        $totalStok = \App\Models\BatchObat::sum('sisa_stok');
        $totalNilaiInventory = \App\Models\BatchObat::selectRaw('SUM(sisa_stok * harga_beli_per_satuan) as total')
            ->value('total') ?? 0;
        
        // Obat yang akan expired dalam 30 hari
        $obatAkanExpired = \App\Models\BatchObat::where('sisa_stok', '>', 0)
            ->whereBetween('tanggal_ed', [now(), now()->addDays(30)])
            ->count();

        // Recent Activities - 5 transaksi terakhir
        $recentTransactions = \App\Models\TransaksiMutasi::with('batch.obat')
            ->orderBy('tanggal_transaksi', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        // Obat dengan stok minimum (stok < 10 unit)
        $obatStokMinimum = \App\Models\Obat::where('is_aktif', true)
            ->withSum(['batches as total_stok' => function($q) {
                $q->where('sisa_stok', '>', 0);
            }], 'sisa_stok')
            ->having('total_stok', '<', 10)
            ->having('total_stok', '>', 0)
            ->orderBy('total_stok', 'asc')
            ->take(5)
            ->get();

        // Obat yang sudah expired atau akan expired dalam 30 hari (untuk alert)
        $alertExpired = \App\Models\BatchObat::where('sisa_stok', '>', 0)
            ->where('tanggal_ed', '<=', now()->addDays(30))
            ->with('obat')
            ->orderBy('tanggal_ed', 'asc')
            ->take(5)
            ->get();

        // Chart data - Transaksi 7 hari terakhir
        $chartData = [];
        $categories = [];
        $seriesMasuk = [];
        $seriesKeluar = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $categories[] = $date->format('d M');
            
            $masuk = \App\Models\TransaksiMutasi::whereDate('tanggal_transaksi', $date)
                ->where('tipe_transaksi', 'MASUK')
                ->sum('jumlah_unit');
            $seriesMasuk[] = $masuk;
            
            $keluar = \App\Models\TransaksiMutasi::whereDate('tanggal_transaksi', $date)
                ->where('tipe_transaksi', 'KELUAR')
                ->sum('jumlah_unit');
            $seriesKeluar[] = abs($keluar);
        }

        return view('pages-starter', compact(
            'totalObatAktif',
            'totalStok',
            'totalNilaiInventory',
            'obatAkanExpired',
            'recentTransactions',
            'obatStokMinimum',
            'alertExpired',
            'categories',
            'seriesMasuk',
            'seriesKeluar'
        ));
    }

    /*Language Translation*/
    public function lang($locale)
    {
        if ($locale) {
            App::setLocale($locale);
            Session::put('lang', $locale);
            Session::save();
            return redirect()->back()->with('locale', $locale);
        } else {
            return redirect()->back();
        }
    }

    public function updateProfile(Request $request, $id)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        $user = User::find($id);
        $user->name = $request->get('name');
        $user->email = $request->get('email');

        if ($request->file('avatar')) {
            $avatar = $request->file('avatar');
            $avatarName = time() . '.' . $avatar->getClientOriginalExtension();
            $avatarPath = public_path('/images/');
            $avatar->move($avatarPath, $avatarName);
            $user->avatar =  $avatarName;
        }

        $user->update();
        if ($user) {
            Session::flash('message', 'User Details Updated successfully!');
            Session::flash('alert-class', 'alert-success');
            // return response()->json([
            //     'isSuccess' => true,
            //     'Message' => "User Details Updated successfully!"
            // ], 200); // Status code here
            return redirect()->back();
        } else {
            Session::flash('message', 'Something went wrong!');
            Session::flash('alert-class', 'alert-danger');
            // return response()->json([
            //     'isSuccess' => true,
            //     'Message' => "Something went wrong!"
            // ], 200); // Status code here
            return redirect()->back();

        }
    }

    public function updatePassword(Request $request, $id)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (!(Hash::check($request->get('current_password'), Auth::user()->password))) {
            return response()->json([
                'isSuccess' => false,
                'Message' => "Your Current password does not matches with the password you provided. Please try again."
            ], 200); // Status code
        } else {
            $user = User::find($id);
            $user->password = Hash::make($request->get('password'));
            $user->update();
            if ($user) {
                Session::flash('message', 'Password updated successfully!');
                Session::flash('alert-class', 'alert-success');
                return response()->json([
                    'isSuccess' => true,
                    'Message' => "Password updated successfully!"
                ], 200); // Status code here
            } else {
                Session::flash('message', 'Something went wrong!');
                Session::flash('alert-class', 'alert-danger');
                return response()->json([
                    'isSuccess' => true,
                    'Message' => "Something went wrong!"
                ], 200); // Status code here
            }
        }
    }
}

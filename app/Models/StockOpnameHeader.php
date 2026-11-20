<?php

// app/Models/StockOpnameHeader.php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class StockOpnameHeader extends Model
{
    // Tambahkan semua kolom yang diizinkan untuk diisi secara massal di sini
    protected $guarded = ['id'];
    /* protected $fillable = [
        'bulan',
        'tahun',
        'status',
        'tanggal_so_dilakukan',
    ]; */
    
    // Optional: Jika Anda ingin memformat tanggal
    protected $casts = [
        'tanggal_so_dilakukan' => 'datetime',
    ];

    /**
     * Alasan SO periode ini tidak boleh di-rollback, atau null jika boleh.
     */
    public function rollbackBlocker(): ?string
    {
        if (!TransaksiMutasi::where('stock_opname_header_id', $this->id)->exists()) {
            return 'Data SO lama (sebelum fitur rollback) tidak bisa di-rollback karena tidak punya snapshot stok.';
        }

        $akhirPeriode = Carbon::create($this->tahun, $this->bulan)->endOfMonth()->endOfDay();

        $soBerikutnya = static::where('tahun', '>', $this->tahun)
            ->orWhere(fn ($q) => $q->where('tahun', $this->tahun)->where('bulan', '>', $this->bulan))
            ->exists();
        if ($soBerikutnya) {
            return 'Sudah ada SO pada periode setelahnya. Rollback periode tersebut terlebih dahulu.';
        }

        $transaksiLain = fn () => TransaksiMutasi::where(
            fn ($q) => $q->whereNull('stock_opname_header_id')->orWhere('stock_opname_header_id', '!=', $this->id)
        );

        if ($transaksiLain()->where('tanggal_transaksi', '>', $akhirPeriode)->exists()) {
            return 'Sudah ada transaksi pada bulan setelah periode ini.';
        }

        if ($transaksiLain()->where('created_at', '>', $this->created_at)->exists()) {
            return 'Ada transaksi lain yang dicatat setelah SO ini dibuat. Rollback akan menghapus pengaruhnya pada stok.';
        }

        return null;
    }
}

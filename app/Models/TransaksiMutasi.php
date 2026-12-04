<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransaksiMutasi extends Model
{
    use HasFactory;

    protected $table = 'transaksi_mutasi';
    protected $guarded = ['id'];
    protected $casts = [
        'tanggal_transaksi' => 'datetime',
        'tipe_transaksi' => 'string',
    ];

    protected static function booted()
    {
        // Bulan yang sudah di-SO terkunci; hanya jurnal SO sendiri (punya header) yang boleh masuk.
        static::creating(function (self $trx) {
            if ($trx->stock_opname_header_id) return;

            $tgl = $trx->tanggal_transaksi ?? now();
            if (StockOpnameHeader::where('bulan', $tgl->month)->where('tahun', $tgl->year)->exists()) {
                throw new \DomainException('Periode ' . $tgl->translatedFormat('F Y')
                    . ' sudah di-SO, tidak boleh ada transaksi bertanggal di bulan tersebut.');
            }
        });
    }

    public function batch()
    {
        return $this->belongsTo(BatchObat::class);
    }
}
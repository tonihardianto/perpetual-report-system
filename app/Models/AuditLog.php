<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];
    protected $casts = ['perubahan' => 'array', 'created_at' => 'datetime'];

    // Kategori = bagian depan 'aksi' (transaksi.masuk -> transaksi)
    public const KATEGORI = [
        'auth' => 'Login',
        'transaksi' => 'Transaksi',
        'so' => 'Stock Opname',
        'obat' => 'Master Obat',
        'user' => 'User',
        'role' => 'Role',
        'maintenance' => 'Database Maintenance',
    ];

    // Kolom yang nilainya tidak boleh tersimpan di log
    private const RAHASIA = ['password'];
    private const ABAIKAN = ['created_at', 'updated_at', 'remember_token'];

    public static function catat(string $aksi, string $deskripsi, ?Model $subject = null, ?array $perubahan = null, Model|string|null $pelaku = null): void
    {
        // Audit log tidak boleh menggagalkan aksi utama (mis. transaksi apotek)
        try {
            // $pelaku: user (saat event Login, auth()->user() belum terisi) atau nama untuk tamu
            $user = $pelaku instanceof Model ? $pelaku : auth()->user();
            static::create([
                'user_id' => $user?->id,
                'user_name' => is_string($pelaku) ? $pelaku : ($user?->username ?? $user?->name),
                'aksi' => $aksi,
                'deskripsi' => $deskripsi,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'perubahan' => $perubahan ?: null,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error("Gagal menulis audit log [$aksi]: " . $e->getMessage());
        }
    }

    /**
     * Daftar perubahan kolom {"kolom": {"lama": x, "baru": y}} dari dua array atribut.
     */
    public static function selisih(array $lama, array $baru): array
    {
        $hasil = [];
        foreach (array_diff(array_unique(array_merge(array_keys($lama), array_keys($baru))), self::ABAIKAN) as $kolom) {
            $l = $lama[$kolom] ?? null;
            $b = $baru[$kolom] ?? null;
            if ((string) $l === (string) $b) continue;
            $hasil[$kolom] = in_array($kolom, self::RAHASIA)
                ? ['lama' => $l === null ? null : '••••', 'baru' => $b === null ? null : '(diubah)']
                : ['lama' => $l, 'baru' => $b];
        }

        return $hasil;
    }

    public function getKategoriAttribute(): string
    {
        return self::KATEGORI[strtok($this->aksi, '.')] ?? $this->aksi;
    }
}

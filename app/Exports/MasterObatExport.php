<?php

namespace App\Exports;

use App\Models\Obat;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

// Heading sengaja sama dengan format ObatsImport agar file bisa di-import ulang.
class MasterObatExport implements FromQuery, WithHeadings, WithMapping, WithStrictNullComparison, ShouldAutoSize
{
    public function __construct(protected ?string $search = null)
    {
    }

    public function query()
    {
        return Obat::query()
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('kode_obat', 'like', "%{$this->search}%")
                ->orWhere('nama_obat', 'like', "%{$this->search}%")))
            ->orderBy('nama_obat');
    }

    public function headings(): array
    {
        return ['kode_obat', 'nama_obat', 'satuan_terkecil', 'tipe', 'is_aktif'];
    }

    public function map($obat): array
    {
        return [$obat->kode_obat, $obat->nama_obat, $obat->satuan_terkecil, $obat->tipe, $obat->is_aktif ? 1 : 0];
    }
}

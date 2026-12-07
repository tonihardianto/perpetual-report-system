@extends('layouts.master')
@section('title') Pratinjau Tutup Bulan @endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                <h4 class="mb-sm-0">Pratinjau Tutup Bulan {{ $periodeName }}</h4>
            </div>
        </div>
    </div>

    <div class="card border-warning">
        <div class="card-body">
            <div class="row g-3 mb-3 text-center">
                <div class="col-md-4"><div class="border rounded p-2"><div class="text-muted small">Sudah di-SO</div><div class="fs-4 fw-bold text-success">{{ number_format($sudahSo) }} obat</div></div></div>
                <div class="col-md-4"><div class="border rounded p-2"><div class="text-muted small">Akan difinalkan</div><div class="fs-4 fw-bold text-warning">{{ number_format($obats->count()) }} obat</div></div></div>
                <div class="col-md-4"><div class="border rounded p-2"><div class="text-muted small">Total</div><div class="fs-4 fw-bold">{{ number_format($sudahSo + $obats->count()) }} obat</div></div></div>
            </div>

            <div class="alert alert-warning">
                Tutup Bulan akan memfinalkan <strong>{{ number_format($obats->count()) }} obat</strong>
                (total {{ number_format($obats->sum('total_stok')) }} unit) yang belum di-SO pada {{ $periodeName }},
                dengan asumsi stok fisik <strong>sama</strong> dengan stok sistem (stok tidak berubah).
                Setelah itu periode ini <strong>terkunci</strong>: tidak bisa ada transaksi bertanggal di bulan tersebut.
                Obat yang stok fisiknya berbeda sebaiknya di-SO dulu sebelum menutup bulan.
            </div>

            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                <table class="table table-sm table-bordered table-striped mb-0">
                    <thead class="table-light" style="position: sticky; top: 0;">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Kode</th>
                            <th>Nama Obat</th>
                            <th>Satuan</th>
                            <th class="text-end">Stok Sistem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($obats as $obat)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $obat->kode_obat }}</td>
                                <td>{{ $obat->nama_obat }}</td>
                                <td>{{ $obat->satuan_terkecil }}</td>
                                <td class="text-end">{{ number_format($obat->total_stok) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('transaksi.stock-opname.closeMonth') }}" class="mt-3 d-flex gap-2">
                @csrf
                <input type="hidden" name="periode" value="{{ $periode }}">
                <a href="{{ route('transaksi.stock-opname.create') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-warning"><i class="ri-archive-line align-bottom me-1"></i> Konfirmasi Tutup Bulan</button>
            </form>
        </div>
    </div>
</div>
@endsection

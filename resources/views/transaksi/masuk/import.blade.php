@extends('layouts.master')
@section('title') Import Transaksi Masuk dari Excel @endsection
@section('css')
    <style>
        .info-box {
            background-color: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .error-box {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .error-item {
            margin-bottom: 0.5rem;
        }
    </style>
@endsection
@section('content')
@component('components.breadcrumb')
    @slot('li_1') Transaksi @endslot
    @slot('li_2') <a href="{{ route('transaksi.masuk.create') }}">Transaksi Masuk</a> @endslot
    @slot('title') Import Transaksi Masuk dari Excel @endslot
@endcomponent

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-file-excel-2-line me-2"></i>Import Transaksi Masuk dari Excel
                </h4>

                <!-- Info Box -->
                <div class="info-box">
                    <h6 class="mb-2"><i class="ri-information-line me-1"></i>Petunjuk Import:</h6>
                    <ol class="mb-0" style="padding-left: 1.2rem;">
                        <li>Download template Excel</li>
                        <li>Isi kolom yang berwarna <span class="badge bg-warning text-dark">kuning</span>:
                            <ul>
                                <li><strong>Nomor Batch</strong> - Nomor batch dari supplier</li>
                                <li><strong>Tanggal ED</strong> - Format: YYYY-MM-DD (contoh: 2027-12-31)</li>
                                <li><strong>Jumlah</strong> - Jumlah unit yang diterima</li>
                                <li><strong>Harga per Unit</strong> - Harga beli per satuan terkecil</li>
                            </ul>
                        </li>
                        <li>Isi kolom <span class="badge bg-success">hijau</span> (opsional): <strong>Tanggal Masuk</strong> dan <strong>No. Faktur</strong> per baris,
                            sehingga satu file bisa memuat beberapa faktur dan tanggal. Jika dikosongkan, dipakai isian di form ini</li>
                        <li>Upload file Excel yang sudah diisi</li>
                        <li>Preview data sebelum diproses</li>
                    </ol>
                </div>

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('import_errors'))
                    <div class="error-box">
                        <h6 class="text-danger mb-2">
                            <i class="ri-error-warning-line me-1"></i>Error pada File Excel:
                        </h6>
                        <div style="max-height: 300px; overflow-y: auto;">
                            @foreach(session('import_errors') as $error)
                                <div class="error-item">
                                    <strong>Baris {{ $error['row'] }}</strong> (Kode: {{ $error['kode_obat'] }}, Batch: {{ $error['batch'] }}):
                                    <ul class="mb-1" style="padding-left: 1.2rem;">
                                        @foreach($error['errors'] as $msg)
                                            <li>{{ $msg }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('transaksi.masuk.previewImport') }}" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="row mb-4">
                        <!-- Tanggal Masuk -->
                        <div class="col-md-6">
                            <label for="tanggal_masuk" class="form-label">
                                Tanggal Masuk (bawaan)
                            </label>
                            <input type="date" 
                                   name="tanggal_masuk" 
                                   id="tanggal_masuk" 
                                   class="form-control @error('tanggal_masuk') is-invalid @enderror"
                                   value="{{ old('tanggal_masuk') }}">
                            <div class="form-text">Dipakai untuk baris yang kolom Tanggal Masuk-nya kosong.</div>
                            @error('tanggal_masuk')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Nomor Referensi -->
                        <div class="col-md-6">
                            <label for="referensi" class="form-label">
                                Nomor Referensi / Faktur (bawaan)
                            </label>
                            <input type="text" 
                                   name="referensi" 
                                   id="referensi" 
                                   class="form-control @error('referensi') is-invalid @enderror"
                                   value="{{ old('referensi') }}"
                                   placeholder="Contoh: FAK-2026-001">
                            <div class="form-text">Dipakai untuk baris yang kolom No. Faktur-nya kosong.</div>
                            @error('referensi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Download Template -->
                    <div class="mb-4">
                        <label class="form-label">Download Template Excel</label>
                        <div class="d-grid">
                            <a href="{{ route('transaksi.masuk.downloadTemplate') }}" class="btn btn-success">
                                <i class="ri-download-2-line me-1"></i>Download Template Excel
                            </a>
                        </div>
                        <div class="form-text">
                            Template berisi daftar obat dengan kolom yang perlu diisi
                        </div>
                    </div>

                    <hr>

                    <!-- Upload File -->
                    <div class="mb-4">
                        <label for="file" class="form-label">
                            Upload File Excel <span class="text-danger">*</span>
                        </label>
                        <input type="file" 
                               name="file" 
                               id="file" 
                               class="form-control @error('file') is-invalid @enderror" 
                               accept=".xlsx,.xls" 
                               required>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Format: .xlsx atau .xls, Maksimal 5MB
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('transaksi.masuk.create') }}" class="btn btn-light">
                            <i class="ri-arrow-left-line me-1"></i>Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="ri-eye-line me-1"></i>Preview Data
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ URL::asset('build/js/app.js') }}"></script>
@endsection

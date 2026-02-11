@extends('layouts.master')
@section('title') Import Stock Opname dari Excel @endsection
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
    @slot('li_2') <a href="{{ route('transaksi.stock-opname.index') }}">Riwayat Input Sisa Stock</a> @endslot
    @slot('title') Import Stock Opname dari Excel @endslot
@endcomponent

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-file-excel-2-line me-2"></i>Import Stock Opname dari Excel
                </h4>

                <!-- Info Box -->
                <div class="info-box">
                    <h6 class="mb-2"><i class="ri-information-line me-1"></i>Petunjuk Import:</h6>
                    <ol class="mb-0" style="padding-left: 1.2rem;">
                        <li>Pilih periode stock opname</li>
                        <li>Download template Excel yang sudah berisi daftar obat</li>
                        <li>Isi kolom <strong>"Stok Fisik"</strong> sesuai hasil perhitungan fisik</li>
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
                                    <strong>Baris {{ $error['row'] }}</strong> (Kode: {{ $error['kode_obat'] }}):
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

                <form method="POST" action="{{ route('transaksi.stock-opname.previewImport') }}" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- Pilih Periode -->
                    <div class="mb-4">
                        <label for="periode" class="form-label">
                            Periode Stock Opname <span class="text-danger">*</span>
                        </label>
                        <select name="periode" id="periode" class="form-select @error('periode') is-invalid @enderror" required>
                            <option value="">-- Pilih Bulan & Tahun --</option>
                            @foreach ($bulanTahun as $period)
                                <option value="{{ $period['value'] }}" 
                                        @if(old('periode') == $period['value']) selected @endif>
                                    {{ $period['label'] }}
                                    @if ($period['is_fully_done'])
                                        (SELESAI PENUH)
                                    @elseif ($period['is_done'])
                                        (SUDAH DIKERJAKAN SEBAGIAN)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('periode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            <i class="ri-information-line"></i> Pilih periode untuk melihat obat yang perlu di-SO
                        </div>
                    </div>

                    <!-- Download Template -->
                    <div class="mb-4">
                        <label class="form-label">Download Template Excel</label>
                        <div class="d-grid">
                            <button type="button" id="btnDownloadTemplate" class="btn btn-success" disabled>
                                <i class="ri-download-2-line me-1"></i>Download Template Excel
                            </button>
                        </div>
                        <div class="form-text">
                            Template berisi daftar obat yang belum di-SO pada periode tersebut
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
                        <a href="{{ route('transaksi.stock-opname.index') }}" class="btn btn-light">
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
<script>
    // Enable download button when periode is selected
    document.getElementById('periode').addEventListener('change', function() {
        const periode = this.value;
        const btnDownload = document.getElementById('btnDownloadTemplate');
        
        if (periode) {
            btnDownload.disabled = false;
            btnDownload.onclick = function() {
                window.location.href = '{{ route("transaksi.stock-opname.downloadTemplate") }}?periode=' + periode;
            };
        } else {
            btnDownload.disabled = true;
        }
    });

    // Auto-trigger download button if periode already selected (from old input)
    window.addEventListener('DOMContentLoaded', function() {
        const periode = document.getElementById('periode').value;
        if (periode) {
            document.getElementById('periode').dispatchEvent(new Event('change'));
        }
    });
</script>
@endsection

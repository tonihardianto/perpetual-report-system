@extends('layouts.master')
@section('title') Preview Import Stock Opname @endsection
@section('css')
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .summary-value {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .table-preview {
            font-size: 0.9rem;
        }
        .badge-loss {
            background-color: #dc3545;
        }
        .badge-match {
            background-color: #28a745;
        }
    </style>
@endsection
@section('content')
@component('components.breadcrumb')
    @slot('li_1') Transaksi @endslot
    @slot('li_2') <a href="{{ route('transaksi.stock-opname.index') }}">Riwayat Input Sisa Stock</a> @endslot
    @slot('title') Preview Import Stock Opname @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-eye-line me-2"></i>Preview Data Import - Periode {{ $periodeName }}
                </h4>

                <!-- Summary Card -->
                <div class="summary-card">
                    <h5 class="mb-3">
                        <i class="ri-information-line me-2"></i>Ringkasan Import
                    </h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Total Obat:</span>
                                <span class="summary-value">{{ count($data) }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Total Selisih:</span>
                                <span class="summary-value">
                                    {{ array_sum(array_column($data, 'selisih')) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Obat Loss:</span>
                                <span class="summary-value text-warning">
                                    {{ count(array_filter($data, fn($item) => $item['selisih'] < 0)) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <span>Obat Match:</span>
                                <span class="summary-value">
                                    {{ count(array_filter($data, fn($item) => $item['selisih'] == 0)) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert -->
                <div class="alert alert-warning" role="alert">
                    <i class="ri-alert-line me-2"></i>
                    <strong>Perhatian!</strong> Periksa data di bawah ini dengan teliti. Setelah diproses, data akan langsung tercatat ke sistem dan mengubah stok.
                </div>

                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-preview align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="10%">Kode Obat</th>
                                <th width="25%">Nama Obat</th>
                                <th width="10%" class="text-center">Stok Sistem</th>
                                <th width="10%" class="text-center">Stok Fisik</th>
                                <th width="10%" class="text-center">Selisih</th>
                                <th width="10%" class="text-center">Status</th>
                                <th width="20%">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data as $index => $item)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td><strong>{{ $item['kode_obat'] }}</strong></td>
                                    <td>{{ $item['nama_obat'] }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-info">{{ $item['stok_tercatat_sistem'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary">{{ $item['stok_fisik'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $item['selisih'] < 0 ? 'bg-danger' : ($item['selisih'] > 0 ? 'bg-success' : 'bg-secondary') }}">
                                            {{ $item['selisih'] > 0 ? '+' : '' }}{{ $item['selisih'] }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($item['selisih'] < 0)
                                            <span class="badge badge-loss">
                                                <i class="ri-arrow-down-line"></i> Loss
                                            </span>
                                        @elseif($item['selisih'] == 0)
                                            <span class="badge badge-match">
                                                <i class="ri-check-line"></i> Match
                                            </span>
                                        @else
                                            <span class="badge bg-warning">
                                                <i class="ri-arrow-up-line"></i> Surplus
                                            </span>
                                        @endif
                                    </td>
                                    <td><small>{{ $item['catatan'] }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total:</th>
                                <th class="text-center">
                                    {{ array_sum(array_column($data, 'stok_tercatat_sistem')) }}
                                </th>
                                <th class="text-center">
                                    {{ array_sum(array_column($data, 'stok_fisik')) }}
                                </th>
                                <th class="text-center">
                                    <strong class="{{ array_sum(array_column($data, 'selisih')) < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ array_sum(array_column($data, 'selisih')) }}
                                    </strong>
                                </th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('transaksi.stock-opname.import') }}" class="btn btn-light btn-lg">
                        <i class="ri-arrow-left-line me-1"></i>Kembali
                    </a>
                    
                    <form method="POST" action="{{ route('transaksi.stock-opname.processImport') }}" id="formProcessSO" style="display: inline;">
                        @csrf
                        <!-- Pass data via hidden fields instead of session -->
                        <input type="hidden" name="encoded_data" value="{{ $encodedData }}">
                        <input type="hidden" name="nama_file" value="{{ $namaFile }}">
                        <input type="hidden" name="periode" value="{{ $periode }}">
                        
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="ri-check-double-line me-1"></i>Proses Import ({{ count($data) }} Obat)
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ URL::asset('build/js/app.js') }}"></script>
<script>
    // Confirm before process with SweetAlert
    document.getElementById('formProcessSO').addEventListener('submit', function(e) {
        e.preventDefault();
        const form = this;
        
        Swal.fire({
            title: 'Proses Stock Opname?',
            html: `
                <div class="text-start">
                    <p><strong>Periode:</strong> {{ $periodeName }}</p>
                    <p><strong>Total Obat:</strong> {{ count($data) }}</p>
                    <p><strong>Total Selisih:</strong> {{ array_sum(array_column($data, 'selisih')) }}</p>
                    <p><strong>Obat Loss:</strong> <span class="text-danger">{{ count(array_filter($data, fn($item) => $item['selisih'] < 0)) }}</span></p>
                    <p class="text-danger mb-0">
                        <i class="ri-alert-line me-1"></i>
                        Data akan langsung tercatat ke sistem dan mengubah stok!
                    </p>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="ri-check-double-line me-1"></i> Ya, Proses!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Memproses Stock Opname...',
                    html: 'Mohon tunggu, sedang melakukan pencatatan 4-fase transaksi',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                form.submit();
            }
        });
    });
</script>
@endsection

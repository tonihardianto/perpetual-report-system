@extends('layouts.master')
@section('title') Preview Import Transaksi Masuk @endsection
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
    </style>
@endsection
@section('content')
@component('components.breadcrumb')
    @slot('li_1') Transaksi @endslot
    @slot('li_2') <a href="{{ route('transaksi.masuk.create') }}">Transaksi Masuk</a> @endslot
    @slot('title') Preview Import Transaksi Masuk @endslot
@endcomponent

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <i class="ri-eye-line me-2"></i>Preview Data Import
                </h4>

                <!-- Info Transaksi -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card border-primary">
                            <div class="card-body">
                                <h6 class="text-primary mb-3">
                                    <i class="ri-information-line me-1"></i>Informasi Transaksi
                                </h6>
                                <table class="table table-sm mb-0">
                                    <tr>
                                        <td width="40%"><strong>Tanggal Masuk:</strong></td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($tanggalAwal)->format('d M Y') }}
                                            @if($tanggalAwal !== $tanggalAkhir) s/d {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d M Y') }} @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Jumlah Faktur:</strong></td>
                                        <td><span class="badge bg-info">{{ $jumlahFaktur }} faktur</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-body">
                                <h6 class="text-success mb-3">
                                    <i class="ri-bar-chart-box-line me-1"></i>Ringkasan Import
                                </h6>
                                <table class="table table-sm mb-0">
                                    <tr>
                                        <td width="40%"><strong>Total Item:</strong></td>
                                        <td><span class="badge bg-primary">{{ count($data) }} Item</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Quantity:</strong></td>
                                        <td><span class="badge bg-success">{{ number_format($totalQty) }} Unit</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Nilai:</strong></td>
                                        <td><span class="badge bg-danger">Rp {{ number_format($totalNilai, 2, ',', '.') }}</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert -->
                <div class="alert alert-warning" role="alert">
                    <i class="ri-alert-line me-2"></i>
                    <strong>Perhatian!</strong> Periksa data di bawah ini dengan teliti. Setelah diproses, stok akan langsung bertambah dan data tercatat ke sistem.
                </div>

                @php($bedaNama = collect($data)->filter(fn ($i) => !empty($i['nama_beda'])))
                @if($bedaNama->isNotEmpty())
                    <div class="alert alert-danger" role="alert">
                        <strong>{{ $bedaNama->count() }} baris: nama obat di Excel berbeda dengan master.</strong>
                        Stok akan masuk ke obat sesuai <em>kode</em>. Pastikan kodenya benar.
                        <ul class="mb-0 mt-2" style="max-height: 220px; overflow-y: auto;">
                            @foreach($bedaNama as $i)
                                <li>Baris {{ $i['row_number'] }} ({{ $i['kode_obat'] }}): di Excel <strong>{{ $i['nama_beda'] }}</strong>, di master <strong>{{ $i['nama_obat'] }}</strong></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-preview align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="4%" class="text-center">No</th>
                                <th width="9%">Tgl Masuk</th>
                                <th width="10%">No. Faktur</th>
                                <th width="8%">Kode Obat</th>
                                <th width="19%">Nama Obat</th>
                                <th width="7%">Satuan</th>
                                <th width="10%">Nomor Batch</th>
                                <th width="10%" class="text-center">Tanggal ED</th>
                                <th width="8%" class="text-center">Jumlah</th>
                                <th width="12%" class="text-end">Harga/Unit</th>
                                <th width="10%" class="text-end">Total Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data as $index => $item)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td><small>{{ \Carbon\Carbon::parse($item['tanggal_masuk'])->format('d M Y') }}</small></td>
                                    <td><span class="badge bg-info">{{ $item['referensi'] }}</span></td>
                                    <td><strong>{{ $item['kode_obat'] }}</strong></td>
                                    <td>
                                        {{ $item['nama_obat'] }}
                                        @if(!empty($item['nama_beda']))
                                            <br><small class="text-danger">Di Excel: {{ $item['nama_beda'] }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item['satuan'] }}</td>
                                    <td><span class="badge bg-secondary">{{ $item['nomor_batch'] }}</span></td>
                                    <td class="text-center">
                                        <small>{{ \Carbon\Carbon::parse($item['tanggal_ed'])->format('d M Y') }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success">{{ number_format($item['jumlah_unit']) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <small>Rp {{ number_format($item['harga_beli_per_satuan'], 2, ',', '.') }}</small>
                                    </td>
                                    <td class="text-end">
                                        <strong>Rp {{ number_format($item['total_hpp'], 2, ',', '.') }}</strong>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="8" class="text-end">Total:</th>
                                <th class="text-center">
                                    <span class="badge bg-primary">{{ number_format($totalQty) }}</span>
                                </th>
                                <th></th>
                                <th class="text-end">
                                    <strong class="text-danger">Rp {{ number_format($totalNilai, 2, ',', '.') }}</strong>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('transaksi.masuk.import') }}" class="btn btn-light btn-lg">
                        <i class="ri-arrow-left-line me-1"></i>Kembali
                    </a>
                    
                    <form method="POST" action="{{ route('transaksi.masuk.processImport') }}" id="formProcess">
                        @csrf
                        <!-- Pass data via hidden fields instead of session -->
                        <input type="hidden" name="encoded_data" value="{{ $encodedData }}">
                        
                        <button type="submit" class="btn btn-success btn-lg" id="btnProcess">
                            <i class="ri-check-double-line me-1"></i>Proses Import ({{ count($data) }} Item)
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
    document.getElementById('formProcess').addEventListener('submit', function(e) {
        e.preventDefault();
        const form = this;
        
        Swal.fire({
            title: 'Proses Import?',
            html: `
                <div class="text-start">
                    <p><strong>Total Item:</strong> {{ count($data) }}</p>
                    <p><strong>Total Nilai:</strong> Rp {{ number_format($totalNilai, 2, ',', '.') }}</p>
                    <p class="text-warning mb-0">
                        <i class="ri-alert-line me-1"></i>
                        Data akan langsung tercatat ke sistem dan tidak dapat dibatalkan!
                    </p>
                </div>
            `,
            icon: 'question',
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
                    title: 'Memproses...',
                    html: 'Mohon tunggu, sedang menyimpan data ke sistem',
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

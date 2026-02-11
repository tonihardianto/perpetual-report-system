@extends('layouts.master')
@section('title') Dashboard @endsection
@section('css')
<style>
    .stats-card {
        border-radius: 5px;
        padding: 1.5rem;
        height: 100%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        transition: transform 0.3s ease;
    }
    .stats-card:hover {
        transform: translateY(-5px);
    }
    .stats-card .icon {
        font-size: 2.5rem;
        opacity: 0.3;
        position: absolute;
        right: 20px;
        top: 20px;
    }
    .stats-card h3 {
        font-size: 2rem;
        font-weight: bold;
        margin: 0;
    }
    .stats-card p {
        margin: 0;
        opacity: 0.9;
        font-size: 0.9rem;
    }
    .quick-action-card {
        border: 2px dashed #e0e0e0;
        border-radius: 8px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    .quick-action-card:hover {
        border-color: #667eea;
        background: #f8f9fa;
    }
    .quick-action-card i {
        font-size: 2rem;
        color: #667eea;
        margin-bottom: 0.5rem;
    }
    .alert-item {
        border-left: 4px solid #dc3545;
        padding: 0.75rem;
        margin-bottom: 0.5rem;
        background: #fff5f5;
        border-radius: 4px;
    }
    .badge-expired {
        background: #dc3545;
    }
    .badge-warning-exp {
        background: #ffc107;
        color: #000;
    }
</style>
@endsection

@section('content')
@component('components.breadcrumb')
@slot('li_1') Home @endslot
@slot('title') Dashboard @endslot
@endcomponent

<!-- Key Metrics -->
<div class="row">
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="ri-medicine-bottle-line icon"></i>
                <p class="mb-2">Total Obat Aktif</p>
                <h3>{{ number_format($totalObatAktif) }}</h3>
                <small>Item</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <i class="ri-stack-line icon"></i>
                <p class="mb-2">Total Stok Tersedia</p>
                <h3>{{ number_format($totalStok) }}</h3>
                <small>Unit</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="ri-money-dollar-circle-line icon"></i>
                <p class="mb-2">Total Nilai Inventory</p>
                <h3>{{ number_format($totalNilaiInventory / 1000000, 1) }}M</h3>
                <small>Rupiah</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body stats-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <i class="ri-alert-line icon"></i>
                <p class="mb-2">Akan Expired (30 Hari)</p>
                <h3>{{ number_format($obatAkanExpired) }}</h3>
                <small>Batch</small>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="ri-rocket-line me-2"></i>Aksi Cepat
                </h5>
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <a href="{{ route('transaksi.masuk.create') }}" class="text-decoration-none">
                            <div class="quick-action-card">
                                <i class="ri-inbox-line"></i>
                                <h6 class="mt-2 mb-0">Transaksi Masuk</h6>
                                <small class="text-muted">Catat pembelian obat</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <a href="{{ route('transaksi.keluar.create') }}" class="text-decoration-none">
                            <div class="quick-action-card">
                                <i class="ri-logout-box-r-line"></i>
                                <h6 class="mt-2 mb-0">Transaksi Keluar</h6>
                                <small class="text-muted">Catat pengeluaran obat</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <a href="{{ route('transaksi.stock-opname.create') }}" class="text-decoration-none">
                            <div class="quick-action-card">
                                <i class="ri-file-list-3-line"></i>
                                <h6 class="mt-2 mb-0">Input Sisa Stock (SO)</h6>
                                <small class="text-muted">Stock opname bulanan</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <a href="{{ route('laporan.perpetual.index') }}" class="text-decoration-none">
                            <div class="quick-action-card">
                                <i class="ri-bar-chart-box-line"></i>
                                <h6 class="mt-2 mb-0">Lihat Laporan</h6>
                                <small class="text-muted">Laporan perpetual</small>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Alerts & Notifications -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="ri-alarm-warning-line me-2 text-danger"></i>Peringatan
                </h5>
                
                @if($alertExpired->count() > 0)
                    <div class="mb-3">
                        <h6 class="text-danger mb-2">
                            <i class="ri-error-warning-line"></i> Obat Akan/Sudah Expired
                        </h6>
                        @foreach($alertExpired as $batch)
                            <div class="alert-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong>{{ $batch->obat->nama_obat }}</strong>
                                        <br>
                                        <small class="text-muted">Batch: {{ $batch->nomor_batch }}</small>
                                        <br>
                                        <small>Stok: <span class="badge bg-info">{{ $batch->sisa_stok }}</span></small>
                                    </div>
                                    <div>
                                        @if($batch->tanggal_ed < now())
                                            <span class="badge badge-expired">EXPIRED</span>
                                        @else
                                            <span class="badge badge-warning-exp">{{ $batch->tanggal_ed->diffInDays(now()) }} hari lagi</span>
                                        @endif
                                        <br>
                                        <small class="text-muted">{{ $batch->tanggal_ed->format('d M Y') }}</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($obatStokMinimum->count() > 0)
                    <div>
                        <h6 class="text-warning mb-2">
                            <i class="ri-arrow-down-circle-line"></i> Stok Menipis
                        </h6>
                        @foreach($obatStokMinimum as $obat)
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2" style="background: #fff9e6; border-radius: 4px;">
                                <div>
                                    <strong>{{ $obat->nama_obat }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $obat->kode_obat }}</small>
                                </div>
                                <span class="badge bg-warning text-dark">{{ $obat->total_stok }} {{ $obat->satuan_terkecil }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($alertExpired->count() == 0 && $obatStokMinimum->count() == 0)
                    <div class="text-center py-4">
                        <i class="ri-checkbox-circle-line" style="font-size: 3rem; color: #28a745;"></i>
                        <p class="text-muted mt-2">Tidak ada peringatan saat ini</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="ri-history-line me-2"></i>Aktivitas Terkini
                </h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Obat</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th>Referensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTransactions as $transaksi)
                                <tr>
                                    <td>
                                        <small>{{ $transaksi->tanggal_transaksi->format('d M Y') }}</small>
                                        <br>
                                        <small class="text-muted">{{ $transaksi->tanggal_transaksi->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $transaksi->batch->obat->nama_obat }}</strong>
                                        <br>
                                        <small class="text-muted">Batch: {{ $transaksi->batch->nomor_batch }}</small>
                                    </td>
                                    <td>
                                        @if($transaksi->tipe_transaksi == 'MASUK')
                                            <span class="badge bg-success">
                                                <i class="ri-arrow-down-line"></i> Masuk
                                            </span>
                                        @else
                                            <span class="badge bg-danger">
                                                <i class="ri-arrow-up-line"></i> Keluar
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $transaksi->tipe_transaksi == 'MASUK' ? 'bg-success' : 'bg-danger' }}">
                                            {{ $transaksi->tipe_transaksi == 'MASUK' ? '+' : '-' }}{{ number_format($transaksi->jumlah_unit) }}
                                        </span>
                                    </td>
                                    <td>
                                        <small>{{ $transaksi->referensi }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        <i class="ri-inbox-line" style="font-size: 3rem; opacity: 0.3;"></i>
                                        <p class="text-muted mt-2 mb-0">Belum ada transaksi</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="ri-line-chart-line me-2"></i>Trend Transaksi (7 Hari Terakhir)
                </h5>
                <div id="transaction_chart" data-colors='["#28a745", "#dc3545"]'></div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="{{ URL::asset('build/libs/apexcharts/apexcharts.min.js') }}"></script>
<script src="{{ URL::asset('build/js/app.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Get chart colors
        function getChartColorsArray(chartId) {
            var element = document.querySelector(chartId);
            if (element) {
                var colors = element.getAttribute('data-colors');
                if (colors) {
                    colors = JSON.parse(colors);
                    return colors.map(function(value) {
                        var newValue = value.replace(' ', '');
                        if (newValue.indexOf(',') === -1) {
                            var color = getComputedStyle(document.documentElement).getPropertyValue(newValue);
                            if (color) return color;
                            else return newValue;
                        } else {
                            return newValue;
                        }
                    });
                }
            }
            return ['#28a745', '#dc3545']; // Default colors
        }

        // Transaction Chart
        var chartColors = getChartColorsArray('#transaction_chart');
        
        var options = {
            series: [
                {
                    name: 'Transaksi Masuk',
                    data: {!! json_encode($seriesMasuk) !!}
                },
                {
                    name: 'Transaksi Keluar',
                    data: {!! json_encode($seriesKeluar) !!}
                }
            ],
            chart: {
                height: 350,
                type: 'area',
                toolbar: {
                    show: false
                }
            },
            colors: chartColors,
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 2
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.1,
                }
            },
            xaxis: {
                categories: {!! json_encode($categories) !!}
            },
            yaxis: {
                title: {
                    text: 'Jumlah Unit'
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right'
            },
            grid: {
                borderColor: '#f1f1f1'
            },
            tooltip: {
                y: {
                    formatter: function(value) {
                        return value + " unit";
                    }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector("#transaction_chart"), options);
        chart.render();
    });
</script>
@endsection

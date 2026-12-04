@extends('layouts.master')
@section('title') Database Maintenance @endsection

@section('css')
<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .danger-zone {
        border: 2px solid #dc3545;
        border-radius: 8px;
        padding: 20px;
        background-color: #fff5f5;
    }
    .stats-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .confirmation-input {
        font-family: 'Courier New', monospace;
        font-weight: bold;
        text-align: center;
    }
    #backup-progress {
        display: none;
        margin-top: 20px;
    }
    .progress {
        height: 30px;
        font-size: 14px;
        font-weight: bold;
    }
    .progress-bar {
        transition: width 0.3s ease;
    }
    .backup-status-icon {
        font-size: 24px;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
@endsection

@section('content')
@component('components.breadcrumb')
    @slot('li_1') Administration @endslot
    @slot('title') Database Maintenance @endslot
@endcomponent

<!-- Backup Section -->
<div class="row">
    <div class="col-12">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <h4 class="card-title mb-0 text-white">
                    <i class="ri-save-line me-2"></i>💾 Database Backup
                </h4>
            </div>
            <div class="card-body">
                <div class="alert alert-success">
                    <strong><i class="ri-information-line me-2"></i>PENTING:</strong>
                    Selalu buat backup database sebelum melakukan operasi truncate/reset!
                    Backup akan disimpan dalam format SQL dan dapat di-restore kapan saja.
                </div>

                @can('backup database')
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="mb-1">Backup Otomatis</h5>
                        <p class="text-muted mb-0">Buat backup lengkap dari semua tabel database</p>
                    </div>
                    <button type="button" id="btn-backup" class="btn btn-success btn-lg" onclick="startBackup()">
                        <i class="ri-save-line me-2"></i>Buat Backup Sekarang
                    </button>
                </div>

                <!-- Progress Indicator -->
                <div id="backup-progress">
                    <div class="alert alert-info d-flex align-items-center">
                        <i class="ri-loader-4-line backup-status-icon me-3"></i>
                        <div class="flex-grow-1">
                            <strong id="backup-status-text">Memulai proses backup...</strong>
                            <div class="progress mt-2" style="height: 25px;">
                                <div id="backup-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                                     role="progressbar" 
                                     style="width: 0%"
                                     aria-valuenow="0" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">0%</div>
                            </div>
                            <small id="backup-detail" class="text-muted mt-1 d-block"></small>
                        </div>
                    </div>
                </div>
                @else
                <div class="alert alert-warning">
                    <i class="ri-lock-line me-2"></i>Anda tidak memiliki permission untuk membuat backup database.
                </div>
                @endcan

                <hr>

                <h5 class="mb-3">Daftar Backup Tersedia</h5>
                @if(empty($backups))
                    <div class="alert alert-info">
                        <i class="ri-information-line me-2"></i>Belum ada file backup. Silakan buat backup terlebih dahulu.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama File</th>
                                    <th>Ukuran</th>
                                    <th>Tanggal Dibuat</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($backups as $backup)
                                <tr>
                                    <td>
                                        <i class="ri-file-text-line me-2 text-primary"></i>
                                        <strong>{{ $backup['name'] }}</strong>
                                    </td>
                                    <td>{{ $backup['size'] }}</td>
                                    <td>{{ $backup['date'] }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.maintenance.backup.download', $backup['name']) }}" 
                                           class="btn btn-sm btn-primary me-1"
                                           title="Download">
                                            <i class="ri-download-line"></i> Download
                                        </a>
                                        @can('delete backup')
                                        <button type="button" 
                                                class="btn btn-sm btn-danger" 
                                                title="Hapus"
                                                onclick="confirmDeleteBackup('{{ $backup['name'] }}', '{{ $backup['size'] }}')">
                                            <i class="ri-delete-bin-line"></i> Hapus
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h4 class="card-title mb-0 text-white">
                    <i class="ri-alert-line me-2"></i>⚠️ DANGER ZONE - Database Maintenance
                </h4>
            </div>
            <div class="card-body">
                <div class="alert alert-warning" role="alert">
                    <strong><i class="ri-error-warning-line me-2"></i>PERINGATAN PENTING:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Fitur ini hanya untuk <strong>Super Admin</strong></li>
                        <li>Tindakan ini <strong>TIDAK DAPAT DIBATALKAN</strong></li>
                        <li>Pastikan Anda sudah melakukan <strong>BACKUP DATABASE</strong></li>
                        <li>Semua data transaksi akan <strong>DIHAPUS PERMANEN</strong></li>
                    </ul>
                </div>

                <!-- Statistics Cards -->
                <div class="row mt-4">
                    <div class="col-md-2">
                        <div class="stats-card">
                            <h6 class="text-white-50 mb-2">Transaksi Mutasi</h6>
                            <h2 class="mb-0">{{ number_format($stats['transaksi_mutasi']) }}</h2>
                            <small>records</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-card">
                            <h6 class="text-white-50 mb-2">Stock Opname</h6>
                            <h2 class="mb-0">{{ number_format($stats['stock_opname']) }}</h2>
                            <small>records</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-card">
                            <h6 class="text-white-50 mb-2">SO Headers</h6>
                            <h2 class="mb-0">{{ number_format($stats['stock_opname_header']) }}</h2>
                            <small>records</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-card">
                            <h6 class="text-white-50 mb-2">Batch Obat</h6>
                            <h2 class="mb-0">{{ number_format($stats['batch_obat']) }}</h2>
                            <small>records</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <h6 class="text-white-50 mb-2">Master Obat</h6>
                            <h2 class="mb-0">{{ number_format($stats['obat']) }}</h2>
                            <small>records</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Truncate All Transactions -->
@can('truncate transactions')
<div class="row">
    <div class="col-lg-12">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="card-title mb-0 text-white">
                    <i class="ri-delete-bin-line me-2"></i>Hapus Semua Data Transaksi
                </h5>
            </div>
            <div class="card-body">
                <div class="alert alert-danger">
                    <strong>Tindakan ini akan:</strong>
                    <ul class="mb-0">
                        <li>Menghapus semua data di tabel <code>transaksi_mutasi</code></li>
                        <li>Menghapus semua data di tabel <code>stock_opname</code></li>
                        <li>Menghapus semua data di tabel <code>stock_opname_header</code></li>
                        <li>Reset stok di tabel <code>batch_obat</code> ke stok awal</li>
                    </ul>
                </div>

                <form action="{{ route('admin.maintenance.truncate.all') }}" method="POST" onsubmit="return confirmTruncate(event, 'HAPUS SEMUA DATA')">
                    @csrf
                    <div class="mb-3">
                        <label for="confirmation-all" class="form-label fw-bold">
                            Ketik <code class="text-danger">"HAPUS SEMUA DATA"</code> untuk konfirmasi:
                        </label>
                        <input type="text" 
                               class="form-control confirmation-input" 
                               id="confirmation-all" 
                               name="confirmation" 
                               placeholder="HAPUS SEMUA DATA"
                               required>
                        @error('confirmation')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-danger btn-lg">
                        <i class="ri-delete-bin-line me-2"></i>Hapus Semua Data Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan

<!-- Hapus Transaksi per Bulan -->
@can('truncate transactions')
<div class="row">
    <div class="col-lg-12">
        <div class="card border-danger">
            <div class="card-header bg-danger">
                <h5 class="card-title mb-0 text-white">
                    <i class="ri-calendar-close-line me-2"></i>Hapus Data Transaksi per Bulan
                </h5>
            </div>
            <div class="card-body">
                <p>
                    Menghapus semua <strong>transaksi masuk, transaksi keluar, dan Stock Opname</strong> pada bulan yang dipilih,
                    lalu mengembalikan stok batch ke kondisi akhir bulan sebelumnya. Batch dari pembelian bulan tersebut ikut dihapus.
                    Penghapusan harus <strong>urut dari bulan terbaru</strong>. Lakukan <strong>backup</strong> terlebih dahulu.
                </p>

                @if ($bulanTransaksi->isEmpty())
                    <p class="text-muted mb-0">Belum ada data transaksi.</p>
                @else
                    <form action="{{ route('admin.maintenance.hapus.bulan') }}" method="POST"
                          onsubmit="return confirmTruncate(event, 'HAPUS ' + this.periode.value)">
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label for="periode-hapus" class="form-label fw-bold">Periode</label>
                                <select class="form-select" id="periode-hapus" name="periode" required>
                                    @foreach ($bulanTransaksi as $ym => $b)
                                        <option value="{{ $ym }}">
                                            {{ $b['label'] }} — {{ number_format($b['transaksi']) }} transaksi{{ $b['so'] ? ', sudah SO' : '' }}{{ $loop->first ? ' (terbaru)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="confirmation-bulan" class="form-label fw-bold">
                                    Ketik <code class="text-danger" id="teks-konfirmasi-bulan">"HAPUS {{ $bulanTransaksi->keys()->first() }}"</code>:
                                </label>
                                <input type="text" class="form-control confirmation-input" id="confirmation-bulan"
                                       name="confirmation" placeholder="HAPUS {{ $bulanTransaksi->keys()->first() }}" required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="ri-delete-bin-line me-2"></i>Hapus Data Bulan Ini
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endcan

<!-- Truncate Options (Partial) -->
@can('truncate transactions')
<div class="row">
    <div class="col-lg-4">
        <div class="card border-warning">
            <div class="card-header bg-warning">
                <h5 class="card-title mb-0">
                    <i class="ri-file-list-line me-2"></i>Hapus Transaksi Mutasi Saja
                </h5>
            </div>
            <div class="card-body">
                <p>Menghapus hanya data di tabel <code>transaksi_mutasi</code>.</p>
                
                <form action="{{ route('admin.maintenance.truncate.mutasi') }}" method="POST" onsubmit="return confirmTruncate(event, 'HAPUS MUTASI')">
                    @csrf
                    <div class="mb-3">
                        <label for="confirmation-mutasi" class="form-label fw-bold">
                            Ketik <code class="text-warning">"HAPUS MUTASI"</code>:
                        </label>
                        <input type="text" 
                               class="form-control confirmation-input" 
                               id="confirmation-mutasi" 
                               name="confirmation" 
                               placeholder="HAPUS MUTASI"
                               required>
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="ri-delete-bin-line me-2"></i>Hapus Transaksi Mutasi
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-warning">
            <div class="card-header bg-warning">
                <h5 class="card-title mb-0">
                    <i class="ri-archive-line me-2"></i>Hapus Stock Opname Saja
                </h5>
            </div>
            <div class="card-body">
                <p>Menghapus data di tabel <code>stock_opname</code> dan <code>stock_opname_header</code>.</p>
                
                <form action="{{ route('admin.maintenance.truncate.so') }}" method="POST" onsubmit="return confirmTruncate(event, 'HAPUS STOCK OPNAME')">
                    @csrf
                    <div class="mb-3">
                        <label for="confirmation-so" class="form-label fw-bold">
                            Ketik <code class="text-warning">"HAPUS STOCK OPNAME"</code>:
                        </label>
                        <input type="text" 
                               class="form-control confirmation-input" 
                               id="confirmation-so" 
                               name="confirmation" 
                               placeholder="HAPUS STOCK OPNAME"
                               required>
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="ri-delete-bin-line me-2"></i>Hapus Stock Opname
                    </button>
                </form>
            </div>
        </div>
    </div>

    @can('truncate master-data')
    <div class="col-lg-4">
        <div class="card border-warning">
            <div class="card-header bg-warning">
                <h5 class="card-title mb-0">
                    <i class="ri-medicine-bottle-line me-2"></i>Hapus Master Obat
                </h5>
            </div>
            <div class="card-body">
                <p>Menghapus data di tabel <code>obat</code> dan <code>batch_obat</code>.</p>
                
                <form action="{{ route('admin.maintenance.truncate.master') }}" method="POST" onsubmit="return confirmTruncate(event, 'HAPUS MASTER OBAT')">
                    @csrf
                    <div class="mb-3">
                        <label for="confirmation-master" class="form-label fw-bold">
                            Ketik <code class="text-warning">"HAPUS MASTER OBAT"</code>:
                        </label>
                        <input type="text" 
                               class="form-control confirmation-input" 
                               id="confirmation-master" 
                               name="confirmation" 
                               placeholder="HAPUS MASTER OBAT"
                               required>
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="ri-delete-bin-line me-2"></i>Hapus Master Obat
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endcan

@can('reset all-data')
<div class="row">
    <div class="col-lg-12">
        <div class="card border-dark">
            <div class="card-header bg-dark text-white">
                <h5 class="card-title mb-0 text-white">
                    <i class="ri-restart-line me-2"></i>🔄 Full Reset - Implementasi Client Baru
                </h5>
            </div>
            <div class="card-body">
                <div class="alert alert-dark">
                    <strong>⚠️ RESET LENGKAP - Gunakan untuk implementasi client baru:</strong>
                    <ul class="mb-0">
                        <li>Menghapus <strong>SEMUA</strong> data transaksi</li>
                        <li>Menghapus <strong>SEMUA</strong> data stock opname</li>
                        <li>Menghapus <strong>SEMUA</strong> data master obat dan batch</li>
                        <li>Sistem akan kembali ke kondisi <strong>FRESH INSTALL</strong></li>
                    </ul>
                </div>

                <form action="{{ route('admin.maintenance.reset.all') }}" method="POST" onsubmit="return confirmTruncate(event, 'RESET SEMUA')">
                    @csrf
                    <div class="mb-3">
                        <label for="confirmation-reset" class="form-label fw-bold">
                            Ketik <code class="text-dark">"RESET SEMUA"</code> untuk konfirmasi:
                        </label>
                        <input type="text" 
                               class="form-control confirmation-input" 
                               id="confirmation-reset" 
                               name="confirmation" 
                               placeholder="RESET SEMUA"
                               required>
                        @error('confirmation')
                            <div class="text-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-dark btn-lg">
                        <i class="ri-restart-line me-2"></i>Reset Lengkap (Full Reset)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan
<!-- Info Section -->
<div class="row">
    <div class="col-12">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0 text-white">
                    <i class="ri-information-line me-2"></i>Informasi Tambahan
                </h5>
            </div>
            <div class="card-body">
                <h6>Kapan menggunakan fitur ini?</h6>
                <ul>
                    <li><strong>Testing/Development:</strong> Ketika ingin membersihkan data testing</li>
                    <li><strong>Data Migration:</strong> Sebelum melakukan import data baru dari sistem lama</li>
                    <li><strong>Reset System:</strong> Ketika ingin memulai dari awal (fresh start)</li>
                    <li><strong>Implementasi Client Baru:</strong> Gunakan "Full Reset" untuk setup client baru dengan sistem bersih</li>
                </ul>

                <h6 class="mt-3">Yang TIDAK akan dihapus (kecuali Full Reset):</h6>
                <ul>
                    <li>Data user dan roles (<code>users</code>, <code>roles</code>, <code>permissions</code>)</li>
                    <li>Konfigurasi sistem dan settings</li>
                </ul>

                <h6 class="mt-3">Opsi Hapus yang Tersedia:</h6>
                <ul>
                    <li><strong>Hapus Semua Data Transaksi:</strong> Hapus transaksi + SO, reset stok batch ke awal (Master obat tetap)</li>
                    <li><strong>Hapus Transaksi Mutasi:</strong> Hapus hanya transaksi mutasi</li>
                    <li><strong>Hapus Stock Opname:</strong> Hapus hanya data SO</li>
                    <li><strong>Hapus Master Obat:</strong> Hapus master obat dan batch (untuk ganti data obat baru)</li>
                    <li><strong>Full Reset:</strong> Hapus SEMUA (transaksi + SO + master obat + batch) - untuk client baru</li>
                </ul>

                <div class="alert alert-info mt-3">
                    <i class="ri-lightbulb-line me-2"></i>
                    <strong>Tips:</strong> Selalu backup database sebelum melakukan operasi ini. Gunakan command:
                    <code>php artisan backup:run</code> atau export manual dari phpMyAdmin/MySQL Workbench.
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<!-- SweetAlert2 harus dimuat sebelum script di bawah (popup pesan dijalankan saat halaman dimuat) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Backup with Progress Indicator
    function startBackup() {
        const btnBackup = document.getElementById('btn-backup');
        const progressContainer = document.getElementById('backup-progress');
        const progressBar = document.getElementById('backup-progress-bar');
        const statusText = document.getElementById('backup-status-text');
        const detailText = document.getElementById('backup-detail');
        
        // Disable button and show progress
        btnBackup.disabled = true;
        btnBackup.innerHTML = '<i class="ri-loader-4-line backup-status-icon me-2"></i>Memproses...';
        progressContainer.style.display = 'block';
        
        // Simulate progress steps
        let progress = 0;
        const steps = [
            { percent: 10, text: 'Mengecek koneksi database...', detail: 'Verifikasi credentials' },
            { percent: 25, text: 'Membaca struktur database...', detail: 'Mengambil metadata tabel' },
            { percent: 40, text: 'Mengekspor data transaksi...', detail: 'Proses backup transaksi_mutasi' },
            { percent: 55, text: 'Mengekspor data stock opname...', detail: 'Proses backup stock_opname' },
            { percent: 70, text: 'Mengekspor data master obat...', detail: 'Proses backup obat & batch_obat' },
            { percent: 85, text: 'Menyelesaikan backup...', detail: 'Finalisasi file SQL' },
            { percent: 95, text: 'Menyimpan file backup...', detail: 'Menulis ke storage' }
        ];
        
        let currentStep = 0;
        
        // Animate progress
        const progressInterval = setInterval(() => {
            if (currentStep < steps.length) {
                const step = steps[currentStep];
                progress = step.percent;
                
                progressBar.style.width = progress + '%';
                progressBar.textContent = progress + '%';
                progressBar.setAttribute('aria-valuenow', progress);
                statusText.textContent = step.text;
                detailText.textContent = step.detail;
                
                currentStep++;
            } else {
                clearInterval(progressInterval);
            }
        }, 800);
        
        // Make actual AJAX call
        fetch('{{ route("admin.maintenance.backup") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            // Check if response is ok
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            
            // Check content type
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Response bukan JSON. Kemungkinan ada error di server.');
            }
            
            return response.json();
        })
        .then(data => {
            clearInterval(progressInterval);
            
            // Complete progress
            progressBar.style.width = '100%';
            progressBar.textContent = '100%';
            progressBar.setAttribute('aria-valuenow', 100);
            progressBar.classList.remove('progress-bar-animated');
            
            if (data.success) {
                statusText.textContent = '✅ Backup berhasil dibuat!';
                detailText.textContent = 'File: ' + data.filename + ' (' + data.size + ')';
                
                // Show success notification
                Swal.fire({
                    icon: 'success',
                    title: 'Backup Berhasil!',
                    html: `<strong>File:</strong> ${data.filename}<br><strong>Ukuran:</strong> ${data.size}`,
                    confirmButtonColor: '#28a745'
                }).then(() => {
                    // Reload page to show new backup in list
                    location.reload();
                });
            } else {
                throw new Error(data.message || 'Backup gagal');
            }
        })
        .catch(error => {
            clearInterval(progressInterval);
            
            progressBar.classList.remove('bg-success', 'progress-bar-animated');
            progressBar.classList.add('bg-danger');
            statusText.textContent = '❌ Backup gagal!';
            detailText.textContent = error.message;
            
            Swal.fire({
                icon: 'error',
                title: 'Backup Gagal!',
                html: `<p>${error.message}</p><p class="text-muted small">Cek console browser untuk detail error.</p>`,
                confirmButtonColor: '#dc3545'
            });
            
            console.error('Backup error:', error);
            
            // Re-enable button
            btnBackup.disabled = false;
            btnBackup.innerHTML = '<i class="ri-save-line me-2"></i>Buat Backup Sekarang';
        });
    }

    // Confirm Delete Backup with SweetAlert
    function confirmDeleteBackup(filename, filesize) {
        Swal.fire({
            title: 'Hapus Backup?',
            html: `
                <div class="text-start">
                    <p><strong>File:</strong> ${filename}</p>
                    <p><strong>Ukuran:</strong> ${filesize}</p>
                    <p class="text-danger mb-0">File backup akan dihapus permanen dan tidak dapat dikembalikan!</p>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="ri-delete-bin-line me-1"></i> Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Menghapus...',
                    html: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Delete backup via fetch
                fetch(`{{ url('admin/maintenance/backup') }}/${filename}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message || 'Backup berhasil dihapus',
                            confirmButtonColor: '#28a745'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        throw new Error(data.message || 'Gagal menghapus backup');
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: error.message,
                        confirmButtonColor: '#dc3545'
                    });
                });
            }
        });
    }

    function confirmTruncate(event, expectedText) {
        const input = event.target.querySelector('input[name="confirmation"]');
        
        if (input.value !== expectedText) {
            event.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Konfirmasi Salah',
                text: `Anda harus mengetik "${expectedText}" dengan tepat (case-sensitive)`,
                confirmButtonColor: '#dc3545'
            });
            return false;
        }

        event.preventDefault();
        
        Swal.fire({
            title: 'Apakah Anda YAKIN?',
            html: `
                <p class="text-danger fw-bold">Tindakan ini TIDAK DAPAT DIBATALKAN!</p>
                <p>Semua data akan dihapus secara permanen.</p>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                event.target.submit();
            }
        });
        
        return false;
    }

    // Teks konfirmasi hapus per bulan mengikuti periode yang dipilih
    document.getElementById('periode-hapus')?.addEventListener('change', function () {
        const teks = 'HAPUS ' + this.value;
        document.getElementById('teks-konfirmasi-bulan').textContent = `"${teks}"`;
        document.getElementById('confirmation-bulan').placeholder = teks;
    });

    // Show success/error messages with SweetAlert
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: @json(session('success')),
            confirmButtonColor: '#28a745'
        });
    @endif

    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: @json(session('error')),
            confirmButtonColor: '#dc3545'
        });
    @endif
</script>

<script src="{{ URL::asset('build/js/app.js') }}"></script>
@endsection

@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Audit Log</h4>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-2 mb-3">
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Dari</label>
                        <input type="date" name="dari" value="{{ request('dari') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Sampai</label>
                        <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">User</label>
                        <select name="user" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach($users as $u)
                                <option value="{{ $u }}" @selected(request('user') === $u)>{{ $u }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Kategori</label>
                        <select name="kategori" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            @foreach(\App\Models\AuditLog::KATEGORI as $kode => $nama)
                                <option value="{{ $kode }}" @selected(request('kategori') === $kode)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Cari</label>
                        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control form-control-sm" placeholder="Kata dalam keterangan">
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-1">
                        <button class="btn btn-sm btn-primary"><i class="mdi mdi-filter"></i> Filter</button>
                        <a href="{{ route('admin.audit-log.index') }}" class="btn btn-sm btn-light">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:150px">Waktu</th>
                                <th style="width:130px">User</th>
                                <th style="width:150px">Kategori</th>
                                <th>Keterangan</th>
                                <th style="width:110px">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td class="small">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td>{{ $log->user_name ?? '-' }}</td>
                                    <td><span class="badge bg-{{ str_starts_with($log->aksi, 'maintenance') ? 'danger' : 'secondary' }}-subtle text-{{ str_starts_with($log->aksi, 'maintenance') ? 'danger' : 'secondary' }}">{{ $log->kategori }}</span>
                                        <div class="text-muted small">{{ $log->aksi }}</div></td>
                                    <td>
                                        {{ $log->deskripsi }}
                                        @if($log->perubahan)
                                            <a class="small ms-1" data-bs-toggle="collapse" href="#detail-{{ $log->id }}">detail ({{ count($log->perubahan) }})</a>
                                            <div class="collapse mt-2" id="detail-{{ $log->id }}">
                                                <table class="table table-sm table-bordered mb-0 small">
                                                    <thead><tr><th>Kolom / Item</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
                                                    @foreach($log->perubahan as $kolom => $nilai)
                                                        <tr>
                                                            <td>{{ $kolom }}</td>
                                                            <td class="text-danger">{{ $nilai['lama'] ?? '-' }}</td>
                                                            <td class="text-success">{{ $nilai['baru'] ?? '-' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </table>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $log->ip }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Belum ada catatan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $logs->links() }}
            </div>
        </div>
    </div>
@endsection

<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;
use App\Models\AuditLog;
use App\Models\Obat;
use App\Models\User;
use Spatie\Permission\Models\Role;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
        Schema::defaultStringLength(191);
        // Aplikasi di subfolder di belakang reverse proxy (mis. APP_URL=http://host/apotek):
        // proxy membuang prefix, jadi URL & link pagination harus dibangun dari APP_URL.
        if (parse_url(config('app.url'), PHP_URL_PATH)) {
            URL::forceRootUrl(config('app.url'));
        }
        Paginator::currentPathResolver(fn () => url()->current());
        Paginator::useBootstrapFive();

        $this->daftarkanAuditLog();
    }

    private function daftarkanAuditLog(): void
    {
        // Perubahan master data: simpan nilai sebelum/sesudah
        $entitas = [
            Obat::class => ['obat', 'obat', fn ($m) => "{$m->kode_obat} - {$m->nama_obat}"],
            User::class => ['user', 'user', fn ($m) => "{$m->username} ({$m->name})"],
            Role::class => ['role', 'role', fn ($m) => $m->name],
        ];
        foreach ($entitas as $kelas => [$prefix, $label, $nama]) {
            $kelas::created(fn ($m) => AuditLog::catat("$prefix.tambah", "Tambah $label: " . $nama($m), $m, AuditLog::selisih([], $m->getAttributes())));
            $kelas::updated(function ($m) use ($prefix, $label, $nama) {
                $perubahan = AuditLog::selisih(array_intersect_key($m->getOriginal(), $m->getChanges()), $m->getChanges());
                if ($perubahan) AuditLog::catat("$prefix.ubah", "Ubah $label: " . $nama($m), $m, $perubahan);
            });
            $kelas::deleted(fn ($m) => AuditLog::catat("$prefix.hapus", "Hapus $label: " . $nama($m), $m, AuditLog::selisih($m->getOriginal(), [])));
        }

        Event::listen(Login::class, fn ($e) => AuditLog::catat('auth.login', 'Login berhasil', $e->user, null, $e->user));
        Event::listen(Logout::class, fn ($e) => $e->user && AuditLog::catat('auth.logout', 'Logout', $e->user, null, $e->user));
        // Hanya username yang dicoba, password tidak pernah disimpan
        Event::listen(Failed::class, fn ($e) => AuditLog::catat('auth.gagal', 'Login gagal untuk username: ' . ($e->credentials['username'] ?? $e->credentials['email'] ?? '-'), null, null, '(tamu)'));


    }
}

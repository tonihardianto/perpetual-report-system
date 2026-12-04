<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

// Di server, aplikasi diakses lewat http://host/apotek/ dan proxy membuang prefix /apotek.
class SubfolderUrlTest extends TestCase
{
    public function test_link_pagination_memakai_prefix_subfolder(): void
    {
        config(['app.url' => 'http://192.168.10.100/apotek']);
        (new AppServiceProvider($this->app))->boot();
        $this->app['request']->server->set('REQUEST_URI', '/transaksi-index');

        $url = (new LengthAwarePaginator([], 100, 10, 1, ['path' => LengthAwarePaginator::resolveCurrentPath()]))->url(2);

        $this->assertSame('http://192.168.10.100/apotek/transaksi-index?page=2', $url);
    }

    public function test_tanpa_subfolder_url_tidak_dipaksa(): void
    {
        config(['app.url' => 'http://127.0.0.1:8000']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame(request()->getSchemeAndHttpHost() . '/transaksi-index', url('transaksi-index'));
    }
}

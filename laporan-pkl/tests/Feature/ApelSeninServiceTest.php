<?php

namespace Tests\Feature;

use App\Services\ApelSeninService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApelSeninServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $scriptUrl = 'https://script.google.com/macros/s/test-apel-senin/exec';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Config::set('services.google_script.apel_senin', $this->scriptUrl);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_fetch_success_caches_data_and_clears_last_error(): void
    {
        Cache::put(ApelSeninService::LAST_ERROR_CACHE_KEY, 'Error sebelumnya', 300);

        Http::fake([
            $this->scriptUrl => Http::response([
                [
                    'timestamp' => '2026-12-07 07:30:00',
                    'email' => '',
                    'tim_kerja' => 'DATA DAN INFORMASI',
                    'nama' => 'M. HUSNUL AQIB, ST',
                    'ikut_apel' => 'Ya',
                    'keterangan' => '',
                ],
            ], 200),
        ]);

        $service = new ApelSeninService();
        $rows = $service->getAllData();

        $this->assertCount(1, $rows);
        $this->assertSame('DATA DAN INFORMASI', $rows[0]['tim_kerja']);
        $this->assertSame('M. HUSNUL AQIB, ST', $rows[0]['nama']);
        $this->assertTrue(Cache::has(ApelSeninService::CACHE_KEY));
        $this->assertNull($service->getLastError());
    }

    public function test_refresh_preserves_previous_cache_on_http_500_connection_exception_and_invalid_json(): void
    {
        Http::fakeSequence()
            ->push([
                [
                    'timestamp' => '2026-12-07 07:30:00',
                    'tim_kerja' => 'DATA DAN INFORMASI',
                    'nama' => 'ROSNA',
                ],
            ], 200)
            ->push('Server Error', 500)
            ->push('<!DOCTYPE html><html><title>Salah</title></html>', 200);

        $service = new ApelSeninService();
        $initial = $service->getAllData();
        $this->assertCount(1, $initial);

        // 1. HTTP 500
        $after500 = $service->refreshData();
        $this->assertCount(1, $after500);
        $this->assertSame('ROSNA', $after500[0]['nama']);
        $this->assertStringContainsString('HTTP 500', (string) $service->getLastError());

        // 2. HTML error response (invalid JSON)
        $afterHtml = $service->refreshData();
        $this->assertCount(1, $afterHtml);
        $this->assertSame('ROSNA', $afterHtml[0]['nama']);
        $this->assertStringContainsString('JSON', (string) $service->getLastError());

        // 3. ConnectionException / timeout
        Http::fake([
            $this->scriptUrl => function () {
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $afterTimeout = $service->refreshData();
        $this->assertCount(1, $afterTimeout);
        $this->assertSame('ROSNA', $afterTimeout[0]['nama']);
        $this->assertStringContainsString('timeout', strtolower((string) $service->getLastError()));
    }

    public function test_failed_fetch_with_empty_cache_only_caches_empty_result_for_60_seconds(): void
    {
        $now = Carbon::create(2026, 12, 9, 12, 0, 0);
        Carbon::setTestNow($now);

        Http::fake([
            $this->scriptUrl => Http::response('Error', 500),
        ]);

        $service = new ApelSeninService();
        $rows = $service->getAllData();

        $this->assertSame([], $rows);
        $this->assertTrue(Cache::has(ApelSeninService::CACHE_KEY));
        $this->assertNotNull($service->getLastError());

        // Setelah 61 detik, cache kosong harus kedaluwarsa agar dashboard bisa pulih cepat
        Carbon::setTestNow($now->copy()->addSeconds(61));
        $this->assertFalse(Cache::has(ApelSeninService::CACHE_KEY));
    }

    public function test_missing_script_url_records_error_and_preserves_existing_cache(): void
    {
        $cachedRows = [
            [
                'timestamp' => '2026-12-07 07:30:00',
                'email' => '',
                'tim_kerja' => 'DATA DAN INFORMASI',
                'nama' => 'ROSNA',
                'ikut_apel' => 'Ya',
                'keterangan' => '',
            ],
        ];
        Cache::put(ApelSeninService::CACHE_KEY, $cachedRows, 3600);
        Config::set('services.google_script.apel_senin', null);

        $service = new ApelSeninService();
        $rows = $service->refreshData();

        $this->assertCount(1, $rows);
        $this->assertSame('ROSNA', $rows[0]['nama']);
        $this->assertStringContainsString('belum dikonfigurasi', strtolower((string) $service->getLastError()));
    }

    public function test_sync_endpoint_redirects_cleanly_and_preserves_cached_data_when_fetch_fails(): void
    {
        Http::fakeSequence()
            ->push([
                [
                    'timestamp' => '2026-12-07 07:30:00',
                    'tim_kerja' => 'DATA DAN INFORMASI',
                    'nama' => 'ROSNA',
                ],
            ], 200)
            ->push('Timeout upstream', 504);

        // Prime cache
        $this->get('/data/apel-senin?_sync=1')
            ->assertRedirect('/data/apel-senin');

        // Sync berikutnya gagal dengan HTTP 504 -> tetap redirect & menampilkan data cache + banner peringatan
        $response = $this->get('/data/apel-senin?_sync=1');
        $response->assertRedirect('/data/apel-senin');

        $page = $this->get('/data/apel-senin');
        $page->assertOk();
        $page->assertSee('Sinkronisasi spreadsheet gagal');
        $page->assertSee('HTTP 504');
        $page->assertSee('Senin, 7 Desember 2026');
    }
}

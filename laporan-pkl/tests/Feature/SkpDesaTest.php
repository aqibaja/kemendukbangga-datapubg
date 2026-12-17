<?php

namespace Tests\Feature;

use App\Services\SkpDesaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SkpDesaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget(SkpDesaService::REGIONS_CACHE_KEY);
    }

    public function test_skp_desa_page_renders_setup_guide_when_unconfigured(): void
    {
        Config::set('services.google_script.skp_desa', '');

        $response = $this->get('/update-skp-desa');

        $response->assertOk();
        $response->assertSee('Update Indikator SKP Desa');
        $response->assertSee('Integrasi Google Spreadsheet SKP Desa Belum Dihubungkan');
        $response->assertSee('SKP_DESA_SCRIPT_URL');
        $response->assertSee('Indikator Merah');
        $response->assertSee('Dipin di Atas');
        $response->assertSee('Indikator Hijau');
        $response->assertSee('Target Kecamatan');
        $response->assertSee('Hijau se-kecamatan');
        $response->assertSee('Sudah Diubah');
        $response->assertSee('Belum Diubah');
        $response->assertSee('Detail Status Update Desa');
        $response->assertSee('Status Kolom KETERANGAN');

        // API regions mengembalikan 503 saat belum dikonfigurasi
        $this->getJson('/update-skp-desa/regions')
            ->assertStatus(503)
            ->assertJson(['success' => false]);
    }

    public function test_skp_desa_page_renders_update_status_summary_and_modal_when_configured(): void
    {
        Config::set('services.google_script.skp_desa', 'https://script.google.com/macros/s/dummy-skp-desa/exec');

        $response = $this->get('/update-skp-desa');

        $response->assertOk();
        $response->assertSee('Sudah Update');
        $response->assertSee('Belum Update');
        $response->assertSee('Kec. Belum Update');
        $response->assertSee('Konfirmasi Data Sudah Sesuai');
        $response->assertSee('canConfirmVillageAsValid', false);
        $response->assertSee('openValidationBreakdown', false);
        $response->assertSee('Lihat rincian desa');
        $response->assertSee('Detail Status Update Desa');
        $response->assertSee("openStatusModal('updated')", false);
        $response->assertSee("openStatusModal('not_updated')", false);
        $response->assertSee("openStatusModal('kecamatan_not_updated')", false);
    }

    public function test_skp_desa_regions_endpoint_fetches_and_caches_regions_and_supports_refresh(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        $callCount = 0;
        Http::fake([
            $scriptUrl . '*' => function () use (&$callCount) {
                $callCount++;
                return Http::response([
                    'success' => true,
                    'sheetName' => 'ACEH',
                    'regions' => [
                        [
                            'rowIndex' => 2,
                            'kabupaten' => 'ACEH SELATAN',
                            'kodeKecamatan' => '0101',
                            'kecamatan' => 'BAKONGAN',
                            'kodeDesa' => '2001',
                            'desa' => 'KEUDE BAKONGAN',
                            'pkb' => $callCount === 1 ? 'SAID RAYDHA HAJMAR' : 'SAID RAYDHA UPDATE',
                            'nip' => '198409062010011009',
                            'keterangan' => 'Sudah Diubah (15/12/2026 15:10) | Kolom: F',
                            'isUpdated' => true,
                        ],
                        [
                            'rowIndex' => 3,
                            'kabupaten' => 'ACEH SELATAN',
                            'kodeKecamatan' => '0101',
                            'kecamatan' => 'BAKONGAN',
                            'kodeDesa' => '2002',
                            'desa' => 'UJONG MANGKI',
                            'pkb' => '',
                            'nip' => '',
                            'keterangan' => '',
                            'isUpdated' => false,
                        ],
                    ],
                    'summary' => [
                        'totalDesa' => 2,
                        'totalKabupaten' => 1,
                        'totalKecamatan' => 1,
                        'emptyPkbCount' => 1,
                        'updatedDesaCount' => 1,
                    ],
                ], 200);
            },
        ]);

        // Panggilan pertama hit Apps Script
        $res1 = $this->getJson('/update-skp-desa/regions');
        $res1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('regions.0.kodeKecamatan', '0101')
            ->assertJsonPath('regions.0.kodeDesa', '2001')
            ->assertJsonPath('regions.0.pkb', 'SAID RAYDHA HAJMAR')
            ->assertJsonPath('regions.0.isUpdated', true)
            ->assertJsonPath('regions.1.isUpdated', false)
            ->assertJsonPath('summary.updatedDesaCount', 1)
            ->assertJsonPath('summary.emptyPkbCount', 1);
        $this->assertSame(1, $callCount);

        // Panggilan kedua memakai cache (tidak hit HTTP lagi)
        $res2 = $this->getJson('/update-skp-desa/regions');
        $res2->assertOk()->assertJsonPath('regions.0.pkb', 'SAID RAYDHA HAJMAR');
        $this->assertSame(1, $callCount);

        // Panggilan dengan ?refresh=1 memaksa refresh cache
        $res3 = $this->getJson('/update-skp-desa/regions?refresh=1');
        $res3->assertOk()->assertJsonPath('regions.0.pkb', 'SAID RAYDHA UPDATE');
        $this->assertSame(2, $callCount);
    }

    public function test_skp_desa_row_endpoint_returns_columns(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        Http::fake([
            $scriptUrl . '*' => Http::response([
                'success' => true,
                'sheetName' => 'ACEH',
                'rowIndex' => 2,
                'kabupaten' => 'ACEH SELATAN',
                'kodeKecamatan' => '0101',
                'kecamatan' => 'BAKONGAN',
                'kodeDesa' => '2001',
                'desa' => 'KEUDE BAKONGAN',
                'pkb' => 'SAID RAYDHA HAJMAR',
                'nip' => '198409062010011009',
                'keterangan' => 'Sudah Diubah (15/12/2026 15:10) | Kolom: K',
                'isUpdated' => true,
                'kecamatanVillages' => [
                    ['rowIndex' => 2, 'kodeDesa' => '2001', 'desa' => 'KEUDE BAKONGAN', 'pkb' => 'SAID RAYDHA HAJMAR', 'isCurrent' => true],
                    ['rowIndex' => 3, 'kodeDesa' => '2002', 'desa' => 'UJONG MANGKI', 'pkb' => 'AZIZAH', 'isCurrent' => false],
                ],
                'columns' => [
                    ['colIndex' => 1, 'colLetter' => 'A', 'header' => 'KABUPATEN', 'value' => 'ACEH SELATAN', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'identity', 'editable' => false],
                    ['colIndex' => 2, 'colLetter' => 'B', 'header' => 'KODE KECAMATAN', 'value' => '0101', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'identity', 'editable' => false],
                    ['colIndex' => 3, 'colLetter' => 'C', 'header' => 'KECAMATAN', 'value' => 'BAKONGAN', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'identity', 'editable' => false],
                    ['colIndex' => 4, 'colLetter' => 'D', 'header' => 'KODE DESA', 'value' => '2001', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'identity', 'editable' => false],
                    ['colIndex' => 5, 'colLetter' => 'E', 'header' => 'NAMA DESA', 'value' => 'KEUDE BAKONGAN', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'identity', 'editable' => false],
                    ['colIndex' => 6, 'colLetter' => 'F', 'header' => 'NAMA PKB', 'value' => 'SAID RAYDHA HAJMAR', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'pkb', 'editable' => true],
                    ['colIndex' => 7, 'colLetter' => 'G', 'header' => 'NIP', 'value' => '198409062010011009', 'bgColor' => '#ffffff', 'colorGroup' => 'none', 'role' => 'pkb', 'editable' => true],
                    ['colIndex' => 8, 'colLetter' => 'H', 'header' => 'Tersedianya laporan cakupan mCPR sebesar 61.9%', 'value' => '61.9%', 'bgColor' => '#92d050', 'colorGroup' => 'green', 'role' => 'indicator', 'editable' => true],
                    ['colIndex' => 10, 'colLetter' => 'J', 'header' => 'Target Peserta KB MKJP', 'value' => '150', 'bgColor' => '#00b0f0', 'colorGroup' => 'blue', 'role' => 'indicator', 'editable' => true],
                    ['colIndex' => 11, 'colLetter' => 'K', 'header' => 'Target Peserta KB Non MKJP', 'value' => '156', 'bgColor' => '#ff0000', 'colorGroup' => 'red', 'role' => 'indicator', 'editable' => true, 'validation' => ['target' => 626, 'kecamatanTotal' => 482, 'otherDesaTotal' => 326, 'diff' => -144, 'matched' => false, 'villageValues' => ['2' => '156', '3' => '326']]],
                    ['colIndex' => 17, 'colLetter' => 'Q', 'header' => 'Tersedianya laporan Kegiatan Komunikasi, Informasi, dan Edukasi Program Bangga Kencana Kepada Masyarakat sebanyak 132 kali', 'value' => '44', 'bgColor' => '#ff0000', 'colorGroup' => 'red', 'role' => 'indicator', 'editable' => true, 'validation' => ['target' => 132, 'kecamatanTotal' => 100, 'otherDesaTotal' => 56, 'diff' => -32, 'matched' => false, 'ruleType' => 'per_pkb', 'perPkbTarget' => 132, 'pkbCount' => 2, 'currentPkbKey' => 'NIP:198409062010011009', 'currentPkbName' => 'SAID RAYDHA HAJMAR', 'currentPkbVillageCount' => 3, 'hasEmptyPkb' => false, 'pkbBreakdown' => [['key' => 'NIP:198409062010011009', 'pkb' => 'SAID RAYDHA HAJMAR', 'villageCount' => 3, 'target' => 132, 'total' => 100, 'diff' => -32, 'matched' => false, 'isCurrentPkb' => true], ['key' => 'NIP:197507292008012002', 'pkb' => 'AZIZAH', 'villageCount' => 4, 'target' => 132, 'total' => 164, 'diff' => 32, 'matched' => false, 'isCurrentPkb' => false]], 'villageValues' => ['2' => '44', '3' => '164']]],
                    ['colIndex' => 45, 'colLetter' => 'AS', 'header' => 'KETERANGAN', 'value' => 'Sudah Diubah (15/12/2026 15:10) | Kolom: K', 'bgColor' => '#e0f2fe', 'colorGroup' => 'blue', 'role' => 'system', 'editable' => false],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/update-skp-desa/row?rowIndex=2');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('kodeDesa', '2001')
            ->assertJsonPath('desa', 'KEUDE BAKONGAN')
            ->assertJsonPath('isUpdated', true)
            ->assertJsonPath('columns.4.role', 'identity')
            ->assertJsonPath('columns.7.value', '61.9%')
            ->assertJsonPath('columns.7.colorGroup', 'green')
            ->assertJsonPath('columns.8.colorGroup', 'blue')
            ->assertJsonPath('columns.9.bgColor', '#ff0000')
            ->assertJsonPath('columns.9.colorGroup', 'red')
            ->assertJsonPath('columns.9.validation.target', 626)
            ->assertJsonPath('columns.9.validation.matched', false)
            ->assertJsonPath('columns.9.validation.villageValues.3', '326')
            ->assertJsonPath('columns.10.validation.ruleType', 'per_pkb')
            ->assertJsonPath('columns.10.validation.perPkbTarget', 132)
            ->assertJsonPath('columns.10.validation.pkbCount', 2)
            ->assertJsonPath('columns.10.validation.target', 132)
            ->assertJsonPath('columns.10.validation.matched', false)
            ->assertJsonPath('columns.10.validation.pkbBreakdown.0.total', 100)
            ->assertJsonPath('columns.10.validation.pkbBreakdown.1.total', 164)
            ->assertJsonPath('kecamatanVillages.1.desa', 'UJONG MANGKI')
            ->assertJsonPath('columns.11.role', 'system')
            ->assertJsonPath('columns.11.editable', false);
    }

    public function test_skp_desa_update_row_forwards_valid_updates_and_clears_regions_cache_when_pkb_updated(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        Cache::put(SkpDesaService::REGIONS_CACHE_KEY, ['dummy' => true], 300);

        $capturedPayload = null;
        Http::fake([
            $scriptUrl => function ($request) use (&$capturedPayload) {
                $capturedPayload = $request->data();
                return Http::response([
                    'success' => true,
                    'rowIndex' => 2,
                    'kabupaten' => 'ACEH SELATAN',
                    'kodeKecamatan' => '0101',
                    'kecamatan' => 'BAKONGAN',
                    'kodeDesa' => '2001',
                    'desa' => 'KEUDE BAKONGAN',
                    'pkb' => 'SAID RAYDHA HAJMAR',
                    'nip' => '198409062010011009',
                    'keterangan' => 'Sudah Diubah (15/12/2026 15:15) | Kolom: K (Sesuai -> Hijau)',
                    'isUpdated' => true,
                    'pkbUpdated' => false,
                    'updatedCount' => 1,
                    'validationResults' => [
                        ['colIndex' => 11, 'colLetter' => 'K', 'header' => 'Target Peserta KB Non MKJP', 'target' => 626, 'total' => 626, 'diff' => 0, 'matched' => true, 'color' => '#92d050'],
                    ],
                    'updatedAt' => '15/12/2026 15:15:00',
                    'columns' => [],
                ], 200);
            },
        ]);

        $response = $this->postJson('/update-skp-desa/row', [
            'rowIndex' => 2,
            'kabupaten' => 'ACEH SELATAN',
            'kecamatan' => 'BAKONGAN',
            'desa' => 'KEUDE BAKONGAN',
            'updates' => [
                '11' => '300',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('isUpdated', true)
            ->assertJsonPath('updatedCount', 1)
            ->assertJsonPath('validationResults.0.matched', true)
            ->assertJsonPath('validationResults.0.color', '#92d050');

        $this->assertSame('updateRow', $capturedPayload['action']);
        $this->assertSame('300', $capturedPayload['updates']['11']);
        // Cache regions selalu dibersihkan walau hanya indikator yang berubah agar status KETERANGAN ikut terbarui
        $this->assertFalse(Cache::has(SkpDesaService::REGIONS_CACHE_KEY));
    }

    public function test_skp_desa_update_row_rejects_locked_identity_columns(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        Http::fake();

        foreach ([1, 2, 3, 4, 5] as $lockedCol) {
            $response = $this->postJson('/update-skp-desa/row', [
                'rowIndex' => 2,
                'kabupaten' => 'ACEH SELATAN',
                'kecamatan' => 'BAKONGAN',
                'desa' => 'KEUDE BAKONGAN',
                'updates' => [
                    (string) $lockedCol => 'TIDAK BOLEH DIUBAH',
                ],
            ]);

            $response->assertStatus(422)
                ->assertJson(['success' => false]);
        }

        Http::assertNothingSent();
    }

    public function test_skp_desa_update_row_automatically_retries_when_apps_script_lock_is_busy(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        Http::fake([
            $scriptUrl => Http::sequence()
                ->push([
                    'success' => false,
                    'code' => 'LOCK_BUSY',
                    'error' => 'Batas waktu penguncian habis: proses lain menahan kunci terlalu lama.',
                ], 200)
                ->push([
                    'success' => true,
                    'rowIndex' => 2,
                    'updatedCount' => 1,
                    'isUpdated' => true,
                    'columns' => [],
                ], 200),
        ]);

        $response = $this->postJson('/update-skp-desa/row', [
            'rowIndex' => 2,
            'kabupaten' => 'ACEH SELATAN',
            'kecamatan' => 'BAKONGAN',
            'desa' => 'KEUDE BAKONGAN',
            'updates' => [
                '11' => '300',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('updatedCount', 1);

        Http::assertSentCount(2);
    }

    public function test_skp_desa_confirm_no_changes_marks_village_as_updated_without_editing_cells(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        Cache::put(SkpDesaService::REGIONS_CACHE_KEY, ['dummy' => true], 300);

        $capturedPayload = null;
        Http::fake([
            $scriptUrl => function ($request) use (&$capturedPayload) {
                $capturedPayload = $request->data();
                return Http::response([
                    'success' => true,
                    'confirmed' => true,
                    'rowIndex' => 2,
                    'kabupaten' => 'ACEH SELATAN',
                    'kecamatan' => 'BAKONGAN',
                    'desa' => 'KEUDE BAKONGAN',
                    'keterangan' => 'Sudah Dicek / Sesuai (17/12/2026 09:50)',
                    'isUpdated' => true,
                    'updatedCount' => 0,
                    'updatedAt' => '17/12/2026 09:50:00',
                    'columns' => [],
                ], 200);
            },
        ]);

        $response = $this->postJson('/update-skp-desa/row', [
            'rowIndex' => 2,
            'kabupaten' => 'ACEH SELATAN',
            'kecamatan' => 'BAKONGAN',
            'desa' => 'KEUDE BAKONGAN',
            'confirmNoChanges' => true,
            'updates' => [],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('confirmed', true)
            ->assertJsonPath('isUpdated', true)
            ->assertJsonPath('updatedCount', 0);

        $this->assertTrue((bool) ($capturedPayload['confirmNoChanges'] ?? false));
        $this->assertFalse(Cache::has(SkpDesaService::REGIONS_CACHE_KEY));
    }

    public function test_skp_desa_row_endpoint_retries_once_on_connection_timeout(): void
    {
        $scriptUrl = 'https://script.google.com/macros/s/dummy-skp-desa/exec';
        Config::set('services.google_script.skp_desa', $scriptUrl);

        $calls = 0;
        Http::fake([
            $scriptUrl . '*' => function () use (&$calls) {
                $calls++;
                if ($calls === 1) {
                    throw new ConnectionException('cURL error 28: Operation timed out after 25002 milliseconds');
                }

                return Http::response([
                    'success' => true,
                    'rowIndex' => 6,
                    'desa' => 'DARUL IKHSAN',
                    'columns' => [],
                ], 200);
            },
        ]);

        $response = $this->getJson('/update-skp-desa/row?rowIndex=6');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('desa', 'DARUL IKHSAN');

        $this->assertSame(2, $calls);
    }
}

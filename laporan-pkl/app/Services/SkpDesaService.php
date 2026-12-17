<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SkpDesaService
{
    public const REGIONS_CACHE_KEY = 'skp_desa_regions_v3';
    public const CACHE_TTL_SECONDS = 300;
    public const LOCKED_COLUMNS = [1, 2, 3, 4, 5];

    public function getScriptUrl(): string
    {
        return trim((string) config('services.google_script.skp_desa', ''));
    }

    public function isConfigured(): bool
    {
        return $this->getScriptUrl() !== '';
    }

    /**
     * Ambil daftar seluruh wilayah desa (Kabupaten, Kecamatan, Desa, PKB, NIP) dari Apps Script dengan cache.
     *
     * @throws \RuntimeException jika belum dikonfigurasi atau respons upstream gagal.
     */
    public function getRegions(bool $forceRefresh = false): array
    {
        $url = $this->requireUrl();

        if ($forceRefresh) {
            Cache::forget(self::REGIONS_CACHE_KEY);
        }

        $cached = Cache::remember(self::REGIONS_CACHE_KEY, self::CACHE_TTL_SECONDS, function () use ($url) {
            $response = Http::timeout(45)
                ->acceptJson()
                ->get($url, ['action' => 'getRegions']);

            if (!$response->ok()) {
                throw new \RuntimeException('Gagal menghubungi Google Spreadsheet (HTTP ' . $response->status() . ').');
            }

            $json = $response->json();
            if (!is_array($json) || !($json['success'] ?? false) || !is_array($json['regions'] ?? null)) {
                $err = is_array($json) ? ($json['error'] ?? 'Format respons Apps Script tidak valid.') : 'Respons Apps Script bukan JSON valid.';
                throw new \RuntimeException((string) $err);
            }

            $regions = array_values(array_map(static function (array $row) {
                $keterangan = trim((string) ($row['keterangan'] ?? ''));

                return [
                    'rowIndex' => (int) ($row['rowIndex'] ?? 0),
                    'kabupaten' => trim((string) ($row['kabupaten'] ?? '')),
                    'kodeKecamatan' => trim((string) ($row['kodeKecamatan'] ?? '')),
                    'kecamatan' => trim((string) ($row['kecamatan'] ?? '')),
                    'kodeDesa' => trim((string) ($row['kodeDesa'] ?? '')),
                    'desa' => trim((string) ($row['desa'] ?? '')),
                    'pkb' => trim((string) ($row['pkb'] ?? '')),
                    'nip' => trim((string) ($row['nip'] ?? '')),
                    'keterangan' => $keterangan,
                    'isUpdated' => (bool) ($row['isUpdated'] ?? ($keterangan !== '')),
                ];
            }, $json['regions']));

            $summary = $json['summary'] ?? $this->buildSummary($regions);

            return [
                'sheetName' => (string) ($json['sheetName'] ?? 'ACEH'),
                'regions' => $regions,
                'summary' => $summary,
                'cachedAt' => now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            ];
        });

        return $cached;
    }

    /**
     * Ambil seluruh kolom (identitas, PKB/NIP, & 37 indikator) untuk satu baris desa.
     *
     * @throws \RuntimeException jika belum dikonfigurasi atau respons upstream gagal.
     */
    public function getRow(int $rowIndex): array
    {
        $url = $this->requireUrl();
        $maxAttempts = 2;
        $response = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::timeout(50)
                    ->acceptJson()
                    ->get($url, [
                        'action' => 'getRow',
                        'rowIndex' => $rowIndex,
                    ]);
                break;
            } catch (ConnectionException $e) {
                if ($attempt < $maxAttempts) {
                    if (!app()->runningUnitTests()) {
                        usleep(800000);
                    }
                    continue;
                }

                throw new \RuntimeException('Koneksi ke Google Spreadsheet terlalu lama (timeout). Silakan coba buka desa sekali lagi.', 0, $e);
            }
        }

        if (!$response->ok()) {
            throw new \RuntimeException('Gagal mengambil detail baris desa (HTTP ' . $response->status() . ').');
        }

        $json = $response->json();
        if (!is_array($json) || !($json['success'] ?? false) || !is_array($json['columns'] ?? null)) {
            $err = is_array($json) ? ($json['error'] ?? 'Data baris desa tidak ditemukan.') : 'Respons Apps Script tidak valid.';
            throw new \RuntimeException((string) $err);
        }

        return $json;
    }

    /**
     * Kirim perubahan sel (kolom >= 6) ke Apps Script lalu segarkan cache wilayah jika PKB/NIP ikut berubah.
     *
     * @param array<int|string, mixed> $updates
     *
     * @throws \InvalidArgumentException|\RuntimeException
     */
    public function updateRow(int $rowIndex, string $kabupaten, string $kecamatan, string $desa, array $updates, bool $confirmNoChanges = false): array
    {
        $url = $this->requireUrl();

        $cleanUpdates = [];
        foreach ($updates as $colKey => $val) {
            if (!is_numeric($colKey)) {
                continue;
            }
            $colIndex = (int) $colKey;
            if (in_array($colIndex, self::LOCKED_COLUMNS, true)) {
                throw new \InvalidArgumentException('Kolom identitas wilayah (Kabupaten, Kode Kecamatan, Kecamatan, Kode Desa, dan Nama Desa) dikunci dan tidak boleh diubah.');
            }
            if ($colIndex < 6) {
                throw new \InvalidArgumentException('Indeks kolom tidak valid.');
            }

            $cleanUpdates[(string) $colIndex] = $val === null ? '' : trim((string) $val);
        }

        if ($cleanUpdates === [] && !$confirmNoChanges) {
            throw new \InvalidArgumentException('Minimal harus ada 1 perubahan kolom yang dikirim.');
        }

        $payload = [
            'action' => 'updateRow',
            'rowIndex' => $rowIndex,
            'kabupaten' => trim($kabupaten),
            'kecamatan' => trim($kecamatan),
            'desa' => trim($desa),
            'updates' => $cleanUpdates,
            'confirmNoChanges' => $confirmNoChanges,
        ];

        $maxAttempts = 3;
        $json = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $response = Http::timeout(55)
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);

            if (!$response->ok()) {
                throw new \RuntimeException('Gagal menyimpan ke Google Spreadsheet (HTTP ' . $response->status() . ').');
            }

            $json = $response->json();
            if (is_array($json) && ($json['success'] ?? false)) {
                break;
            }

            $err = is_array($json) ? (string) ($json['error'] ?? 'Gagal memperbarui Spreadsheet.') : 'Respons Apps Script tidak valid.';
            $isLockBusy = is_array($json) && $this->isLockBusyError($json, $err);

            if ($isLockBusy && $attempt < $maxAttempts) {
                if (!app()->runningUnitTests()) {
                    usleep($attempt * 1200000);
                }
                continue;
            }

            if ($isLockBusy) {
                throw new \RuntimeException('Antrean simpan ke Google Spreadsheet sedang padat karena banyak petugas menyimpan bersamaan. Data Anda di layar tetap aman — silakan klik Simpan Perubahan lagi dalam beberapa detik.');
            }

            throw new \RuntimeException($err);
        }

        Cache::forget(self::REGIONS_CACHE_KEY);

        return $json;
    }

    private function isLockBusyError(array $json, string $errorMessage): bool
    {
        if (strtoupper((string) ($json['code'] ?? '')) === 'LOCK_BUSY') {
            return true;
        }

        return preg_match('/penguncian|lock|sibuk|antrean/i', $errorMessage) === 1;
    }

    private function requireUrl(): string
    {
        $url = $this->getScriptUrl();
        if ($url === '') {
            throw new \RuntimeException('URL Google Apps Script untuk SKP Desa belum dikonfigurasi.');
        }

        return $url;
    }

    private function buildSummary(array $regions): array
    {
        $kabs = [];
        $kecs = [];
        $emptyPkb = 0;
        $updatedDesa = 0;

        foreach ($regions as $r) {
            if ($r['kabupaten'] !== '') {
                $kabs[$r['kabupaten']] = true;
            }
            if ($r['kabupaten'] !== '' || $r['kecamatan'] !== '') {
                $kecs[$r['kabupaten'] . '||' . $r['kecamatan']] = true;
            }
            if ($r['pkb'] === '') {
                $emptyPkb++;
            }
            if (!empty($r['isUpdated'])) {
                $updatedDesa++;
            }
        }

        return [
            'totalDesa' => count($regions),
            'totalKabupaten' => count($kabs),
            'totalKecamatan' => count($kecs),
            'emptyPkbCount' => $emptyPkb,
            'updatedDesaCount' => $updatedDesa,
        ];
    }
}

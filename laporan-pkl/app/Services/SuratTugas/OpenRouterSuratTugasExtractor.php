<?php

namespace App\Services\SuratTugas;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Ekstraksi Surat Tugas menggunakan OpenRouter (model gratis dengan auto-fallback).
 *
 * Jika satu model sedang limit (429), error, timeout, atau output tidak valid,
 * otomatis mencoba model berikutnya dalam daftar sampai berhasil.
 *
 * Mendukung 2 sumber input:
 * - Teks terstruktur dari PDF (cepat, hemat token, bekerja di semua model)
 * - Gambar halaman (JPG/PNG atau halaman PDF scan yang dirender canvas di browser)
 */
class OpenRouterSuratTugasExtractor
{
    private const ENDPOINT = 'https://openrouter.ai/api/v1/chat/completions';

    public static function isEnabled(): bool
    {
        return filled(config('services.openrouter.key'));
    }

    /**
     * @param  string  $plainText  Teks hasil ekstraksi pdf.js (kosong jika scan/gambar)
     * @param  array<int, string>  $imageDataUrls  Data URL gambar (data:image/jpeg;base64,...)
     * @return array{data: array, model: string, tried: array<int, string>}
     */
    public function extract(string $plainText = '', array $imageDataUrls = []): array
    {
        $apiKey = (string) config('services.openrouter.key');
        if ($apiKey === '') {
            throw new RuntimeException('OPENROUTER_API_KEY belum dikonfigurasi di .env.');
        }

        $useImages = count($imageDataUrls) > 0 && mb_strlen(trim($plainText)) < 50;
        $visionModels = (array) config('services.openrouter.models', []);
        $textModels = (array) config('services.openrouter.text_models', []);

        $models = $useImages
            ? $visionModels
            : array_values(array_unique(array_merge($textModels, $visionModels)));

        if (empty($models)) {
            throw new RuntimeException('Daftar model OpenRouter kosong.');
        }

        $content = $this->buildUserContent($plainText, $useImages ? $imageDataUrls : []);
        $timeout = $useImages ? 45 : 20;
        $errors = [];

        foreach ($models as $model) {
            try {
                $raw = $this->callModel($apiKey, $model, $content, $timeout);
                $parsed = $this->decodeJson($raw);
                if (! is_array($parsed)) {
                    throw new RuntimeException('Output bukan JSON valid.');
                }

                return [
                    'data' => $this->normalize($parsed),
                    'model' => $model,
                    'tried' => array_keys($errors),
                ];
            } catch (\Throwable $e) {
                $reason = mb_substr($e->getMessage(), 0, 180);
                $errors[$model] = $reason;
                Log::warning("OpenRouter model {$model} gagal: {$reason}");
            }
        }

        $summary = implode('; ', array_map(
            fn ($m, $r) => "{$m} ({$r})",
            array_keys($errors),
            array_values($errors)
        ));

        throw new RuntimeException('Semua model OpenRouter gagal merespons: ' . $summary);
    }

    private function buildUserContent(string $plainText, array $imageDataUrls): string|array
    {
        if (! empty($imageDataUrls)) {
            $parts = [['type' => 'text', 'text' => $this->prompt()]];
            foreach (array_slice($imageDataUrls, 0, 3) as $url) {
                $parts[] = ['type' => 'image_url', 'image_url' => ['url' => $url]];
            }

            return $parts;
        }

        return $this->prompt() . "\n\n--- ISI TEKS SURAT TUGAS ---\n" . mb_substr($plainText, 0, 20000);
    }

    private function callModel(string $apiKey, string $model, string|array $content, int $timeout = 45): string
    {
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $content],
            ],
            'temperature' => 0,
            'max_tokens' => 1800,
        ];

        // Matikan tahap thinking pada model reasoning (seperti Nemotron) agar tidak
        // menghabiskan waktu 20-60 detik berpikir — langsung kembalikan JSON (~2-4 detik).
        if (str_contains($model, 'nemotron') || str_contains($model, 'reasoning')) {
            $payload['reasoning'] = ['effort' => 'none'];
        }

        $response = Http::connectTimeout(10)
            ->timeout($timeout)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'HTTP-Referer' => config('app.url', 'https://kemendukbangga-datapubg.com'),
                'X-Title' => config('app.name', 'Kemendukbangga DataPUBG'),
            ])
            ->post(self::ENDPOINT, $payload);

        if ($response->failed()) {
            $msg = $response->json('error.metadata.raw')
                ?? $response->json('error.message')
                ?? ('HTTP ' . $response->status());
            throw new RuntimeException((string) $msg);
        }

        $text = (string) ($response->json('choices.0.message.content') ?? '');
        if (trim($text) === '') {
            throw new RuntimeException('Respons kosong dari model.');
        }

        return $text;
    }

    private function decodeJson(string $raw): ?array
    {
        $clean = trim($raw);
        // Hapus markdown code fence ```json ... ``` jika ada.
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
        $clean = preg_replace('/\s*```$/', '', $clean);

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Ambil blok objek JSON terluar { ... } jika ada teks pengantar/penutup.
        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function prompt(): string
    {
        return <<<'TXT'
Anda adalah asisten administrasi kantor pemerintah Indonesia. Baca SURAT TUGAS berikut
lalu ekstrak variabel pentingnya PERSIS seperti tertulis di surat (jangan mengarang).

Balas HANYA dengan satu objek JSON valid (tanpa penjelasan, tanpa markdown) dengan struktur persis berikut:
{
  "nomor_surat": "",
  "pegawai": [
    {"nama": "", "nip": "", "pangkat_golongan": "", "jabatan": ""}
  ],
  "maksud_tujuan": "",
  "lokasi_tujuan": [],
  "tanggal_mulai": null,
  "tanggal_selesai": null,
  "tanggal_pelaksanaan_teks": "",
  "lama_hari": null,
  "kendaraan": "",
  "mak": "",
  "tempat_dikeluarkan": "",
  "tanggal_dikeluarkan": null,
  "penandatangan_jabatan": "",
  "penandatangan_nama": "",
  "penandatangan_nip": ""
}

Aturan:
- nomor_surat: nomor surat tugas (BUKAN nomor peraturan pada bagian "Dasar"), hilangkan spasi berlebih sekitar "/".
- pegawai: semua orang yang ditugaskan berurutan. Kolom tabel dipisah TAB. Untuk setiap pegawai:
  * nama: nama lengkap beserta gelar (tanpa nomor urut 1., 2., dst).
  * nip: angka saja, kosong ("") jika tidak tercantum.
  * jabatan: nama jabatan/pekerjaan (contoh: "Kepala Perwakilan BKKBN Provinsi Aceh", "Pranata Komputer Ahli Muda", "Operator Layanan Operasional").
  * pangkat_golongan: HANYA pangkat/golongan ruang (contoh: "IV", "III", "V", "Penata (III/c)"). JANGAN masukkan jabatan ke pangkat_golongan.
- maksud_tujuan: maksud/tujuan penugasan (biasanya setelah "dalam rangka"), tanpa lokasi dan tanpa tanggal.
- lokasi_tujuan: array string, satu elemen per kabupaten/kota/tempat tujuan.
- tanggal_mulai, tanggal_selesai, tanggal_dikeluarkan: format "YYYY-MM-DD" atau null jika tidak ada.
- tanggal_pelaksanaan_teks: teks tanggal pelaksanaan seperti tertulis di surat (mis. "2 sd 5 Desember 2026").
- lama_hari: angka integer (mis. 4) atau null.
- kendaraan: alat transportasi yang disebut (mis. "Mobil Dinas").
- mak: kode Mata Anggaran Kegiatan (MAK) lengkap seperti tertulis.
- Abaikan placeholder seperti ${ttd} atau ${ttd_pengirim}. Jangan sisakan karakter pemisah seperti "|" di nilai field mana pun. Gunakan "" atau null jika tidak ditemukan.
TXT;
    }

    private function normalize(array $d): array
    {
        $str = fn ($k) => trim((string) ($d[$k] ?? ''));
        $date = function ($k) use ($d) {
            $v = trim((string) ($d[$k] ?? ''));

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        };

        $pegawai = [];
        foreach (($d['pegawai'] ?? []) as $p) {
            if (! is_array($p)) {
                continue;
            }
            $item = $this->normalizePegawai($p);
            if ($item !== null) {
                $pegawai[] = $item;
            }
        }

        $lokasi = $d['lokasi_tujuan'] ?? [];
        if (is_string($lokasi)) {
            $lokasi = preg_split('/\s*(?:,|;|\bdan\b)\s*/iu', $lokasi) ?: [];
        }

        return [
            'nomor_surat' => $str('nomor_surat'),
            'pegawai' => $pegawai,
            'maksud_tujuan' => $str('maksud_tujuan'),
            'lokasi_tujuan' => array_values(array_filter(array_map('trim', (array) $lokasi))),
            'tanggal_mulai' => $date('tanggal_mulai'),
            'tanggal_selesai' => $date('tanggal_selesai'),
            'tanggal_pelaksanaan_teks' => $str('tanggal_pelaksanaan_teks'),
            'lama_hari' => isset($d['lama_hari']) && is_numeric($d['lama_hari']) ? (int) $d['lama_hari'] : null,
            'kendaraan' => $str('kendaraan'),
            'mak' => $str('mak'),
            'tempat_dikeluarkan' => $str('tempat_dikeluarkan'),
            'tanggal_dikeluarkan' => $date('tanggal_dikeluarkan'),
            'penandatangan_jabatan' => $str('penandatangan_jabatan'),
            'penandatangan_nama' => $str('penandatangan_nama'),
            'penandatangan_nip' => preg_replace('/\s+/', '', $str('penandatangan_nip')),
        ];
    }

    private function normalizePegawai(array $p): ?array
    {
        $stripPipe = fn (string $v): string => trim(preg_replace('/\s*\|\s*/', ' ', trim($v, " \t|")));

        $nama = trim(preg_replace('/^\d+\s*[.)]\s*/', '', $stripPipe((string) ($p['nama'] ?? ''))));
        if ($nama === '') {
            return null;
        }

        $nip = preg_replace('/\s+/', '', trim((string) ($p['nip'] ?? ''), " \t|"));
        $pangkatRaw = trim((string) ($p['pangkat_golongan'] ?? ''), " \t|");
        $jabatan = $stripPipe((string) ($p['jabatan'] ?? ''));

        if ($jabatan === '' && str_contains($pangkatRaw, '|')) {
            $parts = array_values(array_filter(array_map('trim', explode('|', $pangkatRaw)), fn ($x) => $x !== ''));
            $golParts = [];
            $jabParts = [];
            foreach ($parts as $part) {
                if ($this->looksLikeGolongan($part)) {
                    $golParts[] = $part;
                } else {
                    $jabParts[] = $part;
                }
            }
            if (! empty($jabParts)) {
                $jabatan = implode(' ', $jabParts);
                $pangkatRaw = implode(' ', $golParts);
            }
        } elseif ($jabatan === '' && $pangkatRaw !== '' && ! $this->looksLikeGolongan($pangkatRaw)) {
            $jabatan = $pangkatRaw;
            $pangkatRaw = '';
        }

        return [
            'nama' => $nama,
            'nip' => $nip,
            'pangkat_golongan' => $stripPipe($pangkatRaw),
            'jabatan' => $stripPipe($jabatan),
        ];
    }

    private function looksLikeGolongan(string $v): bool
    {
        return (bool) preg_match(
            '/^(?:(?i:gol\.?(?:ongan)?\s*)?(?:(?:Pembina|Penata|Pengatur|Juru)[\p{L}\s.]*)?)?[(,\s]*(?:IV|III|II|I|V|VI{0,3}|IX|X|XI|XII|XIII|XIV|XV|XVI|XVII)(?:\s*\/\s*[a-eA-E])?\s*\)?$/u',
            trim($v)
        );
    }
}

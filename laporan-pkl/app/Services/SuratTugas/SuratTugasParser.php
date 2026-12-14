<?php

namespace App\Services\SuratTugas;

/**
 * Pembaca Surat Tugas berbasis aturan (rule-based / pola teks).
 *
 * Input berupa baris-baris teks hasil ekstraksi PDF (dari pdf.js di browser).
 * Setiap baris = daftar segmen [x, y, text]; segmen dipisah jika ada jarak
 * horizontal yang lebar (kolom tabel / blok kiri-kanan).
 *
 * Parser ini TIDAK bergantung pada satu template tertentu, tetapi mengandalkan
 * kata kunci yang lazim di surat tugas pemerintah (Nomor, Kepada, Untuk,
 * dalam rangka, tanggal, selama .. hari, MAK, "Kota, tgl bulan tahun", dll).
 * Hasilnya tetap perlu diperiksa user.
 */
class SuratTugasParser
{
    public const MONTHS = [
        'januari' => 1, 'jan' => 1,
        'februari' => 2, 'pebruari' => 2, 'feb' => 2, 'peb' => 2,
        'maret' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5,
        'juni' => 6, 'jun' => 6,
        'juli' => 7, 'jul' => 7,
        'agustus' => 8, 'agu' => 8, 'agt' => 8, 'ags' => 8, 'agst' => 8,
        'september' => 9, 'sept' => 9, 'sep' => 9,
        'oktober' => 10, 'okt' => 10,
        'november' => 11, 'nopember' => 11, 'nov' => 11, 'nop' => 11,
        'desember' => 12, 'des' => 12,
    ];

    /** Regex nama bulan (urut dari yang terpanjang agar tidak terpotong). */
    private string $m;

    /** @var array<int, array{y: float|null, segs: array<int, array{x: float|null, text: string}>, text: string}> */
    private array $lines = [];

    private string $flat = '';

    public function __construct()
    {
        $names = array_keys(self::MONTHS);
        usort($names, fn ($a, $b) => strlen($b) - strlen($a));
        $this->m = '(?i:' . implode('|', $names) . ')\.?';
    }

    /**
     * @param  array|string  $input  Array baris terstruktur dari pdf.js
     *                                ([['y'=>..,'segs'=>[['x'=>..,'text'=>..]]], ...])
     *                                atau teks biasa (kolom dipisah TAB).
     */
    public function parse(array|string $input): array
    {
        $this->loadLines($input);

        $result = [
            'nomor_surat' => $this->findNomor(),
            'pegawai' => $this->findPegawai(),
            'maksud_tujuan' => '',
            'lokasi_tujuan' => [],
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
            'tanggal_pelaksanaan_teks' => '',
            'lama_hari' => null,
            'kendaraan' => '',
            'mak' => $this->findMak(),
            'tempat_dikeluarkan' => '',
            'tanggal_dikeluarkan' => null,
            'penandatangan_jabatan' => '',
            'penandatangan_nama' => '',
            'penandatangan_nip' => '',
        ];

        $result = array_merge($result, $this->parseUntuk());
        $result = array_merge($result, $this->findPenerbitan());

        // Lama hari dihitung dari rentang tanggal jika tidak tertulis.
        if (! $result['lama_hari'] && $result['tanggal_mulai'] && $result['tanggal_selesai']) {
            $diff = (new \DateTime($result['tanggal_mulai']))->diff(new \DateTime($result['tanggal_selesai']))->days;
            $result['lama_hari'] = $diff + 1;
        }

        return $result;
    }

    // ------------------------------------------------------------------
    // Persiapan teks
    // ------------------------------------------------------------------

    private function loadLines(array|string $input): void
    {
        $this->lines = [];

        if (is_string($input)) {
            foreach (preg_split('/\R/u', $input) as $raw) {
                $segs = [];
                foreach (explode("\t", $raw) as $t) {
                    $t = $this->clean($t);
                    if ($t !== '') {
                        $segs[] = ['x' => null, 'text' => $t];
                    }
                }
                if ($segs) {
                    $this->lines[] = ['y' => null, 'segs' => $segs];
                }
            }
        } else {
            foreach ($input as $line) {
                $segs = [];
                foreach (($line['segs'] ?? []) as $s) {
                    $t = $this->clean((string) ($s['text'] ?? ''));
                    if ($t !== '') {
                        $segs[] = ['x' => isset($s['x']) ? (float) $s['x'] : null, 'text' => $t];
                    }
                }
                if ($segs) {
                    $this->lines[] = ['y' => isset($line['y']) ? (float) $line['y'] : null, 'segs' => $segs];
                }
            }
        }

        foreach ($this->lines as &$l) {
            $l['text'] = implode("\t", array_column($l['segs'], 'text'));
        }
        unset($l);

        $this->flat = $this->clean(implode(' ', array_map(fn ($l) => str_replace("\t", ' ', $l['text']), $this->lines)));
    }

    private function clean(string $s): string
    {
        $s = str_replace(["\xC2\xA0", "\r"], ' ', $s);
        $s = preg_replace('/[ \x{00A0}\x{2000}-\x{200B}]+/u', ' ', $s);

        return trim($s);
    }

    // ------------------------------------------------------------------
    // Nomor surat
    // ------------------------------------------------------------------

    private function findNomor(): string
    {
        foreach ($this->lines as $line) {
            foreach ($line['segs'] as $seg) {
                if (preg_match('/^No(?:mor|\.)?\s*[:.]\s*(\S.*)$/iu', $seg['text'], $mm)) {
                    return $this->normalizeNomor($mm[1]);
                }
            }
        }
        if (preg_match('/SURAT\s+TUGAS.{0,40}?Nomor\s*:\s*(\S+(?:\s*\/\s*\S+)*)/iu', $this->flat, $mm)) {
            return $this->normalizeNomor($mm[1]);
        }

        return '';
    }

    private function normalizeNomor(string $s): string
    {
        $s = preg_replace('/\s*\/\s*/', '/', trim($s));
        $s = preg_replace('/\s*\.\s*(?=\S)/', '.', $s);

        return trim($s, " \t.,;");
    }

    // ------------------------------------------------------------------
    // Pegawai yang ditugaskan
    // ------------------------------------------------------------------

    private function findPegawai(): array
    {
        $count = count($this->lines);
        $start = null;
        $end = $count;

        foreach ($this->lines as $i => $line) {
            if ($start === null && preg_match('/(^|\t)\s*(Kepada|Memberi\s+Tugas\s+Kepada)\b/iu', $line['text'])) {
                $start = $i;
            } elseif ($start !== null && $i > $start && preg_match('/^\s*Untuk\b/iu', $line['text'])) {
                $end = $i;
                break;
            }
        }
        if ($start === null) {
            // Tanpa kata "Kepada": cari blok "Nama :" di seluruh dokumen.
            $start = 0;
        }

        $block = array_slice($this->lines, $start, $end - $start);

        // Gaya 1: blok kunci-nilai ("Nama : ...", "NIP : ...", "Jabatan : ...").
        $people = $this->parseKeyValuePeople($block);
        if ($people) {
            return $people;
        }

        // Gaya 2: daftar bernomor / tabel ("1. Nama <kolom> Jabatan <kolom> Gol").
        return $this->parseNumberedPeople($block);
    }

    private function emptyPerson(): array
    {
        return ['nama' => '', 'nip' => '', 'pangkat_golongan' => '', 'jabatan' => ''];
    }

    private function parseKeyValuePeople(array $block): array
    {
        $people = [];
        $cur = null;
        foreach ($block as $line) {
            // Gabungkan segmen agar "Nama | : | Budi" menjadi "Nama : Budi".
            $joined = preg_replace('/\s+/', ' ', str_replace("\t", ' ', $line['text']));
            foreach ([$joined] as $t) {
                $t = preg_replace('/^(?:Memberi\s+Tugas\s*)?(?:Kepada)?\s*:?\s*/iu', '', $t);
                $t = preg_replace('/^\d+\s*[.)]\s*/', '', $t);
                $t = preg_replace('/\s+:\s*/', ' : ', $t);
                if (preg_match('/^Nama(?:\s+Lengkap)?\s*:\s*(.+)$/iu', $t, $mm)) {
                    if ($cur) {
                        $people[] = $cur;
                    }
                    $cur = $this->emptyPerson();
                    $cur['nama'] = trim($mm[1]);
                } elseif ($cur && preg_match('/^NIP\.?\s*(?:\/\s*NRPTT|\/\s*NIK)?\s*:?\s*([\d\s]{8,})/iu', $t, $mm)) {
                    $cur['nip'] = preg_replace('/\s+/', '', $mm[1]);
                } elseif ($cur && preg_match('/^(?:Pangkat|Gol(?:ongan)?)[^:]*:\s*(.+)$/iu', $t, $mm)) {
                    $cur['pangkat_golongan'] = trim($mm[1]);
                } elseif ($cur && preg_match('/^Jabatan\s*:\s*(.+)$/iu', $t, $mm)) {
                    $cur['jabatan'] = trim($mm[1]);
                }
            }
        }
        if ($cur) {
            $people[] = $cur;
        }

        return $people;
    }

    private function parseNumberedPeople(array $block): array
    {
        $people = [];
        $cur = null;

        foreach ($block as $line) {
            $segs = array_column($line['segs'], 'text');

            // Buang label "Kepada :" / "Memberi Tugas :" yang berada di baris yang sama.
            $segs = array_values(array_filter(array_map(function ($t) {
                return trim(preg_replace('/^(Memberi\s+Tugas\s*)?(Kepada)?\s*:?\s*(?=\d+\s*[.)]|$)/iu', '', $t));
            }, $segs), fn ($t) => $t !== '' && ! preg_match('/^(Memberi\s+Tugas|Kepada)\s*:?$/iu', $t)));

            if (! $segs) {
                continue;
            }

            // Baris header tabel (No | Nama | NIP | Jabatan ...).
            if (preg_match('/^(No\.?|Nama)$/iu', $segs[0]) && count($segs) > 1) {
                continue;
            }

            if (preg_match('/^(\d+)\s*[.)]\s*(.*)$/u', $segs[0], $mm) || (count($segs) > 1 && preg_match('/^(\d+)$/', $segs[0], $mm))) {
                if ($cur) {
                    $people[] = $cur;
                }
                $cur = $this->emptyPerson();
                $rest = array_slice($segs, 1);
                $first = isset($mm[2]) ? trim($mm[2]) : '';
                if ($first === '' && $rest) {
                    $first = array_shift($rest);
                }
                $cur['nama'] = $first;
                foreach ($rest as $t) {
                    $this->classifyPersonSegment($cur, $t);
                }
            } elseif ($cur) {
                foreach ($segs as $t) {
                    $this->classifyPersonSegment($cur, $t);
                }
            }
        }
        if ($cur) {
            $people[] = $cur;
        }

        return array_values(array_filter($people, fn ($p) => $p['nama'] !== ''));
    }

    private function classifyPersonSegment(array &$p, string $t): void
    {
        $t = trim($t);
        if ($t === '' || $t === ':' || $t === '-') {
            return;
        }
        if (preg_match('/^NIP\.?\s*:?\s*([\d\s]{8,})$/iu', $t, $mm) || preg_match('/^(\d{18}|\d{8}\s\d{6}\s\d\s\d{3})$/', $t, $mm)) {
            $p['nip'] = preg_replace('/\s+/', '', $mm[1]);

            return;
        }
        $golRe = '/^(?:(?:Pembina|Penata|Pengatur|Juru)[\p{L}\s.]*)?[(,\s]*(?:IV|III|II|I|V|VI{0,3}|IX|X|XI|XII|XIII|XIV|XV|XVI|XVII)(?:\s*\/\s*[a-eA-E])?\s*\)?$/u';
        if (preg_match($golRe, $t)) {
            $p['pangkat_golongan'] = $p['pangkat_golongan'] ? $p['pangkat_golongan'] . ' ' . $t : $t;

            return;
        }
        $p['jabatan'] = $p['jabatan'] ? $p['jabatan'] . ' ' . $t : $t;
    }

    // ------------------------------------------------------------------
    // Paragraf "Untuk": maksud, lokasi, tanggal, lama, kendaraan
    // ------------------------------------------------------------------

    private function parseUntuk(): array
    {
        $out = [];
        $m = $this->m;

        $untuk = '';
        if (preg_match('/\bUntuk\s*:?\s*(.{10,1500}?)(?=\s(?:Demikian|Perhatian\s*:|Dikeluarkan|Ditetapkan|Tembusan)\b|\s[A-Z][\p{L}.\']+(?:\s[A-Z][\p{L}.\']+){0,3}\s*,\s*\d{1,2}\s+' . $m . '\s+\d{4}|$)/isu', $this->flat, $mm)) {
            $untuk = trim($mm[1]);
        }
        $source = $untuk !== '' ? $untuk : $this->flat;

        // ---- Tanggal pelaksanaan
        $range = '/(\d{1,2})(?:\s+(' . $m . ')(?:\s+(\d{4}))?)?\s*(?:s\.?\s*\/?\s*d\.?|sampai\s+dengan|hingga|sampai|dan|[-–—])\s*(\d{1,2})\s+(' . $m . ')\s+(\d{4})/iu';
        $single = '/(?:tanggal|tgl\.?|pada)\s+(?:\p{L}+,?\s+)?(\d{1,2})\s+(' . $m . ')\s+(\d{4})/iu';

        if (preg_match($range, $source, $d)) {
            $y2 = (int) $d[6];
            $m2 = $this->monthNum($d[5]);
            $m1 = $d[2] !== '' ? $this->monthNum($d[2]) : $m2;
            $y1 = ! empty($d[3]) ? (int) $d[3] : ($m1 > $m2 ? $y2 - 1 : $y2);
            $out['tanggal_mulai'] = $this->iso($y1, $m1, (int) $d[1]);
            $out['tanggal_selesai'] = $this->iso($y2, $m2, (int) $d[4]);
            $out['tanggal_pelaksanaan_teks'] = trim($d[0]);
        } elseif (preg_match($single, $source, $d)) {
            $out['tanggal_mulai'] = $out['tanggal_selesai'] = $this->iso((int) $d[3], $this->monthNum($d[2]), (int) $d[1]);
            $out['tanggal_pelaksanaan_teks'] = trim(preg_replace('/^(tanggal|tgl\.?|pada)\s+/iu', '', $d[0]));
        }

        // ---- Lama hari
        if (preg_match('/selama\s+(\d+)\s*(?:\(\s*[\p{L}\s]+\))?\s*hari/iu', $source, $d)
            || preg_match('/\b(\d+)\s*\(\s*[\p{L}\s]+\)\s*hari/iu', $source, $d)) {
            $out['lama_hari'] = (int) $d[1];
        }

        // ---- Kendaraan
        if (preg_match('/(?:dengan\s+)?menggunakan\s+(.{3,60}?)(?:\s*[.,;]|\s+(?:Adapun|dan\s+biaya|biaya|Segala)\b|$)/iu', $source, $d)) {
            $out['kendaraan'] = trim($d[1]);
        }

        // ---- Maksud & lokasi
        if ($untuk !== '') {
            $body = $untuk;
            // Potong sampai keterangan tanggal / lama / kendaraan.
            $body = preg_split('/\s(?:pada\s+)?(?:tanggal|tgl\.?|pada\s+hari|selama|terhitung|mulai)\s/iu', $body)[0];
            if (preg_match('/dalam\s+rangka\s+(.+)$/iu', $body, $d)) {
                $body = $d[1];
            } else {
                $body = preg_replace('/^(?:\d+\.\s*)?(?:melaksanakan|melakukan|mengikuti)\s+perjalanan\s+dinas\s*/iu', '', $body);
            }

            $lokasi = '';
            if (preg_match_all('/\s(?:di|ke)\s/iu', $body, $all, PREG_OFFSET_CAPTURE) && $all[0]) {
                $last = end($all[0]);
                $lokasi = trim(substr($body, $last[1] + strlen($last[0])));
                $maksud = trim(substr($body, 0, $last[1]));
            } else {
                $maksud = trim($body);
            }
            $out['maksud_tujuan'] = rtrim($maksud, " ,.;");
            if ($lokasi !== '') {
                $out['lokasi_tujuan'] = $this->splitLokasi($lokasi);
            }
        }

        if (empty($out['lokasi_tujuan']) && preg_match('/\b(?:Tempat\s+Tujuan|Tujuan|Lokasi|Tempat)\s*:\s*(.{3,200}?)(?=\s(?:Tanggal|Lama|Waktu|Untuk|Selama)\b|$)/iu', $this->flat, $d)) {
            $out['lokasi_tujuan'] = $this->splitLokasi($d[1]);
        }
        if (empty($out['maksud_tujuan']) && preg_match('/dalam\s+rangka\s+(.{5,300}?)(?:\s(?:di|ke)\s|[.;]|$)/iu', $this->flat, $d)) {
            $out['maksud_tujuan'] = trim($d[1]);
        }

        return $out;
    }

    private function splitLokasi(string $s): array
    {
        $s = rtrim(trim($s), ' .,;');
        $parts = preg_split('/\s*(?:,|;|\s&\s|\bdan\b|\bserta\b)\s*/iu', $s);

        return array_values(array_filter(array_map(fn ($p) => trim($p, " .\t"), $parts), fn ($p) => mb_strlen($p) > 1));
    }

    // ------------------------------------------------------------------
    // MAK
    // ------------------------------------------------------------------

    private function findMak(): string
    {
        if (! preg_match('/\b(?:MAK|Mata\s+Anggaran(?:\s+Kegiatan)?|Kode\s+Anggaran)\b\s*[:.]?\s*(.{0,120})/iu', $this->flat, $mm)) {
            return '';
        }
        $tok = '(?:[0-9A-Z]+(?![a-z])|\([0-9A-Z]{1,3}\))';
        if (preg_match('/^(\d' . '(?:[0-9A-Z]*(?![a-z]))(?:\s*[.\s]\s*' . $tok . ')*)/u', $mm[1], $code)) {
            return trim(preg_replace('/\s+/', ' ', $code[1]), ' .');
        }

        return '';
    }

    // ------------------------------------------------------------------
    // Tempat & tanggal dikeluarkan + penandatangan
    // ------------------------------------------------------------------

    private function findPenerbitan(): array
    {
        $m = $this->m;
        $out = [];
        $hitLine = null;
        $hitX = null;

        // Format "Ditetapkan di : X / Pada tanggal : dd Bulan yyyy"
        if (preg_match('/(?:Ditetapkan|Dikeluarkan)\s+di\s*:?\s*([\p{L} .\'-]{2,40}?)\s+(?:Pada\s+)?Tanggal\s*:?\s*(\d{1,2})\s+(' . $m . ')\s+(\d{4})/iu', $this->flat, $d)) {
            $out['tempat_dikeluarkan'] = trim($d[1]);
            $out['tanggal_dikeluarkan'] = $this->iso((int) $d[4], $this->monthNum($d[3]), (int) $d[2]);
            foreach ($this->lines as $i => $line) {
                if (preg_match('/Tanggal\s*:?\s*\d{1,2}\s+' . $m . '\s+\d{4}/iu', $line['text'])) {
                    $hitLine = $i;
                    foreach ($line['segs'] as $s) {
                        if (preg_match('/Tanggal/iu', $s['text'])) {
                            $hitX = $s['x'];
                        }
                    }
                }
            }
        } else {
            // Format "Banda Aceh, 01 Desember 2026" — ambil kemunculan terakhir.
            foreach ($this->lines as $i => $line) {
                foreach ($line['segs'] as $s) {
                    if (preg_match('/^([A-Z][\p{L} .\'-]{1,40}?)\s*,\s*(\d{1,2})\s+(' . $m . ')\s+(\d{4})$/u', $s['text'], $d)) {
                        $out['tempat_dikeluarkan'] = trim($d[1]);
                        $out['tanggal_dikeluarkan'] = $this->iso((int) $d[4], $this->monthNum($d[3]), (int) $d[2]);
                        $hitLine = $i;
                        $hitX = $s['x'];
                    }
                }
            }
        }

        if ($hitLine !== null) {
            $out = array_merge($out, $this->findSigner($hitLine, $hitX));
        }

        return $out;
    }

    private function findSigner(int $from, ?float $x0): array
    {
        $skip = '/(\$\{|Perhatian|Tembusan|Dokumen ini|ditandatangani secara elektronik|Balai Besar Sertifikasi|Powered by|^\d+\.\s)/iu';
        $collected = [];

        foreach (array_slice($this->lines, $from + 1, 25, true) as $line) {
            if (preg_match('/^\s*Tembusan/iu', $line['text'])) {
                break;
            }
            foreach ($line['segs'] as $s) {
                if ($x0 !== null && $s['x'] !== null && abs($s['x'] - $x0) > 70) {
                    continue; // kolom lain (mis. kotak "Perhatian" di kiri)
                }
                if (preg_match($skip, $s['text'])) {
                    continue;
                }
                $collected[] = ['y' => $line['y'], 'text' => $s['text']];
            }
        }
        if (! $collected) {
            return [];
        }

        $out = ['penandatangan_jabatan' => '', 'penandatangan_nama' => '', 'penandatangan_nip' => ''];
        $jabatan = [];
        $nameIdx = null;

        foreach ($collected as $k => $c) {
            if (preg_match('/^NIP\.?\s*:?\s*([\d\s]{8,})/iu', $c['text'], $d)) {
                $out['penandatangan_nip'] = preg_replace('/\s+/', '', $d[1]);
                break;
            }
            if ($nameIdx !== null) {
                continue;
            }
            $prev = $collected[$k - 1] ?? null;
            $bigGap = $prev && $c['y'] !== null && $prev['y'] !== null && ($c['y'] - $prev['y']) > 30;
            if ($k > 0 && ($bigGap || ($c['y'] === null && count($jabatan) >= 1 && $this->looksLikeName($c['text'])))) {
                $nameIdx = $k;
                $out['penandatangan_nama'] = $c['text'];
            } elseif ($nameIdx === null) {
                $jabatan[] = $c['text'];
            }
        }
        $out['penandatangan_jabatan'] = rtrim(trim(implode(' ', $jabatan)), ' ,');

        return $out;
    }

    private function looksLikeName(string $t): bool
    {
        return (bool) preg_match('/^[A-Z][\p{L}.\'\s,-]{2,60}$/u', $t)
            && ! preg_match('/\b(Kepala|Sekretaris|Direktur|Perwakilan|Provinsi|Plt|a\.n\.)\b/iu', $t);
    }

    // ------------------------------------------------------------------
    // Utilitas tanggal
    // ------------------------------------------------------------------

    private function monthNum(string $name): int
    {
        return self::MONTHS[strtolower(rtrim($name, '.'))] ?? 0;
    }

    private function iso(int $y, int $mo, int $d): ?string
    {
        return ($mo >= 1 && checkdate($mo, $d, $y)) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }
}

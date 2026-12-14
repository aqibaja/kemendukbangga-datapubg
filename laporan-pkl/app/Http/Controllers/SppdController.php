<?php

namespace App\Http\Controllers;

use App\Services\Sppd\SppdDocumentRegistry;
use App\Services\SuratTugas\OpenRouterSuratTugasExtractor;
use App\Services\SuratTugas\SuratTugasParser;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SppdController extends Controller
{
    /** Field penting yang dipakai untuk menilai kelengkapan hasil baca. */
    private const KEY_FIELDS = [
        'nomor_surat' => 'Nomor surat',
        'pegawai' => 'Pegawai yang ditugaskan',
        'maksud_tujuan' => 'Maksud / tujuan',
        'lokasi_tujuan' => 'Lokasi tujuan',
        'tanggal_mulai' => 'Tanggal berangkat',
        'tanggal_selesai' => 'Tanggal kembali',
        'lama_hari' => 'Lama perjalanan',
        'mak' => 'Nomor MAK',
        'tempat_dikeluarkan' => 'Tempat dikeluarkan',
        'tanggal_dikeluarkan' => 'Tanggal dikeluarkan',
    ];

    public function index(SppdDocumentRegistry $registry)
    {
        return view('sppd.index', [
            'title' => 'SPPD — Surat Perintah Perjalanan Dinas',
            'aiEnabled' => OpenRouterSuratTugasExtractor::isEnabled(),
            'documents' => $registry->all(),
            'readyDocumentsCount' => $registry->readyCount(),
            'defaultPpk' => $registry->defaultPpk(),
            'defaultRincian' => $registry->defaultRincianPembayaran(),
            'garudaDataUri' => $this->getGarudaDataUri(),
        ]);
    }

    /**
     * Ekstrak variabel dari surat tugas untuk mengisi formulir SPPD.
     *
     * Request:
     *  - lines  : JSON baris teks hasil pdf.js (dari browser)
     *  - images : JSON array data-URL gambar halaman PDF scan (dari canvas pdf.js)
     *  - file   : file asli (PDF/JPG/PNG)
     *  - mode   : auto | rule | ai
     */
    public function extract(Request $request, SuratTugasParser $parser)
    {
        $request->validate([
            'mode' => 'nullable|in:auto,rule,ai',
            'lines' => 'nullable|string|max:2000000',
            'images' => 'nullable|string|max:12000000',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $mode = $request->input('mode', 'auto');
        $aiEnabled = OpenRouterSuratTugasExtractor::isEnabled();
        $lines = json_decode((string) $request->input('lines', '[]'), true) ?: [];
        $plainText = $this->linesToText($lines);
        $hasText = mb_strlen(trim($plainText)) > 50;

        $imageDataUrls = $this->collectImages($request);

        $data = null;
        $method = null;
        $notes = [];

        // 1) Parser pola (instan, tanpa kuota API) — jika PDF punya lapisan teks.
        if ($mode !== 'ai' && $hasText) {
            $data = $parser->parse($lines);
            $method = 'rule';
        }

        $missing = $data ? $this->missingFields($data) : array_keys(self::KEY_FIELDS);

        // 2) AI — jika diminta, atau mode auto & hasil pola belum lengkap / PDF hasil scan / gambar.
        $wantAi = $mode === 'ai' || ($mode === 'auto' && (count($missing) >= 3 || ! $hasText));
        if ($wantAi) {
            if (! $aiEnabled) {
                if ($mode === 'ai' || ! $hasText) {
                    $notes[] = 'Mode AI belum aktif.';
                }
            } elseif (! $hasText && empty($imageDataUrls)) {
                $notes[] = 'Tidak ada teks maupun gambar halaman yang bisa dibaca AI.';
            } else {
                @set_time_limit(180);
                try {
                    $res = app(OpenRouterSuratTugasExtractor::class)->extract($plainText, $imageDataUrls);
                    $aiData = $res['data'];
                    $data = $data ? $this->merge($aiData, $data) : $aiData;
                    $method = 'ai';
                    if (! empty($res['tried'])) {
                        Log::info('Surat tugas diekstrak via fallback AI', [
                            'model' => $res['model'],
                            'skipped' => $res['tried'],
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Ekstraksi surat tugas via AI gagal: ' . $e->getMessage());
                    $notes[] = 'Layanan AI sedang sibuk atau gagal merespons. Silakan coba lagi beberapa saat lagi atau lengkapi formulir secara manual.';
                }
            }
        }

        if (! $data) {
            return response()->json([
                'success' => false,
                'message' => $hasText
                    ? 'Surat tidak dapat dibaca.'
                    : 'PDF ini tidak memiliki teks (kemungkinan hasil scan/foto). '
                        . ($aiEnabled ? 'AI gagal membacanya — silakan coba lagi atau isi manual.' : 'Silakan isi formulir secara manual.'),
                'notes' => $notes,
                'ai_enabled' => $aiEnabled,
            ], 422);
        }

        $missing = $this->missingFields($data);

        return response()->json([
            'success' => true,
            'method' => $method,
            'data' => $data,
            'missing' => array_values(array_map(fn ($k) => self::KEY_FIELDS[$k], $missing)),
            'missing_keys' => array_values($missing),
            'notes' => $notes,
            'ai_enabled' => $aiEnabled,
        ]);
    }

    /**
     * Hasilkan & unduh dokumen PDF Surat Perjalanan Dinas (SPD) Lampiran III PER-22/PB/2013.
     */
    public function downloadSpdPdf(Request $request)
    {
        $validated = $request->validate([
            'nomor_surat' => 'nullable|string|max:255',
            'tempat_dikeluarkan' => 'nullable|string|max:255',
            'tanggal_dikeluarkan' => 'nullable|string|max:50',
            'pegawai' => 'required|array|min:1',
            'pegawai.*.nama' => 'required|string|max:255',
            'pegawai.*.nip' => 'nullable|string|max:100',
            'pegawai.*.jabatan' => 'nullable|string|max:255',
            'pegawai.*.pangkat_golongan' => 'nullable|string|max:255',
            'maksud_tujuan' => 'nullable|string|max:2000',
            'lokasi_tujuan' => 'nullable|array',
            'lokasi_tujuan.*' => 'nullable|string|max:255',
            'tanggal_mulai' => 'nullable|string|max:50',
            'tanggal_selesai' => 'nullable|string|max:50',
            'lama_hari' => 'nullable|integer|min:1|max:365',
            'kendaraan' => 'nullable|string|max:255',
            'mak' => 'nullable|string|max:255',
            'spd' => 'nullable|array',
            'spd.nomor' => 'nullable|string|max:255',
            'spd.tanggal_dikeluarkan' => 'nullable|string|max:50',
            'spd.pejabat_jabatan' => 'nullable|string|max:255',
            'spd.pejabat_nama' => 'nullable|string|max:255',
            'spd.pejabat_nip' => 'nullable|string|max:100',
            'spd.pengikut' => 'nullable|array|max:15',
            'spd.pengikut.*.nama' => 'nullable|string|max:255',
            'spd.pengikut.*.tanggal_lahir' => 'nullable|string|max:100',
            'spd.pengikut.*.keterangan' => 'nullable|string|max:255',
            'pegawai_index' => 'nullable|integer|min:0',
        ]);

        $pegawaiInput = array_values($validated['pegawai']);
        if (isset($validated['pegawai_index'])) {
            $idx = (int) $validated['pegawai_index'];
            if (! isset($pegawaiInput[$idx])) {
                abort(422, 'Pegawai yang dipilih tidak ditemukan.');
            }
            $pegawaiInput = [$pegawaiInput[$idx]];
        }

        $pegawaiList = array_map(function (array $p) {
            $jabatan = trim((string) ($p['jabatan'] ?? ''));
            if ($jabatan === '') {
                $jabatanInstansi = 'Perwakilan BKKBN Prov. Aceh';
            } elseif (str_contains($jabatan, '/')) {
                $jabatanInstansi = $jabatan;
            } else {
                $jabatanInstansi = $jabatan . ' / Perwakilan BKKBN Prov. Aceh';
            }

            return [
                'nama' => trim((string) ($p['nama'] ?? '')),
                'nip' => trim((string) ($p['nip'] ?? '')),
                'pangkat_golongan' => trim((string) ($p['pangkat_golongan'] ?? '')),
                'jabatan_instansi' => $jabatanInstansi,
            ];
        }, $pegawaiInput);

        $spdRaw = $validated['spd'] ?? [];
        $nomorSpd = trim((string) ($spdRaw['nomor'] ?? ''));
        $tanggalSpdRaw = trim((string) ($spdRaw['tanggal_dikeluarkan'] ?? ''));
        $tanggalStRaw = trim((string) ($validated['tanggal_dikeluarkan'] ?? ''));
        $tanggalMulaiRaw = trim((string) ($validated['tanggal_mulai'] ?? ''));
        $tanggalSelesaiRaw = trim((string) ($validated['tanggal_selesai'] ?? ''));

        $lokasiList = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $validated['lokasi_tujuan'] ?? []
        ), fn ($v) => $v !== ''));

        $tempatDikeluarkan = trim((string) ($validated['tempat_dikeluarkan'] ?? '')) ?: 'Banda Aceh';
        $tempatBerangkat = strcasecmp($tempatDikeluarkan, 'Banda Aceh') === 0
            ? 'Kota Banda Aceh'
            : $tempatDikeluarkan;

        $pengikutFilled = [];
        foreach (($spdRaw['pengikut'] ?? []) as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            $tglLahir = $this->formatIndonesianDate((string) ($row['tanggal_lahir'] ?? ''));
            $ket = trim((string) ($row['keterangan'] ?? ''));
            if ($nama !== '' || $tglLahir !== '' || $ket !== '') {
                $pengikutFilled[] = [
                    'nama' => $nama,
                    'tanggal_lahir' => $tglLahir,
                    'keterangan' => $ket,
                ];
            }
        }

        $totalPengikutRows = max(5, count($pengikutFilled));
        $pengikutRows = [];
        for ($i = 0; $i < $totalPengikutRows; $i++) {
            $pengikutRows[] = [
                'no' => $i + 1,
                'nama' => $pengikutFilled[$i]['nama'] ?? '',
                'tanggal_lahir' => $pengikutFilled[$i]['tanggal_lahir'] ?? ($i === 0 && empty($pengikutFilled) ? '-' : ''),
                'keterangan' => $pengikutFilled[$i]['keterangan'] ?? ($i === 0 && empty($pengikutFilled) ? '-' : ''),
            ];
        }

        $lamaHari = $validated['lama_hari'] ?? null;
        $tahunAnggaran = $this->extractYear($tanggalSpdRaw)
            ?? $this->extractYear($tanggalMulaiRaw)
            ?? $this->extractYear($tanggalStRaw)
            ?? (string) now()->year;

        $garudaDataUri = $this->getGarudaDataUri();

        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? ''));

        $viewData = [
            'garudaDataUri' => $garudaDataUri,
            'pegawaiList' => $pegawaiList,
            'spd' => [
                'nomor' => $nomorSpd,
                'tanggal_dikeluarkan' => $this->formatIndonesianDate($tanggalSpdRaw ?: $tanggalStRaw),
                'pejabat_jabatan' => trim((string) ($spdRaw['pejabat_jabatan'] ?? '')) ?: SppdDocumentRegistry::DEFAULT_PPK_JABATAN,
                'pejabat_nama' => trim((string) ($spdRaw['pejabat_nama'] ?? '')) ?: SppdDocumentRegistry::DEFAULT_PPK_NAMA,
                'pejabat_nip' => $this->normalizeNip((string) ($spdRaw['pejabat_nip'] ?? '')) ?: SppdDocumentRegistry::DEFAULT_PPK_NIP,
            ],
            'nomorSurat' => $nomorSurat,
            'tanggalSuratTugas' => $this->formatIndonesianDate($tanggalStRaw),
            'tempatDikeluarkan' => $tempatDikeluarkan,
            'tempatBerangkat' => $tempatBerangkat,
            'lokasiTujuanText' => $this->formatLocationList($lokasiList),
            'maksudTujuan' => trim((string) ($validated['maksud_tujuan'] ?? '')),
            'kendaraan' => trim((string) ($validated['kendaraan'] ?? '')),
            'lamaHariText' => $lamaHari ? ($lamaHari . ' Hari') : '',
            'tanggalMulai' => $this->formatIndonesianDate($tanggalMulaiRaw),
            'tanggalSelesai' => $this->formatIndonesianDate($tanggalSelesaiRaw),
            'mak' => trim((string) ($validated['mak'] ?? '')),
            'tahunAnggaran' => $tahunAnggaran,
            'pengikutRows' => $pengikutRows,
        ];

        $pdf = Pdf::loadView('sppd.pdf.spd', $viewData)->setPaper('a4', 'portrait');
        $slugSource = $nomorSpd !== '' ? $nomorSpd : ($nomorSurat !== '' ? $nomorSurat : 'dokumen');
        $filename = 'SPD-' . preg_replace('/[^\w.-]+/', '_', $slugSource) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Hasilkan & unduh SPD Halaman Belakang — Kosong (untuk dibawa saat berangkat dinas).
     */
    public function downloadSpdBelakangKosongPdf(Request $request)
    {
        return $this->renderSpdBelakangPdf($request, 'kosong');
    }

    /**
     * Hasilkan & unduh SPD Halaman Belakang — Isi Timpa (untuk dicetak menimpa lembar kosong saat pulang dinas).
     */
    public function downloadSpdBelakangIsiPdf(Request $request)
    {
        return $this->renderSpdBelakangPdf($request, 'isi');
    }

    private function renderSpdBelakangPdf(Request $request, string $mode)
    {
        $validated = $request->validate([
            'nomor_surat' => 'nullable|string|max:255',
            'tempat_dikeluarkan' => 'nullable|string|max:255',
            'lokasi_tujuan' => 'nullable|array',
            'lokasi_tujuan.*' => 'nullable|string|max:255',
            'tanggal_mulai' => 'nullable|string|max:50',
            'tanggal_selesai' => 'nullable|string|max:50',
            'spd' => 'nullable|array',
            'spd.nomor' => 'nullable|string|max:255',
            'spd.pejabat_jabatan' => 'nullable|string|max:255',
            'spd.pejabat_nama' => 'nullable|string|max:255',
            'spd.pejabat_nip' => 'nullable|string|max:100',
            'spd_belakang' => 'nullable|array',
            'spd_belakang.berangkat_ke' => 'nullable|string|max:255',
            'spd_belakang.berangkat_tanggal' => 'nullable|string|max:50',
            'spd_belakang.tiba_kembali_tanggal' => 'nullable|string|max:50',
            'spd_belakang.instansi_kedudukan' => 'nullable|string|max:255',
            'spd_belakang.stops' => 'nullable|array|max:4',
            'spd_belakang.stops.*.tiba_di' => 'nullable|string|max:255',
            'spd_belakang.stops.*.tiba_tanggal' => 'nullable|string|max:50',
            'spd_belakang.stops.*.berangkat_dari' => 'nullable|string|max:255',
            'spd_belakang.stops.*.berangkat_ke' => 'nullable|string|max:255',
            'spd_belakang.stops.*.berangkat_tanggal' => 'nullable|string|max:50',
            'spd_belakang.stops.*.pejabat_nama' => 'nullable|string|max:255',
            'spd_belakang.stops.*.pejabat_nip' => 'nullable|string|max:100',
            'spd_belakang.stops.*.pejabat_berangkat_nama' => 'nullable|string|max:255',
            'spd_belakang.stops.*.pejabat_berangkat_nip' => 'nullable|string|max:100',
        ]);

        $spdRaw = $validated['spd'] ?? [];
        $belakangRaw = $validated['spd_belakang'] ?? [];

        $lokasiList = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $validated['lokasi_tujuan'] ?? []
        ), fn ($v) => $v !== ''));

        $tempatDikeluarkan = trim((string) ($validated['tempat_dikeluarkan'] ?? '')) ?: 'Banda Aceh';
        $tempatBerangkat = strcasecmp($tempatDikeluarkan, 'Banda Aceh') === 0
            ? 'Kota Banda Aceh'
            : $tempatDikeluarkan;

        $berangkatKe = trim((string) ($belakangRaw['berangkat_ke'] ?? ''));
        if ($berangkatKe === '' && ! empty($lokasiList)) {
            $berangkatKe = $lokasiList[0];
        }

        $berangkatTanggal = $this->formatIndonesianDate((string) ($belakangRaw['berangkat_tanggal'] ?? ''));
        if ($berangkatTanggal === '') {
            $berangkatTanggal = $this->formatIndonesianDate((string) ($validated['tanggal_mulai'] ?? ''));
        }

        $tibaKembaliTanggal = $this->formatIndonesianDate((string) ($belakangRaw['tiba_kembali_tanggal'] ?? ''));
        if ($tibaKembaliTanggal === '') {
            $tibaKembaliTanggal = $this->formatIndonesianDate((string) ($validated['tanggal_selesai'] ?? ''));
        }

        $instansiKedudukan = trim((string) ($belakangRaw['instansi_kedudukan'] ?? '')) ?: '(Perw. BKKBN Provinsi Aceh)';

        $rawStops = $belakangRaw['stops'] ?? null;
        if (! is_array($rawStops) && ! empty($lokasiList)) {
            $rawStops = [];
            $locCount = min(4, count($lokasiList));
            for ($i = 0; $i < $locCount; $i++) {
                $rawStops[] = [
                    'tiba_di' => $lokasiList[$i],
                    'tiba_tanggal' => $i === 0 ? $berangkatTanggal : '',
                    'berangkat_dari' => $lokasiList[$i],
                    'berangkat_ke' => $lokasiList[$i + 1] ?? $tempatDikeluarkan,
                    'berangkat_tanggal' => $i === $locCount - 1 ? $tibaKembaliTanggal : '',
                    'pejabat_nama' => '',
                    'pejabat_nip' => '',
                ];
            }
        }
        $rawStops = is_array($rawStops) ? array_values($rawStops) : [];

        $romans = ['II', 'III', 'IV', 'V'];
        $stops = [];
        for ($i = 0; $i < 4; $i++) {
            $s = $rawStops[$i] ?? [];
            $pejabatNama = trim((string) ($s['pejabat_nama'] ?? ''));
            $pejabatNip = trim((string) ($s['pejabat_nip'] ?? ''));
            $pejabatBerangkatNama = trim((string) ($s['pejabat_berangkat_nama'] ?? '')) ?: $pejabatNama;
            $pejabatBerangkatNip = trim((string) ($s['pejabat_berangkat_nip'] ?? '')) ?: $pejabatNip;

            $stops[] = [
                'roman' => $romans[$i],
                'tiba_di' => trim((string) ($s['tiba_di'] ?? '')),
                'tiba_tanggal' => $this->formatIndonesianDate((string) ($s['tiba_tanggal'] ?? '')),
                'berangkat_dari' => trim((string) ($s['berangkat_dari'] ?? '')),
                'berangkat_ke' => trim((string) ($s['berangkat_ke'] ?? '')),
                'berangkat_tanggal' => $this->formatIndonesianDate((string) ($s['berangkat_tanggal'] ?? '')),
                'pejabat_nama' => $pejabatNama,
                'pejabat_nip' => $pejabatNip,
                'pejabat_berangkat_nama' => $pejabatBerangkatNama,
                'pejabat_berangkat_nip' => $pejabatBerangkatNip,
            ];
        }

        $nomorSpd = trim((string) ($spdRaw['nomor'] ?? ''));
        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? ''));

        $viewData = [
            'mode' => $mode,
            'garudaDataUri' => $this->getGarudaDataUri(),
            'tempatBerangkat' => $tempatBerangkat,
            'instansiKedudukan' => $instansiKedudukan,
            'berangkatKe' => $berangkatKe,
            'berangkatTanggal' => $berangkatTanggal,
            'tibaKembaliTanggal' => $tibaKembaliTanggal,
            'ppkJabatan' => trim((string) ($spdRaw['pejabat_jabatan'] ?? '')) ?: SppdDocumentRegistry::DEFAULT_PPK_JABATAN,
            'ppkNama' => trim((string) ($spdRaw['pejabat_nama'] ?? '')) ?: SppdDocumentRegistry::DEFAULT_PPK_NAMA,
            'ppkNip' => $this->normalizeNip((string) ($spdRaw['pejabat_nip'] ?? '')) ?: SppdDocumentRegistry::DEFAULT_PPK_NIP,
            'stops' => $stops,
        ];

        $pdf = Pdf::loadView('sppd.pdf.spd-belakang', $viewData)->setPaper('a4', 'portrait');
        $slugSource = $nomorSpd !== '' ? $nomorSpd : ($nomorSurat !== '' ? $nomorSurat : 'dokumen');
        $prefix = $mode === 'isi' ? 'SPD-Belakang-Isi-Timpa-' : 'SPD-Belakang-Kosong-';
        $filename = $prefix . preg_replace('/[^\w.-]+/', '_', $slugSource) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Hasilkan & unduh Daftar Rincian Pembayaran Biaya Perjalanan Dinas (1 lembar A4 Landscape).
     */
    public function downloadRincianPembayaranPdf(Request $request, SppdDocumentRegistry $registry)
    {
        $validated = $request->validate([
            'nomor_surat' => 'nullable|string|max:255',
            'tempat_dikeluarkan' => 'nullable|string|max:255',
            'tanggal_dikeluarkan' => 'nullable|string|max:50',
            'maksud_tujuan' => 'nullable|string|max:2000',
            'lokasi_tujuan' => 'nullable|array',
            'lokasi_tujuan.*' => 'nullable|string|max:255',
            'tanggal_mulai' => 'nullable|string|max:50',
            'tanggal_selesai' => 'nullable|string|max:50',
            'lama_hari' => 'nullable|integer|min:1|max:365',
            'kendaraan' => 'nullable|string|max:255',
            'mak' => 'nullable|string|max:255',
            'pegawai' => 'required|array|min:1',
            'pegawai.*.nama' => 'required|string|max:255',
            'pegawai.*.pangkat_golongan' => 'nullable|string|max:120',
            'spd' => 'nullable|array',
            'spd.pejabat_jabatan' => 'nullable|string|max:255',
            'spd.pejabat_nama' => 'nullable|string|max:255',
            'spd.pejabat_nip' => 'nullable|string|max:100',
            'rincian' => 'nullable|array',
            'rincian.satuan_kerja' => 'nullable|string|max:255',
            'rincian.program' => 'nullable|string|max:255',
            'rincian.bendahara_jabatan' => 'nullable|string|max:255',
            'rincian.bendahara_nama' => 'nullable|string|max:255',
            'rincian.bendahara_nip' => 'nullable|string|max:100',
            'rincian.bpp_jabatan' => 'nullable|string|max:255',
            'rincian.bpp_nama' => 'nullable|string|max:255',
            'rincian.bpp_nip' => 'nullable|string|max:100',
            'rincian.pelaksana_label' => 'nullable|string|max:255',
            'rincian.pelaksana_jabatan' => 'nullable|string|max:255',
            'rincian.pelaksana_nama' => 'nullable|string|max:255',
            'rincian.pelaksana_nip' => 'nullable|string|max:100',
            'rincian.items' => 'nullable|array',
            'rincian.items.*.transport' => 'nullable|numeric|min:0',
            'rincian.items.*.uang_harian_hari' => 'nullable|numeric|min:0',
            'rincian.items.*.uang_harian_tarif' => 'nullable|numeric|min:0',
            'rincian.items.*.penginapan' => 'nullable|array|max:20',
            'rincian.items.*.penginapan.*.malam' => 'nullable|numeric|min:0',
            'rincian.items.*.penginapan.*.tarif' => 'nullable|numeric|min:0',
        ]);

        $pegawaiInput = array_values($validated['pegawai']);
        $rincianRaw = $validated['rincian'] ?? [];
        $itemsRaw = array_values($rincianRaw['items'] ?? []);

        $lokasiList = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $validated['lokasi_tujuan'] ?? []
        ), fn ($v) => $v !== ''));
        $kotaTujuan = $this->formatLocationList($lokasiList);
        $kotaKeberangkatan = trim((string) ($validated['tempat_dikeluarkan'] ?? '')) ?: 'Banda Aceh';

        $tanggalMulaiRaw = trim((string) ($validated['tanggal_mulai'] ?? ''));
        $tanggalSelesaiRaw = trim((string) ($validated['tanggal_selesai'] ?? ''));
        $tanggalStRaw = trim((string) ($validated['tanggal_dikeluarkan'] ?? ''));
        $lamaHari = isset($validated['lama_hari']) ? (int) $validated['lama_hari'] : null;
        $jenisAngkutan = trim((string) ($validated['kendaraan'] ?? ''));

        $tanggalKeberangkatanLines = $this->formatDateRangeRincian($tanggalMulaiRaw, $tanggalSelesaiRaw);
        $tanggalSuratTugasUpper = mb_strtoupper($this->formatIndonesianDate($tanggalStRaw), 'UTF-8');
        $tahunAnggaran = $this->extractYear($tanggalMulaiRaw)
            ?? $this->extractYear($tanggalStRaw)
            ?? (string) now()->year;

        $rows = [];
        $totalTransport = 0;
        $totalUangHarian = 0;
        $totalPenginapan = 0;
        $grandTotal = 0;

        foreach ($pegawaiInput as $idx => $peg) {
            $cost = $this->buildRincianCostEntry($itemsRaw[$idx] ?? [], $lamaHari);

            $totalTransport += $cost['transport'];
            $totalUangHarian += $cost['uang_harian_total'];
            $totalPenginapan += $cost['penginapan_total'];
            $grandTotal += $cost['jumlah_diterima'];

            $rows[] = array_merge([
                'no' => $idx + 1,
                'nama' => trim((string) ($peg['nama'] ?? '')),
                'gol' => trim((string) ($peg['pangkat_golongan'] ?? '')),
                'kota_keberangkatan' => $kotaKeberangkatan,
                'kota_tujuan' => $kotaTujuan,
                'tanggal_lines' => $tanggalKeberangkatanLines,
                'lama_hari' => $lamaHari,
                'jenis_angkutan' => $jenisAngkutan,
            ], $cost);
        }

        $spdRaw = $validated['spd'] ?? [];
        $ppkDefault = $registry->defaultPpk();
        $rincianDefault = $registry->defaultRincianPembayaran();

        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? ''));

        $viewData = [
            'satuanKerja' => trim((string) ($rincianRaw['satuan_kerja'] ?? '')) ?: $rincianDefault['satuan_kerja'],
            'program' => trim((string) ($rincianRaw['program'] ?? '')) ?: $rincianDefault['program'],
            'kodeAkun' => trim((string) ($validated['mak'] ?? '')),
            'kegiatan' => trim((string) ($validated['maksud_tujuan'] ?? '')),
            'tahunAnggaran' => $tahunAnggaran,
            'nomorSurat' => $nomorSurat,
            'tanggalSuratTugasUpper' => $tanggalSuratTugasUpper,
            'rows' => $rows,
            'totalTransport' => $totalTransport,
            'totalUangHarian' => $totalUangHarian,
            'totalPenginapan' => $totalPenginapan,
            'grandTotal' => $grandTotal,
            'ppk' => [
                'jabatan' => trim((string) ($spdRaw['pejabat_jabatan'] ?? '')) ?: $ppkDefault['jabatan'],
                'nama' => trim((string) ($spdRaw['pejabat_nama'] ?? '')) ?: $ppkDefault['nama'],
                'nip' => $this->normalizeNip((string) ($spdRaw['pejabat_nip'] ?? '')) ?: $ppkDefault['nip'],
            ],
            'bendahara' => [
                'jabatan' => trim((string) ($rincianRaw['bendahara_jabatan'] ?? '')) ?: $rincianDefault['bendahara_jabatan'],
                'nama' => trim((string) ($rincianRaw['bendahara_nama'] ?? '')) ?: $rincianDefault['bendahara_nama'],
                'nip' => $this->normalizeNip((string) ($rincianRaw['bendahara_nip'] ?? '')) ?: $rincianDefault['bendahara_nip'],
            ],
            'bpp' => [
                'jabatan' => trim((string) ($rincianRaw['bpp_jabatan'] ?? '')) ?: $rincianDefault['bpp_jabatan'],
                'nama' => trim((string) ($rincianRaw['bpp_nama'] ?? '')) ?: $rincianDefault['bpp_nama'],
                'nip' => $this->normalizeNip((string) ($rincianRaw['bpp_nip'] ?? '')) ?: $rincianDefault['bpp_nip'],
            ],
            'pelaksana' => [
                'label' => trim((string) ($rincianRaw['pelaksana_label'] ?? '')) ?: $rincianDefault['pelaksana_label'],
                'jabatan' => trim((string) ($rincianRaw['pelaksana_jabatan'] ?? '')) ?: $rincianDefault['pelaksana_jabatan'],
                'nama' => trim((string) ($rincianRaw['pelaksana_nama'] ?? '')) ?: $rincianDefault['pelaksana_nama'],
                'nip' => $this->normalizeNip((string) ($rincianRaw['pelaksana_nip'] ?? '')) ?: $rincianDefault['pelaksana_nip'],
            ],
        ];

        $pdf = Pdf::loadView('sppd.pdf.rincian-pembayaran', $viewData)->setPaper('a4', 'landscape');
        $slugSource = $nomorSurat !== '' ? $nomorSurat : 'dokumen';
        $filename = 'Rincian-Pembayaran-' . preg_replace('/[^\w.-]+/', '_', $slugSource) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Hasilkan & unduh Kwitansi / Rincian Biaya Perjalanan Dinas Per Orang (Lampiran I PER-22/PB/2013, 1 hal/pegawai).
     */
    public function downloadKwitansiPdf(Request $request, SppdDocumentRegistry $registry)
    {
        $validated = $request->validate([
            'nomor_surat' => 'nullable|string|max:255',
            'tempat_dikeluarkan' => 'nullable|string|max:255',
            'tanggal_dikeluarkan' => 'nullable|string|max:50',
            'lokasi_tujuan' => 'nullable|array',
            'lokasi_tujuan.*' => 'nullable|string|max:255',
            'tanggal_selesai' => 'nullable|string|max:50',
            'lama_hari' => 'nullable|integer|min:1|max:365',
            'pegawai' => 'required|array|min:1',
            'pegawai.*.nama' => 'required|string|max:255',
            'pegawai.*.nip' => 'nullable|string|max:100',
            'pegawai_index' => 'nullable|integer|min:0',
            'spd' => 'nullable|array',
            'spd.nomor' => 'nullable|string|max:255',
            'spd.tanggal_dikeluarkan' => 'nullable|string|max:50',
            'spd.pejabat_jabatan' => 'nullable|string|max:255',
            'spd.pejabat_nama' => 'nullable|string|max:255',
            'spd.pejabat_nip' => 'nullable|string|max:100',
            'rincian' => 'nullable|array',
            'rincian.bendahara_jabatan' => 'nullable|string|max:255',
            'rincian.bendahara_nama' => 'nullable|string|max:255',
            'rincian.bendahara_nip' => 'nullable|string|max:100',
            'rincian.bpp_jabatan' => 'nullable|string|max:255',
            'rincian.bpp_nama' => 'nullable|string|max:255',
            'rincian.bpp_nip' => 'nullable|string|max:100',
            'rincian.items' => 'nullable|array',
            'rincian.items.*.transport' => 'nullable|numeric|min:0',
            'rincian.items.*.uang_harian_hari' => 'nullable|numeric|min:0',
            'rincian.items.*.uang_harian_tarif' => 'nullable|numeric|min:0',
            'rincian.items.*.penginapan' => 'nullable|array|max:20',
            'rincian.items.*.penginapan.*.malam' => 'nullable|numeric|min:0',
            'rincian.items.*.penginapan.*.tarif' => 'nullable|numeric|min:0',
            'kwitansi' => 'nullable|array',
            'kwitansi.tanggal' => 'nullable|string|max:50',
            'kwitansi.keterangan' => 'nullable|string|max:500',
        ]);

        $pegawaiInput = array_values($validated['pegawai']);
        $rincianRaw = $validated['rincian'] ?? [];
        $itemsRaw = array_values($rincianRaw['items'] ?? []);
        $lamaHari = isset($validated['lama_hari']) ? (int) $validated['lama_hari'] : null;

        // Pasangkan setiap pegawai dengan item biaya rinciannya SEBELUM filter pegawai_index
        $paired = [];
        foreach ($pegawaiInput as $idx => $peg) {
            $paired[] = [
                'pegawai' => $peg,
                'item' => $itemsRaw[$idx] ?? [],
            ];
        }

        if (isset($validated['pegawai_index'])) {
            $idx = (int) $validated['pegawai_index'];
            if (! isset($paired[$idx])) {
                abort(422, 'Pegawai yang dipilih tidak ditemukan.');
            }
            $paired = [$paired[$idx]];
        }

        $spdRaw = $validated['spd'] ?? [];
        $kwitansiRaw = $validated['kwitansi'] ?? [];

        $lokasiList = array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $validated['lokasi_tujuan'] ?? []
        ), fn ($v) => $v !== ''));
        $keterangan = trim((string) ($kwitansiRaw['keterangan'] ?? '')) ?: $this->formatLocationList($lokasiList);

        $tempatDikeluarkan = trim((string) ($validated['tempat_dikeluarkan'] ?? '')) ?: 'Banda Aceh';
        $nomorSpd = trim((string) ($spdRaw['nomor'] ?? ''));
        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? ''));
        $tanggalSpdRaw = trim((string) ($spdRaw['tanggal_dikeluarkan'] ?? ''));
        $tanggalStRaw = trim((string) ($validated['tanggal_dikeluarkan'] ?? ''));
        $tanggalSelesaiRaw = trim((string) ($validated['tanggal_selesai'] ?? ''));
        $tanggalKwitansiRaw = trim((string) ($kwitansiRaw['tanggal'] ?? ''));

        $tanggalSpd = $this->formatIndonesianDate($tanggalSpdRaw ?: $tanggalStRaw);
        $tanggalKwitansi = $this->formatIndonesianDate(
            $tanggalKwitansiRaw ?: ($tanggalSelesaiRaw ?: $tanggalStRaw),
            false
        );

        $kwitansiList = array_map(function (array $entry) use ($lamaHari) {
            $cost = $this->buildRincianCostEntry($entry['item'], $lamaHari);
            $jumlah = $cost['jumlah_diterima'];

            return array_merge($cost, [
                'nama' => trim((string) ($entry['pegawai']['nama'] ?? '')),
                'nip' => $this->normalizeNip((string) ($entry['pegawai']['nip'] ?? '')),
                'terbilang' => $this->terbilangRupiah($jumlah),
                'yang_dibayar_semula' => $jumlah,
                'sisa' => 0,
            ]);
        }, $paired);

        $ppkDefault = $registry->defaultPpk();
        $rincianDefault = $registry->defaultRincianPembayaran();

        $viewData = [
            'garudaDataUri' => $this->getGarudaDataUri(),
            'nomorSpd' => $nomorSpd,
            'tanggalSpd' => $tanggalSpd,
            'tempatDikeluarkan' => $tempatDikeluarkan,
            'tanggalKwitansi' => $tanggalKwitansi,
            'keterangan' => $keterangan,
            'kwitansiList' => $kwitansiList,
            'ppk' => [
                'jabatan' => trim((string) ($spdRaw['pejabat_jabatan'] ?? '')) ?: $ppkDefault['jabatan'],
                'nama' => trim((string) ($spdRaw['pejabat_nama'] ?? '')) ?: $ppkDefault['nama'],
                'nip' => $this->normalizeNip((string) ($spdRaw['pejabat_nip'] ?? '')) ?: $ppkDefault['nip'],
            ],
            'bpp' => [
                'jabatan' => trim((string) ($rincianRaw['bpp_jabatan'] ?? '')) ?: $rincianDefault['bpp_jabatan'],
                'nama' => trim((string) ($rincianRaw['bpp_nama'] ?? '')) ?: $rincianDefault['bpp_nama'],
                'nip' => $this->normalizeNip((string) ($rincianRaw['bpp_nip'] ?? '')) ?: $rincianDefault['bpp_nip'],
            ],
            'bendahara' => [
                'jabatan' => trim((string) ($rincianRaw['bendahara_jabatan'] ?? '')) ?: $rincianDefault['bendahara_jabatan'],
                'nama' => trim((string) ($rincianRaw['bendahara_nama'] ?? '')) ?: $rincianDefault['bendahara_nama'],
                'nip' => $this->normalizeNip((string) ($rincianRaw['bendahara_nip'] ?? '')) ?: $rincianDefault['bendahara_nip'],
            ],
        ];

        $pdf = Pdf::loadView('sppd.pdf.kwitansi', $viewData)->setPaper('a4', 'portrait');
        $slugSource = $nomorSpd !== '' ? $nomorSpd : ($nomorSurat !== '' ? $nomorSurat : 'dokumen');
        $filename = 'Kwitansi-' . preg_replace('/[^\w.-]+/', '_', $slugSource) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Hitung rincian biaya perjalanan dinas untuk 1 pegawai dari item Rincian Pembayaran.
     *
     * @return array<string, mixed>
     */
    private function buildRincianCostEntry(array $item, ?int $lamaHari): array
    {
        $transport = (int) round((float) ($item['transport'] ?? 0));

        $hasExplicitHari = array_key_exists('uang_harian_hari', $item)
            && $item['uang_harian_hari'] !== null
            && $item['uang_harian_hari'] !== '';
        $uhHari = $hasExplicitHari
            ? (int) round((float) $item['uang_harian_hari'])
            : ($lamaHari ?? 0);
        $uhTarif = (int) round((float) ($item['uang_harian_tarif'] ?? 0));
        $uhTotal = (int) round($uhHari * $uhTarif);

        $penginapanRows = [];
        $penginapanTotal = 0;
        foreach (($item['penginapan'] ?? []) as $pRow) {
            $malam = (int) round((float) ($pRow['malam'] ?? 0));
            $tarif = (int) round((float) ($pRow['tarif'] ?? 0));
            if ($malam <= 0 && $tarif <= 0) {
                continue;
            }
            $sub = (int) round($malam * $tarif);
            $penginapanRows[] = [
                'malam' => $malam,
                'tarif' => $tarif,
                'subtotal' => $sub,
            ];
            $penginapanTotal += $sub;
        }

        return [
            'transport' => $transport,
            'uang_harian_hari' => $uhHari,
            'uang_harian_tarif' => $uhTarif,
            'uang_harian_total' => $uhTotal,
            'penginapan' => $penginapanRows,
            'penginapan_total' => $penginapanTotal,
            'jumlah_diterima' => $transport + $uhTotal + $penginapanTotal,
        ];
    }

    private function terbilangRupiah(int $angka): string
    {
        if ($angka <= 0) {
            return 'Nol Rupiah';
        }

        return ucwords(trim($this->terbilangInt($angka))) . ' Rupiah';
    }

    private function terbilangInt(int $n): string
    {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($n < 12) {
            return $satuan[$n];
        }
        if ($n < 20) {
            return $this->terbilangInt($n - 10) . ' belas';
        }
        if ($n < 100) {
            return trim($this->terbilangInt(intdiv($n, 10)) . ' puluh ' . $this->terbilangInt($n % 10));
        }
        if ($n < 200) {
            return trim('seratus ' . $this->terbilangInt($n - 100));
        }
        if ($n < 1000) {
            return trim($this->terbilangInt(intdiv($n, 100)) . ' ratus ' . $this->terbilangInt($n % 100));
        }
        if ($n < 2000) {
            return trim('seribu ' . $this->terbilangInt($n - 1000));
        }
        if ($n < 1000000) {
            return trim($this->terbilangInt(intdiv($n, 1000)) . ' ribu ' . $this->terbilangInt($n % 1000));
        }
        if ($n < 1000000000) {
            return trim($this->terbilangInt(intdiv($n, 1000000)) . ' juta ' . $this->terbilangInt($n % 1000000));
        }

        return trim($this->terbilangInt(intdiv($n, 1000000000)) . ' miliar ' . $this->terbilangInt($n % 1000000000));
    }

    /**
     * Format rentang tanggal ringkas untuk tabel rincian pembayaran (mis. "02 s.d 05" + "Desember 2026").
     *
     * @return array{line1: string, line2: string}
     */
    private function formatDateRangeRincian(?string $mulai, ?string $selesai): array
    {
        $startRaw = trim((string) $mulai);
        $endRaw = trim((string) $selesai);
        if ($startRaw === '' && $endRaw === '') {
            return ['line1' => '', 'line2' => ''];
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $isStartIso = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $startRaw);
        $isEndIso = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $endRaw);

        if ($isStartIso && $isEndIso) {
            try {
                $d1 = Carbon::createFromFormat('Y-m-d', $startRaw);
                $d2 = Carbon::createFromFormat('Y-m-d', $endRaw);

                if ($startRaw === $endRaw) {
                    return [
                        'line1' => $d1->format('d') . ' ' . $months[(int) $d1->format('n')] . ' ' . $d1->format('Y'),
                        'line2' => '',
                    ];
                }

                if ($d1->format('Y-m') === $d2->format('Y-m')) {
                    return [
                        'line1' => $d1->format('d') . ' s.d ' . $d2->format('d'),
                        'line2' => $months[(int) $d1->format('n')] . ' ' . $d1->format('Y'),
                    ];
                }

                return [
                    'line1' => $d1->format('d') . ' ' . $months[(int) $d1->format('n')] . ($d1->year !== $d2->year ? ' ' . $d1->year : '') . ' s.d',
                    'line2' => $d2->format('d') . ' ' . $months[(int) $d2->format('n')] . ' ' . $d2->year,
                ];
            } catch (\Throwable) {
                // Fallback ke teks mentah
            }
        }

        if ($isStartIso) {
            return ['line1' => $this->formatIndonesianDate($startRaw), 'line2' => ''];
        }

        return ['line1' => $startRaw ?: $endRaw, 'line2' => ''];
    }

    private function getGarudaDataUri(): ?string
    {
        $garudaPath = public_path('image/garuda-pancasila.png');
        if (! is_file($garudaPath)) {
            $garudaPath = base_path('public/image/garuda-pancasila.png');
        }

        if (! is_file($garudaPath)) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode((string) file_get_contents($garudaPath));
    }

    private function formatIndonesianDate(?string $value, bool $zeroPadDay = true): string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            try {
                $months = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ];
                $dt = Carbon::createFromFormat('Y-m-d', $raw);
                $day = $zeroPadDay ? $dt->format('d') : $dt->format('j');
                return $day . ' ' . $months[(int) $dt->format('n')] . ' ' . $dt->format('Y');
            } catch (\Throwable) {
                return $raw;
            }
        }

        return $raw;
    }

    /**
     * @param array<int, string> $locations
     */
    private function formatLocationList(array $locations): string
    {
        $count = count($locations);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $locations[0];
        }
        if ($count === 2) {
            return $locations[0] . ' dan ' . $locations[1];
        }

        $last = array_pop($locations);
        return implode(', ', $locations) . ', dan ' . $last;
    }

    private function extractYear(?string $date): ?string
    {
        $raw = trim((string) $date);
        if (preg_match('/^(\d{4})-\d{2}-\d{2}$/', $raw, $m)) {
            return $m[1];
        }

        return null;
    }

    private function linesToText(array $lines): string
    {
        $out = [];
        foreach ($lines as $l) {
            $segs = array_values(array_filter(array_map(
                fn ($s) => trim((string) ($s['text'] ?? '')),
                $l['segs'] ?? []
            ), fn ($t) => $t !== ''));

            if (! $segs) {
                continue;
            }

            // Satukan nomor urut yang terpisah kolom (mis. "2." | "Bayu Prawira")
            // agar struktur kolom tetap selaras dengan baris lainnya.
            $merged = [];
            for ($i = 0, $n = count($segs); $i < $n; $i++) {
                if (preg_match('/^\d+[.)]?$/', $segs[$i]) && $i + 1 < $n) {
                    $merged[] = $segs[$i] . ' ' . $segs[$i + 1];
                    $i++;
                } else {
                    $merged[] = $segs[$i];
                }
            }

            $out[] = implode("\t", $merged);
        }

        return implode("\n", $out);
    }

    /**
     * Kumpulkan gambar data-URL: dari canvas browser (PDF scan) atau file JPG/PNG yang diunggah.
     *
     * @return array<int, string>
     */
    private function collectImages(Request $request): array
    {
        $images = [];
        $raw = json_decode((string) $request->input('images', '[]'), true);
        if (is_array($raw)) {
            foreach (array_slice($raw, 0, 3) as $item) {
                if (is_string($item) && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/', $item)) {
                    $images[] = $item;
                }
            }
        }

        if (empty($images) && $request->hasFile('file')) {
            $file = $request->file('file');
            $mime = (string) ($file->getMimeType() ?: '');
            if (str_starts_with($mime, 'image/')) {
                $images[] = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file->getRealPath()));
            }
        }

        return $images;
    }

    private function normalizeNip(string $nip): string
    {
        return trim((string) preg_replace('/^NIP\.?\s*/i', '', trim($nip)));
    }

    private function missingFields(array $data): array
    {
        return array_values(array_filter(array_keys(self::KEY_FIELDS), fn ($k) => empty($data[$k])));
    }

    /** Hasil AI diutamakan; field kosong diisi dari hasil parser pola. */
    private function merge(array $primary, array $fallback): array
    {
        foreach ($fallback as $k => $v) {
            if (empty($primary[$k]) && ! empty($v)) {
                $primary[$k] = $v;
            }
        }

        return $primary;
    }
}

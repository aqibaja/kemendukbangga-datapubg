<?php

namespace Tests\Feature;

use App\Services\Sppd\SppdDocumentRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SppdPdfTest extends TestCase
{
    use RefreshDatabase;

    private function samplePayload(int $pegawaiCount = 1): array
    {
        $allPegawai = [
            [
                'nama' => 'Safrina Salim, SKM, M.Kes',
                'nip' => '19670316 198903 2 003',
                'jabatan' => 'Kepala Perwakilan BKKBN Provinsi Aceh (Pembina Utama Madya)',
                'pangkat_golongan' => 'IV',
            ],
            [
                'nama' => 'Bayu Prawira, S.Kom',
                'nip' => '19880512 201503 1 002',
                'jabatan' => 'Pranata Komputer Ahli Muda',
                'pangkat_golongan' => 'III/c',
            ],
            [
                'nama' => 'Jopi Dian Saputra, SE., S.Sos',
                'nip' => '19850710 201012 1 004',
                'jabatan' => 'Penata KKB Ahli Muda',
                'pangkat_golongan' => 'III/d',
            ],
            [
                'nama' => 'T. M. Nasir',
                'nip' => '',
                'jabatan' => 'Operator Layanan Operasional',
                'pangkat_golongan' => '',
            ],
        ];

        return [
            'nomor_surat' => '226/RT.01/J1/2026',
            'tempat_dikeluarkan' => 'Banda Aceh',
            'tanggal_dikeluarkan' => '2026-12-01',
            'pegawai' => array_slice($allPegawai, 0, $pegawaiCount),
            'maksud_tujuan' => 'Fasilitasi Sinkronisasi Perencanaan DAK Subbidang KB (Termasuk Fasilitasi Melalui Aplikasi Krisna DAK)',
            'lokasi_tujuan' => ['Kab. Aceh Selatan', 'Kab. Aceh Barat Daya'],
            'tanggal_mulai' => '2026-12-02',
            'tanggal_selesai' => '2026-12-05',
            'lama_hari' => 4,
            'kendaraan' => 'Mobil Dinas',
            'mak' => '068.01.WA.5297.EBA.960.187.(B) 524111',
            'spd' => [
                'nomor' => '240/RT.01/J1/SPD/2026',
                'tanggal_dikeluarkan' => '2026-12-01',
                'pejabat_jabatan' => 'Pejabat Pembuat Komitmen',
                'pejabat_nama' => 'Juni Mahzur, S.Sos., M.Si.',
                'pejabat_nip' => '19780625 200901 1 002',
                'pengikut' => [
                    [
                        'nama' => 'Rina Sari',
                        'tanggal_lahir' => '2015-04-12',
                        'keterangan' => 'Anak',
                    ],
                ],
            ],
        ];
    }

    public function test_sppd_page_shows_spd_card_and_manual_spd_inputs(): void
    {
        $response = $this->get('/sppd');

        $response->assertOk();
        // Tahap 1 Hero Card & onboarding progressive disclosure
        $response->assertSee('Unggah Surat Tugas Terlebih Dahulu');
        $response->assertSee('Pilih File Surat Tugas');
        $response->assertSee('Buka formulir manual');

        $response->assertSee('Surat Perjalanan Dinas (SPD)');
        $response->assertSee('Unduh PDF');
        $response->assertSee('Data Khusus SPD (Diisi Manual)');
        $response->assertSee('Nomor SPD');
        $response->assertSee('Tanggal Dikeluarkan SPD');
        $response->assertSee('Nama Pejabat Penandatangan');
        $response->assertSee('NIP Pejabat');
        $response->assertSee('Juni Mahzur, S.Sos., M.Si.');
        $response->assertSee('19780625 200901 1 002');
        $response->assertSee('Pengikut');

        // Live WYSIWYG Preview berdampingan (Depan & Belakang)
        $response->assertSee('SPD Depan');
        $response->assertSee('SPD Belakang');
        $response->assertSee('Surat Tugas Asli');
        $response->assertSee('Perbesar');
        $response->assertSee('SURAT PERJALANAN DINAS (SPD)');
        $response->assertSee('LAMPIRAN III');
        $response->assertSee('data:image/png;base64,', false);

        // SPD Belakang cards & form
        $response->assertSee('SPD Halaman Belakang — Kosong (Berangkat)');
        $response->assertSee('SPD Halaman Belakang — Isi Timpa (Pulang)');
        $response->assertSee('Data SPD Halaman Belakang');
        $response->assertSee('Sinkron dari Surat Tugas');

        // Rincian Pembayaran tab, card, form & default signatures
        $response->assertSee('Daftar Rincian Pembayaran Biaya Perjalanan Dinas');
        $response->assertSee('Rincian Pembayaran');
        $response->assertSee('Data Rincian Pembayaran Biaya Perjalanan Dinas');
        $response->assertSee('Nasruddin, SE');
        $response->assertSee('Agus Munandar, S.E.');
        $response->assertSee('Husni Thamrin, S.E., M.M.');

        // Kwitansi Per Orang tab, card, form & preview
        $response->assertSee('Kwitansi / Rincian Biaya Perjalanan Dinas (Per Orang)');
        $response->assertSee('RINCIAN BIAYA PERJALANAN DINAS');
        $response->assertSee('PERHITUNGAN SPD RAMPUNG');
        $response->assertSee('Tanggal Kwitansi');

        // UX Ramah Pengguna (Paket 1 + Paket 2): Stepped Form, Grouping Berangkat/Pulang, & Bebas Istilah Teknis
        $response->assertSee('1. Data Surat');
        $response->assertSee('2. SPD (Berangkat)');
        $response->assertSee('3. Rute Pulang');
        $response->assertSee('4. Biaya & Kwitansi');
        $response->assertSee('A. Berkas Sebelum Berangkat Dinas');
        $response->assertSee('B. Berkas Setelah Pulang Dinas & Pertanggungjawaban');
        $response->assertSee('Lanjutkan Draf Terakhir');
        $response->assertSee('Langkah 3 dari 3');
        $response->assertSee('Lanjut ke Langkah 3: Unduh PDF');
        $response->assertSee('Kembali Edit Data');
        $response->assertDontSee('Salin JSON');
    }

    public function test_download_spd_pdf_for_single_pegawai_returns_valid_pdf(): void
    {
        $response = $this->post('/sppd/pdf/spd', $this->samplePayload(1));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_download_spd_pdf_for_multiple_pegawai_returns_valid_pdf(): void
    {
        $response = $this->post('/sppd/pdf/spd', $this->samplePayload(4));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_download_spd_pdf_requires_at_least_one_pegawai(): void
    {
        $payload = $this->samplePayload(1);
        $payload['pegawai'] = [];

        $this->postJson('/sppd/pdf/spd', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('pegawai');
    }

    public function test_download_spd_belakang_kosong_and_isi_return_valid_pdfs_even_without_pegawai(): void
    {
        $payload = [
            'tempat_dikeluarkan' => 'Banda Aceh',
            'tanggal_mulai' => '2026-12-02',
            'tanggal_selesai' => '2026-12-05',
            'lokasi_tujuan' => ['Aceh Selatan', 'Aceh Barat Daya'],
            'spd' => [
                'nomor' => '240/RT.01/J1/SPD/2026',
                'pejabat_jabatan' => 'Pejabat Pembuat Komitmen',
                'pejabat_nama' => 'Juni Mahzur, S.Sos., M.Si.',
                'pejabat_nip' => '19780625 200901 1 002',
            ],
            'spd_belakang' => [
                'berangkat_ke' => 'Aceh Selatan',
                'berangkat_tanggal' => '2026-12-02',
                'tiba_kembali_tanggal' => '2026-12-05',
                'stops' => [
                    [
                        'tiba_di' => 'Aceh Selatan',
                        'tiba_tanggal' => '2026-12-02',
                        'berangkat_dari' => 'Aceh Selatan',
                        'berangkat_ke' => 'Aceh Barat Daya',
                        'berangkat_tanggal' => '2026-12-03',
                        'pejabat_nama' => 'Cut Harnailis, SP',
                        'pejabat_nip' => '19710912 200112 2 001',
                    ],
                    [
                        'tiba_di' => 'Aceh Barat Daya',
                        'tiba_tanggal' => '2026-12-03',
                        'berangkat_dari' => 'Aceh Barat Daya',
                        'berangkat_ke' => 'Banda Aceh',
                        'berangkat_tanggal' => '2026-12-05',
                        'pejabat_nama' => 'Hermansyah,S.E',
                        'pejabat_nip' => '19830110 201003 1 001',
                    ],
                ],
            ],
        ];

        $kosong = $this->post('/sppd/pdf/spd-belakang/kosong', $payload);
        $kosong->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kosong->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $kosong->getContent());

        $isi = $this->post('/sppd/pdf/spd-belakang/isi', $payload);
        $isi->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $isi->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $isi->getContent());
    }

    public function test_spd_and_spd_belakang_use_default_ppk_when_omitted_and_normalize_nip_prefix(): void
    {
        $capturedSpd = [];
        $capturedBelakang = [];

        View::composer('sppd.pdf.spd', function ($view) use (&$capturedSpd) {
            $capturedSpd[] = $view->getData();
        });
        View::composer('sppd.pdf.spd-belakang', function ($view) use (&$capturedBelakang) {
            $capturedBelakang[] = $view->getData();
        });

        $payload = $this->samplePayload(1);
        unset($payload['spd']['pejabat_nama'], $payload['spd']['pejabat_nip'], $payload['spd']['pejabat_jabatan']);

        $frontResponse = $this->post('/sppd/pdf/spd', $payload);
        $frontResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $frontResponse->getContent());
        $this->assertCount(1, $capturedSpd);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_JABATAN, $capturedSpd[0]['spd']['pejabat_jabatan']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NAMA, $capturedSpd[0]['spd']['pejabat_nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NIP, $capturedSpd[0]['spd']['pejabat_nip']);

        $backResponse = $this->post('/sppd/pdf/spd-belakang/kosong', $payload);
        $backResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $backResponse->getContent());
        $this->assertCount(1, $capturedBelakang);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_JABATAN, $capturedBelakang[0]['ppkJabatan']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NAMA, $capturedBelakang[0]['ppkNama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NIP, $capturedBelakang[0]['ppkNip']);

        // Pastikan awalan "NIP." yang ikut terinput user tidak membuat dobel "NIP. NIP."
        $payload['spd']['pejabat_nip'] = 'NIP. 19780625 200901 1 002';
        $normalizedFront = $this->post('/sppd/pdf/spd', $payload);
        $normalizedFront->assertOk();
        $this->assertSame('19780625 200901 1 002', $capturedSpd[1]['spd']['pejabat_nip']);
    }

    public function test_download_rincian_pembayaran_pdf_calculates_totals_and_uses_default_signatories(): void
    {
        $captured = [];
        View::composer('sppd.pdf.rincian-pembayaran', function ($view) use (&$captured) {
            $captured[] = $view->getData();
        });

        $payload = $this->samplePayload(4);
        unset($payload['spd']['pejabat_jabatan'], $payload['spd']['pejabat_nama'], $payload['spd']['pejabat_nip']);

        $payload['rincian'] = [
            'items' => [
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 360000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 450000],
                        ['malam' => 1, 'tarif' => 500000],
                        ['malam' => 1, 'tarif' => 500000],
                    ],
                ],
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 360000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 350000],
                        ['malam' => 1, 'tarif' => 300000],
                        ['malam' => 1, 'tarif' => 300000],
                    ],
                ],
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 360000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 350000],
                        ['malam' => 1, 'tarif' => 300000],
                        ['malam' => 1, 'tarif' => 300000],
                    ],
                ],
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 180000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 350000],
                        ['malam' => 1, 'tarif' => 300000],
                        ['malam' => 1, 'tarif' => 300000],
                    ],
                ],
            ],
        ];

        $response = $this->post('/sppd/pdf/rincian-pembayaran', $payload);
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $this->assertCount(1, $captured);
        $data = $captured[0];
        $this->assertSame(0, $data['totalTransport']);
        $this->assertSame(5040000, $data['totalUangHarian']);
        $this->assertSame(4300000, $data['totalPenginapan']);
        $this->assertSame(9340000, $data['grandTotal']);
        $this->assertSame(2890000, $data['rows'][0]['jumlah_diterima']);
        $this->assertSame(1670000, $data['rows'][3]['jumlah_diterima']);

        // Default 4 penandatangan bawah
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NAMA, $data['ppk']['nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NIP, $data['ppk']['nip']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_BENDAHARA_NAMA, $data['bendahara']['nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_BENDAHARA_NIP, $data['bendahara']['nip']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_BPP_NAMA, $data['bpp']['nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_BPP_NIP, $data['bpp']['nip']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PELAKSANA_NAMA, $data['pelaksana']['nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PELAKSANA_NIP, $data['pelaksana']['nip']);
    }

    public function test_download_rincian_pembayaran_requires_at_least_one_pegawai(): void
    {
        $payload = $this->samplePayload(1);
        $payload['pegawai'] = [];

        $response = $this->postJson('/sppd/pdf/rincian-pembayaran', $payload);
        $response->assertStatus(422);
    }

    public function test_download_kwitansi_pdf_links_rincian_costs_terbilang_and_supports_single_pegawai(): void
    {
        $captured = [];
        View::composer('sppd.pdf.kwitansi', function ($view) use (&$captured) {
            $captured[] = $view->getData();
        });

        $payload = $this->samplePayload(4);
        unset($payload['spd']['pejabat_jabatan'], $payload['spd']['pejabat_nama'], $payload['spd']['pejabat_nip']);
        $payload['kwitansi'] = ['tanggal' => '2026-12-07'];
        $payload['rincian'] = [
            'items' => [
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 360000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 450000],
                        ['malam' => 1, 'tarif' => 500000],
                        ['malam' => 1, 'tarif' => 500000],
                    ],
                ],
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 360000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 350000],
                        ['malam' => 1, 'tarif' => 300000],
                        ['malam' => 1, 'tarif' => 300000],
                    ],
                ],
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 360000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 350000],
                        ['malam' => 1, 'tarif' => 300000],
                        ['malam' => 1, 'tarif' => 300000],
                    ],
                ],
                [
                    'transport' => 0,
                    'uang_harian_hari' => 4,
                    'uang_harian_tarif' => 180000,
                    'penginapan' => [
                        ['malam' => 1, 'tarif' => 350000],
                        ['malam' => 1, 'tarif' => 300000],
                        ['malam' => 1, 'tarif' => 300000],
                    ],
                ],
            ],
        ];

        $allResponse = $this->post('/sppd/pdf/kwitansi', $payload);
        $allResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $allResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $allResponse->getContent());

        $this->assertCount(1, $captured);
        $allData = $captured[0];
        $this->assertCount(4, $allData['kwitansiList']);
        $this->assertSame('7 Desember 2026', $allData['tanggalKwitansi']);
        $this->assertSame(2890000, $allData['kwitansiList'][0]['jumlah_diterima']);
        $this->assertSame('Dua Juta Delapan Ratus Sembilan Puluh Ribu Rupiah', $allData['kwitansiList'][0]['terbilang']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_BPP_NAMA, $allData['bpp']['nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_PPK_NAMA, $allData['ppk']['nama']);
        $this->assertSame(SppdDocumentRegistry::DEFAULT_BENDAHARA_NAMA, $allData['bendahara']['nama']);

        // Single pegawai filter harus tetap mengambil biaya dari rincian.items[3]
        $payload['pegawai_index'] = 3;
        $singleResponse = $this->post('/sppd/pdf/kwitansi', $payload);
        $singleResponse->assertOk();
        $this->assertCount(2, $captured);
        $singleData = $captured[1];
        $this->assertCount(1, $singleData['kwitansiList']);
        $this->assertSame('T. M. Nasir', $singleData['kwitansiList'][0]['nama']);
        $this->assertSame(1670000, $singleData['kwitansiList'][0]['jumlah_diterima']);
        $this->assertSame('Satu Juta Enam Ratus Tujuh Puluh Ribu Rupiah', $singleData['kwitansiList'][0]['terbilang']);
    }

    public function test_download_kwitansi_requires_at_least_one_pegawai(): void
    {
        $payload = $this->samplePayload(1);
        $payload['pegawai'] = [];

        $response = $this->postJson('/sppd/pdf/kwitansi', $payload);
        $response->assertStatus(422);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\SuratTugas\SuratTugasParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuratTugasTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(string $name): string
    {
        return file_get_contents(base_path('tests/Fixtures/surat-tugas/' . $name));
    }

    private function user(): User
    {
        Role::create(['id' => 1, 'nama_role' => 'admin_utama']);
        Role::create(['id' => 2, 'nama_role' => 'user']);

        return User::create([
            'nama' => 'User Test',
            'username' => 'usertest',
            'password' => bcrypt('password'),
            'id_role' => 2,
        ]);
    }

    public function test_parser_reads_contoh_surat_tugas(): void
    {
        $r = (new SuratTugasParser())->parse(json_decode($this->fixture('contoh-lines.json'), true));

        $this->assertSame('226/RT.01/J1/2026', $r['nomor_surat']);
        $this->assertCount(4, $r['pegawai']);
        $this->assertSame('Safrina Salim, SKM, M.Kes', $r['pegawai'][0]['nama']);
        $this->assertSame('Kepala Perwakilan BKKBN Provinsi Aceh', $r['pegawai'][0]['jabatan']);
        $this->assertSame('IV', $r['pegawai'][0]['pangkat_golongan']);
        $this->assertSame('Jopi Dian Saputra, SE., S. Sos', $r['pegawai'][2]['nama']);
        $this->assertSame('Penata KKB Ahli Muda', $r['pegawai'][2]['jabatan']);
        $this->assertSame('T. M . Nasir', $r['pegawai'][3]['nama']);
        $this->assertStringStartsWith('Fasilitasi Sinkronisasi Perencanaan DAK', $r['maksud_tujuan']);
        $this->assertSame(['Kab. Aceh Selatan', 'Kab. Aceh Barat Daya'], $r['lokasi_tujuan']);
        $this->assertSame('2026-12-02', $r['tanggal_mulai']);
        $this->assertSame('2026-12-05', $r['tanggal_selesai']);
        $this->assertSame(4, $r['lama_hari']);
        $this->assertSame('Mobil Dinas', $r['kendaraan']);
        $this->assertSame('068.01.WA.5297.EBA.960.187.(B) 524111', $r['mak']);
        $this->assertSame('Banda Aceh', $r['tempat_dikeluarkan']);
        $this->assertSame('2026-12-01', $r['tanggal_dikeluarkan']);
        $this->assertSame('Safrina Salim', $r['penandatangan_nama']);
        $this->assertSame('Kepala Perwakilan BKKBN Provinsi Aceh', $r['penandatangan_jabatan']);
    }

    public function test_parser_reads_other_template_with_nama_nip_blocks(): void
    {
        $r = (new SuratTugasParser())->parse($this->fixture('template-nama-nip.txt'));

        $this->assertSame('1234/KS.02/G2/2026', $r['nomor_surat']);
        $this->assertCount(2, $r['pegawai']);
        $this->assertSame('Ahmad Fauzi, S.Kom', $r['pegawai'][0]['nama']);
        $this->assertSame('198501012010011002', $r['pegawai'][0]['nip']);
        $this->assertSame('Penata (III/c)', $r['pegawai'][0]['pangkat_golongan']);
        $this->assertSame(['Kota Sabang', 'Kab. Pidie', 'Kab. Bireuen'], $r['lokasi_tujuan']);
        $this->assertSame('2026-11-28', $r['tanggal_mulai']);
        $this->assertSame('2026-12-02', $r['tanggal_selesai']);
        $this->assertSame(5, $r['lama_hari']);
        $this->assertSame('Banda Aceh', $r['tempat_dikeluarkan']);
        $this->assertSame('2026-11-25', $r['tanggal_dikeluarkan']);
        $this->assertSame('Dr. Teuku Ridwan, M.Si', $r['penandatangan_nama']);
    }

    public function test_public_guest_can_open_sppd_page_and_extract_from_pdf_text(): void
    {
        $this->get('/sppd')
            ->assertOk()
            ->assertSee('SPPD')
            ->assertSee('Dokumen SPPD (PDF)');

        $this->get('/surat-tugas/baca')
            ->assertStatus(301)
            ->assertRedirect('/sppd');

        $this->postJson('/sppd/ekstrak', [
            'mode' => 'auto',
            'lines' => $this->fixture('contoh-lines.json'),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('method', 'rule')
            ->assertJsonPath('data.nomor_surat', '226/RT.01/J1/2026')
            ->assertJsonPath('data.lama_hari', 4)
            ->assertJsonPath('missing', []);

        // Alias URL lama tetap berfungsi
        $this->postJson('/surat-tugas/ekstrak', [
            'mode' => 'auto',
            'lines' => $this->fixture('contoh-lines.json'),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nomor_surat', '226/RT.01/J1/2026');
    }

    public function test_scanned_pdf_without_text_and_without_ai_returns_message(): void
    {
        config(['services.openrouter.key' => null]);

        $this->postJson('/sppd/ekstrak', ['mode' => 'auto', 'lines' => '[]'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_openrouter_automatically_falls_back_when_first_model_fails(): void
    {
        config([
            'services.openrouter.key' => 'sk-or-test-key',
            'services.openrouter.models' => [
                'model/mati:free',
                'nvidia/nemotron-3.5-super-vl:free',
            ],
            'services.openrouter.text_models' => [],
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Rate limited']], 429)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => '```json' . "\n" . json_encode([
                                'nomor_surat' => '226/RT.01/J1/2026',
                                'pegawai' => [['nama' => 'Safrina Salim', 'nip' => '', 'pangkat_golongan' => 'IV', 'jabatan' => 'Kepala']],
                                'maksud_tujuan' => 'Fasilitasi DAK',
                                'lokasi_tujuan' => ['Kab. Aceh Selatan'],
                                'tanggal_mulai' => '2026-12-02',
                                'tanggal_selesai' => '2026-12-05',
                                'tanggal_pelaksanaan_teks' => '2 sd 5 Desember 2026',
                                'lama_hari' => 4,
                                'kendaraan' => 'Mobil Dinas',
                                'mak' => '068.01.WA.5297.EBA.960.187.(B) 524111',
                                'tempat_dikeluarkan' => 'Banda Aceh',
                                'tanggal_dikeluarkan' => '2026-12-01',
                                'penandatangan_jabatan' => 'Kepala Perwakilan',
                                'penandatangan_nama' => 'Safrina Salim',
                                'penandatangan_nip' => '',
                            ]) . "\n```",
                        ],
                    ]],
                ], 200),
        ]);

        $res = $this->postJson('/sppd/ekstrak', [
            'mode' => 'ai',
            'lines' => $this->fixture('contoh-lines.json'),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('method', 'ai')
            ->assertJsonMissingPath('ai_model')
            ->assertJsonPath('data.nomor_surat', '226/RT.01/J1/2026')
            ->assertJsonPath('data.lama_hari', 4);

        $body = $res->getContent();
        $this->assertStringNotContainsString('nemotron', strtolower($body));
        $this->assertStringNotContainsString('model/mati', strtolower($body));
        $this->assertStringNotContainsString('openrouter', strtolower($body));
    }

    public function test_openrouter_normalizes_misplaced_jabatan_and_pipe_artifacts(): void
    {
        config([
            'services.openrouter.key' => 'sk-or-test-key',
            'services.openrouter.models' => ['nvidia/nemotron-3.5-super-vl:free'],
            'services.openrouter.text_models' => [],
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'nomor_surat' => '226/RT.01/J1/2026',
                            'pegawai' => [
                                ['nama' => '1. Safrina Salim, SKM, M.Kes', 'nip' => '', 'pangkat_golongan' => 'IV', 'jabatan' => 'Kepala Perwakilan BKKBN Provinsi Aceh'],
                                ['nama' => '2. Bayu Prawira, S, Kom', 'nip' => '', 'pangkat_golongan' => 'Pranata Komputer Ahli Muda |', 'jabatan' => ''],
                                ['nama' => '3. Jopi Dian Saputra, SE., S. Sos', 'nip' => '', 'pangkat_golongan' => 'Penata KKB Ahli Muda | III', 'jabatan' => ''],
                                ['nama' => '4. T. M . Nasir', 'nip' => '', 'pangkat_golongan' => 'Operator Layanan Operasional', 'jabatan' => ''],
                            ],
                            'maksud_tujuan' => 'Fasilitasi DAK',
                            'lokasi_tujuan' => ['Kab. Aceh Selatan'],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $res = $this->postJson('/sppd/ekstrak', [
            'mode' => 'ai',
            'lines' => $this->fixture('contoh-lines.json'),
        ])->assertOk();

        $pegawai = $res->json('data.pegawai');
        $this->assertSame('Safrina Salim, SKM, M.Kes', $pegawai[0]['nama']);
        $this->assertSame('Bayu Prawira, S, Kom', $pegawai[1]['nama']);
        $this->assertSame('Pranata Komputer Ahli Muda', $pegawai[1]['jabatan']);
        $this->assertSame('', $pegawai[1]['pangkat_golongan']);
        $this->assertSame('Jopi Dian Saputra, SE., S. Sos', $pegawai[2]['nama']);
        $this->assertSame('Penata KKB Ahli Muda', $pegawai[2]['jabatan']);
        $this->assertSame('III', $pegawai[2]['pangkat_golongan']);
        $this->assertSame('T. M . Nasir', $pegawai[3]['nama']);
        $this->assertSame('Operator Layanan Operasional', $pegawai[3]['jabatan']);
        $this->assertSame('', $pegawai[3]['pangkat_golongan']);
        $this->assertStringNotContainsString('|', json_encode($pegawai));
    }
}

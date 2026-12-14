<?php

namespace App\Services\Sppd;

class SppdDocumentRegistry
{
    public const DEFAULT_PPK_JABATAN = 'Pejabat Pembuat Komitmen';

    public const DEFAULT_PPK_NAMA = 'Juni Mahzur, S.Sos., M.Si.';

    public const DEFAULT_PPK_NIP = '19780625 200901 1 002';

    public const DEFAULT_SATUAN_KERJA = 'Perwakilan Badan Kependudukan dan Keluarga Berencana Nasional Provinsi Aceh';

    public const DEFAULT_PROGRAM = 'Program Dukungan Manajemen';

    public const DEFAULT_BENDAHARA_JABATAN = 'Bendahara Pengeluaran';

    public const DEFAULT_BENDAHARA_NAMA = 'Nasruddin, SE';

    public const DEFAULT_BENDAHARA_NIP = '19770214 201409 1 001';

    public const DEFAULT_BPP_JABATAN = 'BPP Service Center';

    public const DEFAULT_BPP_NAMA = 'Agus Munandar, S.E.';

    public const DEFAULT_BPP_NIP = '19920825 202203 1 006';

    public const DEFAULT_PELAKSANA_LABEL = 'Pelaksana Kegiatan';

    public const DEFAULT_PELAKSANA_JABATAN = "Ketua Tim Kerja Perencanaan\ndan Keuangan";

    public const DEFAULT_PELAKSANA_NAMA = 'Husni Thamrin, S.E., M.M.';

    public const DEFAULT_PELAKSANA_NIP = '19680811 199312 1 001';

    /**
     * Nilai default Pejabat Pembuat Komitmen untuk semua format surat SPPD.
     *
     * @return array{jabatan: string, nama: string, nip: string}
     */
    public function defaultPpk(): array
    {
        return [
            'jabatan' => self::DEFAULT_PPK_JABATAN,
            'nama' => self::DEFAULT_PPK_NAMA,
            'nip' => self::DEFAULT_PPK_NIP,
        ];
    }

    /**
     * Nilai default header & 3 penandatangan tambahan pada Daftar Rincian Pembayaran.
     *
     * @return array<string, string>
     */
    public function defaultRincianPembayaran(): array
    {
        return [
            'satuan_kerja' => self::DEFAULT_SATUAN_KERJA,
            'program' => self::DEFAULT_PROGRAM,
            'bendahara_jabatan' => self::DEFAULT_BENDAHARA_JABATAN,
            'bendahara_nama' => self::DEFAULT_BENDAHARA_NAMA,
            'bendahara_nip' => self::DEFAULT_BENDAHARA_NIP,
            'bpp_jabatan' => self::DEFAULT_BPP_JABATAN,
            'bpp_nama' => self::DEFAULT_BPP_NAMA,
            'bpp_nip' => self::DEFAULT_BPP_NIP,
            'pelaksana_label' => self::DEFAULT_PELAKSANA_LABEL,
            'pelaksana_jabatan' => self::DEFAULT_PELAKSANA_JABATAN,
            'pelaksana_nama' => self::DEFAULT_PELAKSANA_NAMA,
            'pelaksana_nip' => self::DEFAULT_PELAKSANA_NIP,
        ];
    }

    /**
     * Daftar format dokumen SPPD PDF yang tersedia untuk diunduh.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return [
            [
                'slug' => 'spd',
                'title' => 'Surat Perjalanan Dinas (SPD) — Halaman Depan',
                'description' => 'Format resmi Lampiran III PER-22/PB/2013 (1 halaman per pegawai).',
                'icon' => 'fa-solid fa-file-pdf',
                'ready' => true,
                'route' => 'sppd.pdf.spd',
                'per_pegawai' => true,
                'requires_pegawai' => true,
                'preview_tab' => 'spd',
                'phase' => 'berangkat',
            ],
            [
                'slug' => 'spd-belakang-kosong',
                'title' => 'SPD Halaman Belakang — Kosong (Berangkat)',
                'description' => 'Kerangka tabel I–VIII, kop Garuda, & PPK untuk dibawa saat berangkat dinas (1 halaman A4).',
                'icon' => 'fa-solid fa-file-lines',
                'ready' => true,
                'route' => 'sppd.pdf.spd-belakang-kosong',
                'per_pegawai' => false,
                'requires_pegawai' => false,
                'preview_tab' => 'spd_belakang',
                'phase' => 'berangkat',
            ],
            [
                'slug' => 'spd-belakang-isi',
                'title' => 'SPD Halaman Belakang — Isi Timpa (Pulang)',
                'description' => 'Hanya teks isian rute & pejabat tujuan dengan tata letak identik untuk print timpa setelah pulang dinas.',
                'icon' => 'fa-solid fa-print',
                'ready' => true,
                'route' => 'sppd.pdf.spd-belakang-isi',
                'per_pegawai' => false,
                'requires_pegawai' => false,
                'preview_tab' => 'spd_belakang',
                'phase' => 'pulang',
            ],
            [
                'slug' => 'rincian-pembayaran',
                'title' => 'Daftar Rincian Pembayaran Biaya Perjalanan Dinas',
                'description' => 'Rekap transport, uang harian, dan biaya penginapan seluruh pegawai dalam 1 lembar A4 Landscape.',
                'icon' => 'fa-solid fa-table-list',
                'ready' => true,
                'route' => 'sppd.pdf.rincian-pembayaran',
                'per_pegawai' => false,
                'requires_pegawai' => true,
                'preview_tab' => 'rincian_pembayaran',
                'phase' => 'pulang',
            ],
            [
                'slug' => 'kwitansi',
                'title' => 'Kwitansi / Rincian Biaya Perjalanan Dinas (Per Orang)',
                'description' => 'Format Lampiran I PER-22/PB/2013 lengkap dengan Terbilang & Perhitungan SPD Rampung (1 halaman per pegawai, terhubung dengan Rincian Pembayaran).',
                'icon' => 'fa-solid fa-receipt',
                'ready' => true,
                'route' => 'sppd.pdf.kwitansi',
                'per_pegawai' => true,
                'requires_pegawai' => true,
                'preview_tab' => 'kwitansi',
                'phase' => 'pulang',
            ],
        ];
    }

    public function readyCount(): int
    {
        return count(array_filter($this->all(), fn (array $doc) => ! empty($doc['ready'])));
    }
}

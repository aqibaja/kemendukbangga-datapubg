<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Perjalanan Dinas (SPD)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 10mm 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .page {
            width: 100%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Header Kop */
        .kop-top td {
            vertical-align: top;
            padding: 0;
        }
        .lampiran-box {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 6.8pt;
            line-height: 1.25;
        }
        .garuda-wrap {
            text-align: center;
            padding-top: 26px;
        }
        .garuda-wrap img {
            width: 52px;
            height: 52px;
        }
        .menteri-title {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            line-height: 1.25;
            margin-top: 3px;
        }
        .instansi-box {
            font-family: "Times New Roman", Times, serif;
            font-size: 10pt;
            line-height: 1.3;
            margin-top: 4px;
            margin-bottom: 4px;
        }
        .instansi-box .bold {
            font-weight: bold;
        }
        .meta-table {
            width: 100%;
            font-family: "Times New Roman", Times, serif;
            font-size: 9.5pt;
            margin-bottom: 6px;
        }
        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
        }
        .doc-title {
            text-align: center;
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            font-weight: bold;
            margin: 4px 0 6px 0;
            letter-spacing: 0.2px;
        }

        /* Double Border Frame */
        .double-frame {
            border: 1.6px solid #000;
            padding: 1.5px;
        }
        .main-table {
            width: 100%;
            border: 1px solid #000;
            border-collapse: collapse;
        }
        .main-table > tbody > tr > td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
            font-size: 9pt;
            line-height: 1.32;
        }
        .col-no {
            width: 24px;
            text-align: center;
            vertical-align: top !important;
        }
        .col-label {
            width: 41%;
            vertical-align: top !important;
        }
        .col-value {
            vertical-align: top !important;
        }

        /* Sub-table for a / b / c alignment */
        .sub-table td {
            border: none !important;
            padding: 1.5px 0 !important;
            vertical-align: top !important;
            font-size: 9pt;
            line-height: 1.3;
        }
        .sub-key {
            width: 16px;
            white-space: nowrap;
        }

        /* Row 8 Pengikut inner grid */
        .cell-no-pad {
            padding: 0 !important;
        }
        .pengikut-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pengikut-table td {
            border: none;
            padding: 2px 6px;
            font-size: 8.8pt;
            line-height: 1.25;
            vertical-align: top;
        }
        .pengikut-head td {
            border-bottom: 1px solid #000;
            padding-top: 4px;
            padding-bottom: 4px;
        }
        .pengikut-split {
            border-left: 1px solid #000 !important;
        }
        .text-center {
            text-align: center;
        }

        /* Footer & Signature */
        .footer-table {
            width: 100%;
            margin-top: 6px;
        }
        .footer-table td {
            vertical-align: top;
            padding: 0;
        }
        .coret-note {
            font-style: italic;
            font-size: 8.5pt;
            padding-top: 2px;
        }
        .sign-meta {
            width: 100%;
            font-size: 9pt;
            border-bottom: 1px solid #000;
            padding-bottom: 3px;
            margin-bottom: 4px;
        }
        .sign-meta td {
            padding: 1px 0;
        }
        .sign-role {
            font-size: 9pt;
            margin-bottom: 46px;
        }
        .sign-name {
            font-size: 9pt;
            text-decoration: underline;
        }
        .sign-nip {
            font-size: 9pt;
            margin-top: 1px;
        }
    </style>
</head>
<body>
@foreach($pegawaiList as $idx => $pegawai)
    <div class="page" style="{{ !$loop->last ? 'page-break-after: always;' : '' }}">

        {{-- KOP ATAS: GARUDA + LAMPIRAN III --}}
        <table class="kop-top">
            <tr>
                <td style="width: 31%;"></td>
                <td style="width: 31%;">
                    <div class="garuda-wrap">
                        @if($garudaDataUri)
                            <img src="{{ $garudaDataUri }}" alt="Garuda Pancasila">
                        @endif
                        <div class="menteri-title">
                            MENTERI KEUANGAN<br>
                            REPUBLIK INDONESIA
                        </div>
                    </div>
                </td>
                <td style="width: 38%;">
                    <div class="lampiran-box">
                        LAMPIRAN III<br>
                        PERATURAN DIREKTUR JENDERAL PERBENDAHARAAN<br>
                        NOMOR : PER-22/PB/2013 TENTANG KETENTUAN LEBIH<br>
                        LANJUT PELAKSANAAN PERJALANAN DINAS DALAM<br>
                        NEGERI BAGI PEJABAT NEGARA, PEGAWAI NEGERI<br>
                        DAN PEGAWAI TIDAK TETAP
                    </div>
                </td>
            </tr>
        </table>

        {{-- NAMA LEMBAGA --}}
        <div class="instansi-box">
            (DEPARTEMEN/LEMBAGA)<br>
            <span class="bold">BADAN KEPENDUDUKAN</span><br>
            <span class="bold">KELUARGA BERENCANA NASIONAL</span>
        </div>

        {{-- LEMBAR KE / KODE NO / NOMOR --}}
        <table>
            <tr>
                <td style="width: 58%;"></td>
                <td style="width: 42%;">
                    <table class="meta-table">
                        <tr>
                            <td style="width: 78px;">Lembar Ke</td>
                            <td style="width: 10px;"></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>Kode No.</td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td>Nomor</td>
                            <td></td>
                            <td>{{ $spd['nomor'] }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- JUDUL --}}
        <div class="doc-title">SURAT PERJALANAN DINAS (SPD)</div>

        {{-- TABEL UTAMA (DOUBLE BORDER) --}}
        <div class="double-frame">
            <table class="main-table">
                <tbody>
                    {{-- 1. Pejabat Pembuat Komitmen --}}
                    <tr>
                        <td class="col-no">1</td>
                        <td class="col-label">Pejabat Pembuat Komitmen</td>
                        <td class="col-value">Service Center Satker Perwakilan BKKBN Provinsi Aceh</td>
                    </tr>

                    {{-- 2. Nama / NIP Pegawai --}}
                    <tr>
                        <td class="col-no">2</td>
                        <td class="col-label">Nama/NIP Pegawai yang melaksanakan perjalanan dinas</td>
                        <td class="col-value">
                            {{ $pegawai['nama'] }}@if($pegawai['nip'] !== '') / {{ $pegawai['nip'] }}@endif
                        </td>
                    </tr>

                    {{-- 3. Pangkat/Golongan, Jabatan/Instansi, Tingkat Biaya --}}
                    <tr>
                        <td class="col-no">3</td>
                        <td class="col-label">
                            <table class="sub-table">
                                <tr><td class="sub-key">a.</td><td>Pangkat dan Golongan</td></tr>
                                <tr><td class="sub-key">b.</td><td>Jabatan / Instansi</td></tr>
                                <tr><td class="sub-key">c.</td><td>Tingkat Biaya Perjalanan Dinas</td></tr>
                            </table>
                        </td>
                        <td class="col-value">
                            <table class="sub-table">
                                <tr>
                                    <td class="sub-key">a.</td>
                                    <td>{{ $pegawai['pangkat_golongan'] !== '' ? $pegawai['pangkat_golongan'] : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="sub-key">b.</td>
                                    <td>{{ $pegawai['jabatan_instansi'] }}</td>
                                </tr>
                                <tr>
                                    <td class="sub-key">c.</td>
                                    <td>-</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- 4. Maksud Perjalanan Dinas --}}
                    <tr>
                        <td class="col-no">4</td>
                        <td class="col-label">Maksud Perjalanan Dinas</td>
                        <td class="col-value">{{ $maksudTujuan !== '' ? $maksudTujuan : '-' }}</td>
                    </tr>

                    {{-- 5. Alat angkutan yang dipergunakan --}}
                    <tr>
                        <td class="col-no">5</td>
                        <td class="col-label">Alat angkutan yang dipergunakan</td>
                        <td class="col-value">{{ $kendaraan !== '' ? $kendaraan : '-' }}</td>
                    </tr>

                    {{-- 6. Tempat Berangkat & Tempat Tujuan --}}
                    <tr>
                        <td class="col-no">6</td>
                        <td class="col-label">
                            <table class="sub-table">
                                <tr><td class="sub-key">a.</td><td>Tempat Berangkat</td></tr>
                                <tr><td class="sub-key">b.</td><td>Tempat Tujuan</td></tr>
                            </table>
                        </td>
                        <td class="col-value">
                            <table class="sub-table">
                                <tr><td class="sub-key">a.</td><td>{{ $tempatBerangkat }}</td></tr>
                                <tr><td class="sub-key">b.</td><td>{{ $lokasiTujuanText !== '' ? $lokasiTujuanText : '-' }}</td></tr>
                            </table>
                        </td>
                    </tr>

                    {{-- 7. Lamanya, Tanggal Berangkat, Tanggal Kembali --}}
                    <tr>
                        <td class="col-no">7</td>
                        <td class="col-label">
                            <table class="sub-table">
                                <tr><td class="sub-key">a.</td><td>Lamanya perjalanan dinas</td></tr>
                                <tr><td class="sub-key">b.</td><td>Tanggal berangkat</td></tr>
                                <tr>
                                    <td class="sub-key">c.</td>
                                    <td>Tanggal harus kembali/tiba di<br>tempat baru *)</td>
                                </tr>
                            </table>
                        </td>
                        <td class="col-value">
                            <table class="sub-table">
                                <tr><td class="sub-key">a.</td><td>{{ $lamaHariText !== '' ? $lamaHariText : '-' }}</td></tr>
                                <tr><td class="sub-key">b.</td><td>{{ $tanggalMulai !== '' ? $tanggalMulai : '-' }}</td></tr>
                                <tr><td class="sub-key">c.</td><td>{{ $tanggalSelesai !== '' ? $tanggalSelesai : '-' }}</td></tr>
                            </table>
                        </td>
                    </tr>

                    {{-- 8. Pengikut --}}
                    <tr>
                        <td class="col-no">8</td>
                        <td class="col-label cell-no-pad">
                            <table class="pengikut-table">
                                <tr class="pengikut-head">
                                    <td style="width: 72px;">Pengikut :</td>
                                    <td class="text-center">Nama</td>
                                </tr>
                                @foreach($pengikutRows as $pRow)
                                    <tr>
                                        <td style="width: 24px;">{{ $pRow['no'] }}</td>
                                        <td>{{ $pRow['nama'] }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                        <td class="col-value cell-no-pad">
                            <table class="pengikut-table">
                                <tr class="pengikut-head">
                                    <td style="width: 40%;" class="text-center">Tanggal lahir</td>
                                    <td style="width: 60%;" class="pengikut-split text-center">Keterangan</td>
                                </tr>
                                @foreach($pengikutRows as $pRow)
                                    <tr>
                                        <td class="text-center">{{ $pRow['tanggal_lahir'] !== '' ? $pRow['tanggal_lahir'] : "\u{00A0}" }}</td>
                                        <td class="pengikut-split text-center">{{ $pRow['keterangan'] !== '' ? $pRow['keterangan'] : "\u{00A0}" }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>

                    {{-- 9. Pembebanan Anggaran --}}
                    <tr>
                        <td class="col-no">9</td>
                        <td class="col-label">
                            <table class="sub-table">
                                <tr><td colspan="2">Pembebanan Anggaran</td></tr>
                                <tr><td class="sub-key">a.</td><td>Instansi</td></tr>
                                <tr><td class="sub-key">b.</td><td>Akun</td></tr>
                            </table>
                        </td>
                        <td class="col-value">
                            <table class="sub-table">
                                <tr><td colspan="2">DIPA APBN Tahun Anggaran {{ $tahunAnggaran }}</td></tr>
                                <tr><td class="sub-key">a.</td><td>Perwakilan BKKBN Aceh</td></tr>
                                <tr><td class="sub-key">b.</td><td>{{ $mak !== '' ? $mak : '-' }}</td></tr>
                            </table>
                        </td>
                    </tr>

                    {{-- 10. Keterangan lain-lain --}}
                    <tr>
                        <td class="col-no">10</td>
                        <td class="col-label">Keterangan lain-lain</td>
                        <td class="col-value">
                            @if($nomorSurat !== '' || $tanggalSuratTugas !== '')
                                Nomor Surat Tugas : {{ $nomorSurat !== '' ? $nomorSurat : '-' }}@if($tanggalSuratTugas !== '') tanggal {{ $tanggalSuratTugas }}@endif
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- FOOTER CATATAN & TANDA TANGAN --}}
        <table class="footer-table">
            <tr>
                <td style="width: 56%;">
                    <div class="coret-note">*) Coret yang tidak perlu</div>
                </td>
                <td style="width: 44%;">
                    <table class="sign-meta">
                        <tr>
                            <td style="width: 82px;">Dikeluarkan di</td>
                            <td style="width: 10px;">:</td>
                            <td>{{ $tempatDikeluarkan }}</td>
                        </tr>
                        <tr>
                            <td>Tanggal</td>
                            <td>:</td>
                            <td>{{ $spd['tanggal_dikeluarkan'] }}</td>
                        </tr>
                    </table>
                    <div class="sign-role">{{ $spd['pejabat_jabatan'] }}</div>
                    <div class="sign-name">
                        @if($spd['pejabat_nama'] !== '')
                            {{ $spd['pejabat_nama'] }}
                        @else
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        @endif
                    </div>
                    @if($spd['pejabat_nip'] !== '')
                        <div class="sign-nip">NIP. {{ $spd['pejabat_nip'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>

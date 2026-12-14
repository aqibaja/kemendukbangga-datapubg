@php
    $fmtRp = static fn (int $val): string => $val > 0 ? number_format($val, 0, ',', '.') : '-';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Rincian Biaya Perjalanan Dinas - {{ $nomorSpd ?: 'SPPD' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 11mm 14mm 11mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Helvetica", "Arial", sans-serif;
            font-size: 9.2pt;
            line-height: 1.28;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .page {
            page-break-after: always;
        }
        .page:last-child {
            page-break-after: auto;
        }

        /* Kop Garuda + Lampiran I */
        table.kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.kop-table td {
            vertical-align: top;
            padding: 0;
        }
        .lampiran-text {
            font-size: 6.3pt;
            line-height: 1.28;
            text-align: left;
        }
        .garuda-wrap {
            text-align: center;
        }
        .garuda-wrap img {
            width: 58px;
            height: auto;
        }
        .ministry-title {
            text-align: center;
            font-size: 8.5pt;
            line-height: 1.22;
            margin-top: 2px;
        }
        .doc-title {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            margin: 10px 0 10px 0;
            letter-spacing: 0.2px;
        }

        /* Metadata SPD */
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.meta-table td {
            font-size: 9pt;
            padding: 1.5px 2px;
            vertical-align: top;
        }

        /* Tabel Rincian Biaya Utama */
        table.cost-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.8px solid #000000;
        }
        table.cost-table th {
            border: 1px solid #000000;
            padding: 4px 4px;
            font-size: 9.2pt;
            font-weight: normal;
            text-align: center;
            vertical-align: middle;
        }
        table.cost-table td {
            font-size: 9pt;
            padding: 2.5px 3px;
            vertical-align: top;
        }
        .b-lr {
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
        }
        .b-l {
            border-left: 1px solid #000000;
        }
        .b-r {
            border-right: 1px solid #000000;
        }
        .row-uh td {
            padding-top: 7px;
        }
        .row-pg-first td {
            padding-top: 7px;
        }
        .row-pg-last td {
            padding-bottom: 10px;
        }
        .row-jumlah td {
            padding-top: 3px;
            padding-bottom: 3px;
            font-weight: bold;
        }
        .row-jumlah td.j-top {
            border-top: 1.4px solid #000000;
        }
        .row-terbilang td {
            border-top: 1.4px solid #000000;
            border-bottom: 1.8px solid #000000;
            padding: 4px 4px;
            font-size: 9pt;
        }

        .txt-center { text-align: center; }
        .txt-left { text-align: left; }
        .txt-right { text-align: right; }
        .nowrap { white-space: nowrap; }

        /* Bagian Pembayaran & Penerima */
        .date-right {
            text-align: right;
            font-size: 9.2pt;
            margin: 14px 48px 4px 0;
        }
        table.two-col {
            width: 100%;
            border-collapse: collapse;
        }
        table.two-col td {
            vertical-align: top;
            padding: 0;
            font-size: 9.2pt;
            line-height: 1.3;
        }
        .rp-line {
            margin: 2px 0 10px 0;
        }
        .rp-cur {
            display: inline-block;
            width: 22px;
        }
        .rp-amt {
            display: inline-block;
            width: 72px;
            text-align: right;
        }
        .sign-gap {
            height: 44px;
        }
        .u-name {
            text-decoration: underline;
        }

        /* Garis Pemisah Tebal */
        .rampung-divider {
            border-top: 2px solid #000000;
            margin: 10px 0 6px 0;
        }
        .rampung-title {
            text-align: center;
            font-size: 9.5pt;
            font-weight: bold;
            margin-bottom: 8px;
        }
        table.rampung-table {
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.rampung-table td {
            font-size: 9.2pt;
            padding: 1.5px 2px;
            vertical-align: top;
        }
    </style>
</head>
<body>
@foreach($kwitansiList as $item)
    @php
        $pgList = $item['penginapan'] ?? [];
        $pgCount = count($pgList);
        $pgRowsSpan = max(1, $pgCount);
        $ketRowSpan = 1 + 1 + $pgRowsSpan + 1; // Transport + Uang Harian + Penginapan rows + Jumlah
        $hasUh = $item['uang_harian_hari'] > 0 || $item['uang_harian_tarif'] > 0;
    @endphp
    <div class="page">

        {{-- KOP GARUDA + LAMPIRAN I --}}
        <table class="kop-table">
            <tr>
                <td style="width: 34%;"></td>
                <td style="width: 21%;" class="garuda-wrap">
                    @if($garudaDataUri)
                        <img src="{{ $garudaDataUri }}" alt="Garuda Pancasila">
                    @endif
                </td>
                <td style="width: 45%;" class="lampiran-text">
                    <div>LAMPIRAN I</div>
                    <div>PERATURAN DIREKTUR JENDERAL PERBENDAHARAAN</div>
                    <div>NOMOR: PER-22/PB/2013 TENTANG KETENTUAN LEBIH</div>
                    <div>LANJUT PELAKSANAAN PERJALANAN DINAS DALAM NEGERI</div>
                    <div>BAGI PEJABAT NEGARA, PEGAWAI NEGERI DAN PEGAWAI</div>
                    <div>TIDAK TETAP</div>
                </td>
            </tr>
        </table>

        <div class="ministry-title">
            <div>MENTERI KEUANGAN</div>
            <div>REPUBLIK INDONESIA</div>
        </div>

        <div class="doc-title">RINCIAN BIAYA PERJALANAN DINAS</div>

        {{-- METADATA SPD --}}
        <table class="meta-table">
            <tr>
                <td style="width: 140px;">Lampiran SPD Nomor</td>
                <td style="width: 14px; text-align: center;">:</td>
                <td>{{ $nomorSpd !== '' ? $nomorSpd : '........................................' }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td style="text-align: center;">:</td>
                <td>{{ $tanggalSpd !== '' ? $tanggalSpd : '........................................' }}</td>
            </tr>
        </table>

        {{-- TABEL RINCIAN BIAYA UTAMA (11 KOLOM NATIVE: NO, PERINCIAN, 8 SUB-KOLOM JUMLAH, KETERANGAN) --}}
        <table class="cost-table">
            <thead>
                <tr>
                    <th style="width: 5%;">NO</th>
                    <th style="width: 23%;">PERINCIAN BIAYA</th>
                    <th colspan="8" style="width: 48%;">JUMLAH</th>
                    <th style="width: 24%;">KETERANGAN</th>
                </tr>
            </thead>
            <tbody>
                {{-- BARIS 1: TRANSPORT --}}
                <tr>
                    <td class="b-lr txt-center" style="width: 5%;">1</td>
                    <td class="b-lr txt-left" style="width: 23%;">Transport</td>
                    <td style="width: 4%;"></td>
                    <td style="width: 5%;"></td>
                    <td style="width: 3%;"></td>
                    <td style="width: 4%;"></td>
                    <td style="width: 11%;"></td>
                    <td style="width: 4%;"></td>
                    <td class="txt-left" style="width: 4%;">Rp</td>
                    <td class="b-r txt-right nowrap" style="width: 13%; padding-right: 6px;">{{ $fmtRp($item['transport']) }}</td>
                    <td rowspan="{{ $ketRowSpan }}" class="b-lr txt-center" style="width: 24%; padding: 4px 6px;">
                        {{ $keterangan }}
                    </td>
                </tr>

                {{-- BARIS 2: UANG HARIAN --}}
                <tr class="row-uh">
                    <td class="b-lr txt-center">2</td>
                    <td class="b-lr txt-left">Uang Harian</td>
                    @if($hasUh)
                        <td class="txt-right nowrap">{{ $item['uang_harian_hari'] }}</td>
                        <td class="txt-left nowrap">hr</td>
                        <td class="txt-center">x</td>
                        <td class="txt-center">Rp</td>
                        <td class="txt-right nowrap">{{ number_format($item['uang_harian_tarif'], 0, ',', '.') }}</td>
                        <td class="txt-center">=</td>
                        <td class="txt-left">Rp</td>
                        <td class="b-r txt-right nowrap" style="padding-right: 6px;">{{ number_format($item['uang_harian_total'], 0, ',', '.') }}</td>
                    @else
                        <td colspan="6"></td>
                        <td class="txt-left">Rp</td>
                        <td class="b-r txt-right nowrap" style="padding-right: 6px;">-</td>
                    @endif
                </tr>

                {{-- BARIS 3+: BIAYA PENGINAPAN --}}
                @if($pgCount === 0)
                    <tr class="row-pg-first row-pg-last">
                        <td class="b-lr txt-center">3</td>
                        <td class="b-lr txt-left">Biaya Penginapan</td>
                        <td colspan="6"></td>
                        <td class="txt-left">Rp</td>
                        <td class="b-r txt-right nowrap" style="padding-right: 6px;">-</td>
                    </tr>
                @else
                    @foreach($pgList as $pIdx => $pg)
                        <tr class="{{ $pIdx === 0 ? 'row-pg-first' : '' }} {{ $pIdx === $pgCount - 1 ? 'row-pg-last' : '' }}">
                            <td class="b-lr txt-center">{{ $pIdx === 0 ? '3' : '' }}</td>
                            <td class="b-lr txt-left">{{ $pIdx === 0 ? 'Biaya Penginapan' : '' }}</td>
                            <td class="txt-right nowrap">{{ $pg['malam'] }}</td>
                            <td class="txt-left nowrap">mlm</td>
                            <td class="txt-center">x</td>
                            <td class="txt-center">Rp</td>
                            <td class="txt-right nowrap">{{ number_format($pg['tarif'], 0, ',', '.') }}</td>
                            <td class="txt-center">=</td>
                            <td class="txt-left">Rp</td>
                            <td class="b-r txt-right nowrap" style="padding-right: 6px;">{{ number_format($pg['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                @endif

                {{-- BARIS JUMLAH --}}
                <tr class="row-jumlah">
                    <td class="b-lr"></td>
                    <td class="b-lr j-top txt-center">Jumlah</td>
                    <td colspan="6" class="j-top"></td>
                    <td class="j-top txt-left">Rp</td>
                    <td class="j-top b-r txt-right nowrap" style="padding-right: 6px;">{{ number_format($item['jumlah_diterima'], 0, ',', '.') }}</td>
                </tr>

                {{-- BARIS TERBILANG --}}
                <tr class="row-terbilang">
                    <td colspan="2" class="txt-center">Terbilang :</td>
                    <td colspan="9" class="txt-left">{{ $item['terbilang'] }}</td>
                </tr>
            </tbody>
        </table>

        {{-- TANGGAL & PERNYATAAN BAYAR / TERIMA --}}
        <div class="date-right">
            {{ $tempatDikeluarkan }}{{ $tanggalKwitansi !== '' ? ', ' . $tanggalKwitansi : '' }}
        </div>

        <table class="two-col">
            <tr>
                <td style="width: 54%; padding-right: 16px;">
                    <div>Telah dibayar sejumlah</div>
                    <div class="rp-line">
                        <span class="rp-cur">Rp</span>
                        <span class="rp-amt">{{ number_format($item['jumlah_diterima'], 0, ',', '.') }}</span>
                    </div>
                    <div>{{ $bpp['jabatan'] }}</div>
                    <div class="sign-gap"></div>
                    <div class="u-name">{{ $bpp['nama'] }}</div>
                    @if($bpp['nip'] !== '')
                        <div>NIP. {{ $bpp['nip'] }}</div>
                    @endif
                </td>
                <td style="width: 46%;">
                    <div>Telah menerima jumlah uang sebesar</div>
                    <div class="rp-line">
                        <span class="rp-cur">Rp</span>
                        <span class="rp-amt">{{ number_format($item['jumlah_diterima'], 0, ',', '.') }}</span>
                    </div>
                    <div class="txt-center">Yang Menerima,</div>
                    <div class="sign-gap"></div>
                    <div class="txt-center u-name">{{ $item['nama'] }}</div>
                    @if($item['nip'] !== '')
                        <div class="txt-center">NIP. {{ $item['nip'] }}</div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- PERHITUNGAN SPD RAMPUNG --}}
        <div class="rampung-divider"></div>
        <div class="rampung-title">PERHITUNGAN SPD RAMPUNG</div>

        <table class="rampung-table">
            <tr>
                <td style="width: 170px;">Ditetapkan sejumlah</td>
                <td style="width: 16px; text-align: center;">:</td>
                <td style="width: 24px;">Rp</td>
                <td style="width: 78px; text-align: right;">{{ $fmtRp($item['jumlah_diterima']) }}</td>
            </tr>
            <tr>
                <td>Yang telah dibayar semula</td>
                <td style="text-align: center;">:</td>
                <td>Rp</td>
                <td style="text-align: right;">{{ $fmtRp($item['yang_dibayar_semula']) }}</td>
            </tr>
            <tr>
                <td>Sisa kurang / lebih</td>
                <td style="text-align: center;">:</td>
                <td>Rp</td>
                <td style="text-align: right;">{{ $fmtRp($item['sisa']) }}</td>
            </tr>
        </table>

        {{-- PENANDATANGAN BAWAH: PPK & BENDAHARA PENGELUARAN --}}
        <table class="two-col">
            <tr>
                <td style="width: 54%; padding-right: 16px;">
                    <div>{{ $ppk['jabatan'] }}</div>
                    <div class="sign-gap"></div>
                    <div class="u-name">{{ $ppk['nama'] }}</div>
                    @if($ppk['nip'] !== '')
                        <div>NIP. {{ $ppk['nip'] }}</div>
                    @endif
                </td>
                <td style="width: 46%;">
                    <div>{{ $bendahara['jabatan'] }}</div>
                    <div class="sign-gap"></div>
                    <div class="u-name">{{ $bendahara['nama'] }}</div>
                    @if($bendahara['nip'] !== '')
                        <div>NIP. {{ $bendahara['nip'] }}</div>
                    @endif
                </td>
            </tr>
        </table>

    </div>
@endforeach
</body>
</html>

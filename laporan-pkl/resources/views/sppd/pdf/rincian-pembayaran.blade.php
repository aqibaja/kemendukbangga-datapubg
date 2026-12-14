@php
    $fmtNum = static fn (int $val): string => $val > 0 ? number_format($val, 0, ',', '.') : '-';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Rincian Pembayaran Biaya Perjalanan Dinas - {{ $nomorSurat ?: 'SPPD' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 9mm 7mm 8mm 7mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Helvetica", "Arial", sans-serif;
            font-size: 8pt;
            line-height: 1.25;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        /* Header metadata kiri atas */
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.meta-table td {
            padding: 1px 2px;
            vertical-align: top;
            font-size: 8.5pt;
            line-height: 1.3;
        }
        .meta-lbl {
            width: 112px;
            white-space: nowrap;
        }
        .meta-colon {
            width: 10px;
            text-align: center;
        }

        /* Judul tengah */
        .title-block {
            text-align: center;
            margin-bottom: 10px;
        }
        .title-main {
            font-size: 9pt;
            font-weight: normal;
            letter-spacing: 0.2px;
        }
        .title-sub {
            font-size: 8.8pt;
            font-weight: normal;
            margin-top: 1px;
        }

        /* Tabel utama 20 kolom (Uang Harian = 5 sub-kolom, Biaya Penginapan = 5 sub-kolom) */
        table.main-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.6px solid #000000;
        }
        table.main-table th,
        table.main-table td {
            border: 1px solid #000000;
            padding: 3.5px 3px;
            vertical-align: middle;
            font-size: 7.4pt;
            line-height: 1.22;
        }
        table.main-table thead th {
            font-weight: bold;
            text-align: center;
            padding: 3.5px 3px;
        }
        table.main-table thead tr.col-numbers th {
            padding: 2px 3px;
        }
        table.main-table tr.row-total td {
            font-weight: bold;
            padding: 4.5px 4px;
            border-top: 1.5px solid #000000;
        }

        /* Sub-sel hitung tanpa garis pemisah internal */
        td.sub-c {
            border-left: none !important;
            border-right: none !important;
            padding: 2.5px 1.5px !important;
            font-size: 7.2pt !important;
            white-space: nowrap;
        }
        td.sub-first {
            border-left: 1px solid #000000 !important;
            border-right: none !important;
            padding: 2.5px 1px 2.5px 3px !important;
            font-size: 7.2pt !important;
            white-space: nowrap;
        }
        td.sub-last {
            border-left: none !important;
            border-right: 1px solid #000000 !important;
            padding: 2.5px 4px 2.5px 1px !important;
            font-size: 7.2pt !important;
            white-space: nowrap;
        }
        td.no-top {
            border-top: none !important;
        }
        td.no-bottom {
            border-bottom: none !important;
        }

        .txt-center { text-align: center; }
        .txt-left { text-align: left; }
        .txt-right { text-align: right; }

        /* Blok 4 penandatangan bawah */
        table.sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            page-break-inside: avoid;
        }
        table.sign-table td {
            border: none;
            vertical-align: top;
            font-size: 8.3pt;
            line-height: 1.3;
            padding: 0 6px 0 2px;
        }
        .sign-top td {
            padding-bottom: 36px;
        }
        .sign-name {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <table class="meta-table">
        <tr>
            <td class="meta-lbl">Satuan Kerja</td>
            <td class="meta-colon">:</td>
            <td>{{ $satuanKerja }}</td>
        </tr>
        <tr>
            <td class="meta-lbl">Program</td>
            <td class="meta-colon">:</td>
            <td>{{ $program }}</td>
        </tr>
        <tr>
            <td class="meta-lbl">Kode Akun</td>
            <td class="meta-colon">:</td>
            <td>{{ $kodeAkun }}</td>
        </tr>
        <tr>
            <td class="meta-lbl">Kegiatan</td>
            <td class="meta-colon">:</td>
            <td>{{ $kegiatan }}</td>
        </tr>
        <tr>
            <td class="meta-lbl">Tahun Anggaran</td>
            <td class="meta-colon">:</td>
            <td>{{ $tahunAnggaran }}</td>
        </tr>
    </table>

    <div class="title-block">
        <div class="title-main">DAFTAR RINCIAN PEMBAYARAN BIAYA PERJALANAN DINAS</div>
        <div class="title-sub">
            SESUAI SURAT TUGAS NO : {{ $nomorSurat !== '' ? $nomorSurat : '............................' }}
            TANGGAL {{ $tanggalSuratTugasUpper !== '' ? $tanggalSuratTugasUpper : '............................' }}
        </div>
    </div>

    <table class="main-table">
        <thead>
            <tr>
                <th style="width: 2.8%;">No.</th>
                <th style="width: 14.8%;">Nama</th>
                <th style="width: 3.0%;">Gol</th>
                <th style="width: 7.0%;">Kota Keberangkatan</th>
                <th style="width: 10.5%;">Kota Tujuan</th>
                <th style="width: 8.2%;">Tanggal Keberangkatan</th>
                <th style="width: 5.5%;">Lama Perjalanan (Hari)</th>
                <th style="width: 6.2%;">Jenis Angkutan</th>
                <th style="width: 5.2%;">Transport</th>
                <th colspan="5" style="width: 15.0%;">Uang Harian</th>
                <th colspan="5" style="width: 15.2%;">Biaya Penginapan</th>
                <th style="width: 6.6%;">Jumlah Diterima (9+10+11) (Rp.)</th>
            </tr>
            <tr class="col-numbers">
                <th>1</th>
                <th>2</th>
                <th>3</th>
                <th>4</th>
                <th>5</th>
                <th>6</th>
                <th>7</th>
                <th>8</th>
                <th>9</th>
                <th colspan="5">10</th>
                <th colspan="5">11</th>
                <th>12</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                @php
                    $penginapanList = $row['penginapan'] ?? [];
                    $pgCount = count($penginapanList);
                    $rowSpan = max(1, $pgCount);
                    $hasUh = $row['uang_harian_hari'] > 0 || $row['uang_harian_tarif'] > 0;
                @endphp

                @if($pgCount === 0)
                    <tr>
                        <td class="txt-center">{{ $row['no'] }}.</td>
                        <td class="txt-left">{{ $row['nama'] }}</td>
                        <td class="txt-center">{{ $row['gol'] }}</td>
                        <td class="txt-center">{{ $row['kota_keberangkatan'] }}</td>
                        <td class="txt-center">{{ $row['kota_tujuan'] }}</td>
                        <td class="txt-center">
                            {{ $row['tanggal_lines']['line1'] }}@if($row['tanggal_lines']['line2'] !== '')<br>{{ $row['tanggal_lines']['line2'] }}@endif
                        </td>
                        <td class="txt-center">{{ $row['lama_hari'] ? $row['lama_hari'] . ' Hari' : '' }}</td>
                        <td class="txt-center">{{ $row['jenis_angkutan'] }}</td>
                        <td class="txt-right">{{ $fmtNum($row['transport']) }}</td>

                        @if($hasUh)
                            <td class="sub-first txt-right" style="width: 1.7%;">{{ $row['uang_harian_hari'] }}</td>
                            <td class="sub-c txt-left" style="width: 2.9%;">hr x</td>
                            <td class="sub-c txt-right" style="width: 4.2%;">{{ number_format($row['uang_harian_tarif'], 0, ',', '.') }}</td>
                            <td class="sub-c txt-center" style="width: 1.2%;">=</td>
                            <td class="sub-last txt-right" style="width: 5.0%;">{{ number_format($row['uang_harian_total'], 0, ',', '.') }}</td>
                        @else
                            <td colspan="5" class="txt-right">-</td>
                        @endif

                        <td colspan="5" class="txt-right">-</td>
                        <td class="txt-right">{{ $fmtNum($row['jumlah_diterima']) }}</td>
                    </tr>
                @else
                    @foreach($penginapanList as $pIdx => $pItem)
                        @php
                            $vBorder = trim(($pIdx > 0 ? 'no-top ' : '') . ($pIdx < $pgCount - 1 ? 'no-bottom' : ''));
                        @endphp
                        <tr>
                            @if($pIdx === 0)
                                <td rowspan="{{ $rowSpan }}" class="txt-center">{{ $row['no'] }}.</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-left">{{ $row['nama'] }}</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-center">{{ $row['gol'] }}</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-center">{{ $row['kota_keberangkatan'] }}</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-center">{{ $row['kota_tujuan'] }}</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-center">
                                    {{ $row['tanggal_lines']['line1'] }}@if($row['tanggal_lines']['line2'] !== '')<br>{{ $row['tanggal_lines']['line2'] }}@endif
                                </td>
                                <td rowspan="{{ $rowSpan }}" class="txt-center">{{ $row['lama_hari'] ? $row['lama_hari'] . ' Hari' : '' }}</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-center">{{ $row['jenis_angkutan'] }}</td>
                                <td rowspan="{{ $rowSpan }}" class="txt-right">{{ $fmtNum($row['transport']) }}</td>

                                @if($hasUh)
                                    <td rowspan="{{ $rowSpan }}" class="sub-first txt-right" style="width: 1.7%;">{{ $row['uang_harian_hari'] }}</td>
                                    <td rowspan="{{ $rowSpan }}" class="sub-c txt-left" style="width: 2.9%;">hr x</td>
                                    <td rowspan="{{ $rowSpan }}" class="sub-c txt-right" style="width: 4.2%;">{{ number_format($row['uang_harian_tarif'], 0, ',', '.') }}</td>
                                    <td rowspan="{{ $rowSpan }}" class="sub-c txt-center" style="width: 1.2%;">=</td>
                                    <td rowspan="{{ $rowSpan }}" class="sub-last txt-right" style="width: 5.0%;">{{ number_format($row['uang_harian_total'], 0, ',', '.') }}</td>
                                @else
                                    <td rowspan="{{ $rowSpan }}" colspan="5" class="txt-right">-</td>
                                @endif
                            @endif

                            <td class="sub-first txt-right {{ $vBorder }}" style="width: 1.7%;">{{ $pItem['malam'] }}</td>
                            <td class="sub-c txt-left {{ $vBorder }}" style="width: 3.3%;">mlm x</td>
                            <td class="sub-c txt-right {{ $vBorder }}" style="width: 4.2%;">{{ number_format($pItem['tarif'], 0, ',', '.') }}</td>
                            <td class="sub-c txt-center {{ $vBorder }}" style="width: 1.2%;">=</td>
                            <td class="sub-last txt-right {{ $vBorder }}" style="width: 4.8%;">{{ number_format($pItem['subtotal'], 0, ',', '.') }}</td>

                            @if($pIdx === 0)
                                <td rowspan="{{ $rowSpan }}" class="txt-right">{{ $fmtNum($row['jumlah_diterima']) }}</td>
                            @endif
                        </tr>
                    @endforeach
                @endif
            @endforeach

            <tr class="row-total">
                <td colspan="8" class="txt-center" style="letter-spacing: 0.4px;">TOTAL</td>
                <td class="txt-right">{{ $fmtNum($totalTransport) }}</td>
                <td colspan="5" class="txt-right">{{ $fmtNum($totalUangHarian) }}</td>
                <td colspan="5" class="txt-right">{{ $fmtNum($totalPenginapan) }}</td>
                <td class="txt-right">{{ $fmtNum($grandTotal) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sign-table">
        <colgroup>
            <col style="width: 28%;">
            <col style="width: 25%;">
            <col style="width: 24%;">
            <col style="width: 23%;">
        </colgroup>
        <tr class="sign-top">
            <td>
                <div>Menyetujui</div>
                <div>{{ $ppk['jabatan'] }}</div>
            </td>
            <td>
                <div>&nbsp;</div>
                <div>{{ $bendahara['jabatan'] }}</div>
            </td>
            <td>
                <div>&nbsp;</div>
                <div>{{ $bpp['jabatan'] }}</div>
            </td>
            <td>
                <div>{{ $pelaksana['label'] }}</div>
                <div>{!! nl2br(e($pelaksana['jabatan'])) !!}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="sign-name">{{ $ppk['nama'] }}</div>
                @if($ppk['nip'] !== '')
                    <div>NIP. {{ $ppk['nip'] }}</div>
                @endif
            </td>
            <td>
                <div class="sign-name">{{ $bendahara['nama'] }}</div>
                @if($bendahara['nip'] !== '')
                    <div>NIP. {{ $bendahara['nip'] }}</div>
                @endif
            </td>
            <td>
                <div class="sign-name">{{ $bpp['nama'] }}</div>
                @if($bpp['nip'] !== '')
                    <div>NIP. {{ $bpp['nip'] }}</div>
                @endif
            </td>
            <td>
                <div class="sign-name">{{ $pelaksana['nama'] }}</div>
                @if($pelaksana['nip'] !== '')
                    <div>NIP. {{ $pelaksana['nip'] }}</div>
                @endif
            </td>
        </tr>
    </table>

</body>
</html>

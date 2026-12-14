@php
    $isIsi = ($mode === 'isi');
    $isKosong = ($mode === 'kosong');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SPD Halaman Belakang ({{ $isIsi ? 'Isi Timpa' : ($isKosong ? 'Kosong' : 'Gabungan') }})</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 7mm 10mm 6mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.3pt;
            color: #000;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }
        .page {
            width: 100%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Visibility lock per mode — box dimensions never change */
        .tpl {
            @if($isIsi)
                color: transparent !important;
                visibility: hidden !important;
                text-decoration: none !important;
            @endif
        }
        .fill {
            @if($isKosong)
                color: transparent !important;
                visibility: hidden !important;
                text-decoration: none !important;
            @else
                color: #000;
                visibility: visible;
            @endif
        }
        .u-tpl {
            @if($isIsi)
                color: transparent !important;
                visibility: hidden !important;
                text-decoration: none !important;
            @else
                text-decoration: underline;
            @endif
        }
        .u-fill {
            @if($isKosong)
                color: transparent !important;
                visibility: hidden !important;
                text-decoration: none !important;
            @else
                text-decoration: underline;
            @endif
        }

        /* Kop Garuda terkunci */
        .kop-box {
            height: 21mm;
            text-align: center;
        }
        .garuda-slot {
            width: 44px;
            height: 44px;
            margin: 0 auto;
        }
        .garuda-slot img {
            width: 44px;
            height: 44px;
            display: block;
        }
        .menteri-title {
            font-size: 7.8pt;
            line-height: 1.2;
            margin-top: 2px;
        }

        /* Double Frame & Main Table (only outer table uses fixed 50/50 columns) */
        .double-frame {
            border: 1.6px solid {{ $isIsi ? 'transparent' : '#000' }};
            padding: 1.5px;
        }
        .main-table {
            width: 100%;
            table-layout: fixed;
            border: 1px solid {{ $isIsi ? 'transparent' : '#000' }};
            border-collapse: collapse;
        }
        .main-table > tbody > tr > td {
            border: 1px solid {{ $isIsi ? 'transparent' : '#000' }};
            padding: 3px 5px;
            vertical-align: top;
            width: 50%;
        }

        /* Locked heights per block — total fits comfortably in 1 A4 page */
        .row-blok-1 > td {
            height: 32mm;
        }
        .row-blok-stop > td {
            height: 31mm;
        }
        .row-blok-6 > td {
            height: 35mm;
        }
        .row-blok-7 > td {
            height: 5.5mm;
            padding-top: 2px !important;
            padding-bottom: 2px !important;
        }

        /* Inner tables use auto layout with explicit narrow left cols */
        .inner-split {
            width: 100%;
            border-collapse: collapse;
        }
        .inner-split td {
            border: none !important;
            padding: 0 !important;
            vertical-align: top;
        }
        .roman-col {
            width: 16px;
            font-size: 8.3pt;
        }

        .info-rows {
            width: 100%;
            border-collapse: collapse;
        }
        .info-rows td {
            border: none !important;
            padding: 0 !important;
            height: 4mm;
            vertical-align: top;
            font-size: 8.1pt;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
        }
        .lbl-1 {
            width: 84px;
        }
        .lbl-2-left {
            width: 68px;
        }
        .lbl-2-right {
            width: 80px;
        }
        .colon-col {
            width: 8px;
        }

        .ppk-label {
            height: 4mm;
            font-size: 8.1pt;
            line-height: 1.2;
        }
        .ttd-gap-1 {
            height: 7mm;
        }
        .ttd-gap-stop {
            height: 9.5mm;
        }
        .ttd-gap-6 {
            height: 8.5mm;
        }
        .sign-line {
            height: 3.9mm;
            font-size: 8.1pt;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
        }

        .vi-check-text {
            height: 12mm;
            font-size: 8pt;
            line-height: 1.22;
        }
        .vi-spacer {
            height: 3.5mm;
        }

        .perhatian-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3px;
        }
        .perhatian-table td {
            border: none !important;
            padding: 1px 0;
            vertical-align: top;
            font-size: 7.8pt;
            line-height: 1.22;
        }
    </style>
</head>
<body>
<div class="page">

    {{-- KOP ATAS --}}
    <div class="kop-box">
        <div class="garuda-slot">
            @if(!$isIsi && !empty($garudaDataUri))
                <img src="{{ $garudaDataUri }}" alt="Garuda Pancasila">
            @endif
        </div>
        <div class="menteri-title tpl">
            MENTERI KEUANGAN<br>
            REPUBLIK INDONESIA
        </div>
    </div>

    {{-- TABEL UTAMA I s/d VII --}}
    <div class="double-frame">
        <table class="main-table">
            <tbody>
                {{-- BLOK I --}}
                <tr class="row-blok-1">
                    <td></td>
                    <td>
                        <table class="inner-split">
                            <tr>
                                <td class="roman-col tpl">I</td>
                                <td>
                                    <table class="info-rows">
                                        <tr>
                                            <td class="lbl-1 tpl">Berangkat dari</td>
                                            <td class="colon-col tpl">:</td>
                                            <td class="tpl">{{ $tempatBerangkat }}</td>
                                        </tr>
                                        <tr>
                                            <td class="lbl-1 tpl">(Tempat kedudukan)</td>
                                            <td class="colon-col"></td>
                                            <td class="tpl">{{ $instansiKedudukan }}</td>
                                        </tr>
                                        <tr>
                                            <td class="lbl-1 tpl">Ke</td>
                                            <td class="colon-col tpl">:</td>
                                            <td><span class="fill">{{ $berangkatKe }}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="lbl-1 tpl">Pada tanggal</td>
                                            <td class="colon-col tpl">:</td>
                                            <td><span class="fill">{{ $berangkatTanggal }}</span></td>
                                        </tr>
                                    </table>
                                    <div class="ppk-label tpl">{{ $ppkJabatan }}</div>
                                    <div class="ttd-gap-1"></div>
                                    <div class="sign-line"><span class="u-tpl">{{ $ppkNama }}</span></div>
                                    <div class="sign-line tpl">{{ $ppkNip !== '' ? 'NIP. ' . $ppkNip : '' }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- BLOK II, III, IV, V --}}
                @foreach($stops as $stop)
                    <tr class="row-blok-stop">
                        {{-- KIRI: TIBA DI --}}
                        <td>
                            <table class="inner-split">
                                <tr>
                                    <td class="roman-col tpl">{{ $stop['roman'] }}</td>
                                    <td>
                                        <table class="info-rows">
                                            <tr>
                                                <td class="lbl-2-left tpl">Tiba di</td>
                                                <td><span class="fill">{{ $stop['tiba_di'] }}</span></td>
                                            </tr>
                                            <tr>
                                                <td class="lbl-2-left tpl">Pada tanggal</td>
                                                <td><span class="fill">{{ $stop['tiba_tanggal'] }}</span></td>
                                            </tr>
                                            <tr>
                                                <td class="lbl-2-left">&nbsp;</td>
                                                <td>&nbsp;</td>
                                            </tr>
                                        </table>
                                        <div class="ttd-gap-stop"></div>
                                        <div class="sign-line"><span class="u-fill">{{ $stop['pejabat_nama'] }}</span></div>
                                        <div class="sign-line"><span class="fill">{{ $stop['pejabat_nip'] !== '' ? 'NIP. ' . $stop['pejabat_nip'] : '' }}</span></div>
                                    </td>
                                </tr>
                            </table>
                        </td>

                        {{-- KANAN: BERANGKAT DARI --}}
                        <td>
                            <table class="info-rows">
                                <tr>
                                    <td class="lbl-2-right tpl">Berangkat dari</td>
                                    <td><span class="fill">{{ $stop['berangkat_dari'] }}</span></td>
                                </tr>
                                <tr>
                                    <td class="lbl-2-right tpl">Ke</td>
                                    <td><span class="fill">{{ $stop['berangkat_ke'] }}</span></td>
                                </tr>
                                <tr>
                                    <td class="lbl-2-right tpl">Pada tanggal</td>
                                    <td><span class="fill">{{ $stop['berangkat_tanggal'] }}</span></td>
                                </tr>
                            </table>
                            <div class="ttd-gap-stop"></div>
                            <div class="sign-line"><span class="u-fill">{{ $stop['pejabat_berangkat_nama'] }}</span></div>
                            <div class="sign-line"><span class="fill">{{ $stop['pejabat_berangkat_nip'] !== '' ? 'NIP. ' . $stop['pejabat_berangkat_nip'] : '' }}</span></div>
                        </td>
                    </tr>
                @endforeach

                {{-- BLOK VI --}}
                <tr class="row-blok-6">
                    <td>
                        <table class="inner-split">
                            <tr>
                                <td class="roman-col tpl">VI</td>
                                <td>
                                    <table class="info-rows">
                                        <tr>
                                            <td class="lbl-1 tpl">Tiba di</td>
                                            <td class="colon-col tpl">:</td>
                                            <td class="tpl">{{ $tempatBerangkat }}</td>
                                        </tr>
                                        <tr>
                                            <td class="lbl-1 tpl">(Tempat Kedudukan)</td>
                                            <td class="colon-col"></td>
                                            <td class="tpl">{{ $instansiKedudukan }}</td>
                                        </tr>
                                        <tr>
                                            <td class="lbl-1 tpl">Pada tanggal</td>
                                            <td class="colon-col tpl">:</td>
                                            <td><span class="fill">{{ $tibaKembaliTanggal }}</span></td>
                                        </tr>
                                    </table>
                                    <div class="vi-spacer"></div>
                                    <div class="ppk-label tpl">{{ $ppkJabatan }}</div>
                                    <div class="ttd-gap-6"></div>
                                    <div class="sign-line"><span class="u-tpl">{{ $ppkNama }}</span></div>
                                    <div class="sign-line tpl">{{ $ppkNip !== '' ? 'NIP. ' . $ppkNip : '' }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td>
                        <div class="vi-check-text tpl">
                            Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
                        </div>
                        <div class="vi-spacer"></div>
                        <div class="ppk-label tpl">{{ $ppkJabatan }}</div>
                        <div class="ttd-gap-6"></div>
                        <div class="sign-line"><span class="u-tpl">{{ $ppkNama }}</span></div>
                        <div class="sign-line tpl">{{ $ppkNip !== '' ? 'NIP. ' . $ppkNip : '' }}</div>
                    </td>
                </tr>

                {{-- BLOK VII --}}
                <tr class="row-blok-7">
                    <td colspan="2">
                        <table class="inner-split">
                            <tr>
                                <td class="roman-col tpl">VII</td>
                                <td class="tpl" style="font-size: 8.1pt;">CATATAN LAIN-LAIN</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- BLOK VIII --}}
    <table class="perhatian-table tpl">
        <tr>
            <td style="width: 22px; padding-left: 6px;">VIII</td>
            <td>
                <div>PERHATIAN :</div>
                <div>
                    PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba, serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan Keuangan Negara apabila negara menderita rugi akibat kesalahan, kelalaian dan kealpaannya.
                </div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>

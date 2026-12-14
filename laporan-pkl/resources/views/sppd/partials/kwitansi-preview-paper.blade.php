{{-- Kertas A4 Portrait (794 x 1123px pada 96dpi) Live Preview Kwitansi / Rincian Biaya Perjalanan Dinas --}}
@php $paperClass = !empty($isModal) ? 'shadow-2xl' : 'shadow-md'; @endphp

<div class="bg-white text-black mx-auto select-none {{ $paperClass }}"
     style="width: 794px; min-height: 1123px; padding: 38px 46px; font-family: Arial, Helvetica, sans-serif; font-size: 9.8pt; line-height: 1.3; box-sizing: border-box;">

    {{-- KOP GARUDA + LAMPIRAN I --}}
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 34%;"></td>
            <td style="width: 21%; text-align: center; vertical-align: top;">
                @if(!empty($garudaDataUri))
                    <img src="{{ $garudaDataUri }}" alt="Garuda Pancasila" style="width: 62px; height: auto; margin: 0 auto;">
                @endif
            </td>
            <td style="width: 45%; vertical-align: top; font-size: 6.7pt; line-height: 1.28; text-align: left;">
                <div>LAMPIRAN I</div>
                <div>PERATURAN DIREKTUR JENDERAL PERBENDAHARAAN</div>
                <div>NOMOR: PER-22/PB/2013 TENTANG KETENTUAN LEBIH</div>
                <div>LANJUT PELAKSANAAN PERJALANAN DINAS DALAM NEGERI</div>
                <div>BAGI PEJABAT NEGARA, PEGAWAI NEGERI DAN PEGAWAI</div>
                <div>TIDAK TETAP</div>
            </td>
        </tr>
    </table>

    <div style="text-align: center; font-size: 9pt; line-height: 1.24; margin-top: 2px;">
        <div>MENTERI KEUANGAN</div>
        <div>REPUBLIK INDONESIA</div>
    </div>

    <div style="text-align: center; font-size: 11.5pt; font-weight: bold; margin: 12px 0;">
        RINCIAN BIAYA PERJALANAN DINAS
    </div>

    {{-- METADATA SPD --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9.5pt;">
        <tr class="spd-editable" @click="focusField('field-spd-nomor')" title="Klik untuk ubah Nomor SPD">
            <td style="width: 155px; padding: 1.5px 2px;">Lampiran SPD Nomor</td>
            <td style="width: 14px; text-align: center;">:</td>
            <td style="padding: 1.5px 2px;">
                <span x-text="spd.nomor || '........................................'"
                      :class="!spd.nomor ? 'spd-placeholder' : ''"></span>
            </td>
        </tr>
        <tr class="spd-editable" @click="focusField('field-spd-tanggal')" title="Klik untuk ubah Tanggal SPD">
            <td style="padding: 1.5px 2px;">Tanggal</td>
            <td style="text-align: center;">:</td>
            <td style="padding: 1.5px 2px;" x-text="formatTanggalSpd(spd.tanggal_dikeluarkan || form.tanggal_dikeluarkan) || '........................................'"></td>
        </tr>
    </table>

    {{-- TABEL RINCIAN BIAYA UTAMA --}}
    <table style="width: 100%; border-collapse: collapse; border: 2px solid #000; font-size: 9.4pt;">
        <thead>
            <tr>
                <th style="width: 5%; border: 1px solid #000; padding: 5px 3px; text-align: center; font-weight: normal;">NO</th>
                <th style="width: 23%; border: 1px solid #000; padding: 5px 4px; text-align: center; font-weight: normal;">PERINCIAN BIAYA</th>
                <th colspan="8" style="width: 48%; border: 1px solid #000; padding: 5px 4px; text-align: center; font-weight: normal;">JUMLAH</th>
                <th style="width: 24%; border: 1px solid #000; padding: 5px 4px; text-align: center; font-weight: normal;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            {{-- 1. TRANSPORT --}}
            <tr class="spd-editable" @click="focusRincianBiaya(previewPegawaiIndex)" title="Klik untuk ubah biaya pegawai ini">
                <td style="border-left: 1px solid #000; border-right: 1px solid #000; text-align: center; padding: 3px 3px;">1</td>
                <td style="border-left: 1px solid #000; border-right: 1px solid #000; padding: 3px 5px;">Transport</td>
                <td style="width: 4%;"></td>
                <td style="width: 5%;"></td>
                <td style="width: 3%;"></td>
                <td style="width: 4%;"></td>
                <td style="width: 11%;"></td>
                <td style="width: 4%;"></td>
                <td style="width: 4%; padding: 3px 2px;">Rp</td>
                <td style="width: 13%; border-right: 1px solid #000; padding: 3px 7px 3px 2px; text-align: right; white-space: nowrap;"
                    x-text="formatRupiahOrDash(Number(getRincianItem(previewPegawaiIndex).transport || 0))"></td>
                <td :rowspan="3 + Math.max(1, activePenginapanRows(previewPegawaiIndex).length)"
                    @click.stop="focusField('field-kwitansi-keterangan')"
                    title="Klik untuk ubah Keterangan Kwitansi"
                    style="border-left: 1px solid #000; border-right: 1px solid #000; padding: 5px 6px; text-align: center; vertical-align: top;"
                    x-text="kwitansi.keterangan || formatLokasiSpd()"></td>
            </tr>

            {{-- 2. UANG HARIAN --}}
            <tr class="spd-editable" @click="focusRincianBiaya(previewPegawaiIndex)" title="Klik untuk ubah Uang Harian">
                <td style="border-left: 1px solid #000; border-right: 1px solid #000; text-align: center; padding: 8px 3px 3px 3px;">2</td>
                <td style="border-left: 1px solid #000; border-right: 1px solid #000; padding: 8px 5px 3px 5px;">Uang Harian</td>
                <td style="padding: 8px 2px 3px 2px; text-align: right; white-space: nowrap;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? Number(getRincianItem(previewPegawaiIndex).uang_harian_hari || 0) : ''"></td>
                <td style="padding: 8px 2px 3px 2px; text-align: left; white-space: nowrap;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? 'hr' : ''"></td>
                <td style="padding: 8px 2px 3px 2px; text-align: center;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? 'x' : ''"></td>
                <td style="padding: 8px 2px 3px 2px; text-align: center;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? 'Rp' : ''"></td>
                <td style="padding: 8px 2px 3px 2px; text-align: right; white-space: nowrap;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? formatRupiah(Number(getRincianItem(previewPegawaiIndex).uang_harian_tarif || 0)) : ''"></td>
                <td style="padding: 8px 2px 3px 2px; text-align: center;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? '=' : ''"></td>
                <td style="padding: 8px 2px 3px 2px;">Rp</td>
                <td style="border-right: 1px solid #000; padding: 8px 7px 3px 2px; text-align: right; white-space: nowrap;"
                    x-text="kwitansiHasUh(previewPegawaiIndex) ? formatRupiah(rincianUangHarianTotal(previewPegawaiIndex)) : '-'"></td>
            </tr>

            {{-- 3. BIAYA PENGINAPAN (0 BARIS) --}}
            <template x-if="activePenginapanRows(previewPegawaiIndex).length === 0">
                <tr class="spd-editable" @click="focusRincianBiaya(previewPegawaiIndex)" title="Klik untuk tambah Biaya Penginapan">
                    <td style="border-left: 1px solid #000; border-right: 1px solid #000; text-align: center; padding: 8px 3px 12px 3px;">3</td>
                    <td style="border-left: 1px solid #000; border-right: 1px solid #000; padding: 8px 5px 12px 5px;">Biaya Penginapan</td>
                    <td colspan="6"></td>
                    <td style="padding: 8px 2px 12px 2px;">Rp</td>
                    <td style="border-right: 1px solid #000; padding: 8px 7px 12px 2px; text-align: right;">-</td>
                </tr>
            </template>

            {{-- 3. BIAYA PENGINAPAN (>=1 BARIS) --}}
            <template x-for="(pg, pIdx) in activePenginapanRows(previewPegawaiIndex)" :key="'kw-pg-' + pIdx">
                <tr class="spd-editable" @click="focusRincianBiaya(previewPegawaiIndex)" title="Klik untuk ubah Biaya Penginapan">
                    <td style="border-left: 1px solid #000; border-right: 1px solid #000; text-align: center;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }"
                        x-text="pIdx === 0 ? '3' : ''"></td>
                    <td style="border-left: 1px solid #000; border-right: 1px solid #000; padding-left: 5px; padding-right: 5px;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }"
                        x-text="pIdx === 0 ? 'Biaya Penginapan' : ''"></td>
                    <td style="padding-left: 2px; padding-right: 2px; text-align: right; white-space: nowrap;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }"
                        x-text="Number(pg.malam || 0)"></td>
                    <td style="padding-left: 2px; padding-right: 2px; text-align: left; white-space: nowrap;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }">mlm</td>
                    <td style="padding-left: 2px; padding-right: 2px; text-align: center;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }">x</td>
                    <td style="padding-left: 2px; padding-right: 2px; text-align: center;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }">Rp</td>
                    <td style="padding-left: 2px; padding-right: 2px; text-align: right; white-space: nowrap;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }"
                        x-text="formatRupiah(Number(pg.tarif || 0))"></td>
                    <td style="padding-left: 2px; padding-right: 2px; text-align: center;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }">=</td>
                    <td style="padding-left: 2px; padding-right: 2px;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }">Rp</td>
                    <td style="border-right: 1px solid #000; padding-left: 2px; padding-right: 7px; text-align: right; white-space: nowrap;"
                        :style="{ paddingTop: pIdx === 0 ? '8px' : '3px', paddingBottom: pIdx === activePenginapanRows(previewPegawaiIndex).length - 1 ? '12px' : '3px' }"
                        x-text="formatRupiah(Math.round(Number(pg.malam || 0) * Number(pg.tarif || 0)))"></td>
                </tr>
            </template>

            {{-- JUMLAH --}}
            <tr style="font-weight: bold;">
                <td style="border-left: 1px solid #000; border-right: 1px solid #000;"></td>
                <td style="border-left: 1px solid #000; border-right: 1px solid #000; border-top: 1.5px solid #000; text-align: center; padding: 4px 4px;">Jumlah</td>
                <td colspan="6" style="border-top: 1.5px solid #000;"></td>
                <td style="border-top: 1.5px solid #000; padding: 4px 2px;">Rp</td>
                <td style="border-top: 1.5px solid #000; border-right: 1px solid #000; padding: 4px 7px 4px 2px; text-align: right; white-space: nowrap;"
                    x-text="formatRupiah(rincianRowTotal(previewPegawaiIndex))"></td>
            </tr>

            {{-- TERBILANG --}}
            <tr>
                <td colspan="2" style="border-top: 1.5px solid #000; border-bottom: 2px solid #000; padding: 5px 4px; text-align: center;">Terbilang :</td>
                <td colspan="9" style="border-top: 1.5px solid #000; border-bottom: 2px solid #000; padding: 5px 6px; text-align: left;"
                    x-text="terbilangRupiah(rincianRowTotal(previewPegawaiIndex))"></td>
            </tr>
        </tbody>
    </table>

    {{-- TANGGAL & PERNYATAAN BAYAR / TERIMA --}}
    <div class="spd-editable" @click="focusField('field-kwitansi-tanggal')"
         title="Klik untuk ubah Tanggal Kwitansi"
         style="text-align: right; font-size: 9.8pt; margin: 16px 56px 5px 0;">
        <span x-text="(form.tempat_dikeluarkan || 'Banda Aceh') + (formatTanggalKwitansi(kwitansi.tanggal || form.tanggal_selesai || form.tanggal_dikeluarkan) ? ', ' + formatTanggalKwitansi(kwitansi.tanggal || form.tanggal_selesai || form.tanggal_dikeluarkan) : '')"></span>
    </div>

    <table style="width: 100%; border-collapse: collapse; font-size: 9.8pt; line-height: 1.32;">
        <tr>
            <td style="width: 54%; vertical-align: top; padding-right: 16px;">
                <div>Telah dibayar sejumlah</div>
                <div style="margin: 2px 0 12px 0;">
                    <span style="display: inline-block; width: 24px;">Rp</span>
                    <span style="display: inline-block; width: 78px; text-align: right;" x-text="formatRupiah(rincianRowTotal(previewPegawaiIndex))"></span>
                </div>
                <div class="spd-editable" @click="focusField('field-rincian-ttd')" title="Klik untuk ubah BPP Service Center">
                    <div x-text="rincian.bpp_jabatan || 'BPP Service Center'"></div>
                    <div style="height: 48px;"></div>
                    <div style="text-decoration: underline;" x-text="rincian.bpp_nama || ''"></div>
                    <div x-show="stripNipPrefix(rincian.bpp_nip)">
                        NIP. <span x-text="stripNipPrefix(rincian.bpp_nip)"></span>
                    </div>
                </div>
            </td>
            <td style="width: 46%; vertical-align: top;">
                <div>Telah menerima jumlah uang sebesar</div>
                <div style="margin: 2px 0 12px 0;">
                    <span style="display: inline-block; width: 24px;">Rp</span>
                    <span style="display: inline-block; width: 78px; text-align: right;" x-text="formatRupiah(rincianRowTotal(previewPegawaiIndex))"></span>
                </div>
                <div style="text-align: center;">Yang Menerima,</div>
                <div style="height: 48px;"></div>
                <div class="spd-editable" @click="focusField('field-pegawai')" title="Klik untuk ubah data pegawai">
                    <div style="text-align: center; text-decoration: underline;" x-text="activePreviewPegawai.nama || '(Nama pegawai belum diisi)'"></div>
                    <div style="text-align: center;" x-show="stripNipPrefix(activePreviewPegawai.nip)">
                        NIP. <span x-text="stripNipPrefix(activePreviewPegawai.nip)"></span>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    {{-- PERHITUNGAN SPD RAMPUNG --}}
    <div style="border-top: 2px solid #000; margin: 12px 0 7px 0;"></div>
    <div style="text-align: center; font-size: 10pt; font-weight: bold; margin-bottom: 10px;">
        PERHITUNGAN SPD RAMPUNG
    </div>

    <table style="border-collapse: collapse; margin-bottom: 14px; font-size: 9.8pt;">
        <tr>
            <td style="width: 185px; padding: 1.5px 2px;">Ditetapkan sejumlah</td>
            <td style="width: 16px; text-align: center;">:</td>
            <td style="width: 26px;">Rp</td>
            <td style="width: 82px; text-align: right;" x-text="formatRupiahOrDash(rincianRowTotal(previewPegawaiIndex))"></td>
        </tr>
        <tr>
            <td style="padding: 1.5px 2px;">Yang telah dibayar semula</td>
            <td style="text-align: center;">:</td>
            <td>Rp</td>
            <td style="text-align: right;" x-text="formatRupiahOrDash(rincianRowTotal(previewPegawaiIndex))"></td>
        </tr>
        <tr>
            <td style="padding: 1.5px 2px;">Sisa kurang / lebih</td>
            <td style="text-align: center;">:</td>
            <td>Rp</td>
            <td style="text-align: right;">-</td>
        </tr>
    </table>

    {{-- PENANDATANGAN BAWAH: PPK & BENDAHARA PENGELUARAN --}}
    <table style="width: 100%; border-collapse: collapse; font-size: 9.8pt; line-height: 1.32;">
        <tr>
            <td class="spd-editable" @click="focusField('field-spd-pejabat')" title="Klik untuk ubah Pejabat Pembuat Komitmen"
                style="width: 54%; vertical-align: top; padding-right: 16px;">
                <div x-text="spd.pejabat_jabatan || 'Pejabat Pembuat Komitmen'"></div>
                <div style="height: 48px;"></div>
                <div style="text-decoration: underline;" x-text="spd.pejabat_nama || ''"></div>
                <div x-show="stripNipPrefix(spd.pejabat_nip)">
                    NIP. <span x-text="stripNipPrefix(spd.pejabat_nip)"></span>
                </div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" title="Klik untuk ubah Bendahara Pengeluaran"
                style="width: 46%; vertical-align: top;">
                <div x-text="rincian.bendahara_jabatan || 'Bendahara Pengeluaran'"></div>
                <div style="height: 48px;"></div>
                <div style="text-decoration: underline;" x-text="rincian.bendahara_nama || ''"></div>
                <div x-show="stripNipPrefix(rincian.bendahara_nip)">
                    NIP. <span x-text="stripNipPrefix(rincian.bendahara_nip)"></span>
                </div>
            </td>
        </tr>
    </table>
</div>

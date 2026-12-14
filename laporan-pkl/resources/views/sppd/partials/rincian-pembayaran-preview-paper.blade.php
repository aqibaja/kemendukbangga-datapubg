{{-- Kertas A4 Landscape (1123 x 794px pada 96dpi) Live Preview Rincian Pembayaran Biaya Perjalanan Dinas --}}
@php $paperClass = !empty($isModal) ? 'shadow-2xl' : 'shadow-md'; @endphp

<div class="bg-white text-black mx-auto select-none {{ $paperClass }}"
     style="width: 1123px; min-height: 794px; padding: 34px 32px 30px 32px; font-family: Arial, Helvetica, sans-serif; font-size: 9pt; line-height: 1.28; box-sizing: border-box;">

    {{-- HEADER METADATA KIRI ATAS --}}
    <table class="spd-editable" @click="focusField('field-rincian-header')"
           title="Klik untuk ubah metadata Rincian Pembayaran"
           style="width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9.5pt; line-height: 1.32;">
        <tr>
            <td style="width: 126px; padding: 1px 2px; vertical-align: top;">Satuan Kerja</td>
            <td style="width: 12px; padding: 1px 2px; text-align: center; vertical-align: top;">:</td>
            <td style="padding: 1px 2px;" x-text="rincian.satuan_kerja || 'Perwakilan Badan Kependudukan dan Keluarga Berencana Nasional Provinsi Aceh'"></td>
        </tr>
        <tr>
            <td style="padding: 1px 2px; vertical-align: top;">Program</td>
            <td style="padding: 1px 2px; text-align: center; vertical-align: top;">:</td>
            <td style="padding: 1px 2px;" x-text="rincian.program || 'Program Dukungan Manajemen'"></td>
        </tr>
        <tr>
            <td style="padding: 1px 2px; vertical-align: top;">Kode Akun</td>
            <td style="padding: 1px 2px; text-align: center; vertical-align: top;">:</td>
            <td style="padding: 1px 2px;" x-text="form.mak || ''"></td>
        </tr>
        <tr>
            <td style="padding: 1px 2px; vertical-align: top;">Kegiatan</td>
            <td style="padding: 1px 2px; text-align: center; vertical-align: top;">:</td>
            <td style="padding: 1px 2px;" x-text="form.maksud_tujuan || ''"></td>
        </tr>
        <tr>
            <td style="padding: 1px 2px; vertical-align: top;">Tahun Anggaran</td>
            <td style="padding: 1px 2px; text-align: center; vertical-align: top;">:</td>
            <td style="padding: 1px 2px;" x-text="rincianTahunAnggaran()"></td>
        </tr>
    </table>

    {{-- JUDUL TENGAH --}}
    <div style="text-align: center; margin-bottom: 12px; font-size: 9.8pt; line-height: 1.35;">
        <div>DAFTAR RINCIAN PEMBAYARAN BIAYA PERJALANAN DINAS</div>
        <div class="spd-editable inline-block px-1" @click="focusField('field-nomor-surat')" title="Klik untuk ubah Nomor & Tanggal Surat Tugas">
            SESUAI SURAT TUGAS NO : <span x-text="form.nomor_surat || '............................'"></span>
            TANGGAL <span x-text="formatTanggalUpper(form.tanggal_dikeluarkan) || '............................'"></span>
        </div>
    </div>

    {{-- TABEL UTAMA 12 KOLOM --}}
    <table style="width: 100%; border-collapse: collapse; border: 2px solid #000; table-layout: fixed; font-size: 8.5pt;">
        <colgroup>
            <col style="width: 2.8%;">
            <col style="width: 14.5%;">
            <col style="width: 3.0%;">
            <col style="width: 7.4%;">
            <col style="width: 10.2%;">
            <col style="width: 8.4%;">
            <col style="width: 5.8%;">
            <col style="width: 6.3%;">
            <col style="width: 5.2%;">
            <col style="width: 14.6%;">
            <col style="width: 15.0%;">
            <col style="width: 6.8%;">
        </colgroup>
        <thead style="font-size: 8pt; line-height: 1.2;">
            <tr style="font-weight: bold; text-align: center;">
                <th style="border: 1px solid #000; padding: 5px 2px;">No.</th>
                <th style="border: 1px solid #000; padding: 5px 3px;">Nama</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Gol</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Kota Keberangkatan</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Kota Tujuan</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Tanggal Keberangkatan</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Lama Perjalanan (Hari)</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Jenis Angkutan</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Transport</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Uang Harian</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Biaya Penginapan</th>
                <th style="border: 1px solid #000; padding: 5px 2px;">Jumlah Diterima (9+10+11) (Rp.)</th>
            </tr>
            <tr style="font-weight: bold; text-align: center;">
                @for($c = 1; $c <= 12; $c++)
                    <th style="border: 1px solid #000; padding: 2px 2px;">{{ $c }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            <template x-if="!form.pegawai.length">
                <tr>
                    <td colspan="12" class="spd-editable" @click="focusField('field-pegawai')"
                        style="border: 1px solid #000; padding: 18px; text-align: center; color: #64748b; font-style: italic;">
                        Belum ada pegawai pada formulir. Klik untuk menambahkan pegawai atau unggah Surat Tugas.
                    </td>
                </tr>
            </template>

            <template x-for="(p, idx) in form.pegawai" :key="'rp-' + idx">
                <tr>
                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: middle;"
                        x-text="(idx + 1) + '.'"></td>
                    <td class="spd-editable" @click="focusField('field-pegawai')"
                        style="border: 1px solid #000; padding: 5px 5px; text-align: left; vertical-align: middle;"
                        x-text="p.nama || '(Nama belum diisi)'"></td>
                    <td class="spd-editable" @click="focusField('field-pegawai')"
                        style="border: 1px solid #000; padding: 5px 3px; text-align: center; vertical-align: middle;"
                        x-text="p.pangkat_golongan || ''"></td>
                    <td class="spd-editable" @click="focusField('field-tempat')"
                        style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: middle;"
                        x-text="form.tempat_dikeluarkan || 'Banda Aceh'"></td>
                    <td class="spd-editable" @click="focusField('field-lokasi')"
                        style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: middle;"
                        x-text="formatLokasiSpd()"></td>
                    <td class="spd-editable" @click="focusField('field-tanggal-mulai')"
                        style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: middle;">
                        <div x-text="formatTanggalRangeRincian().line1"></div>
                        <div x-show="formatTanggalRangeRincian().line2" x-text="formatTanggalRangeRincian().line2"></div>
                    </td>
                    <td class="spd-editable" @click="focusField('field-lama')"
                        style="border: 1px solid #000; padding: 5px 3px; text-align: center; vertical-align: middle;"
                        x-text="form.lama_hari ? form.lama_hari + ' Hari' : ''"></td>
                    <td class="spd-editable" @click="focusField('field-kendaraan')"
                        style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: middle;"
                        x-text="form.kendaraan || ''"></td>
                    <td class="spd-editable" @click="focusRincianBiaya(idx)"
                        title="Klik untuk isi Transport pegawai ini"
                        style="border: 1px solid #000; padding: 5px 5px; text-align: right; vertical-align: middle;"
                        x-text="formatRupiahOrDash(Number(getRincianItem(idx).transport || 0))"></td>
                    <td class="spd-editable" @click="focusRincianBiaya(idx)"
                        title="Klik untuk isi Uang Harian pegawai ini"
                        style="border: 1px solid #000; padding: 4px 5px; vertical-align: middle;">
                        <template x-if="Number(getRincianItem(idx).uang_harian_hari || 0) > 0 || Number(getRincianItem(idx).uang_harian_tarif || 0) > 0">
                            <table style="width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 7.8pt;">
                                <colgroup>
                                    <col style="width: 11%;">
                                    <col style="width: 23%;">
                                    <col style="width: 27%;">
                                    <col style="width: 8%;">
                                    <col style="width: 31%;">
                                </colgroup>
                                <tr>
                                    <td style="text-align: right; padding: 2px 2px 2px 0;" x-text="Number(getRincianItem(idx).uang_harian_hari || 0)"></td>
                                    <td style="text-align: left; padding: 2px 0 2px 2px; white-space: nowrap;">hr x</td>
                                    <td style="text-align: right; padding: 2px 0;" x-text="formatRupiah(Number(getRincianItem(idx).uang_harian_tarif || 0))"></td>
                                    <td style="text-align: center; padding: 2px 0;">=</td>
                                    <td style="text-align: right; padding: 2px 0;" x-text="formatRupiah(rincianUangHarianTotal(idx))"></td>
                                </tr>
                            </table>
                        </template>
                        <template x-if="!(Number(getRincianItem(idx).uang_harian_hari || 0) > 0 || Number(getRincianItem(idx).uang_harian_tarif || 0) > 0)">
                            <div style="text-align: right;">-</div>
                        </template>
                    </td>
                    <td class="spd-editable" @click="focusRincianBiaya(idx)"
                        title="Klik untuk isi Biaya Penginapan pegawai ini"
                        style="border: 1px solid #000; padding: 4px 5px; vertical-align: middle;">
                        <template x-if="activePenginapanRows(idx).length > 0">
                            <table style="width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 7.8pt;">
                                <colgroup>
                                    <col style="width: 11%;">
                                    <col style="width: 24%;">
                                    <col style="width: 27%;">
                                    <col style="width: 8%;">
                                    <col style="width: 30%;">
                                </colgroup>
                                <template x-for="(pg, pIdx) in activePenginapanRows(idx)" :key="'pg-' + idx + '-' + pIdx">
                                    <tr>
                                        <td style="text-align: right; padding: 3px 2px 3px 0;" x-text="Number(pg.malam || 0)"></td>
                                        <td style="text-align: left; padding: 3px 0 3px 2px; white-space: nowrap;">mlm x</td>
                                        <td style="text-align: right; padding: 3px 0;" x-text="formatRupiah(Number(pg.tarif || 0))"></td>
                                        <td style="text-align: center; padding: 3px 0;">=</td>
                                        <td style="text-align: right; padding: 3px 0;" x-text="formatRupiah(Math.round(Number(pg.malam || 0) * Number(pg.tarif || 0)))"></td>
                                    </tr>
                                </template>
                            </table>
                        </template>
                        <template x-if="activePenginapanRows(idx).length === 0">
                            <div style="text-align: right;">-</div>
                        </template>
                    </td>
                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: right; vertical-align: middle;"
                        x-text="formatRupiahOrDash(rincianRowTotal(idx))"></td>
                </tr>
            </template>

            <tr style="font-weight: bold;">
                <td colspan="8" style="border: 1px solid #000; border-top: 1.5px solid #000; padding: 6px 5px; text-align: center; letter-spacing: 0.4px;">TOTAL</td>
                <td style="border: 1px solid #000; border-top: 1.5px solid #000; padding: 6px 5px; text-align: right;"
                    x-text="formatRupiahOrDash(rincianTotalTransport())"></td>
                <td style="border: 1px solid #000; border-top: 1.5px solid #000; padding: 6px 5px; text-align: right;"
                    x-text="formatRupiahOrDash(rincianTotalUangHarian())"></td>
                <td style="border: 1px solid #000; border-top: 1.5px solid #000; padding: 6px 5px; text-align: right;"
                    x-text="formatRupiahOrDash(rincianTotalPenginapan())"></td>
                <td style="border: 1px solid #000; border-top: 1.5px solid #000; padding: 6px 5px; text-align: right;"
                    x-text="formatRupiahOrDash(rincianGrandTotal())"></td>
            </tr>
        </tbody>
    </table>

    {{-- 4 PENANDATANGAN BAWAH --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 9.2pt; line-height: 1.32;">
        <colgroup>
            <col style="width: 28%;">
            <col style="width: 25%;">
            <col style="width: 24%;">
            <col style="width: 23%;">
        </colgroup>
        <tr>
            <td class="spd-editable" @click="focusField('field-spd-pejabat')" style="vertical-align: top; padding-bottom: 48px; padding-right: 8px;">
                <div>Menyetujui</div>
                <div x-text="spd.pejabat_jabatan || 'Pejabat Pembuat Komitmen'"></div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" style="vertical-align: top; padding-bottom: 48px; padding-right: 8px;">
                <div>&nbsp;</div>
                <div x-text="rincian.bendahara_jabatan || 'Bendahara Pengeluaran'"></div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" style="vertical-align: top; padding-bottom: 48px; padding-right: 8px;">
                <div>&nbsp;</div>
                <div x-text="rincian.bpp_jabatan || 'BPP Service Center'"></div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" style="vertical-align: top; padding-bottom: 48px; padding-right: 4px;">
                <div x-text="rincian.pelaksana_label || 'Pelaksana Kegiatan'"></div>
                <div style="white-space: pre-line;" x-text="rincian.pelaksana_jabatan || 'Ketua Tim Kerja Perencanaan\ndan Keuangan'"></div>
            </td>
        </tr>
        <tr>
            <td class="spd-editable" @click="focusField('field-spd-pejabat')" style="vertical-align: top; padding-right: 8px;">
                <div style="text-decoration: underline;" x-text="spd.pejabat_nama || ''"></div>
                <div x-show="stripNipPrefix(spd.pejabat_nip)">
                    NIP. <span x-text="stripNipPrefix(spd.pejabat_nip)"></span>
                </div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" style="vertical-align: top; padding-right: 8px;">
                <div style="text-decoration: underline;" x-text="rincian.bendahara_nama || ''"></div>
                <div x-show="stripNipPrefix(rincian.bendahara_nip)">
                    NIP. <span x-text="stripNipPrefix(rincian.bendahara_nip)"></span>
                </div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" style="vertical-align: top; padding-right: 8px;">
                <div style="text-decoration: underline;" x-text="rincian.bpp_nama || ''"></div>
                <div x-show="stripNipPrefix(rincian.bpp_nip)">
                    NIP. <span x-text="stripNipPrefix(rincian.bpp_nip)"></span>
                </div>
            </td>
            <td class="spd-editable" @click="focusField('field-rincian-ttd')" style="vertical-align: top; padding-right: 4px;">
                <div style="text-decoration: underline;" x-text="rincian.pelaksana_nama || ''"></div>
                <div x-show="stripNipPrefix(rincian.pelaksana_nip)">
                    NIP. <span x-text="stripNipPrefix(rincian.pelaksana_nip)"></span>
                </div>
            </td>
        </tr>
    </table>
</div>

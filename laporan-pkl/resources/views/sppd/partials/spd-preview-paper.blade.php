{{-- Kanvas Kertas A4 Live WYSIWYG SPD (794px x 1123px) --}}
<div class="spd-paper bg-white text-black shadow-xl border border-slate-300/80 select-text"
     style="width: 794px; min-height: 1123px; padding: 38px 45px; font-family: Arial, Helvetica, sans-serif; font-size: 9pt; line-height: 1.3; color: #000;">

    {{-- KOP ATAS: GARUDA + LAMPIRAN III --}}
    <table class="w-full border-collapse">
        <tr>
            <td style="width: 31%; vertical-align: top;"></td>
            <td style="width: 31%; vertical-align: top;">
                <div style="text-align: center; padding-top: 26px;">
                    @if(!empty($garudaDataUri))
                        <img src="{{ $garudaDataUri }}" alt="Garuda Pancasila" style="width: 52px; height: 52px; margin: 0 auto; display: block;">
                    @endif
                    <div style="font-size: 8.5pt; line-height: 1.25; margin-top: 3px;">
                        MENTERI KEUANGAN<br>
                        REPUBLIK INDONESIA
                    </div>
                </div>
            </td>
            <td style="width: 38%; vertical-align: top;">
                <div style="font-size: 6.8pt; line-height: 1.25;">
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
    <div style="font-family: 'Times New Roman', Times, serif; font-size: 10pt; line-height: 1.3; margin-top: 4px; margin-bottom: 4px;">
        (DEPARTEMEN/LEMBAGA)<br>
        <span style="font-weight: bold;">BADAN KEPENDUDUKAN</span><br>
        <span style="font-weight: bold;">KELUARGA BERENCANA NASIONAL</span>
    </div>

    {{-- LEMBAR KE / KODE NO / NOMOR --}}
    <table class="w-full border-collapse" style="font-family: 'Times New Roman', Times, serif; font-size: 9.5pt; margin-bottom: 6px;">
        <tr>
            <td style="width: 58%;"></td>
            <td style="width: 42%;">
                <table class="w-full border-collapse">
                    <tr>
                        <td style="width: 78px; padding: 1px 0;">Lembar Ke</td>
                        <td style="width: 10px;"></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding: 1px 0;">Kode No.</td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding: 1px 0;">Nomor</td>
                        <td></td>
                        <td @click="focusField('field-spd-nomor')"
                            title="Klik untuk ubah Nomor SPD"
                            class="spd-editable">
                            <span x-text="spd.nomor || '...........................................'"
                                  :class="!spd.nomor ? 'spd-placeholder' : ''"></span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- JUDUL --}}
    <div style="text-align: center; font-family: 'Times New Roman', Times, serif; font-size: 11.5pt; font-weight: bold; margin: 4px 0 6px 0; letter-spacing: 0.2px;">
        SURAT PERJALANAN DINAS (SPD)
    </div>

    {{-- TABEL UTAMA (DOUBLE BORDER) --}}
    <div style="border: 1.6px solid #000; padding: 1.5px;">
        <table class="spd-main-table">
            <tbody>
                {{-- 1 --}}
                <tr>
                    <td class="spd-no">1</td>
                    <td class="spd-lbl">Pejabat Pembuat Komitmen</td>
                    <td class="spd-val">Service Center Satker Perwakilan BKKBN Provinsi Aceh</td>
                </tr>

                {{-- 2 --}}
                <tr>
                    <td class="spd-no">2</td>
                    <td class="spd-lbl">Nama/NIP Pegawai yang melaksanakan perjalanan dinas</td>
                    <td class="spd-val spd-editable" @click="focusField('field-pegawai')" title="Klik untuk ubah Pegawai">
                        <template x-if="activePreviewPegawai.nama">
                            <span>
                                <span x-text="activePreviewPegawai.nama"></span><span x-show="activePreviewPegawai.nip" x-text="' / ' + activePreviewPegawai.nip"></span>
                            </span>
                        </template>
                        <template x-if="!activePreviewPegawai.nama">
                            <span class="spd-placeholder">(Nama / NIP pegawai belum diisi)</span>
                        </template>
                    </td>
                </tr>

                {{-- 3 --}}
                <tr>
                    <td class="spd-no">3</td>
                    <td class="spd-lbl">
                        <table class="spd-sub-table">
                            <tr><td class="spd-sub-key">a.</td><td>Pangkat dan Golongan</td></tr>
                            <tr><td class="spd-sub-key">b.</td><td>Jabatan / Instansi</td></tr>
                            <tr><td class="spd-sub-key">c.</td><td>Tingkat Biaya Perjalanan Dinas</td></tr>
                        </table>
                    </td>
                    <td class="spd-val spd-editable" @click="focusField('field-pegawai')" title="Klik untuk ubah Pangkat & Jabatan">
                        <table class="spd-sub-table">
                            <tr>
                                <td class="spd-sub-key">a.</td>
                                <td x-text="activePreviewPegawai.pangkat_golongan || '-'"></td>
                            </tr>
                            <tr>
                                <td class="spd-sub-key">b.</td>
                                <td x-text="jabatanInstansiSpd(activePreviewPegawai)"></td>
                            </tr>
                            <tr>
                                <td class="spd-sub-key">c.</td>
                                <td>-</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- 4 --}}
                <tr>
                    <td class="spd-no">4</td>
                    <td class="spd-lbl">Maksud Perjalanan Dinas</td>
                    <td class="spd-val spd-editable" @click="focusField('field-maksud')" title="Klik untuk ubah Maksud Perjalanan">
                        <span x-text="form.maksud_tujuan || '-'" :class="!form.maksud_tujuan ? 'spd-placeholder' : ''"></span>
                    </td>
                </tr>

                {{-- 5 --}}
                <tr>
                    <td class="spd-no">5</td>
                    <td class="spd-lbl">Alat angkutan yang dipergunakan</td>
                    <td class="spd-val spd-editable" @click="focusField('field-kendaraan')" title="Klik untuk ubah Kendaraan">
                        <span x-text="form.kendaraan || '-'" :class="!form.kendaraan ? 'spd-placeholder' : ''"></span>
                    </td>
                </tr>

                {{-- 6 --}}
                <tr>
                    <td class="spd-no">6</td>
                    <td class="spd-lbl">
                        <table class="spd-sub-table">
                            <tr><td class="spd-sub-key">a.</td><td>Tempat Berangkat</td></tr>
                            <tr><td class="spd-sub-key">b.</td><td>Tempat Tujuan</td></tr>
                        </table>
                    </td>
                    <td class="spd-val">
                        <table class="spd-sub-table">
                            <tr class="spd-editable" @click="focusField('field-tempat-dikeluarkan')" title="Klik untuk ubah Tempat Dikeluarkan">
                                <td class="spd-sub-key">a.</td>
                                <td x-text="tempatBerangkatSpd"></td>
                            </tr>
                            <tr class="spd-editable" @click="focusField('field-lokasi')" title="Klik untuk ubah Lokasi Tujuan">
                                <td class="spd-sub-key">b.</td>
                                <td x-text="formatLokasiSpd() || '-'"></td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- 7 --}}
                <tr>
                    <td class="spd-no">7</td>
                    <td class="spd-lbl">
                        <table class="spd-sub-table">
                            <tr><td class="spd-sub-key">a.</td><td>Lamanya perjalanan dinas</td></tr>
                            <tr><td class="spd-sub-key">b.</td><td>Tanggal berangkat</td></tr>
                            <tr>
                                <td class="spd-sub-key">c.</td>
                                <td>Tanggal harus kembali/tiba di<br>tempat baru *)</td>
                            </tr>
                        </table>
                    </td>
                    <td class="spd-val spd-editable" @click="focusField('field-tanggal-mulai')" title="Klik untuk ubah Tanggal & Lama Perjalanan">
                        <table class="spd-sub-table">
                            <tr>
                                <td class="spd-sub-key">a.</td>
                                <td x-text="form.lama_hari ? (form.lama_hari + ' Hari') : '-'"></td>
                            </tr>
                            <tr>
                                <td class="spd-sub-key">b.</td>
                                <td x-text="formatTanggalSpd(form.tanggal_mulai) || '-'"></td>
                            </tr>
                            <tr>
                                <td class="spd-sub-key">c.</td>
                                <td x-text="formatTanggalSpd(form.tanggal_selesai) || '-'"></td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- 8 --}}
                <tr>
                    <td class="spd-no">8</td>
                    <td class="spd-lbl" style="padding: 0 !important;">
                        <table class="spd-pengikut-table spd-editable" @click="focusField('field-pengikut')" title="Klik untuk ubah Pengikut">
                            <tr class="spd-pengikut-head">
                                <td style="width: 72px;">Pengikut :</td>
                                <td style="text-align: center;">Nama</td>
                            </tr>
                            <template x-for="pRow in pengikutPreviewRows" :key="'n-' + pRow.no">
                                <tr>
                                    <td style="width: 72px;" x-text="pRow.no"></td>
                                    <td x-text="pRow.nama || '\u00A0'"></td>
                                </tr>
                            </template>
                        </table>
                    </td>
                    <td class="spd-val" style="padding: 0 !important;">
                        <table class="spd-pengikut-table spd-editable" @click="focusField('field-pengikut')" title="Klik untuk ubah Pengikut">
                            <tr class="spd-pengikut-head">
                                <td style="width: 40%; text-align: center;">Tanggal lahir</td>
                                <td style="width: 60%; text-align: center; border-left: 1px solid #000 !important;">Keterangan</td>
                            </tr>
                            <template x-for="pRow in pengikutPreviewRows" :key="'d-' + pRow.no">
                                <tr>
                                    <td style="text-align: center;" x-text="pRow.tanggal_lahir || '\u00A0'"></td>
                                    <td style="text-align: center; border-left: 1px solid #000 !important;" x-text="pRow.keterangan || '\u00A0'"></td>
                                </tr>
                            </template>
                        </table>
                    </td>
                </tr>

                {{-- 9 --}}
                <tr>
                    <td class="spd-no">9</td>
                    <td class="spd-lbl">
                        <table class="spd-sub-table">
                            <tr><td colspan="2">Pembebanan Anggaran</td></tr>
                            <tr><td class="spd-sub-key">a.</td><td>Instansi</td></tr>
                            <tr><td class="spd-sub-key">b.</td><td>Akun</td></tr>
                        </table>
                    </td>
                    <td class="spd-val">
                        <table class="spd-sub-table">
                            <tr><td colspan="2" x-text="'DIPA APBN Tahun Anggaran ' + tahunAnggaranSpd"></td></tr>
                            <tr><td class="spd-sub-key">a.</td><td>Perwakilan BKKBN Aceh</td></tr>
                            <tr class="spd-editable" @click="focusField('field-mak')" title="Klik untuk ubah Nomor MAK">
                                <td class="spd-sub-key">b.</td>
                                <td x-text="form.mak || '-'"></td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- 10 --}}
                <tr>
                    <td class="spd-no">10</td>
                    <td class="spd-lbl">Keterangan lain-lain</td>
                    <td class="spd-val spd-editable" @click="focusField('field-nomor-surat')" title="Klik untuk ubah Nomor & Tanggal Surat Tugas">
                        <span x-text="keteranganLainSpd"></span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- FOOTER CATATAN & TANDA TANGAN --}}
    <table class="w-full border-collapse" style="margin-top: 6px;">
        <tr>
            <td style="width: 56%; vertical-align: top;">
                <div style="font-style: italic; font-size: 8.5pt; padding-top: 2px;">*) Coret yang tidak perlu</div>
            </td>
            <td style="width: 44%; vertical-align: top;">
                <table class="w-full border-collapse" style="font-size: 9pt; border-bottom: 1px solid #000; padding-bottom: 3px; margin-bottom: 4px;">
                    <tr class="spd-editable" @click="focusField('field-tempat-dikeluarkan')" title="Klik untuk ubah Tempat Dikeluarkan">
                        <td style="width: 82px; padding: 1px 0;">Dikeluarkan di</td>
                        <td style="width: 10px;">:</td>
                        <td x-text="form.tempat_dikeluarkan || 'Banda Aceh'"></td>
                    </tr>
                    <tr class="spd-editable" @click="focusField('field-spd-tanggal')" title="Klik untuk ubah Tanggal Dikeluarkan SPD">
                        <td style="padding: 1px 0;">Tanggal</td>
                        <td>:</td>
                        <td x-text="formatTanggalSpd(spd.tanggal_dikeluarkan || form.tanggal_dikeluarkan)"></td>
                    </tr>
                </table>
                <div class="spd-editable" @click="focusField('field-spd-pejabat')" title="Klik untuk ubah Pejabat Penandatangan">
                    <div style="font-size: 9pt; margin-bottom: 46px;" x-text="spd.pejabat_jabatan || 'Pejabat Pembuat Komitmen'"></div>
                    <div style="font-size: 9pt; text-decoration: underline;">
                        <span x-text="spd.pejabat_nama || '...........................................'"
                              :class="!spd.pejabat_nama ? 'spd-placeholder' : ''"></span>
                    </div>
                    <div style="font-size: 9pt; margin-top: 1px;" x-show="String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() !== ''">
                        NIP. <span x-text="String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim()"></span>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

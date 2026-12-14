{{-- Kanvas Kertas A4 Live WYSIWYG SPD Halaman Belakang (794px x 1123px) --}}
<div class="spd-paper bg-white text-black shadow-xl border border-slate-300/80 select-text"
     style="width: 794px; min-height: 1123px; padding: 26px 38px; font-family: Arial, Helvetica, sans-serif; font-size: 8.3pt; line-height: 1.25; color: #000;">

    {{-- KOP ATAS --}}
    <div style="height: 82px; text-align: center;">
        <div style="width: 44px; height: 44px; margin: 0 auto;">
            @if(!empty($garudaDataUri))
                <img src="{{ $garudaDataUri }}"
                     x-show="belakangPreviewMode !== 'isi'"
                     alt="Garuda Pancasila"
                     style="width: 44px; height: 44px; display: block;">
            @endif
        </div>
        <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
             style="font-size: 7.8pt; line-height: 1.2; margin-top: 2px;">
            MENTERI KEUANGAN<br>
            REPUBLIK INDONESIA
        </div>
    </div>

    {{-- TABEL UTAMA I s/d VII --}}
    <div :style="`border: 1.6px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'}; padding: 1.5px;`">
        <table style="width: 100%; table-layout: fixed; border-collapse: collapse;"
               :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
            <tbody>
                {{-- BLOK I --}}
                <tr>
                    <td style="width: 50%; height: 122px; padding: 3px 5px; vertical-align: top;"
                        :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`"></td>
                    <td style="width: 50%; height: 122px; padding: 3px 5px; vertical-align: top;"
                        :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 16px; vertical-align: top;"
                                    :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">I</td>
                                <td style="vertical-align: top;">
                                    <table style="width: 100%; border-collapse: collapse; font-size: 8.1pt; line-height: 1.2;">
                                        <tr>
                                            <td style="width: 88px; height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Berangkat dari</td>
                                            <td style="width: 8px;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">:</td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                                class="spd-editable" @click="focusField('field-tempat-dikeluarkan')"
                                                x-text="tempatBerangkatSpd"></td>
                                        </tr>
                                        <tr>
                                            <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">(Tempat kedudukan)</td>
                                            <td></td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                                class="spd-editable" @click="focusField('field-belakang-instansi')"
                                                x-text="spd_belakang.instansi_kedudukan || '(Perw. BKKBN Provinsi Aceh)'"></td>
                                        </tr>
                                        <tr>
                                            <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Ke</td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">:</td>
                                            <td class="spd-editable"
                                                @click="focusField('field-belakang-ke')"
                                                title="Klik untuk ubah tujuan berangkat Blok I">
                                                <span x-show="belakangPreviewMode !== 'kosong'"
                                                      :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                      x-text="belakangBerangkatKe || (belakangPreviewMode === 'gabungan' ? '...' : '')"></span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Pada tanggal</td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">:</td>
                                            <td class="spd-editable"
                                                @click="focusField('field-belakang-tgl')"
                                                title="Klik untuk ubah tanggal berangkat Blok I">
                                                <span x-show="belakangPreviewMode !== 'kosong'"
                                                      :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                      x-text="formatTanggalSpd(belakangBerangkatTanggal) || (belakangPreviewMode === 'gabungan' ? '...' : '')"></span>
                                            </td>
                                        </tr>
                                    </table>
                                    <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                         style="height: 15px; font-size: 8.1pt; line-height: 1.2;"
                                         class="spd-editable" @click="focusField('field-spd-pejabat')"
                                         x-text="spd.pejabat_jabatan || 'Pejabat Pembuat Komitmen'"></div>
                                    <div style="height: 28px;"></div>
                                    <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                         class="spd-editable" @click="focusField('field-spd-pejabat')"
                                         style="height: 15px; font-size: 8.1pt; text-decoration: underline;"
                                         x-text="spd.pejabat_nama || ''"></div>
                                    <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                         class="spd-editable" @click="focusField('field-spd-pejabat')"
                                         style="height: 15px; font-size: 8.1pt;"
                                         x-text="String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() ? 'NIP. ' + String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() : ''"></div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- BLOK II, III, IV, V --}}
                <template x-for="(stop, sIdx) in spdBelakangStopsPreview" :key="stop.roman">
                    <tr>
                        {{-- KIRI: TIBA DI --}}
                        <td style="width: 50%; height: 118px; padding: 3px 5px; vertical-align: top;"
                            :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="width: 16px; vertical-align: top;"
                                        :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                        x-text="stop.roman"></td>
                                    <td style="vertical-align: top;">
                                        <table style="width: 100%; border-collapse: collapse; font-size: 8.1pt; line-height: 1.2;">
                                            <tr>
                                                <td style="width: 68px; height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Tiba di</td>
                                                <td class="spd-editable whitespace-nowrap overflow-hidden"
                                                    @click="focusStopField(sIdx, 'tiba-di')"
                                                    title="Klik untuk edit tujuan">
                                                    <span x-show="belakangPreviewMode !== 'kosong'"
                                                          :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                          x-text="stop.tiba_di"></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Pada tanggal</td>
                                                <td class="spd-editable whitespace-nowrap overflow-hidden"
                                                    @click="focusStopField(sIdx, 'tiba-tgl')"
                                                    title="Klik untuk edit tanggal tiba">
                                                    <span x-show="belakangPreviewMode !== 'kosong'"
                                                          :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                          x-text="formatTanggalSpd(stop.tiba_tanggal)"></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="height: 15px;">&nbsp;</td>
                                                <td>&nbsp;</td>
                                            </tr>
                                        </table>
                                        <div style="height: 36px;"></div>
                                        <div class="spd-editable whitespace-nowrap overflow-hidden"
                                             @click="focusStopField(sIdx, 'pejabat')"
                                             title="Klik untuk edit pejabat tujuan"
                                             style="height: 15px; font-size: 8.1pt;">
                                            <span x-show="belakangPreviewMode !== 'kosong' && stop.pejabat_nama"
                                                  style="text-decoration: underline;"
                                                  :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                  x-text="stop.pejabat_nama"></span>
                                        </div>
                                        <div class="spd-editable whitespace-nowrap overflow-hidden"
                                             @click="focusStopField(sIdx, 'pejabat')"
                                             style="height: 15px; font-size: 8.1pt;">
                                            <span x-show="belakangPreviewMode !== 'kosong' && stop.pejabat_nip"
                                                  :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                  x-text="'NIP. ' + stop.pejabat_nip"></span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>

                        {{-- KANAN: BERANGKAT DARI --}}
                        <td style="width: 50%; height: 118px; padding: 3px 5px; vertical-align: top;"
                            :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
                            <table style="width: 100%; border-collapse: collapse; font-size: 8.1pt; line-height: 1.2;">
                                <tr>
                                    <td style="width: 80px; height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Berangkat dari</td>
                                    <td class="spd-editable whitespace-nowrap overflow-hidden"
                                        @click="focusStopField(sIdx, 'berangkat-dari')"
                                        title="Klik untuk edit asal berangkat">
                                        <span x-show="belakangPreviewMode !== 'kosong'"
                                              :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                              x-text="stop.berangkat_dari"></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Ke</td>
                                    <td class="spd-editable whitespace-nowrap overflow-hidden"
                                        @click="focusStopField(sIdx, 'berangkat-ke')"
                                        title="Klik untuk edit tujuan berikutnya">
                                        <span x-show="belakangPreviewMode !== 'kosong'"
                                              :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                              x-text="stop.berangkat_ke"></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Pada tanggal</td>
                                    <td class="spd-editable whitespace-nowrap overflow-hidden"
                                        @click="focusStopField(sIdx, 'berangkat-tgl')"
                                        title="Klik untuk edit tanggal berangkat">
                                        <span x-show="belakangPreviewMode !== 'kosong'"
                                              :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                              x-text="formatTanggalSpd(stop.berangkat_tanggal)"></span>
                                    </td>
                                </tr>
                            </table>
                            <div style="height: 36px;"></div>
                            <div class="spd-editable whitespace-nowrap overflow-hidden"
                                 @click="focusStopField(sIdx, 'pejabat')"
                                 title="Klik untuk edit pejabat"
                                 style="height: 15px; font-size: 8.1pt;">
                                <span x-show="belakangPreviewMode !== 'kosong' && (stop.pejabat_berangkat_nama || stop.pejabat_nama)"
                                      style="text-decoration: underline;"
                                      :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                      x-text="stop.pejabat_berangkat_nama || stop.pejabat_nama"></span>
                            </div>
                            <div class="spd-editable whitespace-nowrap overflow-hidden"
                                 @click="focusStopField(sIdx, 'pejabat')"
                                 style="height: 15px; font-size: 8.1pt;">
                                <span x-show="belakangPreviewMode !== 'kosong' && (stop.pejabat_berangkat_nip || stop.pejabat_nip)"
                                      :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                      x-text="'NIP. ' + (stop.pejabat_berangkat_nip || stop.pejabat_nip)"></span>
                            </div>
                        </td>
                    </tr>
                </template>

                {{-- BLOK VI --}}
                <tr>
                    <td style="width: 50%; height: 132px; padding: 3px 5px; vertical-align: top;"
                        :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 16px; vertical-align: top;"
                                    :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">VI</td>
                                <td style="vertical-align: top;">
                                    <table style="width: 100%; border-collapse: collapse; font-size: 8.1pt; line-height: 1.2;">
                                        <tr>
                                            <td style="width: 88px; height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Tiba di</td>
                                            <td style="width: 8px;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">:</td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                                x-text="tempatBerangkatSpd"></td>
                                        </tr>
                                        <tr>
                                            <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">(Tempat Kedudukan)</td>
                                            <td></td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                                x-text="spd_belakang.instansi_kedudukan || '(Perw. BKKBN Provinsi Aceh)'"></td>
                                        </tr>
                                        <tr>
                                            <td style="height: 15px; white-space: nowrap;" :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">Pada tanggal</td>
                                            <td :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">:</td>
                                            <td class="spd-editable"
                                                @click="focusField('field-belakang-kembali')"
                                                title="Klik untuk ubah tanggal tiba kembali">
                                                <span x-show="belakangPreviewMode !== 'kosong'"
                                                      :class="belakangPreviewMode === 'gabungan' ? 'text-sky-700 font-medium' : ''"
                                                      x-text="formatTanggalSpd(belakangTibaKembaliTanggal) || (belakangPreviewMode === 'gabungan' ? '...' : '')"></span>
                                            </td>
                                        </tr>
                                    </table>
                                    <div style="height: 13px;"></div>
                                    <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                         style="height: 15px; font-size: 8.1pt;"
                                         x-text="spd.pejabat_jabatan || 'Pejabat Pembuat Komitmen'"></div>
                                    <div style="height: 32px;"></div>
                                    <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                         style="height: 15px; font-size: 8.1pt; text-decoration: underline;"
                                         x-text="spd.pejabat_nama || ''"></div>
                                    <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                                         style="height: 15px; font-size: 8.1pt;"
                                         x-text="String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() ? 'NIP. ' + String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() : ''"></div>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 50%; height: 132px; padding: 3px 5px; vertical-align: top;"
                        :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
                        <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                             style="height: 45px; font-size: 8pt; line-height: 1.22;">
                            Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
                        </div>
                        <div style="height: 13px;"></div>
                        <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                             style="height: 15px; font-size: 8.1pt;"
                             x-text="spd.pejabat_jabatan || 'Pejabat Pembuat Komitmen'"></div>
                        <div style="height: 32px;"></div>
                        <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                             style="height: 15px; font-size: 8.1pt; text-decoration: underline;"
                             x-text="spd.pejabat_nama || ''"></div>
                        <div :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''"
                             style="height: 15px; font-size: 8.1pt;"
                             x-text="String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() ? 'NIP. ' + String(spd.pejabat_nip || '').replace(/^NIP\.?\s*/i, '').trim() : ''"></div>
                    </td>
                </tr>

                {{-- BLOK VII --}}
                <tr>
                    <td colspan="2" style="height: 21px; padding: 2px 5px; vertical-align: top;"
                        :style="`border: 1px solid ${belakangPreviewMode === 'isi' ? 'transparent' : '#000'};`">
                        <table style="width: 100%; border-collapse: collapse;"
                               :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">
                            <tr>
                                <td style="width: 16px;">VII</td>
                                <td style="font-size: 8.1pt;">CATATAN LAIN-LAIN</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- BLOK VIII --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 3px; font-size: 7.8pt; line-height: 1.22;"
           :class="belakangPreviewMode === 'isi' ? 'opacity-0 pointer-events-none select-none' : ''">
        <tr>
            <td style="width: 22px; padding-left: 6px; vertical-align: top;">VIII</td>
            <td style="vertical-align: top;">
                <div>PERHATIAN :</div>
                <div>
                    PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba, serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan Keuangan Negara apabila negara menderita rugi akibat kesalahan, kelalaian dan kealpaannya.
                </div>
            </td>
        </tr>
    </table>
</div>

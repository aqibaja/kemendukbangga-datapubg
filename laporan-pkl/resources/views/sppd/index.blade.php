<x-layout>
<x-slot:title>{{ $title }}</x-slot:title>

{{-- =========================================================
     SPPD — SURAT PERINTAH PERJALANAN DINAS
     Upload Surat Tugas -> ekstrak otomatis -> pratinjau live
     berdampingan dengan form edit -> unduh PDF resmi.
     ========================================================= --}}

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

<div x-data="sppdWorkspace()"
     x-init="init()"
     @keydown.escape.window="zoomPreview = false"
     class="max-w-[1440px] mx-auto space-y-5">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-600 to-blue-700 text-white flex items-center justify-center shadow-md shrink-0">
                <i class="fa-solid fa-file-signature text-lg"></i>
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">SPPD</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-800 border border-sky-200">
                        Surat Perintah Perjalanan Dinas
                    </span>
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    Unggah Surat Tugas, ubah data sambil melihat pratinjau dokumen secara langsung, lalu unduh PDF resmi.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 text-xs shrink-0">
            @if($aiEnabled)
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold border border-emerald-200">
                    <i class="fa-solid fa-circle-check"></i> Pembacaan otomatis siap
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-slate-200 text-slate-700 font-semibold">
                    <i class="fa-solid fa-file-lines"></i> Mode standar
                </span>
            @endif
        </div>
    </div>

    {{-- STEPPER 3 TAHAP --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <button type="button" @click="setStage(1)"
                class="flex items-center gap-3 p-3.5 rounded-2xl border bg-white shadow-sm transition text-left cursor-pointer hover:border-sky-400"
                :class="stage === 1 ? 'border-sky-500 bg-sky-50/70 ring-2 ring-sky-500/30' : ((file || filledKeyCount > 0 || extracted) ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200')">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                 :class="stage !== 1 && (file || filledKeyCount > 0 || extracted) ? 'bg-emerald-600 text-white' : (stage === 1 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-600')">
                <i class="fa-solid fa-check" x-show="stage !== 1 && (file || filledKeyCount > 0 || extracted)" style="display: none;"></i>
                <span x-show="!(stage !== 1 && (file || filledKeyCount > 0 || extracted))">1</span>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold text-slate-800 truncate">1. Unggah Surat Tugas</div>
                <div class="text-[11px] text-slate-500 truncate" x-text="file ? file.name : (filledKeyCount > 0 ? 'Draf / isi manual (klik untuk unggah file)' : 'PDF atau foto surat tugas')">PDF atau foto surat tugas</div>
            </div>
        </button>

        <button type="button" @click="setStage(2)"
                class="flex items-center gap-3 p-3.5 rounded-2xl border bg-white shadow-sm transition text-left cursor-pointer hover:border-sky-400"
                :class="stage === 2 ? 'border-sky-500 bg-sky-50/70 ring-2 ring-sky-500/30' : (isDataComplete ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200')">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                 :class="stage !== 2 && isDataComplete ? 'bg-emerald-600 text-white' : (stage === 2 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-600')">
                <i class="fa-solid fa-check" x-show="stage !== 2 && isDataComplete" style="display: none;"></i>
                <span x-show="!(stage !== 2 && isDataComplete)">2</span>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold text-slate-800 truncate">2. Periksa &amp; Lengkapi Data</div>
                <div class="text-[11px] text-slate-500 truncate" x-text="filledKeyCount + ' dari 10 data utama terisi'">0 dari 10 data utama terisi</div>
            </div>
        </button>

        <button type="button" @click="setStage(3)"
                class="flex items-center gap-3 p-3.5 rounded-2xl border bg-white shadow-sm transition text-left cursor-pointer hover:border-sky-400"
                :class="stage === 3 ? 'border-sky-500 bg-sky-50/70 ring-2 ring-sky-500/30' : (canDownloadPdf && {{ $readyDocumentsCount > 0 ? 'true' : 'false' }} ? 'border-emerald-200 bg-emerald-50/30' : 'border-slate-200')">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                 :class="stage === 3 ? 'bg-sky-600 text-white' : (canDownloadPdf && {{ $readyDocumentsCount > 0 ? 'true' : 'false' }} ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600')">
                3
            </div>
            <div class="min-w-0">
                <div class="text-xs font-bold text-slate-800 truncate">3. Pratinjau &amp; Unduh PDF</div>
                <div class="text-[11px] text-slate-500 truncate"
                     x-text="stage === 3 ? 'Sedang dibuka — pilih &amp; unduh PDF' : @js($readyDocumentsCount > 0 ? $readyDocumentsCount . ' format PDF siap unduh' : 'Menunggu template PDF SPPD')">
                    {{ $readyDocumentsCount > 0 ? $readyDocumentsCount . ' format PDF siap unduh' : 'Menunggu template PDF SPPD' }}
                </div>
            </div>
        </button>
    </div>

    {{-- ================= TAHAP 1 HERO CARD: UNGGAH SURAT TUGAS TERLEBIH DAHULU ================= --}}
    <div x-show="stage === 1"
         class="max-w-4xl mx-auto rounded-3xl border border-slate-200 bg-white shadow-sm p-6 sm:p-10 space-y-6">
        <div x-show="hasSavedDraft"
             style="display: none;"
             class="rounded-2xl border border-amber-300 bg-amber-50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
                <div>
                    <div class="text-sm font-bold text-amber-950">Ada draf isian terakhir yang belum dihapus</div>
                    <p class="text-xs text-amber-800 mt-0.5">Bapak/Ibu dapat melanjutkan pengisian terakhir tanpa mengetik ulang dari awal.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="restoreDraft()"
                        class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                    Lanjutkan Draf Terakhir
                </button>
                <button type="button" @click="clearDraft(true)"
                        class="px-3 py-2 rounded-xl border border-amber-300 bg-white hover:bg-amber-100 text-amber-900 text-xs font-semibold transition">
                    Hapus Draf
                </button>
            </div>
        </div>

        <div x-show="filledKeyCount > 0 || form.pegawai.length > 0"
             style="display: none;"
             class="rounded-2xl border border-sky-200 bg-sky-50/80 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-pen"></i>
                </span>
                <div>
                    <div class="text-sm font-bold text-sky-950">Data SPPD sedang terisi di formulir</div>
                    <p class="text-xs text-sky-800 mt-0.5">Anda bisa mengganti file surat tugas di bawah, atau langsung kembali ke formulir dan unduh PDF.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" @click="setStage(2)"
                        class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-bold shadow-sm transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali Edit Data (Langkah 2)</span>
                </button>
                <button type="button" @click="setStage(3)"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-sm transition inline-flex items-center gap-1.5">
                    <span>Ke Unduh PDF (Langkah 3)</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <div class="text-center space-y-2 max-w-2xl mx-auto">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-bold tracking-wider uppercase">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                Langkah 1 dari 3
            </span>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Unggah Surat Tugas Terlebih Dahulu</h2>
            <p class="text-sm text-slate-600">
                Sistem akan membaca nomor surat, pegawai, tujuan, lokasi, dan tanggal dari Surat Tugas Anda, lalu mengisikannya otomatis ke format SPPD (SPD Depan &amp; SPD Halaman Belakang).
            </p>
        </div>

        <label @dragover.prevent="dragging = true"
               @dragleave.prevent="dragging = false"
               @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
               :class="dragging ? 'border-sky-500 bg-sky-50 scale-[1.005]' : 'border-sky-300 bg-slate-50/70 hover:border-sky-500 hover:bg-sky-50/40'"
               class="flex flex-col items-center justify-center text-center gap-4 border-2 border-dashed rounded-2xl p-10 sm:p-14 cursor-pointer transition">
            <div class="w-16 h-16 rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center shadow-sm">
                <i class="fa-solid fa-file-arrow-up text-4xl"></i>
            </div>
            <div class="space-y-1">
                <div class="text-base sm:text-lg font-bold text-slate-800">
                    Seret &amp; lepaskan file Surat Tugas ke sini
                </div>
                <div class="text-xs sm:text-sm text-slate-500">
                    Format PDF (disarankan){{ $aiEnabled ? ', JPG, atau PNG' : '' }} &middot; maksimal 10 MB
                </div>
            </div>
            <span class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold shadow-sm transition">
                <i class="fa-solid fa-upload"></i>
                Pilih File Surat Tugas
            </span>
            <input type="file" class="hidden" accept="{{ $aiEnabled ? 'application/pdf,image/jpeg,image/png' : 'application/pdf' }}"
                   @change="handleFile($event.target.files[0]); $event.target.value = ''">
        </label>

        <div x-show="loading" style="display: none;"
             class="flex items-center justify-center gap-3 p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-800 text-sm shadow-sm">
            <i class="fa-solid fa-spinner fa-spin text-base"></i>
            <span x-text="loadingText" class="font-medium"></span>
        </div>

        <div x-show="error" style="display: none;"
             class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
            <div class="flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                <span x-text="error"></span>
            </div>
            <button type="button" @click="openWorkspace()"
                    class="px-3.5 py-2 rounded-xl bg-white border border-red-200 text-red-700 hover:bg-red-100 text-xs font-semibold shrink-0 transition">
                Tetap lanjut isi manual &rarr;
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-1">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                    <span class="w-6 h-6 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center text-[11px]">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </span>
                    1. Baca Otomatis
                </div>
                <p class="text-xs text-slate-500">Data pegawai, tujuan, MAK, dan tanggal penugasan diekstrak langsung dari surat.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-1">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                    <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-[11px]">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </span>
                    2. Pratinjau &amp; Edit
                </div>
                <p class="text-xs text-slate-500">Lihat pratinjau SPD berdampingan dan lengkapi nomor SPD atau pejabat penandatangan.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-1">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px]">
                        <i class="fa-solid fa-file-pdf"></i>
                    </span>
                    3. Unduh PDF Siap Cetak
                </div>
                <p class="text-xs text-slate-500">Unduh SPD Depan, SPD Belakang Kosong (berangkat), dan Isi Timpa (pulang).</p>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-center gap-2 text-xs text-slate-500">
            <span>Belum ada file surat tugas atau ingin mengetik dari awal?</span>
            <button type="button" @click="openWorkspace()"
                    class="font-semibold text-sky-600 hover:text-sky-700 hover:underline inline-flex items-center gap-1">
                Buka formulir manual &rarr;
            </button>
        </div>
    </div>

    {{-- ================= WORKSPACE UTAMA (TERBUKA SETELAH UNGGAH / PILIH MANUAL) ================= --}}
    <div x-show="stage >= 2" style="display: none;" class="space-y-5">

    {{-- ================= BAR UPLOAD & STATUS FULL-WIDTH ================= --}}
    <div class="space-y-3">
        {{-- Dropzone ringkas full-width saat sudah di workspace tapi belum ada file --}}
        <label x-show="!file"
               @dragover.prevent="dragging = true"
               @dragleave.prevent="dragging = false"
               @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
               :class="dragging ? 'border-sky-500 bg-sky-50' : 'border-slate-300 bg-white hover:border-sky-400'"
               class="flex flex-col sm:flex-row items-center justify-between gap-4 border-2 border-dashed rounded-2xl px-6 py-4 cursor-pointer transition shadow-sm">
            <div class="flex items-center gap-4 text-center sm:text-left flex-col sm:flex-row">
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-cloud-arrow-up text-xl"></i>
                </div>
                <div>
                    <div class="font-semibold text-slate-800 text-sm sm:text-base">Unggah Surat Tugas (klik atau seret file ke sini)</div>
                    <div class="text-xs text-slate-500">PDF (disarankan){{ $aiEnabled ? ', JPG, PNG' : '' }} &middot; maks. 10 MB untuk isi otomatis</div>
                </div>
            </div>
            <span class="px-4 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold shrink-0 shadow-sm">
                <i class="fa-solid fa-upload mr-1.5"></i> Unggah Surat Tugas
            </span>
            <input type="file" class="hidden" accept="{{ $aiEnabled ? 'application/pdf,image/jpeg,image/png' : 'application/pdf' }}"
                   @change="handleFile($event.target.files[0]); $event.target.value = ''">
        </label>

        {{-- Ringkasan file & status saat file sudah dipilih --}}
        <div x-show="file" style="display: none;"
             @dragover.prevent="dragging = true"
             @dragleave.prevent="dragging = false"
             @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
             :class="dragging ? 'border-sky-500 bg-sky-50' : 'border-slate-200 bg-white'"
             class="rounded-2xl border p-4 shadow-sm transition space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                         :class="isPdf ? 'bg-rose-50 text-rose-600' : 'bg-sky-50 text-sky-600'">
                        <i class="fa-solid" :class="isPdf ? 'fa-file-pdf text-lg' : 'fa-file-image text-lg'"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate" x-text="file ? file.name : ''"></div>
                        <div class="text-xs text-slate-500 flex flex-wrap items-center gap-2">
                            <span x-text="file ? formatFileSize(file.size) : ''"></span>
                            <template x-if="method && !loading">
                                <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold">
                                    &middot; <i class="fa-solid fa-circle-check text-emerald-500"></i>
                                    Surat Tugas berhasil dibaca otomatis
                                </span>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($aiEnabled)
                        <button type="button" x-show="method && !loading" style="display: none;" @click="extract('ai')"
                                class="px-3.5 py-2 rounded-xl bg-violet-600 text-white hover:bg-violet-700 text-xs font-semibold transition">
                            <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>
                            <span>Hasil kurang pas? Baca ulang lebih teliti</span>
                        </button>
                    @endif
                    <label class="cursor-pointer px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition">
                        <i class="fa-solid fa-repeat mr-1"></i> Ganti File
                        <input type="file" class="hidden" accept="{{ $aiEnabled ? 'application/pdf,image/jpeg,image/png' : 'application/pdf' }}"
                               @change="handleFile($event.target.files[0]); $event.target.value = ''">
                    </label>
                    <button type="button" @click="confirmReset()"
                            title="Hapus file & mulai ulang"
                            class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:text-red-700 hover:border-red-300 hover:bg-red-50 text-xs font-semibold transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-trash-can"></i>
                        <span class="hidden sm:inline">Mulai Ulang</span>
                    </button>
                </div>
            </div>

            <div x-show="method && !loading" style="display: none;" class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 text-xs">
                <div class="flex items-center gap-3 min-w-[200px] flex-1">
                    <span class="text-slate-500 font-medium whitespace-nowrap">Kelengkapan: <strong :class="isDataComplete ? 'text-emerald-600' : 'text-amber-600'" x-text="filledKeyCount + '/10'"></strong></span>
                    <div class="flex-1 max-w-xs h-1.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-300"
                             :class="isDataComplete ? 'bg-emerald-500' : 'bg-amber-500'"
                             :style="`width: ${(filledKeyCount / 10) * 100}%`"></div>
                    </div>
                </div>
                <template x-if="missingNow.length">
                    <span class="text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1">
                        <i class="fa-solid fa-triangle-exclamation mr-1 text-amber-500"></i>
                        Belum terisi: <span class="font-medium" x-text="missingNow.join(', ')"></span>
                    </span>
                </template>
            </div>
            <template x-for="n in notes" :key="n">
                <p class="text-slate-500 text-xs" x-text="n"></p>
            </template>
        </div>

        <div x-show="loading" style="display: none;"
             class="flex items-center gap-3 p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-800 text-sm shadow-sm">
            <i class="fa-solid fa-spinner fa-spin"></i>
            <span x-text="loadingText" class="font-medium"></span>
        </div>

        <div x-show="error" style="display: none;"
             class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm flex gap-2.5 shadow-sm">
            <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
            <span x-text="error"></span>
        </div>
    </div>

    {{-- ================= AREA KERJA BERDAMPINGAN (KIRI: PRATINJAU, KANAN: FORM EDIT) ================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- ================= KIRI (STICKY / FLOATING): PRATINJAU DOKUMEN LIVE ================= --}}
        <div class="lg:col-span-6 lg:sticky lg:top-24 lg:self-start z-20 space-y-3">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-md overflow-hidden">

                {{-- Toolbar Pratinjau --}}
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1 bg-slate-200/70 p-1 rounded-xl">
                        <button type="button"
                                @click="previewTab = 'spd'; $nextTick(() => updatePreviewScale())"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                                :class="previewTab === 'spd' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                            <i class="fa-solid fa-file-lines text-sky-600"></i>
                            <span>SPD Depan</span>
                        </button>
                        <button type="button"
                                @click="previewTab = 'spd_belakang'; $nextTick(() => updatePreviewScale())"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                                :class="previewTab === 'spd_belakang' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                            <i class="fa-solid fa-print text-indigo-600"></i>
                            <span>SPD Belakang</span>
                        </button>
                        <button type="button"
                                @click="previewTab = 'rincian_pembayaran'; $nextTick(() => updatePreviewScale())"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                                :class="previewTab === 'rincian_pembayaran' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                            <i class="fa-solid fa-table-list text-emerald-600"></i>
                            <span>Rincian Pembayaran</span>
                        </button>
                        <button type="button"
                                @click="previewTab = 'kwitansi'; $nextTick(() => updatePreviewScale())"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                                :class="previewTab === 'kwitansi' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                            <i class="fa-solid fa-receipt text-amber-600"></i>
                            <span>Kwitansi</span>
                        </button>
                        <button type="button"
                                x-show="previewUrl"
                                style="display: none;"
                                @click="previewTab = 'source'"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"
                                :class="previewTab === 'source' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                            <i class="fa-solid fa-file-pdf text-rose-500"></i>
                            <span>Surat Tugas Asli</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-1.5">
                        {{-- Navigasi pegawai bila >1 orang (khusus SPD Depan & Kwitansi Per Orang) --}}
                        <div x-show="(previewTab === 'spd' || previewTab === 'kwitansi') && form.pegawai.length > 1" style="display: none;"
                             class="inline-flex items-center gap-1 bg-white border border-slate-200 rounded-lg px-1.5 py-1 text-xs">
                            <button type="button" @click="stepPreviewPegawai(-1)"
                                    class="w-6 h-6 rounded hover:bg-slate-100 flex items-center justify-center text-slate-600"
                                    title="Pegawai sebelumnya">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                            </button>
                            <span class="font-semibold text-slate-700 px-1 whitespace-nowrap"
                                  x-text="'Pegawai ' + (previewPegawaiIndex + 1) + ' / ' + form.pegawai.length"></span>
                            <button type="button" @click="stepPreviewPegawai(1)"
                                    class="w-6 h-6 rounded hover:bg-slate-100 flex items-center justify-center text-slate-600"
                                    title="Pegawai berikutnya">
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </button>
                        </div>

                        <button type="button"
                                x-show="previewTab !== 'source'"
                                @click="zoomPreview = true"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition inline-flex items-center gap-1.5"
                                title="Perbesar pratinjau ukuran penuh">
                            <i class="fa-solid fa-expand text-[11px]"></i>
                            <span class="hidden sm:inline">Perbesar</span>
                        </button>

                        <button type="button"
                                x-show="previewTab === 'spd'"
                                @click="downloadPdf(@js(route('sppd.pdf.spd')), 'spd', true)"
                                :disabled="!canDownloadPdf || downloadingSlug === 'spd'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                                :class="canDownloadPdf && downloadingSlug !== 'spd' ? 'bg-sky-600 text-white hover:bg-sky-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                            <i class="fa-solid" :class="downloadingSlug === 'spd' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                            <span>Unduh PDF</span>
                        </button>

                        <button type="button"
                                x-show="previewTab === 'spd_belakang'"
                                style="display: none;"
                                @click="belakangPreviewMode === 'kosong' ? downloadPdf(@js(route('sppd.pdf.spd-belakang-kosong')), 'spd-belakang-kosong', false) : downloadPdf(@js(route('sppd.pdf.spd-belakang-isi')), 'spd-belakang-isi', false)"
                                :disabled="downloadingSlug === 'spd-belakang-kosong' || downloadingSlug === 'spd-belakang-isi'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm">
                            <i class="fa-solid" :class="(downloadingSlug === 'spd-belakang-kosong' || downloadingSlug === 'spd-belakang-isi') ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                            <span x-text="belakangPreviewMode === 'kosong' ? 'Unduh Kosong' : 'Unduh Isi Timpa'">Unduh Isi Timpa</span>
                        </button>

                        <button type="button"
                                x-show="previewTab === 'rincian_pembayaran'"
                                style="display: none;"
                                @click="downloadPdf(@js(route('sppd.pdf.rincian-pembayaran')), 'rincian-pembayaran', true, false)"
                                :disabled="!canDownloadPdf || downloadingSlug === 'rincian-pembayaran'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                                :class="canDownloadPdf && downloadingSlug !== 'rincian-pembayaran' ? 'bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                            <i class="fa-solid" :class="downloadingSlug === 'rincian-pembayaran' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                            <span>Unduh PDF</span>
                        </button>

                        <button type="button"
                                x-show="previewTab === 'kwitansi'"
                                style="display: none;"
                                @click="downloadPdf(@js(route('sppd.pdf.kwitansi')), 'kwitansi', true, true)"
                                :disabled="!canDownloadPdf || downloadingSlug === 'kwitansi'"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                                :class="canDownloadPdf && downloadingSlug !== 'kwitansi' ? 'bg-amber-600 text-white hover:bg-amber-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                            <i class="fa-solid" :class="downloadingSlug === 'kwitansi' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                            <span>Unduh PDF</span>
                        </button>

                        {{-- Toggle lipat khusus mobile --}}
                        <button type="button"
                                @click="showMobilePreview = !showMobilePreview; $nextTick(() => updatePreviewScale())"
                                class="lg:hidden px-3 py-2 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-900 text-xs font-bold inline-flex items-center gap-1.5">
                            <i class="fa-solid" :class="showMobilePreview ? 'fa-eye-slash' : 'fa-eye'"></i>
                            <span x-text="showMobilePreview ? 'Sembunyikan Pratinjau' : 'Lihat Pratinjau Surat'">Lihat Pratinjau Surat</span>
                        </button>
                    </div>
                </div>

                {{-- Sub-bar 3 Mode untuk SPD Belakang --}}
                <div x-show="previewTab === 'spd_belakang'"
                     style="display: none;"
                     class="px-3.5 py-2 bg-indigo-50/70 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-indigo-900">Mode Tampilan Print Timpa:</span>
                    <div class="inline-flex items-center gap-1 bg-white border border-indigo-200 rounded-lg p-0.5">
                        <button type="button" @click="belakangPreviewMode = 'gabungan'"
                                class="px-2.5 py-1 rounded-md font-semibold transition"
                                :class="belakangPreviewMode === 'gabungan' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900'">
                            Gabungan
                        </button>
                        <button type="button" @click="belakangPreviewMode = 'kosong'"
                                class="px-2.5 py-1 rounded-md font-semibold transition"
                                :class="belakangPreviewMode === 'kosong' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900'">
                            Kosong (Berangkat)
                        </button>
                        <button type="button" @click="belakangPreviewMode = 'isi'"
                                class="px-2.5 py-1 rounded-md font-semibold transition"
                                :class="belakangPreviewMode === 'isi' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:text-slate-900'">
                            Isi Timpa (Pulang)
                        </button>
                    </div>
                </div>

                {{-- Body Pratinjau --}}
                <div :class="showMobilePreview ? 'block' : 'hidden lg:block'">

                    {{-- Tab: Pratinjau SPD Depan / SPD Belakang / Rincian Pembayaran / Kwitansi Live WYSIWYG --}}
                    <div x-show="previewTab === 'spd' || previewTab === 'spd_belakang' || previewTab === 'rincian_pembayaran' || previewTab === 'kwitansi'" class="bg-slate-200/80 p-3 sm:p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-[11px] text-slate-600 px-1">
                            <span>
                                <i class="fa-solid fa-hand-pointer text-sky-600 mr-1"></i>
                                Klik bagian pada pratinjau untuk langsung mengedit inputnya di samping
                            </span>
                            <span class="font-mono text-slate-500 hidden sm:inline" x-text="Math.round(previewScale * 100) + '%'"></span>
                        </div>

                        <div x-ref="previewViewport"
                             class="w-full overflow-hidden flex justify-center lg:max-h-[calc(100vh-13.5rem)] lg:overflow-y-auto rounded-lg">
                            <div class="relative shrink-0"
                                 :style="`width: ${Math.round(previewPaperWidth * previewScale)}px; height: ${Math.round(previewPaperHeight * previewScale)}px;`">
                                <div class="origin-top-left"
                                     :style="`width: ${previewPaperWidth}px; transform: scale(${previewScale});`">
                                    <div x-show="previewTab === 'spd'">
                                        @include('sppd.partials.spd-preview-paper', ['isModal' => false])
                                    </div>
                                    <div x-show="previewTab === 'spd_belakang'" style="display: none;">
                                        @include('sppd.partials.spd-belakang-preview-paper', ['isModal' => false])
                                    </div>
                                    <div x-show="previewTab === 'rincian_pembayaran'" style="display: none;">
                                        @include('sppd.partials.rincian-pembayaran-preview-paper', ['isModal' => false])
                                    </div>
                                    <div x-show="previewTab === 'kwitansi'" style="display: none;">
                                        @include('sppd.partials.kwitansi-preview-paper', ['isModal' => false])
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tab: Surat Tugas Asli --}}
                    <div x-show="previewTab === 'source' && previewUrl" style="display: none;" class="bg-slate-100">
                        <div class="px-4 py-2 text-xs text-slate-600 bg-white border-b flex justify-between items-center">
                            <span class="font-semibold truncate" x-text="file ? 'Dokumen Asli: ' + file.name : ''"></span>
                            <a :href="previewUrl" target="_blank" class="text-sky-600 hover:underline font-semibold shrink-0 ml-2">
                                Buka penuh <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-0.5"></i>
                            </a>
                        </div>
                        <template x-if="isPdf">
                            <iframe :src="previewUrl" class="w-full h-[72vh]"></iframe>
                        </template>
                        <template x-if="!isPdf">
                            <img :src="previewUrl" class="w-full max-h-[72vh] object-contain bg-slate-50">
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= KANAN: FORMULIR BERTAHAP & PANEL UNDUH PDF ================= --}}
        <div class="lg:col-span-6 space-y-6">
            <form @submit.prevent x-show="stage === 2" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                {{-- NAVIGASI 4 LANGKAH FORMULIR --}}
                <div class="bg-slate-50 border-b border-slate-200 p-3">
                    <div class="text-xs font-bold text-slate-600 mb-2 flex items-center justify-between gap-2">
                        <span><i class="fa-solid fa-list-check text-sky-600 mr-1.5"></i>Pilih Bagian yang Ingin Diisi / Diperiksa:</span>
                        <span x-show="lastSavedLabel" style="display: none;" class="text-emerald-700 font-semibold">
                            <i class="fa-solid fa-cloud-arrow-up mr-1"></i><span x-text="lastSavedLabel"></span>
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button type="button" @click="setFormStep('surat', false)"
                                class="px-3 py-2.5 rounded-xl text-left border transition flex flex-col gap-0.5"
                                :class="formStep === 'surat' ? 'bg-sky-600 text-white border-sky-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-sky-300'">
                            <span class="text-xs sm:text-sm font-bold leading-tight">1. Data Surat</span>
                            <span class="text-[11px] leading-tight" :class="formStep === 'surat' ? 'text-sky-100' : 'text-slate-500'">ST &amp; Pegawai</span>
                        </button>
                        <button type="button" @click="setFormStep('spd', true)"
                                class="px-3 py-2.5 rounded-xl text-left border transition flex flex-col gap-0.5"
                                :class="formStep === 'spd' ? 'bg-sky-600 text-white border-sky-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-sky-300'">
                            <span class="text-xs sm:text-sm font-bold leading-tight">2. SPD (Berangkat)</span>
                            <span class="text-[11px] leading-tight" :class="formStep === 'spd' ? 'text-sky-100' : 'text-slate-500'">Nomor SPD &amp; PPK</span>
                        </button>
                        <button type="button" @click="setFormStep('belakang', true)"
                                class="px-3 py-2.5 rounded-xl text-left border transition flex flex-col gap-0.5"
                                :class="formStep === 'belakang' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300'">
                            <span class="text-xs sm:text-sm font-bold leading-tight">3. Rute Pulang</span>
                            <span class="text-[11px] leading-tight" :class="formStep === 'belakang' ? 'text-indigo-100' : 'text-slate-500'">Isi Timpa Hal. 2</span>
                        </button>
                        <button type="button" @click="setFormStep('biaya', true)"
                                class="px-3 py-2.5 rounded-xl text-left border transition flex flex-col gap-0.5"
                                :class="formStep === 'biaya' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-300'">
                            <span class="text-xs sm:text-sm font-bold leading-tight">4. Biaya &amp; Kwitansi</span>
                            <span class="text-[11px] leading-tight" :class="formStep === 'biaya' ? 'text-emerald-100' : 'text-slate-500'">Rincian &amp; Kwitansi</span>
                        </button>
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-6">

                {{-- ================= LANGKAH FORM 1: DATA SURAT TUGAS & PEGAWAI ================= --}}
                <div x-show="formStep === 'surat'" class="space-y-6">

                {{-- Identitas Surat Tugas --}}
                <section class="space-y-4">
                    <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-hashtag text-sky-600"></i>
                        <span>Identitas Surat Tugas</span>
                    </h2>
                    <div>
                        <label class="lbl" for="field-nomor-surat">Nomor Surat</label>
                        <input id="field-nomor-surat" type="text" x-model="form.nomor_surat" :class="fieldClass('nomor_surat')" class="inp" placeholder="cth. 226/RT.01/J1/2026">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lbl" for="field-tempat-dikeluarkan">Tempat Dikeluarkan</label>
                            <input id="field-tempat-dikeluarkan" type="text" x-model="form.tempat_dikeluarkan" :class="fieldClass('tempat_dikeluarkan')" class="inp" placeholder="cth. Banda Aceh">
                        </div>
                        <div>
                            <label class="lbl" for="field-tanggal-dikeluarkan">Tanggal Dikeluarkan</label>
                            <input id="field-tanggal-dikeluarkan" type="date" x-model="form.tanggal_dikeluarkan" :class="fieldClass('tanggal_dikeluarkan')" class="inp">
                            <p class="hint" x-text="formatTanggal(form.tanggal_dikeluarkan)"></p>
                        </div>
                    </div>
                </section>

                {{-- Pegawai yang Ditugaskan --}}
                <section id="field-pegawai" class="space-y-3 scroll-mt-24">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h2 class="font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-users text-sky-600"></i>
                            <span>Pegawai yang Ditugaskan</span>
                            <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full" x-text="form.pegawai.length + ' orang'"></span>
                        </h2>
                        <button type="button" @click="addPegawai()" class="text-xs px-3 py-1.5 rounded-lg bg-sky-600 text-white hover:bg-sky-700 font-semibold transition">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah
                        </button>
                    </div>
                    <template x-if="!form.pegawai.length">
                        <p class="text-sm text-slate-400 italic px-3 py-2 rounded-xl border border-dashed border-slate-200" :class="fieldClass('pegawai')">
                            Belum ada pegawai. Unggah Surat Tugas atau klik "+ Tambah".
                        </p>
                    </template>
                    <template x-for="(p, i) in form.pegawai" :key="i">
                        <div @click="selectPreviewPegawai(i)"
                             @focusin="selectPreviewPegawai(i)"
                             class="p-3.5 rounded-xl bg-slate-50/90 border border-slate-200 space-y-3 cursor-pointer transition hover:border-sky-300"
                             :class="previewPegawaiIndex === i && form.pegawai.length > 1 ? 'ring-2 ring-sky-400/50 border-sky-300 bg-sky-50/30' : ''">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-200/70">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                                    <span x-text="'Pegawai #' + (i + 1)"></span>
                                    <span x-show="form.pegawai.length > 1 && previewPegawaiIndex === i"
                                          style="display: none;"
                                          class="text-[10px] normal-case font-semibold bg-sky-100 text-sky-700 px-2 py-0.5 rounded-full">
                                        Ditampilkan di pratinjau
                                    </span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click.stop="movePegawai(i, -1)" x-show="i > 0" style="display: none;"
                                            class="icon-btn" title="Naikkan urutan">
                                        <i class="fa-solid fa-arrow-up"></i>
                                    </button>
                                    <button type="button" @click.stop="movePegawai(i, 1)" x-show="i < form.pegawai.length - 1" style="display: none;"
                                            class="icon-btn" title="Turunkan urutan">
                                        <i class="fa-solid fa-arrow-down"></i>
                                    </button>
                                    <button type="button" @click.stop="confirmRemovePegawai(i)"
                                            class="icon-btn hover:!text-red-600 hover:!bg-red-50" title="Hapus pegawai">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="lbl">Nama</label>
                                    <input type="text" x-model="p.nama" :id="i === 0 ? 'field-pegawai-input' : null" class="inp" placeholder="Nama lengkap & gelar">
                                </div>
                                <div>
                                    <label class="lbl">NIP</label>
                                    <input type="text" x-model="p.nip" class="inp" placeholder="(opsional)">
                                </div>
                                <div>
                                    <label class="lbl">Jabatan</label>
                                    <input type="text" x-model="p.jabatan" class="inp" placeholder="Jabatan pegawai">
                                </div>
                                <div>
                                    <label class="lbl">Pangkat / Golongan</label>
                                    <input type="text" x-model="p.pangkat_golongan" class="inp" placeholder="cth. Penata (III/c)">
                                </div>
                            </div>
                        </div>
                    </template>
                </section>

                {{-- Detail Perjalanan Dinas --}}
                <section class="space-y-4">
                    <h2 class="font-bold text-slate-800 border-b border-slate-100 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-route text-sky-600"></i>
                        <span>Detail Perjalanan Dinas</span>
                    </h2>
                    <div>
                        <label class="lbl" for="field-maksud">Maksud / Tujuan Penugasan</label>
                        <textarea id="field-maksud" x-model="form.maksud_tujuan" rows="3" :class="fieldClass('maksud_tujuan')" class="inp" placeholder="Uraian kegiatan / maksud perjalanan dinas"></textarea>
                    </div>

                    <div id="field-lokasi" class="scroll-mt-24">
                        <div class="flex items-center justify-between mb-1">
                            <label class="lbl !mb-0">Lokasi Tujuan</label>
                            <button type="button" @click="form.lokasi_tujuan.push('')" class="text-xs font-semibold text-sky-600 hover:underline">
                                <i class="fa-solid fa-plus mr-1"></i>Tambah lokasi
                            </button>
                        </div>
                        <div class="space-y-2" :class="fieldClass('lokasi_tujuan')">
                            <template x-for="(l, i) in form.lokasi_tujuan" :key="i">
                                <div class="flex gap-2">
                                    <input type="text" x-model="form.lokasi_tujuan[i]" :id="i === 0 ? 'field-lokasi-input' : null" class="inp" placeholder="cth. Kab. Aceh Selatan">
                                    <button type="button" @click="form.lokasi_tujuan.splice(i, 1)" class="icon-btn hover:!text-red-600 shrink-0" title="Hapus lokasi">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!form.lokasi_tujuan.length">
                                <p class="text-sm text-slate-400 italic">Belum ada lokasi.</p>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="lbl" for="field-tanggal-mulai">Tanggal Berangkat</label>
                            <input id="field-tanggal-mulai" type="date" x-model="form.tanggal_mulai" @change="hitungLama()" :class="fieldClass('tanggal_mulai')" class="inp">
                            <p class="hint" x-text="formatTanggal(form.tanggal_mulai)"></p>
                        </div>
                        <div>
                            <label class="lbl" for="field-tanggal-selesai">Tanggal Kembali</label>
                            <input id="field-tanggal-selesai" type="date" x-model="form.tanggal_selesai" @change="hitungLama()" :class="fieldClass('tanggal_selesai')" class="inp">
                            <p class="hint" x-text="formatTanggal(form.tanggal_selesai)"></p>
                        </div>
                        <div>
                            <label class="lbl" for="field-lama-hari">Lama (hari)</label>
                            <input id="field-lama-hari" type="number" min="1" @wheel.prevent x-model.number="form.lama_hari" :class="fieldClass('lama_hari')" class="inp">
                            <p class="hint" x-show="form.lama_hari" style="display: none;" x-text="form.lama_hari + ' (' + terbilang(form.lama_hari) + ') hari'"></p>
                            <p class="hint !text-amber-700 font-semibold" x-show="lamaTidakCocok()" style="display: none;">
                                <i class="fa-solid fa-triangle-exclamation"></i> Tidak sama dengan selisih tanggal
                            </p>
                        </div>
                    </div>
                    <div>
                        <label class="lbl" for="field-kendaraan">Kendaraan</label>
                        <input id="field-kendaraan" type="text" x-model="form.kendaraan" class="inp" placeholder="cth. Mobil Dinas">
                    </div>
                </section>

                {{-- Anggaran & Info Tambahan Surat Tugas --}}
                <section class="space-y-4">
                    <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-money-check-dollar text-sky-600"></i>
                        <span>Nomor MAK / Anggaran</span>
                    </h2>
                    <div>
                        <label class="lbl" for="field-mak">Nomor MAK</label>
                        <input id="field-mak" type="text" x-model="form.mak" :class="fieldClass('mak')" class="inp font-mono" placeholder="cth. 068.01.WA.5297.EBA.960.187.(B) 524111">
                    </div>

                    <details class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                        <summary class="cursor-pointer text-sm font-bold text-slate-700 flex items-center justify-between select-none">
                            <span>
                                <i class="fa-solid fa-circle-info text-slate-500 mr-1.5"></i>
                                Info Tambahan Surat Tugas (opsional)
                            </span>
                            <span class="text-xs font-normal text-slate-500">Klik bila perlu ubah</span>
                        </summary>
                        <div class="mt-3 pt-3 border-t border-slate-200 space-y-4">
                            <div>
                                <label class="lbl" for="field-tanggal-teks">Tanggal Pelaksanaan (teks asli di surat)</label>
                                <input id="field-tanggal-teks" type="text" x-model="form.tanggal_pelaksanaan_teks" class="inp" placeholder="cth. 2 s.d 5 Desember 2026">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="lbl">Nama Penandatangan Surat Tugas</label>
                                    <input type="text" x-model="form.penandatangan_nama" class="inp">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="lbl">Jabatan Penandatangan Surat Tugas</label>
                                    <input type="text" x-model="form.penandatangan_jabatan" class="inp">
                                </div>
                                <div>
                                    <label class="lbl">NIP Penandatangan ST</label>
                                    <input type="text" x-model="form.penandatangan_nip" class="inp" placeholder="(opsional)">
                                </div>
                            </div>
                        </div>
                    </details>
                </section>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button type="button" @click="setFormStep('spd', true)"
                            class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold shadow-sm transition inline-flex items-center gap-2">
                        <span>Lanjut: 2. SPD (Berangkat)</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                </div> {{-- /formStep === 'surat' --}}

                {{-- ================= LANGKAH FORM 2: SPD BERANGKAT ================= --}}
                <div x-show="formStep === 'spd'" style="display: none;" class="space-y-6">

                {{-- Data Khusus SPD (Diisi Manual) --}}
                <section class="space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-file-pen text-sky-600"></i>
                            <span>Data Khusus SPD (Diisi Manual)</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Variabel khusus dokumen SPD yang tidak tercantum di Surat Tugas.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lbl" for="field-spd-nomor">Nomor SPD</label>
                            <input id="field-spd-nomor" type="text" x-model="spd.nomor" class="inp" placeholder="cth. 240/RT.01/J1/SPD/2026">
                        </div>
                        <div>
                            <label class="lbl" for="field-spd-tanggal">Tanggal Dikeluarkan SPD</label>
                            <input id="field-spd-tanggal" type="date" x-model="spd.tanggal_dikeluarkan" class="inp">
                            <p class="hint" x-text="formatTanggal(spd.tanggal_dikeluarkan)"></p>
                        </div>
                    </div>

                    <div id="field-spd-pejabat" class="grid grid-cols-1 sm:grid-cols-3 gap-4 scroll-mt-24">
                        <div>
                            <label class="lbl" for="field-spd-pejabat-input">Nama Pejabat Penandatangan</label>
                            <input id="field-spd-pejabat-input" type="text" x-model="spd.pejabat_nama" class="inp" placeholder="cth. Juni Mahzur, S.Sos., M.Si.">
                        </div>
                        <div>
                            <label class="lbl" for="field-spd-nip">NIP Pejabat</label>
                            <input id="field-spd-nip" type="text" x-model="spd.pejabat_nip" class="inp" placeholder="cth. 19780625 200901 1 002">
                        </div>
                        <div>
                            <label class="lbl" for="field-spd-jabatan">Jabatan Pejabat</label>
                            <input id="field-spd-jabatan" type="text" x-model="spd.pejabat_jabatan" class="inp" placeholder="Pejabat Pembuat Komitmen">
                        </div>
                    </div>

                    {{-- Pengikut --}}
                    <div id="field-pengikut" class="space-y-2.5 pt-1 scroll-mt-24">
                        <div class="flex items-center justify-between">
                            <label class="lbl !mb-0">Pengikut <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <button type="button" @click="addPengikut()"
                                    class="text-xs px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Pengikut
                            </button>
                        </div>

                        <template x-if="!spd.pengikut.length">
                            <p class="text-xs text-slate-400 italic px-3 py-2.5 rounded-xl border border-dashed border-slate-200">
                                Tidak ada pengikut (opsional). Klik "+ Tambah Pengikut" bila ada.
                            </p>
                        </template>

                        <template x-for="(pg, idx) in spd.pengikut" :key="idx">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-600" x-text="'Pengikut #' + (idx + 1)"></span>
                                    <button type="button" @click="spd.pengikut.splice(idx, 1)"
                                            class="icon-btn hover:!text-red-600 hover:!bg-red-50" title="Hapus pengikut">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="lbl">Nama</label>
                                        <input type="text" x-model="pg.nama" :id="idx === 0 ? 'field-pengikut-input' : null" class="inp" placeholder="Nama pengikut">
                                    </div>
                                    <div>
                                        <label class="lbl">Tanggal Lahir</label>
                                        <input type="date" x-model="pg.tanggal_lahir" class="inp">
                                    </div>
                                    <div>
                                        <label class="lbl">Keterangan</label>
                                        <input type="text" x-model="pg.keterangan" class="inp" placeholder="cth. Istri / Anak / -">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Cetak Cepat Berkas Berangkat --}}
                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-sky-900">
                            <div class="font-bold">Siap cetak berkas berangkat?</div>
                            <div>Langsung unduh SPD Depan &amp; SPD Belakang Kosong di sini.</div>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <button type="button"
                                    @click="downloadPdf(@js(route('sppd.pdf.spd')), 'spd', true, true)"
                                    :disabled="!canDownloadPdf || downloadingSlug === 'spd'"
                                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5"
                                    :class="canDownloadPdf && downloadingSlug !== 'spd' ? 'bg-sky-600 text-white hover:bg-sky-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                <i class="fa-solid" :class="downloadingSlug === 'spd' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                                <span>Unduh SPD Depan</span>
                            </button>
                            <button type="button"
                                    @click="downloadPdf(@js(route('sppd.pdf.spd-belakang-kosong')), 'spd-belakang-kosong', false, false)"
                                    :disabled="downloadingSlug === 'spd-belakang-kosong'"
                                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm">
                                <i class="fa-solid" :class="downloadingSlug === 'spd-belakang-kosong' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                                <span>Unduh Kosong</span>
                            </button>
                        </div>
                    </div>
                </section>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="setFormStep('surat', false)"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>1. Data Surat</span>
                    </button>
                    <button type="button" @click="setFormStep('belakang', true)"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition inline-flex items-center gap-2">
                        <span>Lanjut: 3. Rute Pulang</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                </div> {{-- /formStep === 'spd' --}}

                {{-- ================= LANGKAH FORM 3: RUTE PULANG (SPD BELAKANG) ================= --}}
                <div x-show="formStep === 'belakang'" style="display: none;" class="space-y-6">

                {{-- Data SPD Halaman Belakang (Rute & Pejabat Tujuan) --}}
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div>
                            <h2 class="font-bold text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-print text-indigo-600"></i>
                                <span>Data SPD Halaman Belakang (Rute &amp; Pejabat Tujuan)</span>
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Digunakan untuk cetak <strong>Isi Timpa (Pulang)</strong> agar pas di atas kertas kosong yang sudah ditandatangani.
                            </p>
                        </div>
                        <button type="button" @click="syncBelakangFromSuratTugas(true)"
                                class="text-xs px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-semibold transition shrink-0">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i> Sinkron dari Surat Tugas
                        </button>
                    </div>

                    {{-- Blok I & VI --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lbl" for="field-belakang-ke">Blok I — Berangkat Ke</label>
                            <input id="field-belakang-ke" type="text" x-model="spd_belakang.berangkat_ke" class="inp" placeholder="cth. Kab. Aceh Selatan">
                        </div>
                        <div>
                            <label class="lbl" for="field-belakang-tgl">Blok I — Pada Tanggal Berangkat</label>
                            <input id="field-belakang-tgl" type="date" x-model="spd_belakang.berangkat_tanggal" class="inp">
                            <p class="hint" x-text="formatTanggal(spd_belakang.berangkat_tanggal)"></p>
                        </div>
                        <div>
                            <label class="lbl" for="field-belakang-kembali">Blok VI — Tanggal Tiba Kembali</label>
                            <input id="field-belakang-kembali" type="date" x-model="spd_belakang.tiba_kembali_tanggal" class="inp">
                            <p class="hint" x-text="formatTanggal(spd_belakang.tiba_kembali_tanggal)"></p>
                        </div>
                        <div>
                            <label class="lbl" for="field-belakang-instansi">Keterangan Tempat Kedudukan</label>
                            <input id="field-belakang-instansi" type="text" x-model="spd_belakang.instansi_kedudukan" class="inp" placeholder="(Perw. BKKBN Provinsi Aceh)">
                        </div>
                    </div>

                    {{-- Blok II - V (Persinggahan / Tujuan) --}}
                    <div class="space-y-3 pt-1">
                        <div class="flex items-center justify-between">
                            <label class="lbl !mb-0">Persinggahan / Tujuan (Blok II s/d V, maks. 4)</label>
                            <button type="button"
                                    @click="addBelakangStop()"
                                    x-show="spd_belakang.stops.length < 4"
                                    class="text-xs px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Tujuan
                            </button>
                        </div>

                        <template x-if="!spd_belakang.stops.length">
                            <p class="text-xs text-slate-400 italic px-3 py-2.5 rounded-xl border border-dashed border-slate-200">
                                Belum ada persinggahan. Klik "+ Tambah Tujuan" atau "Sinkron dari Surat Tugas".
                            </p>
                        </template>

                        <template x-for="(stop, sIdx) in spd_belakang.stops" :key="sIdx">
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                                <div class="flex items-center justify-between pb-2 border-b border-slate-200/70">
                                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-700"
                                          x-text="'Blok ' + (['II', 'III', 'IV', 'V'][sIdx] || (sIdx + 2)) + ' — Tujuan #' + (sIdx + 1)"></span>
                                    <button type="button" @click="removeBelakangStop(sIdx)"
                                            class="icon-btn hover:!text-red-600 hover:!bg-red-50" title="Hapus tujuan">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="lbl">Tiba di</label>
                                        <input type="text" x-model="stop.tiba_di" :id="'stop-' + sIdx + '-tiba-di'" class="inp" placeholder="cth. Aceh Selatan">
                                    </div>
                                    <div>
                                        <label class="lbl">Pada Tanggal (Tiba)</label>
                                        <input type="date" x-model="stop.tiba_tanggal" :id="'stop-' + sIdx + '-tiba-tgl'" class="inp">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="lbl">Berangkat dari</label>
                                        <input type="text" x-model="stop.berangkat_dari" :id="'stop-' + sIdx + '-berangkat-dari'" class="inp" placeholder="cth. Aceh Selatan">
                                    </div>
                                    <div>
                                        <label class="lbl">Ke</label>
                                        <input type="text" x-model="stop.berangkat_ke" :id="'stop-' + sIdx + '-berangkat-ke'" class="inp" placeholder="cth. Banda Aceh">
                                    </div>
                                    <div>
                                        <label class="lbl">Pada Tanggal (Berangkat)</label>
                                        <input type="date" x-model="stop.berangkat_tanggal" :id="'stop-' + sIdx + '-berangkat-tgl'" class="inp">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="lbl">Nama Pejabat Tujuan</label>
                                        <input type="text" x-model="stop.pejabat_nama" :id="'stop-' + sIdx + '-pejabat'" class="inp" placeholder="cth. Cut Harnailis, SP">
                                    </div>
                                    <div>
                                        <label class="lbl">NIP Pejabat Tujuan</label>
                                        <input type="text" x-model="stop.pejabat_nip" class="inp" placeholder="cth. 19710912 200112 2 001">
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                                        <input type="checkbox" x-model="stop.pejabat_berangkat_berbeda" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>Pejabat penandatangan kolom kanan (Berangkat) berbeda</span>
                                    </label>
                                </div>

                                <div x-show="stop.pejabat_berangkat_berbeda" style="display: none;" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label class="lbl">Nama Pejabat (Kolom Berangkat)</label>
                                        <input type="text" x-model="stop.pejabat_berangkat_nama" class="inp" placeholder="Nama pejabat kolom kanan">
                                    </div>
                                    <div>
                                        <label class="lbl">NIP Pejabat (Kolom Berangkat)</label>
                                        <input type="text" x-model="stop.pejabat_berangkat_nip" class="inp" placeholder="NIP pejabat kolom kanan">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-indigo-950">
                            <div class="font-bold">Siap cetak timpa halaman belakang?</div>
                            <div>Masukkan kertas SPD Belakang yang sudah bertanda tangan ke printer, lalu unduh.</div>
                        </div>
                        <button type="button"
                                @click="downloadPdf(@js(route('sppd.pdf.spd-belakang-isi')), 'spd-belakang-isi', false, false)"
                                :disabled="downloadingSlug === 'spd-belakang-isi'"
                                class="px-4 py-2 rounded-lg text-xs font-bold transition inline-flex items-center justify-center gap-1.5 bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm shrink-0">
                            <i class="fa-solid" :class="downloadingSlug === 'spd-belakang-isi' ? 'fa-spinner fa-spin' : 'fa-print'"></i>
                            <span>Unduh Isi Timpa</span>
                        </button>
                    </div>
                </section>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="setFormStep('spd', true)"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>2. SPD (Berangkat)</span>
                    </button>
                    <button type="button" @click="setFormStep('biaya', true)"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition inline-flex items-center gap-2">
                        <span>Lanjut: 4. Biaya &amp; Kwitansi</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                </div> {{-- /formStep === 'belakang' --}}

                {{-- ================= LANGKAH FORM 4: RINCIAN BIAYA & KWITANSI ================= --}}
                <div x-show="formStep === 'biaya'" style="display: none;" class="space-y-6">

                {{-- Data Rincian Pembayaran Biaya Perjalanan Dinas --}}
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div>
                            <h2 class="font-bold text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-table-list text-emerald-600"></i>
                                <span>Data Rincian Pembayaran Biaya Perjalanan Dinas</span>
                            </h2>
                            <p class="text-[11px] text-slate-500">Isi biaya transport, uang harian, dan penginapan tiap pegawai. Penandatangan bawah sudah terisi default.</p>
                        </div>
                        <button type="button" @click="syncRincianDaysFromSt()"
                                class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 text-[11px] font-semibold transition">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i> Sinkron Hari dari ST
                        </button>
                    </div>

                    <div id="field-rincian-header" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="lbl">Satuan Kerja</label>
                            <input type="text" x-model="rincian.satuan_kerja" class="inp">
                        </div>
                        <div>
                            <label class="lbl">Program</label>
                            <input type="text" x-model="rincian.program" class="inp">
                        </div>
                    </div>

                    {{-- Rincian biaya per pegawai --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Rincian Biaya Per Pegawai (<span x-text="form.pegawai.length"></span>)</span>
                            <span class="text-xs font-bold text-emerald-700"
                                  x-show="form.pegawai.length > 0"
                                  style="display: none;"
                                  x-text="'Grand Total: Rp ' + formatRupiah(rincianGrandTotal())"></span>
                        </div>

                        <template x-if="!form.pegawai.length">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-500 text-center">
                                Tambahkan minimal 1 pegawai pada bagian Pegawai di atas untuk mengisi rincian pembayaran.
                            </div>
                        </template>

                        <template x-for="(p, idx) in form.pegawai" :key="'rincian-peg-' + idx">
                            <div class="p-3.5 rounded-xl border border-emerald-200/80 bg-emerald-50/20 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 pb-2">
                                    <div class="text-xs font-bold text-slate-800 truncate">
                                        <span class="text-emerald-700" x-text="(idx + 1) + '.'"></span>
                                        <span x-text="p.nama || '(Nama pegawai belum diisi)'"></span>
                                        <span x-show="p.pangkat_golongan" class="text-slate-500 font-normal" x-text="'(' + p.pangkat_golongan + ')'"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="text-xs font-bold text-emerald-700 bg-emerald-100/80 px-2.5 py-0.5 rounded-full"
                                              x-text="'Rp ' + formatRupiah(rincianRowTotal(idx))"></span>
                                        <button type="button"
                                                x-show="form.pegawai.length > 1"
                                                @click="copyRincianToAll(idx)"
                                                title="Salin tarif pegawai ini ke semua pegawai lainnya"
                                                class="px-2 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition">
                                            Salin ke semua
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                                    <div class="sm:col-span-4">
                                        <label class="lbl">Transport (Rp)</label>
                                        <input :id="'rincian-transport-' + idx"
                                               type="number" min="0" step="1000" @wheel.prevent
                                               x-model.number="getRincianItem(idx).transport"
                                               class="inp" placeholder="0">
                                        <p class="hint font-semibold !text-emerald-700"
                                           x-show="Number(getRincianItem(idx).transport || 0) > 0"
                                           style="display: none;"
                                           x-text="'Rp ' + formatRupiah(getRincianItem(idx).transport)"></p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="lbl">Jml Hari</label>
                                        <input type="number" min="0" step="1" @wheel.prevent
                                               x-model.number="getRincianItem(idx).uang_harian_hari"
                                               class="inp" placeholder="4">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="lbl">Uang Harian / Hari</label>
                                        <input type="number" min="0" step="10000" @wheel.prevent
                                               x-model.number="getRincianItem(idx).uang_harian_tarif"
                                               class="inp" placeholder="360000">
                                        <p class="hint font-semibold !text-emerald-700"
                                           x-show="Number(getRincianItem(idx).uang_harian_tarif || 0) > 0"
                                           style="display: none;"
                                           x-text="'Rp ' + formatRupiah(getRincianItem(idx).uang_harian_tarif)"></p>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="lbl">Subtotal Uang Harian</label>
                                        <div class="px-3 py-2.5 rounded-lg bg-white border border-slate-300 text-sm font-bold text-slate-800 text-right min-h-[42px] flex items-center justify-end"
                                             x-text="'Rp ' + formatRupiah(rincianUangHarianTotal(idx))"></div>
                                    </div>
                                </div>

                                {{-- Penginapan per malam --}}
                                <div class="space-y-2 pt-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold text-slate-700">
                                            Biaya Penginapan (<span class="text-emerald-700" x-text="'Subtotal: Rp ' + formatRupiah(rincianPenginapanTotal(idx))"></span>)
                                        </span>
                                        <button type="button" @click="addPenginapanRow(idx)"
                                                class="text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                                            + Tambah Baris Penginapan
                                        </button>
                                    </div>

                                    <template x-for="(pg, pIdx) in getRincianItem(idx).penginapan" :key="'pg-form-' + idx + '-' + pIdx">
                                        <div class="grid grid-cols-12 gap-2 items-start">
                                            <div class="col-span-3">
                                                <div class="relative">
                                                    <input type="number" min="0" step="1" @wheel.prevent
                                                           x-model.number="pg.malam"
                                                           class="inp !pr-10" placeholder="1">
                                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-500">mlm</span>
                                                </div>
                                            </div>
                                            <div class="col-span-5">
                                                <input type="number" min="0" step="10000" @wheel.prevent
                                                       x-model.number="pg.tarif"
                                                       class="inp" placeholder="Tarif / malam (cth. 350000)">
                                                <p class="hint font-semibold !text-emerald-700"
                                                   x-show="Number(pg.tarif || 0) > 0"
                                                   style="display: none;"
                                                   x-text="'Rp ' + formatRupiah(pg.tarif) + ' / mlm'"></p>
                                            </div>
                                            <div class="col-span-3 text-right text-xs sm:text-sm font-bold text-slate-800 truncate pt-2.5"
                                                 x-text="'Rp ' + formatRupiah(Math.round(Number(pg.malam || 0) * Number(pg.tarif || 0)))"></div>
                                            <div class="col-span-1 text-right pt-1">
                                                <button type="button" @click="removePenginapanRow(idx, pIdx)"
                                                        class="icon-btn hover:!text-red-600 hover:!bg-red-50" title="Hapus baris">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Penandatangan bawah (4 kolom default) --}}
                    <details id="field-rincian-ttd" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                        <summary class="cursor-pointer text-xs font-bold text-slate-700 flex items-center justify-between select-none">
                            <span>
                                <i class="fa-solid fa-signature text-emerald-600 mr-1.5"></i>
                                Penandatangan Bawah Rincian Pembayaran (Default Terisi)
                            </span>
                            <span class="text-[11px] font-normal text-slate-500">Klik untuk ubah</span>
                        </summary>
                        <div class="mt-3 pt-3 border-t border-slate-200 space-y-3">
                            <p class="text-[11px] text-slate-500">
                                Kolom 1 (<strong>Menyetujui / PPK</strong>) otomatis mengikuti bagian Pejabat Pembuat Komitmen di atas (<strong x-text="spd.pejabat_nama"></strong>).
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="lbl">Jabatan Kolom 2</label>
                                    <input type="text" x-model="rincian.bendahara_jabatan" class="inp">
                                </div>
                                <div>
                                    <label class="lbl">Nama Bendahara Pengeluaran</label>
                                    <input type="text" x-model="rincian.bendahara_nama" class="inp">
                                </div>
                                <div>
                                    <label class="lbl">NIP Bendahara</label>
                                    <input type="text" x-model="rincian.bendahara_nip" class="inp">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="lbl">Jabatan Kolom 3</label>
                                    <input type="text" x-model="rincian.bpp_jabatan" class="inp">
                                </div>
                                <div>
                                    <label class="lbl">Nama BPP Service Center</label>
                                    <input type="text" x-model="rincian.bpp_nama" class="inp">
                                </div>
                                <div>
                                    <label class="lbl">NIP BPP Service Center</label>
                                    <input type="text" x-model="rincian.bpp_nip" class="inp">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="lbl">Header &amp; Jabatan Kolom 4</label>
                                    <textarea rows="2" x-model="rincian.pelaksana_jabatan" class="inp"></textarea>
                                </div>
                                <div>
                                    <label class="lbl">Nama Pelaksana Kegiatan</label>
                                    <input type="text" x-model="rincian.pelaksana_nama" class="inp">
                                </div>
                                <div>
                                    <label class="lbl">NIP Pelaksana Kegiatan</label>
                                    <input type="text" x-model="rincian.pelaksana_nip" class="inp">
                                </div>
                            </div>
                        </div>
                    </details>

                    {{-- Data Tambahan Kwitansi Per Orang (terhubung otomatis dengan Rincian Pembayaran) --}}
                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/30 p-3.5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-receipt text-amber-600"></i>
                                <span>Data Kwitansi (Per Orang)</span>
                            </span>
                            <span class="text-[11px] text-slate-500">Biaya &amp; pejabat otomatis terhubung dari Rincian Pembayaran</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="lbl">Tanggal Kwitansi / Pembayaran</label>
                                <input id="field-kwitansi-tanggal" type="date" x-model="kwitansi.tanggal" class="inp">
                                <p class="text-[11px] text-slate-400 mt-1">Kosongkan untuk mengikuti Tanggal Kembali Surat Tugas.</p>
                            </div>
                            <div>
                                <label class="lbl">Keterangan Kwitansi (opsional)</label>
                                <input id="field-kwitansi-keterangan" type="text" x-model="kwitansi.keterangan" class="inp"
                                       :placeholder="formatLokasiSpd() || 'Otomatis mengikuti lokasi tujuan'">
                            </div>
                        </div>
                    </div>

                    {{-- Cetak Cepat Rincian Pembayaran & Kwitansi --}}
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-emerald-950">
                            <div class="font-bold">Siap cetak berkas keuangan?</div>
                            <div>Total seluruh pegawai: <strong x-text="'Rp ' + formatRupiah(rincianGrandTotal())"></strong></div>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <button type="button"
                                    @click="downloadPdf(@js(route('sppd.pdf.rincian-pembayaran')), 'rincian-pembayaran', true, false)"
                                    :disabled="!canDownloadPdf || downloadingSlug === 'rincian-pembayaran'"
                                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5"
                                    :class="canDownloadPdf && downloadingSlug !== 'rincian-pembayaran' ? 'bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                <i class="fa-solid" :class="downloadingSlug === 'rincian-pembayaran' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                                <span>Unduh Rincian Pembayaran</span>
                            </button>
                            <button type="button"
                                    @click="downloadPdf(@js(route('sppd.pdf.kwitansi')), 'kwitansi', true, true)"
                                    :disabled="!canDownloadPdf || downloadingSlug === 'kwitansi'"
                                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5"
                                    :class="canDownloadPdf && downloadingSlug !== 'kwitansi' ? 'bg-amber-600 text-white hover:bg-amber-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                <i class="fa-solid" :class="downloadingSlug === 'kwitansi' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                                <span>Unduh Kwitansi</span>
                            </button>
                        </div>
                    </div>
                </section>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="setFormStep('belakang', true)"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>3. Rute Pulang</span>
                    </button>
                    <button type="button" @click="setStage(3)"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition inline-flex items-center gap-2">
                        <span>Lanjut ke Langkah 3: Unduh PDF</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                </div> {{-- /formStep === 'biaya' --}}

                </div> {{-- /p-5 sm:p-6 --}}

                {{-- UTILITAS FOOTER FORM --}}
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 sm:px-6 py-4 bg-slate-50 border-t border-slate-200">
                    <span class="text-xs text-slate-600">
                        <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i>
                        Data tersimpan otomatis sementara di browser ini.
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="confirmReset()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-red-700 border border-red-200 bg-white hover:bg-red-50 transition">
                            <i class="fa-solid fa-rotate-left"></i> Mulai Ulang / Reset Formulir
                        </button>
                        <button type="button" @click="setStage(3)"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                            <span>Lanjut ke Langkah 3: Unduh PDF</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </form>

            {{-- ================= LANGKAH 3: DOKUMEN SPPD (PDF) ================= --}}
            <section id="panel-unduh-pdf" x-show="stage === 3" style="display: none;" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5 scroll-mt-24">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="space-y-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold uppercase tracking-wider">
                            <i class="fa-solid fa-file-arrow-down"></i>
                            Langkah 3 dari 3
                        </span>
                        <h2 class="text-base sm:text-lg font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-file-pdf text-rose-600"></i>
                            <span>Dokumen SPPD (PDF)</span>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500">
                            Pilih berkas sesuai tahap perjalanan dinas (sebelum berangkat atau setelah pulang).
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold"
                              :class="isDataComplete ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'">
                            <i class="fa-solid" :class="isDataComplete ? 'fa-circle-check' : 'fa-circle-info'"></i>
                            <span x-text="isDataComplete ? 'Data lengkap — siap diunduh' : 'Lengkapi data di Langkah 2 terlebih dahulu'"></span>
                        </span>
                        <button type="button" @click="setStage(2)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold shadow-sm transition">
                            <i class="fa-solid fa-arrow-left"></i>
                            <span>Kembali Edit Data</span>
                        </button>
                    </div>
                </div>

                <div class="rounded-xl border border-sky-200 bg-sky-50/70 px-3.5 py-2.5 text-xs text-sky-900 flex items-start gap-2">
                    <i class="fa-solid fa-lightbulb text-sky-600 mt-0.5 shrink-0"></i>
                    <span>Klik <strong>Pratinjau</strong> untuk melihat tampilan kertas di sisi kiri, atau klik langsung pada kertas pratinjau untuk mengedit isiannya.</span>
                </div>

                <div x-show="pdfError" style="display: none;"
                     class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                    <span x-text="pdfError"></span>
                </div>

                @if(count($documents) > 0)
                    @php
                        $docGroups = [
                            [
                                'phase' => 'berangkat',
                                'title' => 'A. Berkas Sebelum Berangkat Dinas',
                                'subtitle' => 'Cetak kedua lembar ini sebelum pegawai berangkat untuk ditandatangani & distempel di tujuan.',
                                'icon' => 'fa-solid fa-plane-departure text-sky-600',
                            ],
                            [
                                'phase' => 'pulang',
                                'title' => 'B. Berkas Setelah Pulang Dinas & Pertanggungjawaban',
                                'subtitle' => 'Cetak setelah perjalanan selesai untuk menimpa lembar kosong & pertanggungjawaban keuangan.',
                                'icon' => 'fa-solid fa-file-invoice-dollar text-emerald-600',
                            ],
                        ];
                    @endphp

                    <div class="space-y-5">
                        @foreach($docGroups as $group)
                            @php
                                $groupDocs = array_values(array_filter($documents, fn ($d) => ($d['phase'] ?? 'berangkat') === $group['phase']));
                            @endphp
                            @if(count($groupDocs) > 0)
                                <div class="space-y-2.5">
                                    <div class="flex flex-col gap-0.5 px-1">
                                        <div class="text-sm font-bold text-slate-800 flex items-center gap-2">
                                            <i class="{{ $group['icon'] }}"></i>
                                            <span>{{ $group['title'] }}</span>
                                        </div>
                                        <p class="text-xs text-slate-500">{{ $group['subtitle'] }}</p>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3">
                                        @foreach($groupDocs as $doc)
                                            @php
                                                $perPegawai = !empty($doc['per_pegawai']);
                                                $requiresPegawai = $perPegawai || !empty($doc['requires_pegawai']);
                                                $previewTabTarget = $doc['preview_tab'] ?? null;
                                            @endphp
                                            <div class="rounded-xl border border-slate-200 p-4 flex flex-col gap-3 hover:border-sky-300 transition bg-slate-50/50">
                                                <div class="flex items-start gap-3 min-w-0">
                                                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                                        <i class="{{ $doc['icon'] ?? 'fa-solid fa-file-pdf' }} text-lg"></i>
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-sm sm:text-base font-bold text-slate-800">{{ $doc['title'] }}</div>
                                                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $doc['description'] }}</p>
                                                        @if($requiresPegawai)
                                                            <p x-show="!canDownloadPdf" class="text-xs text-amber-700 font-semibold mt-1" style="display: none;">
                                                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>Isi minimal 1 nama pegawai untuk mengunduh PDF.
                                                            </p>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if(!empty($doc['ready']) && !empty($doc['route']))
                                                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2.5 border-t border-slate-200/70">
                                                        @if($previewTabTarget)
                                                            <button type="button"
                                                                    @click="previewTab = @js($previewTabTarget); showMobilePreview = true; $nextTick(() => updatePreviewScale())"
                                                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 text-xs font-bold transition whitespace-nowrap">
                                                                <i class="fa-solid fa-eye text-[11px]"></i>
                                                                <span>Pratinjau</span>
                                                            </button>
                                                        @endif
                                                        @if($perPegawai)
                                                            <select x-show="validPegawai.length > 1"
                                                                    x-model="selectedPegawaiIndex"
                                                                    style="display: none;"
                                                                    class="inp !w-auto max-w-full sm:max-w-[230px] !py-2 !min-h-[38px] !text-xs font-semibold">
                                                                <option value="" x-text="'Semua Pegawai (' + validPegawai.length + ' hal.)'"></option>
                                                                <template x-for="(p, idx) in validPegawai" :key="idx">
                                                                    <option :value="String(idx)" x-text="(idx + 1) + '. ' + p.nama"></option>
                                                                </template>
                                                            </select>

                                                            <button type="button"
                                                                    @click="downloadPdf(@js(route($doc['route'])), @js($doc['slug']), true, true)"
                                                                    :disabled="!canDownloadPdf || downloadingSlug === @js($doc['slug'])"
                                                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-xs font-bold transition whitespace-nowrap"
                                                                    :class="canDownloadPdf && downloadingSlug !== @js($doc['slug']) ? 'bg-sky-600 text-white hover:bg-sky-700 shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                                                <i class="fa-solid" :class="downloadingSlug === @js($doc['slug']) ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                                                                <span x-text="downloadingSlug === @js($doc['slug']) ? 'Membuat PDF...' : 'Unduh PDF'">Unduh PDF</span>
                                                            </button>
                                                        @else
                                                            <button type="button"
                                                                    @click="downloadPdf(@js(route($doc['route'])), @js($doc['slug']), {{ $requiresPegawai ? 'true' : 'false' }}, false)"
                                                                    :disabled="({{ $requiresPegawai ? '!canDownloadPdf' : 'false' }}) || downloadingSlug === @js($doc['slug'])"
                                                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-xs font-bold transition whitespace-nowrap"
                                                                    :class="({{ $requiresPegawai ? 'canDownloadPdf' : 'true' }}) && downloadingSlug !== @js($doc['slug']) ? '{{ ($doc['slug'] ?? '') === 'rincian-pembayaran' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700' }} text-white shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                                                <i class="fa-solid" :class="downloadingSlug === @js($doc['slug']) ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                                                                <span x-text="downloadingSlug === @js($doc['slug']) ? 'Membuat PDF...' : 'Unduh PDF'">Unduh PDF</span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="inline-flex items-center justify-center px-3 py-2 rounded-lg bg-slate-100 text-slate-500 text-xs font-semibold shrink-0">
                                                        Segera tersedia
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-6 text-center space-y-2">
                        <div class="w-11 h-11 mx-auto rounded-full bg-white border border-slate-200 text-slate-400 flex items-center justify-center shadow-sm">
                            <i class="fa-solid fa-file-export text-lg"></i>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">Format dokumen PDF SPPD belum ditambahkan</p>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            Setelah format SPPD diberikan, daftar dokumen PDF siap unduh akan tampil di sini menggunakan data formulir di atas.
                        </p>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" @click="setStage(2)"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold shadow-sm transition">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Kembali Edit Data</span>
                    </button>
                    <button type="button" @click="confirmReset()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-red-700 border border-red-200 bg-white hover:bg-red-50 transition">
                        <i class="fa-solid fa-rotate-left"></i> Mulai Ulang / Reset Formulir
                    </button>
                </div>
            </section>
        </div>
    </div>
    </div>

    {{-- ================= MODAL PRATINJAU UKURAN PENUH ================= --}}
    <div x-show="zoomPreview"
         x-transition.opacity.duration.150ms
         style="display: none;"
         class="fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-sm flex flex-col">
        <div class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="font-bold text-slate-800 text-sm sm:text-base flex items-center gap-2">
                    <i class="fa-solid fa-file-lines text-sky-600"></i>
                    <span x-text="previewTab === 'kwitansi' ? 'Pratinjau Kwitansi / Rincian Biaya Per Orang (Ukuran Penuh)' : (previewTab === 'rincian_pembayaran' ? 'Pratinjau Daftar Rincian Pembayaran (Ukuran Penuh)' : (previewTab === 'spd_belakang' ? 'Pratinjau SPD Halaman Belakang (Ukuran Penuh)' : 'Pratinjau Dokumen SPD (Ukuran Penuh)'))"></span>
                </span>
                <div x-show="(previewTab === 'spd' || previewTab === 'kwitansi') && form.pegawai.length > 1" style="display: none;"
                     class="inline-flex items-center gap-1 bg-slate-100 border border-slate-200 rounded-lg px-2 py-1 text-xs">
                    <button type="button" @click="stepPreviewPegawai(-1)" class="w-6 h-6 rounded hover:bg-white flex items-center justify-center text-slate-600">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    </button>
                    <span class="font-semibold text-slate-700 px-1"
                          x-text="'Pegawai ' + (previewPegawaiIndex + 1) + ' / ' + form.pegawai.length"></span>
                    <button type="button" @click="stepPreviewPegawai(1)" class="w-6 h-6 rounded hover:bg-white flex items-center justify-center text-slate-600">
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>
                </div>
                <div x-show="previewTab === 'spd_belakang'" style="display: none;"
                     class="inline-flex items-center gap-1 bg-slate-100 border border-slate-200 rounded-lg p-0.5 text-xs">
                    <button type="button" @click="belakangPreviewMode = 'gabungan'"
                            class="px-2.5 py-1 rounded-md font-semibold transition"
                            :class="belakangPreviewMode === 'gabungan' ? 'bg-indigo-600 text-white' : 'text-slate-600'">Gabungan</button>
                    <button type="button" @click="belakangPreviewMode = 'kosong'"
                            class="px-2.5 py-1 rounded-md font-semibold transition"
                            :class="belakangPreviewMode === 'kosong' ? 'bg-indigo-600 text-white' : 'text-slate-600'">Kosong</button>
                    <button type="button" @click="belakangPreviewMode = 'isi'"
                            class="px-2.5 py-1 rounded-md font-semibold transition"
                            :class="belakangPreviewMode === 'isi' ? 'bg-indigo-600 text-white' : 'text-slate-600'">Isi Timpa</button>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button"
                        x-show="previewTab === 'spd'"
                        @click="downloadPdf(@js(route('sppd.pdf.spd')), 'spd', true)"
                        :disabled="!canDownloadPdf || downloadingSlug === 'spd'"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                        :class="canDownloadPdf && downloadingSlug !== 'spd' ? 'bg-sky-600 text-white hover:bg-sky-700' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                    <i class="fa-solid" :class="downloadingSlug === 'spd' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                    <span>Unduh PDF</span>
                </button>
                <button type="button"
                        x-show="previewTab === 'spd_belakang'"
                        style="display: none;"
                        @click="belakangPreviewMode === 'kosong' ? downloadPdf(@js(route('sppd.pdf.spd-belakang-kosong')), 'spd-belakang-kosong', false) : downloadPdf(@js(route('sppd.pdf.spd-belakang-isi')), 'spd-belakang-isi', false)"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 bg-indigo-600 text-white hover:bg-indigo-700">
                    <i class="fa-solid fa-download"></i>
                    <span x-text="belakangPreviewMode === 'kosong' ? 'Unduh Kosong' : 'Unduh Isi Timpa'"></span>
                </button>
                <button type="button"
                        x-show="previewTab === 'rincian_pembayaran'"
                        style="display: none;"
                        @click="downloadPdf(@js(route('sppd.pdf.rincian-pembayaran')), 'rincian-pembayaran', true, false)"
                        :disabled="!canDownloadPdf || downloadingSlug === 'rincian-pembayaran'"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                        :class="canDownloadPdf && downloadingSlug !== 'rincian-pembayaran' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                    <i class="fa-solid" :class="downloadingSlug === 'rincian-pembayaran' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                    <span>Unduh PDF</span>
                </button>
                <button type="button"
                        x-show="previewTab === 'kwitansi'"
                        style="display: none;"
                        @click="downloadPdf(@js(route('sppd.pdf.kwitansi')), 'kwitansi', true, true)"
                        :disabled="!canDownloadPdf || downloadingSlug === 'kwitansi'"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                        :class="canDownloadPdf && downloadingSlug !== 'kwitansi' ? 'bg-amber-600 text-white hover:bg-amber-700' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                    <i class="fa-solid" :class="downloadingSlug === 'kwitansi' ? 'fa-spinner fa-spin' : 'fa-download'"></i>
                    <span>Unduh PDF</span>
                </button>
                <button type="button"
                        @click="zoomPreview = false"
                        class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                    <i class="fa-solid fa-xmark mr-1"></i> Tutup
                </button>
            </div>
        </div>

        <div class="flex-1 overflow-auto p-4 sm:p-8 flex justify-center" @click.self="zoomPreview = false">
            <div class="shrink-0">
                <div x-show="previewTab === 'spd'">
                    @include('sppd.partials.spd-preview-paper', ['isModal' => true])
                </div>
                <div x-show="previewTab === 'spd_belakang'" style="display: none;">
                    @include('sppd.partials.spd-belakang-preview-paper', ['isModal' => true])
                </div>
                <div x-show="previewTab === 'rincian_pembayaran'" style="display: none;">
                    @include('sppd.partials.rincian-pembayaran-preview-paper', ['isModal' => true])
                </div>
                <div x-show="previewTab === 'kwitansi'" style="display: none;">
                    @include('sppd.partials.kwitansi-preview-paper', ['isModal' => true])
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    [x-cloak] { display: none !important; }
    .lbl { display: block; font-size: .875rem; font-weight: 600; color: #334155; margin-bottom: .35rem; }
    .inp { width: 100%; border: 1px solid #94a3b8; border-radius: .65rem; padding: .6rem .85rem; min-height: 42px; font-size: .95rem; color: #0f172a; background: #fff; outline: none; transition: box-shadow .15s, border-color .15s; }
    .inp:focus { border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,.18); }
    .inp-missing { border-color: #d97706 !important; background: #fffbeb !important; }
    .hint { font-size: .8rem; color: #475569; margin-top: .25rem; min-height: 1em; }
    .icon-btn { width: 2.35rem; height: 2.35rem; display: inline-flex; align-items: center; justify-content: center; border-radius: .55rem; color: #475569; font-size: .85rem; transition: background .15s, color .15s; }
    .icon-btn:hover { background: #e2e8f0; color: #0f172a; }

    /* Live WYSIWYG SPD Preview Table */
    .spd-main-table { width: 100%; border: 1px solid #000; border-collapse: collapse; }
    .spd-main-table > tbody > tr > td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; font-size: 9pt; line-height: 1.32; }
    .spd-no { width: 24px; text-align: center; }
    .spd-lbl { width: 41%; }
    .spd-sub-table { width: 100%; border-collapse: collapse; }
    .spd-sub-table td { border: none !important; padding: 1.5px 0 !important; vertical-align: top !important; font-size: 9pt; line-height: 1.3; }
    .spd-sub-key { width: 16px; white-space: nowrap; }
    .spd-pengikut-table { width: 100%; border-collapse: collapse; }
    .spd-pengikut-table td { border: none; padding: 2px 6px; font-size: 8.8pt; line-height: 1.25; vertical-align: top; }
    .spd-pengikut-head td { border-bottom: 1px solid #000; padding-top: 4px; padding-bottom: 4px; }
    .spd-editable { cursor: pointer; transition: background-color .15s ease; }
    .spd-editable:hover { background-color: rgba(224, 242, 254, 0.7); }
    .spd-placeholder { color: #94a3b8; font-style: italic; }
</style>

<script>
    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    /**
     * Susun teks PDF menjadi baris berdasarkan posisi (x, y), dengan segmen
     * terpisah jika ada jarak lebar / kolom tabel. Hasil: [{y, segs:[{x, text}]}]
     */
    function buildPdfLines(items, pageHeight, offsetY) {
        const toks = [];
        for (const it of items) {
            if (!it.str || !it.str.trim()) continue;
            const t = it.transform;
            const h = Math.abs(it.height || t[3] || 10);
            toks.push({ x: t[4], y: offsetY + (pageHeight - t[5]), w: it.width || 0, h, s: it.str });
        }
        toks.sort((a, b) => a.y - b.y || a.x - b.x);
        const lines = [];
        for (const tk of toks) {
            let line = lines.find(l => Math.abs(l.y - tk.y) <= Math.max(2, tk.h * 0.35));
            if (!line) { line = { y: tk.y, toks: [] }; lines.push(line); }
            line.toks.push(tk);
        }
        lines.sort((a, b) => a.y - b.y);

        const colCount = {};
        for (const l of lines) {
            l.toks.sort((a, b) => a.x - b.x);
            let prevEnd = -1e9;
            for (const tk of l.toks) {
                if (tk.x - prevEnd > Math.max(14, tk.h * 1.5)) {
                    const k = Math.round(tk.x / 3);
                    colCount[k] = (colCount[k] || 0) + 1;
                }
                prevEnd = tk.x + tk.w;
            }
        }
        const isColumn = x => { const k = Math.round(x / 3); return ((colCount[k - 1] || 0) + (colCount[k] || 0) + (colCount[k + 1] || 0)) >= 2; };

        return lines.map(l => {
            const segs = [];
            let cur = null, prevEnd = 0;
            for (const tk of l.toks) {
                const gap = tk.x - prevEnd;
                if (!cur || gap > Math.max(14, tk.h * 1.5) || (gap > tk.h * 0.15 && isColumn(tk.x))) {
                    cur = { x: Math.round(tk.x), text: tk.s };
                    segs.push(cur);
                } else {
                    cur.text += (gap > tk.h * 0.15 && !/\s$/.test(cur.text) && !/^\s/.test(tk.s) ? ' ' : '') + tk.s;
                }
                prevEnd = tk.x + tk.w;
            }
            segs.forEach(s => s.text = s.text.replace(/\s+/g, ' ').trim());
            return { y: Math.round(l.y), segs: segs.filter(s => s.text) };
        });
    }

    function sppdWorkspace() {
        const emptyForm = () => ({
            nomor_surat: '',
            pegawai: [],
            maksud_tujuan: '',
            lokasi_tujuan: [],
            tanggal_mulai: '',
            tanggal_selesai: '',
            tanggal_pelaksanaan_teks: '',
            lama_hari: '',
            kendaraan: '',
            mak: '',
            tempat_dikeluarkan: '',
            tanggal_dikeluarkan: '',
            penandatangan_jabatan: '',
            penandatangan_nama: '',
            penandatangan_nip: '',
        });

        @php
            $ppkDefaults = $defaultPpk ?? [
                'jabatan' => 'Pejabat Pembuat Komitmen',
                'nama' => 'Juni Mahzur, S.Sos., M.Si.',
                'nip' => '19780625 200901 1 002',
            ];
        @endphp
        const DEFAULT_PPK = @json($ppkDefaults);

        const emptySpd = () => ({
            nomor: '',
            tanggal_dikeluarkan: '',
            pejabat_jabatan: DEFAULT_PPK.jabatan || 'Pejabat Pembuat Komitmen',
            pejabat_nama: DEFAULT_PPK.nama || '',
            pejabat_nip: DEFAULT_PPK.nip || '',
            pengikut: [],
        });

        const emptyBelakangStop = () => ({
            tiba_di: '',
            tiba_tanggal: '',
            berangkat_dari: '',
            berangkat_ke: '',
            berangkat_tanggal: '',
            pejabat_nama: '',
            pejabat_nip: '',
            pejabat_berangkat_berbeda: false,
            pejabat_berangkat_nama: '',
            pejabat_berangkat_nip: '',
        });

        const emptyBelakang = () => ({
            berangkat_ke: '',
            berangkat_tanggal: '',
            tiba_kembali_tanggal: '',
            instansi_kedudukan: '(Perw. BKKBN Provinsi Aceh)',
            stops: [],
        });

        @php
            $rincianDefaults = $defaultRincian ?? [
                'satuan_kerja' => 'Perwakilan Badan Kependudukan dan Keluarga Berencana Nasional Provinsi Aceh',
                'program' => 'Program Dukungan Manajemen',
                'bendahara_jabatan' => 'Bendahara Pengeluaran',
                'bendahara_nama' => 'Nasruddin, SE',
                'bendahara_nip' => '19770214 201409 1 001',
                'bpp_jabatan' => 'BPP Service Center',
                'bpp_nama' => 'Agus Munandar, S.E.',
                'bpp_nip' => '19920825 202203 1 006',
                'pelaksana_label' => 'Pelaksana Kegiatan',
                'pelaksana_jabatan' => "Ketua Tim Kerja Perencanaan\ndan Keuangan",
                'pelaksana_nama' => 'Husni Thamrin, S.E., M.M.',
                'pelaksana_nip' => '19680811 199312 1 001',
            ];
        @endphp
        const DEFAULT_RINCIAN = @json($rincianDefaults);

        const emptyRincianItem = (defaultHari = '') => ({
            transport: 0,
            uang_harian_hari: defaultHari,
            uang_harian_tarif: 0,
            penginapan: [],
        });

        const emptyRincian = () => ({
            satuan_kerja: DEFAULT_RINCIAN.satuan_kerja || '',
            program: DEFAULT_RINCIAN.program || '',
            bendahara_jabatan: DEFAULT_RINCIAN.bendahara_jabatan || 'Bendahara Pengeluaran',
            bendahara_nama: DEFAULT_RINCIAN.bendahara_nama || '',
            bendahara_nip: DEFAULT_RINCIAN.bendahara_nip || '',
            bpp_jabatan: DEFAULT_RINCIAN.bpp_jabatan || 'BPP Service Center',
            bpp_nama: DEFAULT_RINCIAN.bpp_nama || '',
            bpp_nip: DEFAULT_RINCIAN.bpp_nip || '',
            pelaksana_label: DEFAULT_RINCIAN.pelaksana_label || 'Pelaksana Kegiatan',
            pelaksana_jabatan: DEFAULT_RINCIAN.pelaksana_jabatan || '',
            pelaksana_nama: DEFAULT_RINCIAN.pelaksana_nama || '',
            pelaksana_nip: DEFAULT_RINCIAN.pelaksana_nip || '',
            items: [],
        });

        const emptyKwitansi = () => ({
            tanggal: '',
            keterangan: '',
        });

        const LABELS = {
            nomor_surat: 'Nomor surat', pegawai: 'Pegawai', maksud_tujuan: 'Maksud/tujuan',
            lokasi_tujuan: 'Lokasi tujuan', tanggal_mulai: 'Tanggal berangkat', tanggal_selesai: 'Tanggal kembali',
            lama_hari: 'Lama hari', mak: 'Nomor MAK', tempat_dikeluarkan: 'Tempat dikeluarkan',
            tanggal_dikeluarkan: 'Tanggal dikeluarkan',
        };
        const KEY_LIST = Object.keys(LABELS);

        const MONTHS_ID = [
            '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        const DRAFT_KEY = 'sppd_draft_v1';

        return {
            form: emptyForm(),
            spd: emptySpd(),
            spd_belakang: emptyBelakang(),
            rincian: emptyRincian(),
            kwitansi: emptyKwitansi(),
            selectedPegawaiIndex: '',
            previewPegawaiIndex: 0,
            previewTab: 'spd',
            formStep: 'surat',
            belakangPreviewMode: 'gabungan',
            previewScale: 0.62,
            zoomPreview: false,
            showMobilePreview: false,
            downloadingSlug: null,
            pdfError: '',
            file: null,
            previewUrl: null,
            isPdf: false,
            lines: [],
            pageImages: [],
            dragging: false,
            loading: false,
            loadingText: '',
            error: '',
            method: null,
            notes: [],
            extracted: false,
            stage: 1,
            hasSavedDraft: false,
            lastSavedLabel: '',
            _saveTimer: null,
            _resizeObserver: null,

            init() {
                try {
                    const raw = localStorage.getItem(DRAFT_KEY);
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        const hasContent = parsed && parsed.form && (
                            parsed.form.nomor_surat
                            || (Array.isArray(parsed.form.pegawai) && parsed.form.pegawai.length > 0)
                            || parsed.form.maksud_tujuan
                            || (parsed.spd && parsed.spd.nomor)
                        );
                        if (hasContent) {
                            this.hasSavedDraft = true;
                        }
                    }
                } catch (e) {}

                ['form', 'spd', 'spd_belakang', 'rincian', 'kwitansi'].forEach(key => {
                    this.$watch(key, () => this.scheduleSaveDraft());
                });

                this.$watch('stage', val => {
                    if (val >= 2) this.$nextTick(() => this.updatePreviewScale());
                });
                this.$watch('previewTab', () => {
                    this.$nextTick(() => this.updatePreviewScale());
                });
                this.$nextTick(() => {
                    this.updatePreviewScale();
                    const vp = this.$refs.previewViewport;
                    if (vp && typeof ResizeObserver !== 'undefined') {
                        this._resizeObserver = new ResizeObserver(() => this.updatePreviewScale());
                        this._resizeObserver.observe(vp);
                    }
                });
            },

            setStage(step, scrollTop = true) {
                this.stage = step;
                if (step >= 2) {
                    this.$nextTick(() => this.updatePreviewScale());
                }
                if (scrollTop) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            },

            setFormStep(step, syncPreview = true) {
                this.formStep = step;
                if (syncPreview) {
                    if (step === 'spd') {
                        this.previewTab = 'spd';
                    } else if (step === 'belakang') {
                        this.previewTab = 'spd_belakang';
                    } else if (step === 'biaya' && this.previewTab !== 'kwitansi') {
                        this.previewTab = 'rincian_pembayaran';
                    }
                }
                this.$nextTick(() => this.updatePreviewScale());
            },

            scheduleSaveDraft() {
                if (this.stage < 2) return;
                clearTimeout(this._saveTimer);
                this._saveTimer = setTimeout(() => {
                    try {
                        const payload = {
                            form: this.form,
                            spd: this.spd,
                            spd_belakang: this.spd_belakang,
                            rincian: this.rincian,
                            kwitansi: this.kwitansi,
                        };
                        localStorage.setItem(DRAFT_KEY, JSON.stringify(payload));
                        this.hasSavedDraft = true;
                        const now = new Date();
                        const hh = String(now.getHours()).padStart(2, '0');
                        const mm = String(now.getMinutes()).padStart(2, '0');
                        this.lastSavedLabel = 'Tersimpan ' + hh + '.' + mm;
                    } catch (e) {}
                }, 400);
            },

            restoreDraft() {
                try {
                    const raw = localStorage.getItem(DRAFT_KEY);
                    if (!raw) return;
                    const parsed = JSON.parse(raw);
                    if (parsed.form) this.form = { ...emptyForm(), ...parsed.form };
                    if (parsed.spd) this.spd = { ...emptySpd(), ...parsed.spd };
                    if (parsed.spd_belakang) this.spd_belakang = { ...emptyBelakang(), ...parsed.spd_belakang };
                    if (parsed.rincian) this.rincian = { ...emptyRincian(), ...parsed.rincian };
                    if (parsed.kwitansi) this.kwitansi = { ...emptyKwitansi(), ...parsed.kwitansi };
                    this.syncRincianItemsWithPegawai(false);
                    this.stage = 2;
                    this.formStep = 'surat';
                    this.lastSavedLabel = 'Draf dipulihkan';
                    this.$nextTick(() => this.updatePreviewScale());
                } catch (e) {}
            },

            clearDraft(askConfirm = false) {
                if (askConfirm && !window.confirm('Hapus draf isian terakhir yang tersimpan?')) {
                    return;
                }
                try {
                    localStorage.removeItem(DRAFT_KEY);
                } catch (e) {}
                this.hasSavedDraft = false;
                this.lastSavedLabel = '';
            },

            get previewPaperWidth() {
                return this.previewTab === 'rincian_pembayaran' ? 1123 : 794;
            },

            get previewPaperHeight() {
                return this.previewTab === 'rincian_pembayaran' ? 794 : 1123;
            },

            openWorkspace() {
                this.setStage(2);
            },

            updatePreviewScale() {
                const vp = this.$refs.previewViewport;
                if (!vp) return;
                const w = vp.clientWidth;
                if (w > 0) {
                    this.previewScale = Math.min(1, Math.max(0.28, w / this.previewPaperWidth));
                }
            },

            get validPegawai() {
                return (this.form.pegawai || []).filter(p => p && String(p.nama || '').trim());
            },

            get activePreviewPegawai() {
                const list = this.form.pegawai || [];
                if (!list.length) {
                    return { nama: '', nip: '', jabatan: '', pangkat_golongan: '' };
                }
                const idx = Math.min(Math.max(0, this.previewPegawaiIndex), list.length - 1);
                return list[idx];
            },

            selectPreviewPegawai(i) {
                const list = this.form.pegawai || [];
                if (i >= 0 && i < list.length) {
                    this.previewPegawaiIndex = i;
                }
            },

            stepPreviewPegawai(delta) {
                const count = (this.form.pegawai || []).length;
                if (count <= 1) return;
                this.previewPegawaiIndex = (this.previewPegawaiIndex + delta + count) % count;
            },

            get canDownloadPdf() {
                return this.validPegawai.length > 0;
            },

            get filledKeyCount() {
                return KEY_LIST.filter(k => !this.isEmpty(k)).length;
            },

            get isDataComplete() {
                return this.filledKeyCount === KEY_LIST.length;
            },

            get missingNow() {
                if (!this.extracted) return [];
                return KEY_LIST.filter(k => this.isEmpty(k)).map(k => LABELS[k]);
            },

            get tempatBerangkatSpd() {
                const t = String(this.form.tempat_dikeluarkan || '').trim();
                if (!t || t.toLowerCase() === 'banda aceh') return 'Kota Banda Aceh';
                return t;
            },

            get tahunAnggaranSpd() {
                const candidates = [this.spd.tanggal_dikeluarkan, this.form.tanggal_mulai, this.form.tanggal_dikeluarkan];
                for (const c of candidates) {
                    const m = String(c || '').trim().match(/^(\d{4})-\d{2}-\d{2}$/);
                    if (m) return m[1];
                }
                return String(new Date().getFullYear());
            },

            get keteranganLainSpd() {
                const no = String(this.form.nomor_surat || '').trim();
                const tgl = this.formatTanggalSpd(this.form.tanggal_dikeluarkan);
                if (!no && !tgl) return '-';
                return 'Nomor Surat Tugas : ' + (no || '-') + (tgl ? ' tanggal ' + tgl : '');
            },

            get pengikutPreviewRows() {
                const filled = [];
                for (const pg of (this.spd.pengikut || [])) {
                    const nama = String(pg.nama || '').trim();
                    const tglLahir = this.formatTanggalSpd(pg.tanggal_lahir);
                    const ket = String(pg.keterangan || '').trim();
                    if (nama || tglLahir || ket) {
                        filled.push({ nama, tanggal_lahir: tglLahir, keterangan: ket });
                    }
                }
                const total = Math.max(5, filled.length);
                const rows = [];
                for (let i = 0; i < total; i++) {
                    rows.push({
                        no: i + 1,
                        nama: filled[i] ? filled[i].nama : '',
                        tanggal_lahir: filled[i] ? filled[i].tanggal_lahir : (i === 0 && !filled.length ? '-' : ''),
                        keterangan: filled[i] ? filled[i].keterangan : (i === 0 && !filled.length ? '-' : ''),
                    });
                }
                return rows;
            },

            get belakangBerangkatKe() {
                const v = String(this.spd_belakang.berangkat_ke || '').trim();
                if (v) return v;
                const list = (this.form.lokasi_tujuan || []).map(s => String(s || '').trim()).filter(Boolean);
                return list[0] || '';
            },

            get belakangBerangkatTanggal() {
                return String(this.spd_belakang.berangkat_tanggal || '').trim()
                    || String(this.form.tanggal_mulai || '').trim();
            },

            get belakangTibaKembaliTanggal() {
                return String(this.spd_belakang.tiba_kembali_tanggal || '').trim()
                    || String(this.form.tanggal_selesai || '').trim();
            },

            get spdBelakangStopsPreview() {
                const romans = ['II', 'III', 'IV', 'V'];
                const userStops = Array.isArray(this.spd_belakang.stops) ? this.spd_belakang.stops : [];
                const result = [];
                for (let i = 0; i < 4; i++) {
                    const s = userStops[i] || {};
                    const pejabatNama = String(s.pejabat_nama || '').trim();
                    const pejabatNip = String(s.pejabat_nip || '').trim();
                    const beda = Boolean(s.pejabat_berangkat_berbeda);
                    result.push({
                        roman: romans[i],
                        tiba_di: String(s.tiba_di || '').trim(),
                        tiba_tanggal: String(s.tiba_tanggal || '').trim(),
                        berangkat_dari: String(s.berangkat_dari || '').trim(),
                        berangkat_ke: String(s.berangkat_ke || '').trim(),
                        berangkat_tanggal: String(s.berangkat_tanggal || '').trim(),
                        pejabat_nama: pejabatNama,
                        pejabat_nip: pejabatNip,
                        pejabat_berangkat_nama: (beda ? String(s.pejabat_berangkat_nama || '').trim() : '') || pejabatNama,
                        pejabat_berangkat_nip: (beda ? String(s.pejabat_berangkat_nip || '').trim() : '') || pejabatNip,
                    });
                }
                return result;
            },

            focusStopField(sIdx, part) {
                this.zoomPreview = false;
                this.stage = 2;
                this.formStep = 'belakang';
                while (this.spd_belakang.stops.length <= sIdx && this.spd_belakang.stops.length < 4) {
                    this.spd_belakang.stops.push(emptyBelakangStop());
                }
                this.$nextTick(() => {
                    this.focusField('stop-' + sIdx + '-' + part);
                });
            },

            addBelakangStop() {
                if (this.spd_belakang.stops.length >= 4) return;
                this.spd_belakang.stops.push(emptyBelakangStop());
            },

            removeBelakangStop(idx) {
                this.spd_belakang.stops.splice(idx, 1);
            },

            syncBelakangFromSuratTugas(force = false) {
                const locs = (this.form.lokasi_tujuan || []).map(s => String(s || '').trim()).filter(Boolean);
                const asal = String(this.form.tempat_dikeluarkan || '').trim() || 'Banda Aceh';
                const tglMulai = String(this.form.tanggal_mulai || '').trim();
                const tglSelesai = String(this.form.tanggal_selesai || '').trim();

                if (force || !this.spd_belakang.berangkat_ke) {
                    this.spd_belakang.berangkat_ke = locs[0] || '';
                }
                if (force || !this.spd_belakang.berangkat_tanggal) {
                    this.spd_belakang.berangkat_tanggal = tglMulai;
                }
                if (force || !this.spd_belakang.tiba_kembali_tanggal) {
                    this.spd_belakang.tiba_kembali_tanggal = tglSelesai;
                }
                if (force || this.spd_belakang.stops.length === 0) {
                    const newStops = [];
                    const count = Math.min(4, locs.length);
                    for (let i = 0; i < count; i++) {
                        const s = emptyBelakangStop();
                        s.tiba_di = locs[i];
                        s.tiba_tanggal = i === 0 ? tglMulai : '';
                        s.berangkat_dari = locs[i];
                        s.berangkat_ke = locs[i + 1] || asal;
                        s.berangkat_tanggal = i === count - 1 ? tglSelesai : '';
                        newStops.push(s);
                    }
                    this.spd_belakang.stops = newStops;
                }
            },

            jabatanInstansiSpd(pegawai) {
                const j = String((pegawai && pegawai.jabatan) || '').trim();
                if (!j) return 'Perwakilan BKKBN Prov. Aceh';
                return j.includes('/') ? j : (j + ' / Perwakilan BKKBN Prov. Aceh');
            },

            formatTanggalSpd(value) {
                const raw = String(value || '').trim();
                if (!raw) return '';
                const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (m) {
                    const monthIdx = parseInt(m[2], 10);
                    if (MONTHS_ID[monthIdx]) {
                        return m[3] + ' ' + MONTHS_ID[monthIdx] + ' ' + m[1];
                    }
                }
                return raw;
            },

            formatLokasiSpd() {
                const list = (this.form.lokasi_tujuan || []).map(s => String(s || '').trim()).filter(Boolean);
                if (!list.length) return '';
                if (list.length === 1) return list[0];
                if (list.length === 2) return list[0] + ' dan ' + list[1];
                return list.slice(0, -1).join(', ') + ', dan ' + list[list.length - 1];
            },

            focusField(targetId) {
                this.zoomPreview = false;
                this.stage = 2;
                if (targetId.startsWith('field-spd-') || targetId === 'field-pengikut') {
                    this.formStep = 'spd';
                } else if (targetId.startsWith('field-belakang-') || targetId.startsWith('stop-')) {
                    this.formStep = 'belakang';
                } else if (targetId.startsWith('field-rincian-') || targetId.startsWith('rincian-') || targetId.startsWith('field-kwitansi-')) {
                    this.formStep = 'biaya';
                } else {
                    this.formStep = 'surat';
                }

                this.$nextTick(() => {
                    const fallbackMap = {
                        'field-pegawai': 'field-pegawai-input',
                        'field-lokasi': 'field-lokasi-input',
                        'field-spd-pejabat': 'field-spd-pejabat-input',
                        'field-pengikut': 'field-pengikut-input',
                    };
                    let el = document.getElementById(fallbackMap[targetId] || targetId)
                        || document.getElementById(targetId);

                    if (!el && targetId === 'field-pegawai') {
                        this.addPegawai();
                        this.$nextTick(() => this.focusField('field-pegawai'));
                        return;
                    }
                    if (!el && targetId === 'field-pengikut') {
                        this.addPengikut();
                        this.$nextTick(() => this.focusField('field-pengikut'));
                        return;
                    }
                    if (!el && targetId === 'field-lokasi') {
                        this.form.lokasi_tujuan.push('');
                        this.$nextTick(() => this.focusField('field-lokasi'));
                        return;
                    }
                    if (!el) return;

                    const parentDetails = el.closest ? el.closest('details') : null;
                    if (parentDetails) {
                        parentDetails.open = true;
                    }

                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof el.focus === 'function') {
                        el.focus({ preventScroll: true });
                    }
                    el.classList.add('ring-4', 'ring-sky-300/60');
                    setTimeout(() => el.classList.remove('ring-4', 'ring-sky-300/60'), 1100);
                });
            },

            focusRincianBiaya(idx) {
                this.getRincianItem(idx);
                this.focusField('rincian-transport-' + idx);
            },

            stripNipPrefix(val) {
                return String(val || '').replace(/^NIP\.?\s*/i, '').trim();
            },

            getRincianItem(idx) {
                if (!Array.isArray(this.rincian.items)) {
                    this.rincian.items = [];
                }
                while (this.rincian.items.length <= idx) {
                    this.rincian.items.push(emptyRincianItem(this.form.lama_hari ? Number(this.form.lama_hari) : ''));
                }
                if (!Array.isArray(this.rincian.items[idx].penginapan)) {
                    this.rincian.items[idx].penginapan = [];
                }
                return this.rincian.items[idx];
            },

            syncRincianItemsWithPegawai(forceDays = false) {
                const defaultHari = this.form.lama_hari ? Number(this.form.lama_hari) : '';
                const count = (this.form.pegawai || []).length;
                if (!Array.isArray(this.rincian.items)) {
                    this.rincian.items = [];
                }
                for (let i = 0; i < count; i++) {
                    const item = this.getRincianItem(i);
                    if (forceDays || item.uang_harian_hari === '' || item.uang_harian_hari === null || item.uang_harian_hari === undefined) {
                        item.uang_harian_hari = defaultHari;
                    }
                }
                if (this.rincian.items.length > count) {
                    this.rincian.items.splice(count);
                }
            },

            syncRincianDaysFromSt() {
                this.syncRincianItemsWithPegawai(true);
            },

            addPenginapanRow(idx) {
                const item = this.getRincianItem(idx);
                item.penginapan.push({ malam: 1, tarif: 0 });
            },

            removePenginapanRow(idx, pIdx) {
                const item = this.getRincianItem(idx);
                item.penginapan.splice(pIdx, 1);
            },

            activePenginapanRows(idx) {
                const item = this.getRincianItem(idx);
                return (item.penginapan || []).filter(pg => Number(pg.malam || 0) > 0 || Number(pg.tarif || 0) > 0);
            },

            copyRincianToAll(srcIdx) {
                const src = this.getRincianItem(srcIdx);
                const count = (this.form.pegawai || []).length;
                for (let i = 0; i < count; i++) {
                    if (i === srcIdx) continue;
                    this.rincian.items[i] = {
                        transport: Number(src.transport || 0),
                        uang_harian_hari: src.uang_harian_hari === '' || src.uang_harian_hari === null ? '' : Number(src.uang_harian_hari),
                        uang_harian_tarif: Number(src.uang_harian_tarif || 0),
                        penginapan: (src.penginapan || []).map(pg => ({
                            malam: Number(pg.malam || 0),
                            tarif: Number(pg.tarif || 0),
                        })),
                    };
                }
            },

            rincianUangHarianTotal(idx) {
                const item = this.getRincianItem(idx);
                return Math.round(Number(item.uang_harian_hari || 0) * Number(item.uang_harian_tarif || 0));
            },

            rincianPenginapanTotal(idx) {
                return this.activePenginapanRows(idx).reduce(
                    (acc, pg) => acc + Math.round(Number(pg.malam || 0) * Number(pg.tarif || 0)),
                    0
                );
            },

            rincianRowTotal(idx) {
                const item = this.getRincianItem(idx);
                return Math.round(Number(item.transport || 0))
                    + this.rincianUangHarianTotal(idx)
                    + this.rincianPenginapanTotal(idx);
            },

            rincianTotalTransport() {
                return (this.form.pegawai || []).reduce(
                    (acc, _, idx) => acc + Math.round(Number(this.getRincianItem(idx).transport || 0)),
                    0
                );
            },

            rincianTotalUangHarian() {
                return (this.form.pegawai || []).reduce((acc, _, idx) => acc + this.rincianUangHarianTotal(idx), 0);
            },

            rincianTotalPenginapan() {
                return (this.form.pegawai || []).reduce((acc, _, idx) => acc + this.rincianPenginapanTotal(idx), 0);
            },

            rincianGrandTotal() {
                return (this.form.pegawai || []).reduce((acc, _, idx) => acc + this.rincianRowTotal(idx), 0);
            },

            formatRupiah(val) {
                const num = Math.round(Number(val || 0));
                return num.toLocaleString('id-ID');
            },

            formatRupiahOrDash(val) {
                const num = Math.round(Number(val || 0));
                return num > 0 ? this.formatRupiah(num) : '-';
            },

            rincianTahunAnggaran() {
                const a = String(this.form.tanggal_mulai || '').match(/^(\d{4})-/);
                if (a) return a[1];
                const b = String(this.form.tanggal_dikeluarkan || '').match(/^(\d{4})-/);
                if (b) return b[1];
                return String(new Date().getFullYear());
            },

            formatTanggalUpper(iso) {
                return this.formatTanggalSpd(iso).toUpperCase();
            },

            formatTanggalRangeRincian() {
                const s = String(this.form.tanggal_mulai || '').trim();
                const e = String(this.form.tanggal_selesai || '').trim();
                if (!s && !e) return { line1: '', line2: '' };

                const m1 = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
                const m2 = e.match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (m1 && m2) {
                    const month1 = MONTHS_ID[parseInt(m1[2], 10)] || '';
                    const month2 = MONTHS_ID[parseInt(m2[2], 10)] || '';
                    if (s === e) {
                        return { line1: m1[3] + ' ' + month1 + ' ' + m1[1], line2: '' };
                    }
                    if (m1[1] === m2[1] && m1[2] === m2[2]) {
                        return { line1: m1[3] + ' s.d ' + m2[3], line2: month1 + ' ' + m1[1] };
                    }
                    return {
                        line1: m1[3] + ' ' + month1 + (m1[1] !== m2[1] ? ' ' + m1[1] : '') + ' s.d',
                        line2: m2[3] + ' ' + month2 + ' ' + m2[1],
                    };
                }
                if (m1) return { line1: this.formatTanggalSpd(s), line2: '' };
                return { line1: s || e, line2: '' };
            },

            kwitansiHasUh(idx) {
                const item = this.getRincianItem(idx);
                return Number(item.uang_harian_hari || 0) > 0 || Number(item.uang_harian_tarif || 0) > 0;
            },

            formatTanggalKwitansi(value) {
                const raw = String(value || '').trim();
                if (!raw) return '';
                const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (m) {
                    const monthIdx = parseInt(m[2], 10);
                    if (MONTHS_ID[monthIdx]) {
                        return parseInt(m[3], 10) + ' ' + MONTHS_ID[monthIdx] + ' ' + m[1];
                    }
                }
                return raw;
            },

            terbilangInt(n) {
                const s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
                if (n < 12) return s[n] || '';
                if (n < 20) return this.terbilangInt(n - 10) + ' belas';
                if (n < 100) return (this.terbilangInt(Math.floor(n / 10)) + ' puluh ' + this.terbilangInt(n % 10)).trim();
                if (n < 200) return ('seratus ' + this.terbilangInt(n - 100)).trim();
                if (n < 1000) return (this.terbilangInt(Math.floor(n / 100)) + ' ratus ' + this.terbilangInt(n % 100)).trim();
                if (n < 2000) return ('seribu ' + this.terbilangInt(n - 1000)).trim();
                if (n < 1000000) return (this.terbilangInt(Math.floor(n / 1000)) + ' ribu ' + this.terbilangInt(n % 1000)).trim();
                if (n < 1000000000) return (this.terbilangInt(Math.floor(n / 1000000)) + ' juta ' + this.terbilangInt(n % 1000000)).trim();
                return (this.terbilangInt(Math.floor(n / 1000000000)) + ' miliar ' + this.terbilangInt(n % 1000000000)).trim();
            },

            terbilangRupiah(val) {
                const angka = Math.round(Number(val || 0));
                if (!Number.isFinite(angka) || angka <= 0) return 'Nol Rupiah';
                const words = this.terbilangInt(angka).replace(/\b\w/g, c => c.toUpperCase());
                return words + ' Rupiah';
            },

            isEmpty(k) {
                const v = this.form[k];
                if (k === 'pegawai') {
                    return !Array.isArray(v) || v.filter(p => p && String(p.nama || '').trim()).length === 0;
                }
                return Array.isArray(v) ? v.filter(x => (typeof x === 'string' ? x.trim() : x)).length === 0 : !v;
            },

            fieldClass(k) {
                return this.extracted && LABELS[k] && this.isEmpty(k) ? 'inp-missing' : '';
            },

            formatFileSize(bytes) {
                if (!bytes) return '0 KB';
                if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            },

            async handleFile(f) {
                if (!f) return;
                const okTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                if (!okTypes.includes(f.type)) { this.error = 'Format file harus PDF, JPG, atau PNG.'; return; }
                if (f.size > 10 * 1024 * 1024) { this.error = 'Ukuran file maksimal 10 MB.'; return; }

                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                this.file = f;
                this.isPdf = f.type === 'application/pdf';
                this.previewUrl = URL.createObjectURL(f);
                this.lines = [];
                this.pageImages = [];
                this.error = '';

                if (this.isPdf) {
                    this.loading = true;
                    this.loadingText = 'Membaca teks PDF...';
                    try {
                        await this.readPdf(f);
                    } catch (e) {
                        console.error(e);
                        this.lines = [];
                        this.pageImages = [];
                    }
                }
                await this.extract('auto');
            },

            async readPdf(f) {
                if (!window.pdfjsLib) throw new Error('pdf.js gagal dimuat');
                const data = new Uint8Array(await f.arrayBuffer());
                const doc = await pdfjsLib.getDocument({ data }).promise;
                let all = [], offset = 0, textLen = 0;
                const maxPages = Math.min(doc.numPages, 5);
                for (let p = 1; p <= maxPages; p++) {
                    const page = await doc.getPage(p);
                    const vp = page.getViewport({ scale: 1 });
                    const tc = await page.getTextContent();
                    const pageLines = buildPdfLines(tc.items, vp.height, offset);
                    for (const l of pageLines) for (const s of l.segs) textLen += s.text.length;
                    all = all.concat(pageLines);
                    offset += vp.height + 50;
                }
                this.lines = all;

                if (textLen <= 50) {
                    this.loadingText = 'PDF hasil scan terdeteksi, merender halaman untuk AI...';
                    const imgs = [];
                    for (let p = 1; p <= Math.min(doc.numPages, 3); p++) {
                        const page = await doc.getPage(p);
                        const vp = page.getViewport({ scale: 1.8 });
                        const canvas = document.createElement('canvas');
                        canvas.width = vp.width;
                        canvas.height = vp.height;
                        await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
                        imgs.push(canvas.toDataURL('image/jpeg', 0.85));
                    }
                    this.pageImages = imgs;
                }
            },

            async extract(mode) {
                if (!this.file) return;
                this.loading = true;
                this.error = '';
                this.loadingText = mode === 'ai' ? 'Membaca surat dengan AI, mohon tunggu...' : 'Mengambil data dari surat tugas...';

                const fd = new FormData();
                fd.append('mode', mode);
                fd.append('lines', JSON.stringify(this.lines));
                if (this.pageImages.length) {
                    fd.append('images', JSON.stringify(this.pageImages));
                }
                fd.append('file', this.file);

                try {
                    const res = await fetch(@json(route('sppd.ekstrak')), {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                        body: fd,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || !json.success) {
                        this.error = json.message || (json.errors ? Object.values(json.errors).flat().join(' ') : 'Gagal membaca surat (HTTP ' + res.status + ').');
                        this.notes = json.notes || [];
                        return;
                    }
                    this.fill(json.data);
                    this.method = json.method;
                    this.notes = json.notes || [];
                    this.extracted = true;
                    this.stage = 2;
                    this.formStep = 'surat';
                    this.previewTab = 'spd';
                    this.scheduleSaveDraft();
                    this.$nextTick(() => this.updatePreviewScale());
                } catch (e) {
                    console.error(e);
                    this.error = 'Terjadi kesalahan jaringan saat membaca surat.';
                } finally {
                    this.loading = false;
                }
            },

            fill(d) {
                const f = emptyForm();
                for (const k of Object.keys(f)) {
                    if (d[k] === null || d[k] === undefined) continue;
                    f[k] = d[k];
                }
                f.pegawai = (d.pegawai || []).map(p => ({
                    nama: p.nama || '', nip: p.nip || '', pangkat_golongan: p.pangkat_golongan || '', jabatan: p.jabatan || '',
                }));
                f.lokasi_tujuan = [...(d.lokasi_tujuan || [])];
                this.form = f;
                this.previewPegawaiIndex = 0;
                if (!this.spd.tanggal_dikeluarkan && f.tanggal_dikeluarkan) {
                    this.spd.tanggal_dikeluarkan = f.tanggal_dikeluarkan;
                }
                this.syncBelakangFromSuratTugas(false);
                this.syncRincianItemsWithPegawai(true);
            },

            addPegawai() {
                this.form.pegawai.push({ nama: '', nip: '', pangkat_golongan: '', jabatan: '' });
                this.previewPegawaiIndex = this.form.pegawai.length - 1;
                this.syncRincianItemsWithPegawai(false);
            },

            confirmRemovePegawai(i) {
                const p = this.form.pegawai[i];
                const nama = p && p.nama ? p.nama : ('Pegawai #' + (i + 1));
                if (!window.confirm('Hapus "' + nama + '"? Data biaya pegawai ini juga akan ikut terhapus.')) {
                    return;
                }
                this.removePegawai(i);
            },

            removePegawai(i) {
                this.form.pegawai.splice(i, 1);
                if (Array.isArray(this.rincian.items) && this.rincian.items.length > i) {
                    this.rincian.items.splice(i, 1);
                }
                if (this.previewPegawaiIndex >= this.form.pegawai.length) {
                    this.previewPegawaiIndex = Math.max(0, this.form.pegawai.length - 1);
                }
            },

            addPengikut() {
                this.spd.pengikut.push({ nama: '', tanggal_lahir: '', keterangan: '' });
            },

            movePegawai(i, dir) {
                const arr = this.form.pegawai;
                const j = i + dir;
                if (j < 0 || j >= arr.length) return;
                [arr[i], arr[j]] = [arr[j], arr[i]];
                if (Array.isArray(this.rincian.items)) {
                    this.syncRincianItemsWithPegawai(false);
                    [this.rincian.items[i], this.rincian.items[j]] = [this.rincian.items[j], this.rincian.items[i]];
                }
                if (this.previewPegawaiIndex === i) {
                    this.previewPegawaiIndex = j;
                } else if (this.previewPegawaiIndex === j) {
                    this.previewPegawaiIndex = i;
                }
            },

            selisihHari() {
                if (!this.form.tanggal_mulai || !this.form.tanggal_selesai) return null;
                const a = new Date(this.form.tanggal_mulai), b = new Date(this.form.tanggal_selesai);
                const d = Math.round((b - a) / 86400000) + 1;
                return d > 0 ? d : null;
            },

            hitungLama() {
                const d = this.selisihHari();
                if (d) this.form.lama_hari = d;
            },

            lamaTidakCocok() {
                const d = this.selisihHari();
                return d && this.form.lama_hari && Number(this.form.lama_hari) !== d;
            },

            formatTanggal(iso) {
                if (!iso) return '';
                const d = new Date(iso + 'T00:00:00');
                if (isNaN(d)) return '';
                return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            },

            terbilang(n) {
                n = Number(n);
                const s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
                if (!Number.isInteger(n) || n < 0) return '';
                if (n < 12) return s[n] || 'nol';
                if (n < 20) return this.terbilang(n - 10) + ' belas';
                if (n < 100) return (this.terbilang(Math.floor(n / 10)) + ' puluh ' + this.terbilang(n % 10)).trim();
                return String(n);
            },

            output() {
                const keptPegawai = [];
                const keptRincianItems = [];
                (this.form.pegawai || []).forEach((p, idx) => {
                    if (!p || !String(p.nama || '').trim()) return;
                    keptPegawai.push(p);
                    const item = this.getRincianItem(idx);
                    keptRincianItems.push({
                        transport: Math.round(Number(item.transport || 0)),
                        uang_harian_hari: item.uang_harian_hari === '' || item.uang_harian_hari === null
                            ? (this.form.lama_hari ? Number(this.form.lama_hari) : 0)
                            : Math.round(Number(item.uang_harian_hari || 0)),
                        uang_harian_tarif: Math.round(Number(item.uang_harian_tarif || 0)),
                        penginapan: (item.penginapan || [])
                            .map(pg => ({
                                malam: Math.round(Number(pg.malam || 0)),
                                tarif: Math.round(Number(pg.tarif || 0)),
                            }))
                            .filter(pg => pg.malam > 0 || pg.tarif > 0),
                    });
                });

                return {
                    ...this.form,
                    lokasi_tujuan: this.form.lokasi_tujuan.map(s => s.trim()).filter(Boolean),
                    pegawai: keptPegawai,
                    lama_hari: this.form.lama_hari ? Number(this.form.lama_hari) : null,
                    spd: {
                        ...this.spd,
                        pengikut: this.spd.pengikut
                            .map(pg => ({
                                nama: (pg.nama || '').trim(),
                                tanggal_lahir: (pg.tanggal_lahir || '').trim(),
                                keterangan: (pg.keterangan || '').trim(),
                            }))
                            .filter(pg => pg.nama || pg.tanggal_lahir || pg.keterangan),
                    },
                    spd_belakang: {
                        ...this.spd_belakang,
                        stops: (this.spd_belakang.stops || []).slice(0, 4).map(s => {
                            const pejabatNama = String(s.pejabat_nama || '').trim();
                            const pejabatNip = String(s.pejabat_nip || '').trim();
                            const beda = Boolean(s.pejabat_berangkat_berbeda);
                            return {
                                tiba_di: String(s.tiba_di || '').trim(),
                                tiba_tanggal: String(s.tiba_tanggal || '').trim(),
                                berangkat_dari: String(s.berangkat_dari || '').trim(),
                                berangkat_ke: String(s.berangkat_ke || '').trim(),
                                berangkat_tanggal: String(s.berangkat_tanggal || '').trim(),
                                pejabat_nama: pejabatNama,
                                pejabat_nip: pejabatNip,
                                pejabat_berangkat_nama: (beda ? String(s.pejabat_berangkat_nama || '').trim() : '') || pejabatNama,
                                pejabat_berangkat_nip: (beda ? String(s.pejabat_berangkat_nip || '').trim() : '') || pejabatNip,
                            };
                        }),
                    },
                    rincian: {
                        satuan_kerja: String(this.rincian.satuan_kerja || '').trim(),
                        program: String(this.rincian.program || '').trim(),
                        bendahara_jabatan: String(this.rincian.bendahara_jabatan || '').trim(),
                        bendahara_nama: String(this.rincian.bendahara_nama || '').trim(),
                        bendahara_nip: String(this.rincian.bendahara_nip || '').trim(),
                        bpp_jabatan: String(this.rincian.bpp_jabatan || '').trim(),
                        bpp_nama: String(this.rincian.bpp_nama || '').trim(),
                        bpp_nip: String(this.rincian.bpp_nip || '').trim(),
                        pelaksana_label: String(this.rincian.pelaksana_label || '').trim(),
                        pelaksana_jabatan: String(this.rincian.pelaksana_jabatan || '').trim(),
                        pelaksana_nama: String(this.rincian.pelaksana_nama || '').trim(),
                        pelaksana_nip: String(this.rincian.pelaksana_nip || '').trim(),
                        items: keptRincianItems,
                    },
                    kwitansi: {
                        tanggal: String(this.kwitansi.tanggal || '').trim(),
                        keterangan: String(this.kwitansi.keterangan || '').trim(),
                    },
                };
            },

            async downloadPdf(docRoute, slug, requiresPegawai = true, allowSinglePegawai = requiresPegawai) {
                if (requiresPegawai && !this.canDownloadPdf) return;
                this.pdfError = '';
                this.downloadingSlug = slug;

                const payload = this.output();
                if (allowSinglePegawai && this.selectedPegawaiIndex !== '' && this.selectedPegawaiIndex !== null) {
                    payload.pegawai_index = Number(this.selectedPegawaiIndex);
                }

                try {
                    const res = await fetch(docRoute, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/pdf, application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    if (!res.ok) {
                        const errJson = await res.json().catch(() => ({}));
                        const errMsg = errJson.message || (errJson.errors ? Object.values(errJson.errors).flat().join(' ') : '');
                        this.pdfError = errMsg || ('Gagal membuat PDF (HTTP ' + res.status + ').');
                        return;
                    }

                    const blob = await res.blob();
                    const cd = res.headers.get('Content-Disposition') || '';
                    const match = cd.match(/filename\*?=(?:UTF-8'')?["']?([^"';]+)["']?/i);
                    const filename = match ? decodeURIComponent(match[1]) : 'SPD.pdf';

                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                } catch (e) {
                    console.error(e);
                    this.pdfError = 'Terjadi kesalahan jaringan saat membuat PDF.';
                } finally {
                    this.downloadingSlug = null;
                }
            },

            confirmReset() {
                if (!window.confirm('Yakin ingin memulai ulang dan mengosongkan seluruh data SPPD saat ini?')) {
                    return;
                }
                this.reset();
            },

            reset() {
                if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                clearTimeout(this._saveTimer);
                this.clearDraft(false);
                Object.assign(this, {
                    form: emptyForm(), spd: emptySpd(), spd_belakang: emptyBelakang(), rincian: emptyRincian(), kwitansi: emptyKwitansi(),
                    selectedPegawaiIndex: '', previewPegawaiIndex: 0,
                    previewTab: 'spd', formStep: 'surat', belakangPreviewMode: 'gabungan', zoomPreview: false,
                    showMobilePreview: false, downloadingSlug: null, pdfError: '',
                    file: null, previewUrl: null, isPdf: false, lines: [], pageImages: [],
                    method: null, notes: [], error: '', extracted: false, stage: 1,
                });
                this.$nextTick(() => this.updatePreviewScale());
            },
        };
    }
</script>

</x-layout>

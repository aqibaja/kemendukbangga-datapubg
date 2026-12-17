    <x-layout>
    <x-slot:title>{{ $title ?? 'Update Indikator SKP Desa' }}</x-slot:title>

    @php
        $skpDesaConfig = [
            'isConfigured' => (bool) ($isConfigured ?? false),
            'routes' => [
                'regions' => route('skp-desa.regions'),
                'row' => route('skp-desa.row'),
                'update' => route('skp-desa.update'),
            ],
            'csrfToken' => csrf_token(),
        ];
    @endphp

    <script>
        window.__SKP_DESA_CONFIG__ = @json($skpDesaConfig);

        window.skpDesaApp = function skpDesaApp(config) {
            config = config || window.__SKP_DESA_CONFIG__ || {};

            return {
                isConfigured: Boolean(config && config.isConfigured),
                routes: (config && config.routes) || {},
                csrfToken: (config && config.csrfToken) || '',
                step: 1,

                regions: [],
                summary: { totalDesa: 0, totalKabupaten: 0, totalKecamatan: 0, emptyPkbCount: 0, updatedDesaCount: 0 },
                cachedAt: '',
                loadingRegions: Boolean(config && config.isConfigured),
                regionsError: '',

                selectedKabupaten: '',
                selectedKecamatan: '',
                quickSearch: '',

                desaSearch: '',
                desaFilter: 'all',
                loadingRow: false,
                loadingVillageName: '',
                rowError: '',

                selectedRow: null,
                activeRowMeta: { rowIndex: 0, kabupaten: '', kodeKecamatan: '', kecamatan: '', kodeDesa: '', desa: '', pkb: '', nip: '', keterangan: '', isUpdated: false },
                columns: [],
                originalValues: {},
                draftValues: {},

                indicatorSearch: '',
                statusFilter: 'all',
                colorFilter: 'all',
                categoryFilter: 'Semua',

                saving: false,
                saveError: '',
                lastSavedAt: '',
                toast: { show: false, type: 'success', message: '' },
                _toastTimer: null,

                statusModalOpen: false,
                statusModalTab: 'not_updated',
                statusModalSearch: '',
                statusModalKabupaten: '',
                statusModalLimit: 100,
                statusModalKecFilter: 'zero',

                kecamatanVillages: [],
                validationModalColIndex: null,
                validationModalSearch: '',

                init() {
                    if (this.isConfigured) {
                        this.loadRegions(false);
                    }
                },

                async loadRegions(forceRefresh = false) {
                    if (!this.isConfigured) return;
                    this.loadingRegions = true;
                    this.regionsError = '';

                    try {
                        const url = this.routes.regions + (forceRefresh ? '?refresh=1' : '');
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const json = await res.json().catch(() => ({}));

                        if (!res.ok || !json.success) {
                            this.regionsError = json.message || json.error || ('HTTP ' + res.status);
                            return;
                        }

                        this.regions = Array.isArray(json.regions) ? json.regions : [];
                        this.summary = json.summary || this.summary;
                        this.cachedAt = json.cachedAt || '';
                    } catch (e) {
                        console.error(e);
                        this.regionsError = 'Koneksi gagal saat mengambil daftar wilayah dari server.';
                    } finally {
                        this.loadingRegions = false;
                    }
                },

                get totalDesaCount() {
                    return this.regions.length > 0 ? this.regions.length : Number(this.summary.totalDesa || 0);
                },

                get updatedDesaCount() {
                    return this.regions.length > 0
                        ? this.regions.filter(r => Boolean(r.isUpdated)).length
                        : Number(this.summary.updatedDesaCount || 0);
                },

                get notUpdatedDesaCount() {
                    return Math.max(0, this.totalDesaCount - this.updatedDesaCount);
                },

                get updateProgressPercent() {
                    if (this.totalDesaCount <= 0) return 0;
                    return Math.min(100, Math.round((this.updatedDesaCount / this.totalDesaCount) * 1000) / 10);
                },

                get kecamatanStatusList() {
                    const map = new Map();
                    for (const r of this.regions) {
                        if (!r.kabupaten && !r.kecamatan) continue;
                        const key = (r.kabupaten || '') + '||' + (r.kecamatan || '');
                        const entry = map.get(key) || {
                            key: key,
                            kabupaten: r.kabupaten || '',
                            kecamatan: r.kecamatan || '',
                            kodeKecamatan: r.kodeKecamatan || '',
                            totalDesa: 0,
                            updatedDesa: 0,
                            notUpdatedDesa: 0,
                            progressPercent: 0,
                        };
                        if (!entry.kodeKecamatan && r.kodeKecamatan) {
                            entry.kodeKecamatan = r.kodeKecamatan;
                        }
                        entry.totalDesa++;
                        if (r.isUpdated) {
                            entry.updatedDesa++;
                        }
                        map.set(key, entry);
                    }
                    const list = Array.from(map.values());
                    for (const entry of list) {
                        entry.notUpdatedDesa = Math.max(0, entry.totalDesa - entry.updatedDesa);
                        entry.progressPercent = entry.totalDesa > 0
                            ? Math.min(100, Math.round((entry.updatedDesa / entry.totalDesa) * 1000) / 10)
                            : 0;
                    }
                    return list;
                },

                get totalKecamatanCount() {
                    return this.kecamatanStatusList.length > 0
                        ? this.kecamatanStatusList.length
                        : Number(this.summary.totalKecamatan || 0);
                },

                get zeroUpdatedKecamatanCount() {
                    return this.kecamatanStatusList.filter(k => k.updatedDesa === 0).length;
                },

                get partialUpdatedKecamatanCount() {
                    return this.kecamatanStatusList.filter(k => k.updatedDesa > 0 && k.notUpdatedDesa > 0).length;
                },

                get incompleteKecamatanCount() {
                    return this.kecamatanStatusList.filter(k => k.notUpdatedDesa > 0).length;
                },

                get completedKecamatanCount() {
                    return this.kecamatanStatusList.filter(k => k.totalDesa > 0 && k.notUpdatedDesa === 0).length;
                },

                get filteredStatusModalKecamatanList() {
                    const q = String(this.statusModalSearch || '').trim().toLowerCase();
                    return this.kecamatanStatusList.filter(k => {
                        if (this.statusModalKecFilter === 'zero' && k.updatedDesa !== 0) {
                            return false;
                        }
                        if (this.statusModalKecFilter === 'partial' && !(k.updatedDesa > 0 && k.notUpdatedDesa > 0)) {
                            return false;
                        }
                        if (this.statusModalKecFilter === 'incomplete' && !(k.notUpdatedDesa > 0)) {
                            return false;
                        }
                        if (this.statusModalKecFilter === 'completed' && !(k.totalDesa > 0 && k.notUpdatedDesa === 0)) {
                            return false;
                        }
                        if (this.statusModalKabupaten && k.kabupaten !== this.statusModalKabupaten) {
                            return false;
                        }
                        if (!q) return true;
                        return (
                            String(k.kecamatan || '').toLowerCase().includes(q)
                            || String(k.kodeKecamatan || '').toLowerCase().includes(q)
                            || String(k.kabupaten || '').toLowerCase().includes(q)
                        );
                    });
                },

                get visibleStatusModalKecamatanList() {
                    return this.filteredStatusModalKecamatanList.slice(0, this.statusModalLimit);
                },

                get modalKabupatenOptions() {
                    const map = new Map();
                    for (const r of this.regions) {
                        if (!r.kabupaten) continue;
                        const entry = map.get(r.kabupaten) || { name: r.kabupaten, total: 0, updated: 0, notUpdated: 0 };
                        entry.total++;
                        if (r.isUpdated) {
                            entry.updated++;
                        } else {
                            entry.notUpdated++;
                        }
                        map.set(r.kabupaten, entry);
                    }
                    return Array.from(map.values());
                },

                get filteredStatusModalList() {
                    const q = String(this.statusModalSearch || '').trim().toLowerCase();
                    return this.regions.filter(r => {
                        if (this.statusModalTab === 'updated' && !r.isUpdated) {
                            return false;
                        }
                        if (this.statusModalTab === 'not_updated' && r.isUpdated) {
                            return false;
                        }
                        if (this.statusModalKabupaten && r.kabupaten !== this.statusModalKabupaten) {
                            return false;
                        }
                        if (!q) return true;
                        return (
                            String(r.desa || '').toLowerCase().includes(q)
                            || String(r.kodeDesa || '').toLowerCase().includes(q)
                            || String(r.kecamatan || '').toLowerCase().includes(q)
                            || String(r.kodeKecamatan || '').toLowerCase().includes(q)
                            || String(r.kabupaten || '').toLowerCase().includes(q)
                            || String(r.pkb || '').toLowerCase().includes(q)
                            || String(r.nip || '').toLowerCase().includes(q)
                            || String(r.keterangan || '').toLowerCase().includes(q)
                        );
                    });
                },

                get visibleStatusModalList() {
                    return this.filteredStatusModalList.slice(0, this.statusModalLimit);
                },

                get kabupatenOptions() {
                    const counts = new Map();
                    for (const r of this.regions) {
                        if (!r.kabupaten) continue;
                        counts.set(r.kabupaten, (counts.get(r.kabupaten) || 0) + 1);
                    }
                    return Array.from(counts.entries()).map(([name, count]) => ({ name, count }));
                },

                get kecamatanOptions() {
                    if (!this.selectedKabupaten) return [];
                    const map = new Map();
                    for (const r of this.regions) {
                        if (r.kabupaten !== this.selectedKabupaten || !r.kecamatan) continue;
                        const entry = map.get(r.kecamatan) || { name: r.kecamatan, kode: r.kodeKecamatan || '', count: 0 };
                        if (!entry.kode && r.kodeKecamatan) entry.kode = r.kodeKecamatan;
                        entry.count++;
                        map.set(r.kecamatan, entry);
                    }
                    return Array.from(map.values());
                },

                get desaInSelectedKecamatan() {
                    if (!this.selectedKabupaten || !this.selectedKecamatan) return [];
                    return this.regions.filter(
                        r => r.kabupaten === this.selectedKabupaten && r.kecamatan === this.selectedKecamatan
                    );
                },

                get emptyPkbInKecamatanCount() {
                    return this.desaInSelectedKecamatan.filter(d => !String(d.pkb || '').trim()).length;
                },

                get updatedInKecamatanCount() {
                    return this.desaInSelectedKecamatan.filter(d => Boolean(d.isUpdated)).length;
                },

                get notUpdatedInKecamatanCount() {
                    return this.desaInSelectedKecamatan.filter(d => !d.isUpdated).length;
                },

                get filteredDesaList() {
                    const q = this.desaSearch.toLowerCase();
                    return this.desaInSelectedKecamatan.filter(d => {
                        if (this.desaFilter === 'empty_pkb' && String(d.pkb || '').trim() !== '') {
                            return false;
                        }
                        if (this.desaFilter === 'updated' && !d.isUpdated) {
                            return false;
                        }
                        if (this.desaFilter === 'not_updated' && d.isUpdated) {
                            return false;
                        }
                        if (!q) return true;
                        return (
                            String(d.desa || '').toLowerCase().includes(q)
                            || String(d.kodeDesa || '').toLowerCase().includes(q)
                            || String(d.pkb || '').toLowerCase().includes(q)
                            || String(d.nip || '').toLowerCase().includes(q)
                        );
                    });
                },

                get quickSearchResults() {
                    const q = this.quickSearch.toLowerCase();
                    if (q.length < 2) return [];
                    const matches = [];
                    for (const r of this.regions) {
                        if (
                            String(r.desa || '').toLowerCase().includes(q)
                            || String(r.kodeDesa || '').toLowerCase().includes(q)
                            || String(r.pkb || '').toLowerCase().includes(q)
                            || String(r.nip || '').toLowerCase().includes(q)
                            || String(r.kecamatan || '').toLowerCase().includes(q)
                            || String(r.kodeKecamatan || '').toLowerCase().includes(q)
                        ) {
                            matches.push(r);
                            if (matches.length >= 25) break;
                        }
                    }
                    return matches;
                },

                onKabupatenChange() {
                    this.selectedKecamatan = '';
                    this.desaSearch = '';
                },

                goToStep(target) {
                    if (target < this.step && this.step === 3 && this.modifiedCount > 0) {
                        const ok = window.confirm('Ada ' + this.modifiedCount + ' perubahan yang belum disimpan. Yakin ingin pindah tanpa menyimpan?');
                        if (!ok) return;
                    }
                    this.step = target;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                async openVillageRow(item) {
                    if (!item || !item.rowIndex || this.loadingRow) return;

                    this.selectedKabupaten = item.kabupaten || this.selectedKabupaten;
                    this.selectedKecamatan = item.kecamatan || this.selectedKecamatan;
                    this.loadingVillageName = item.desa || '';
                    this.loadingRow = true;
                    this.rowError = '';
                    this.saveError = '';
                    this.lastSavedAt = '';

                    try {
                        const res = await fetch(this.routes.row + '?rowIndex=' + encodeURIComponent(item.rowIndex), {
                            headers: { 'Accept': 'application/json' },
                        });
                        const json = await res.json().catch(() => ({}));

                        if (!res.ok || !json.success || !Array.isArray(json.columns)) {
                            this.rowError = json.message || json.error || ('Gagal mengambil data desa (HTTP ' + res.status + ').');
                            this.step = 2;
                            return;
                        }

                        this.selectedRow = item;
                        this.applyRowResponse(json);
                        this.indicatorSearch = '';
                        this.statusFilter = 'all';
                        this.colorFilter = 'all';
                        this.categoryFilter = 'Semua';
                        this.step = 3;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    } catch (e) {
                        console.error(e);
                        this.rowError = 'Terjadi kesalahan jaringan saat memuat indikator desa.';
                        this.step = 2;
                    } finally {
                        this.loadingRow = false;
                        this.loadingVillageName = '';
                    }
                },

                resolveColumnRole(col) {
                    if (col && (col.role === 'identity' || col.role === 'system' || col.role === 'pkb' || col.role === 'indicator')) {
                        return col.role;
                    }
                    const h = String((col && col.header) || '').trim().toUpperCase().replace(/\s+/g, ' ');
                    if (['KABUPATEN', 'KABUPATEN/KOTA', 'KABUPATEN / KOTA', 'KODE KECAMATAN', 'KECAMATAN', 'KODE DESA', 'NAMA DESA', 'DESA'].includes(h)) {
                        return 'identity';
                    }
                    if (['KETERANGAN', 'STATUS UPDATE'].includes(h)) {
                        return 'system';
                    }
                    if (['NAMA PKB', 'PKB', 'NIP'].includes(h)) {
                        return 'pkb';
                    }
                    return 'indicator';
                },

                applyRowResponse(json) {
                    const keterangan = String(json.keterangan || '').trim();
                    this.activeRowMeta = {
                        rowIndex: json.rowIndex,
                        kabupaten: json.kabupaten || '',
                        kodeKecamatan: json.kodeKecamatan || '',
                        kecamatan: json.kecamatan || '',
                        kodeDesa: json.kodeDesa || '',
                        desa: json.desa || '',
                        pkb: json.pkb || '',
                        nip: json.nip || '',
                        keterangan: keterangan,
                        isUpdated: Boolean(json.isUpdated || keterangan !== ''),
                    };

                    let indicatorCounter = 0;
                    const orig = {};
                    const draft = {};

                    this.columns = (json.columns || []).map(col => {
                        const val = col.value === null || col.value === undefined ? '' : String(col.value);
                        orig[col.colIndex] = val;
                        draft[col.colIndex] = val;

                        const role = this.resolveColumnRole(col);
                        const isIndicator = role === 'indicator';
                        if (isIndicator) indicatorCounter++;

                        const bgColor = String(col.bgColor || '').trim().toLowerCase();
                        const colorGroup = this.resolveColorGroup(col.colorGroup, bgColor);

                        return {
                            ...col,
                            role,
                            editable: col.editable !== undefined ? Boolean(col.editable) : (role !== 'identity'),
                            value: val,
                            bgColor,
                            colorGroup,
                            indicatorNumber: isIndicator ? indicatorCounter : null,
                            category: isIndicator ? this.classifyCategory(col.header) : '',
                            hint: isIndicator ? this.buildHint(col.header) : '',
                        };
                    });

                    this.originalValues = orig;
                    this.draftValues = draft;
                    this.kecamatanVillages = Array.isArray(json.kecamatanVillages) ? json.kecamatanVillages : [];
                    this.validationModalColIndex = null;
                    this.validationModalSearch = '';
                },

                classifyCategory(header) {
                    const h = String(header || '').toLowerCase();
                    if (h.includes('kompetensi')) return 'Kompetensi';
                    if (
                        h.includes('bkl') || h.includes('bkb') || h.includes('bkr')
                        || h.includes('uppka') || h.includes('tamasya') || h.includes('gati')
                        || h.includes('satyagatra') || h.includes('ppks') || h.includes('sidaya')
                        || h.includes('pik-r') || h.includes('baduta') || h.includes('lansia')
                    ) {
                        return 'Ketahanan Keluarga';
                    }
                    if (
                        h.includes('mcpr') || h.includes('unmet need') || h.includes('mkjp')
                        || h.includes('target pb') || h.includes('kb momentum') || h.includes('kbpp')
                        || h.includes('alokon')
                    ) {
                        return 'KB & Kespro';
                    }
                    if (
                        h.includes('advokasi') || h.includes('genting') || h.includes('mbg')
                        || h.includes('komunikasi') || h.includes('imp') || h.includes('mekop')
                        || h.includes('elsimil') || h.includes('pendataan') || h.includes('krs')
                        || h.includes('kampung kb')
                    ) {
                        return 'Advokasi & Program';
                    }
                    return 'Lainnya';
                },

                buildHint(header) {
                    const h = String(header || '').toLowerCase();
                    if (h.includes('kompetensi')) {
                        return 'Contoh isian: 40 JP, 44 JP, atau klik "Tidak Ada".';
                    }
                    if (h.includes('%') || h.includes('persentase') || h.includes('mcpr') || h.includes('unmet need') || h.includes('elsimil') || h.includes('momentum')) {
                        return 'Format persentase atau angka target (misal: 1, 61.9%, 0.75, 100%, atau klik "Tidak Ada").';
                    }
                    return 'Format persentase atau angka target (misal: 1, 61.9%, 0.75, 100%, atau klik "Tidak Ada").';
                },

                get identityColumns() {
                    return this.columns.filter(c => c.role === 'identity');
                },

                get pkbColumns() {
                    return this.columns.filter(c => c.role === 'pkb');
                },

                get indicatorColumns() {
                    return this.columns.filter(c => c.role === 'indicator');
                },

                get availableCategories() {
                    const order = ['Semua', 'KB & Kespro', 'Advokasi & Program', 'Ketahanan Keluarga', 'Kompetensi', 'Lainnya'];
                    const present = new Set(['Semua']);
                    for (const c of this.indicatorColumns) {
                        if (c.category) present.add(c.category);
                    }
                    return order.filter(cat => present.has(cat));
                },

                resolveColorGroup(serverGroup, hex) {
                    if (serverGroup === 'red' || serverGroup === 'green' || serverGroup === 'blue' || serverGroup === 'none') {
                        return serverGroup;
                    }
                    const m = String(hex || '').trim().toLowerCase().match(/^#([0-9a-f]{6})$/);
                    if (!m) return 'none';
                    const r = parseInt(m[1].slice(0, 2), 16);
                    const g = parseInt(m[1].slice(2, 4), 16);
                    const b = parseInt(m[1].slice(4, 6), 16);
                    if (r > g + 25 && r > b + 25) return 'red';
                    if (g > r + 20 && g > b + 20) return 'green';
                    if (b > r + 20 && b > g + 20) return 'blue';
                    return 'none';
                },

                colorGroupRank(group) {
                    if (group === 'red') return 0;
                    if (group === 'green') return 2;
                    return 1;
                },

                hasVisibleBgSwatch(col) {
                    const bg = String((col && col.bgColor) || '').trim().toLowerCase();
                    return /^#[0-9a-f]{6}$/.test(bg) && bg !== '#ffffff';
                },

                indicatorCardClass(col) {
                    if (this.isModified(col.colIndex)) {
                        return 'border-amber-400 bg-amber-50/40 shadow-sm';
                    }
                    if (col.colorGroup === 'red') {
                        return 'border-rose-300 bg-rose-50/40 hover:border-rose-400';
                    }
                    if (col.colorGroup === 'green') {
                        return 'border-emerald-200 bg-emerald-50/30 hover:border-emerald-300';
                    }
                    if (col.colorGroup === 'blue') {
                        return 'border-sky-200 bg-sky-50/25 hover:border-sky-300';
                    }
                    return 'border-slate-200 bg-white hover:border-slate-300';
                },

                get redIndicatorCount() {
                    return this.indicatorColumns.filter(c => c.colorGroup === 'red').length;
                },

                get otherIndicatorCount() {
                    return this.indicatorColumns.filter(c => c.colorGroup !== 'red' && c.colorGroup !== 'green').length;
                },

                get greenIndicatorCount() {
                    return this.indicatorColumns.filter(c => c.colorGroup === 'green').length;
                },

                get filteredIndicatorColumns() {
                    const q = this.indicatorSearch.toLowerCase();
                    return this.indicatorColumns
                        .filter(col => {
                            if (this.categoryFilter !== 'Semua' && col.category !== this.categoryFilter) {
                                return false;
                            }
                            if (this.colorFilter === 'red' && col.colorGroup !== 'red') {
                                return false;
                            }
                            if (this.colorFilter === 'green' && col.colorGroup !== 'green') {
                                return false;
                            }
                            if (this.colorFilter === 'other' && (col.colorGroup === 'red' || col.colorGroup === 'green')) {
                                return false;
                            }

                            const val = String(this.draftValues[col.colIndex] || '').trim();
                            const isTa = this.isTidakAdaValue(val);

                            if (this.statusFilter === 'filled' && (val === '' || isTa)) {
                                return false;
                            }
                            if (this.statusFilter === 'tidak_ada' && !isTa) {
                                return false;
                            }
                            if (this.statusFilter === 'modified' && !this.isModified(col.colIndex)) {
                                return false;
                            }

                            if (!q) return true;
                            return (
                                String(col.header || '').toLowerCase().includes(q)
                                || String(col.colLetter || '').toLowerCase().includes(q)
                                || val.toLowerCase().includes(q)
                            );
                        })
                        .sort((a, b) => this.colorGroupRank(a.colorGroup) - this.colorGroupRank(b.colorGroup) || Number(a.colIndex) - Number(b.colIndex));
                },

                get pinnedRedIndicators() {
                    return this.filteredIndicatorColumns.filter(c => c.colorGroup === 'red');
                },

                get neutralIndicators() {
                    return this.filteredIndicatorColumns.filter(c => c.colorGroup !== 'red' && c.colorGroup !== 'green');
                },

                get bottomGreenIndicators() {
                    return this.filteredIndicatorColumns.filter(c => c.colorGroup === 'green');
                },

                get indicatorGroups() {
                    return [
                        {
                            key: 'red',
                            title: 'Indikator Merah — Prioritas (Dipin di Atas)',
                            subtitle: 'Perlu perhatian dan pembaruan terlebih dahulu sesuai sorotan merah di Spreadsheet.',
                            note: 'Catatan: Untuk indikator yang memiliki Target Kecamatan, warna sel se-kecamatan akan otomatis berubah menjadi Hijau jika total seluruh desa sama dengan target (atau tetap Merah jika belum sama). Indikator tanpa target kecamatan akan dicek secara manual oleh tim.',
                            icon: 'fa-solid fa-thumbtack text-rose-600',
                            headerClass: 'bg-rose-50 border-rose-200 text-rose-900',
                            badgeClass: 'bg-rose-600 text-white',
                            items: this.pinnedRedIndicators,
                        },
                        {
                            key: 'other',
                            title: 'Indikator Lainnya (Biru / Netral)',
                            subtitle: 'Indikator berwarna biru atau tanpa sorotan merah/hijau.',
                            note: '',
                            icon: 'fa-solid fa-layer-group text-sky-600',
                            headerClass: 'bg-slate-100 border-slate-200 text-slate-800',
                            badgeClass: 'bg-slate-700 text-white',
                            items: this.neutralIndicators,
                        },
                        {
                            key: 'green',
                            title: 'Indikator Hijau (Bagian Bawah)',
                            subtitle: 'Indikator dengan sel warna hijau di Spreadsheet, tetap bisa diedit kapan saja.',
                            note: '',
                            icon: 'fa-solid fa-circle-check text-emerald-600',
                            headerClass: 'bg-emerald-50 border-emerald-200 text-emerald-900',
                            badgeClass: 'bg-emerald-600 text-white',
                            items: this.bottomGreenIndicators,
                        },
                    ].filter(g => g.items.length > 0);
                },

                isTidakAdaValue(val) {
                    return String(val || '').trim().toLowerCase() === 'tidak ada';
                },

                parseNumeric(val) {
                    const raw = String(val === undefined || val === null ? '' : val).trim();
                    if (!raw || raw === '-') return 0;
                    const upper = raw.toUpperCase().replace(/\s+/g, ' ');
                    if (upper === 'TIDAK ADA' || upper === 'TIDAK' || upper === 'ADA') return 0;
                    const cleaned = raw.replace(/\s+/g, '').replace(/,/g, '.');
                    if (!/^-?\d+(\.\d+)?$/.test(cleaned)) return 0;
                    const num = Number(cleaned);
                    return Number.isFinite(num) ? num : 0;
                },

                roundTwo(num) {
                    return Math.round((Number(num) + Number.EPSILON) * 100) / 100;
                },

                formatNum(num) {
                    return Number(num || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
                },

                liveValidation(col) {
                    if (!col || !col.validation) {
                        return {
                            hasTarget: false,
                            target: 0,
                            otherDesaTotal: 0,
                            currentVal: 0,
                            liveTotal: 0,
                            diff: 0,
                            absDiff: 0,
                            matched: false,
                            neededForThisVillage: 0,
                            ruleType: 'sheet_target',
                            perPkbTarget: 0,
                            pkbCount: 0,
                            hasEmptyPkb: false,
                            currentPkbKey: '',
                            currentPkbName: '',
                            currentPkbVillageCount: 0,
                            pkbBreakdown: [],
                        };
                    }
                    const otherDesaTotal = this.roundTwo(col.validation.otherDesaTotal || 0);
                    const target = this.roundTwo(col.validation.target || 0);
                    const currentVal = this.parseNumeric(this.draftValues[col.colIndex]);
                    const liveTotal = this.roundTwo(otherDesaTotal + currentVal);
                    const diff = this.roundTwo(liveTotal - target);
                    const needed = this.roundTwo(target - otherDesaTotal);
                    const hasEmptyPkb = Boolean(col.validation.hasEmptyPkb);

                    return {
                        hasTarget: true,
                        target,
                        otherDesaTotal,
                        currentVal,
                        liveTotal,
                        diff,
                        absDiff: Math.abs(diff),
                        matched: !hasEmptyPkb && Math.abs(diff) < 1e-6,
                        neededForThisVillage: needed,
                        ruleType: col.validation.ruleType || 'sheet_target',
                        perPkbTarget: Number(col.validation.perPkbTarget || 0),
                        pkbCount: Number(col.validation.pkbCount || 0),
                        hasEmptyPkb,
                        currentPkbKey: col.validation.currentPkbKey || '',
                        currentPkbName: col.validation.currentPkbName || '',
                        currentPkbVillageCount: Number(col.validation.currentPkbVillageCount || 0),
                        pkbBreakdown: Array.isArray(col.validation.pkbBreakdown) ? col.validation.pkbBreakdown : [],
                    };
                },

                isModified(colIndex) {
                    const orig = String(this.originalValues[colIndex] ?? '').trim();
                    const curr = String(this.draftValues[colIndex] ?? '').trim();
                    return orig !== curr;
                },

                get modifiedEntries() {
                    const updates = {};
                    for (const col of this.columns) {
                        if (!col.editable || col.role === 'identity' || col.role === 'system') continue;
                        if (this.isModified(col.colIndex)) {
                            updates[String(col.colIndex)] = String(this.draftValues[col.colIndex] ?? '').trim();
                        }
                    }
                    return updates;
                },

                get modifiedCount() {
                    return Object.keys(this.modifiedEntries).length;
                },

                get canConfirmVillageAsValid() {
                    return (
                        !this.activeRowMeta.isUpdated
                        && this.modifiedCount === 0
                        && this.indicatorColumns.length > 0
                        && this.redIndicatorCount === 0
                    );
                },

                setTidakAda(colIndex) {
                    this.draftValues[colIndex] = 'Tidak Ada';
                },

                revertColumn(colIndex) {
                    this.draftValues[colIndex] = this.originalValues[colIndex] ?? '';
                },

                async saveChanges() {
                    if (this.saving || this.modifiedCount === 0) return;

                    const updates = this.modifiedEntries;
                    this.saving = true;
                    this.saveError = '';

                    try {
                        const res = await fetch(this.routes.update, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                rowIndex: this.activeRowMeta.rowIndex,
                                kabupaten: this.activeRowMeta.kabupaten,
                                kecamatan: this.activeRowMeta.kecamatan,
                                desa: this.activeRowMeta.desa,
                                updates: updates,
                            }),
                        });

                        const json = await res.json().catch(() => ({}));
                        if (!res.ok || !json.success) {
                            this.saveError = json.message || json.error || ('Gagal menyimpan perubahan (HTTP ' + res.status + ').');
                            this.showToast('error', this.saveError);
                            return;
                        }

                        if (Array.isArray(json.columns)) {
                            this.applyRowResponse(json);
                        } else {
                            for (const [k, v] of Object.entries(updates)) {
                                this.originalValues[k] = v;
                                this.draftValues[k] = v;
                            }
                        }

                        this.syncActiveRowToRegions();

                        this.lastSavedAt = json.updatedAt || 'Baru saja';
                        let toastMsg = 'Perubahan Desa ' + this.activeRowMeta.desa + ' berhasil disimpan ke Spreadsheet!';
                        if (Array.isArray(json.validationResults) && json.validationResults.length > 0) {
                            const okCount = json.validationResults.filter(v => v.matched).length;
                            const mismatchCount = json.validationResults.length - okCount;
                            const parts = [];
                            if (okCount > 0) parts.push(okCount + ' sesuai (Hijau se-kecamatan)');
                            if (mismatchCount > 0) parts.push(mismatchCount + ' belum sesuai (Merah se-kecamatan)');
                            toastMsg = 'Tersimpan! Validasi Target Kecamatan: ' + parts.join(', ') + '.';
                        }
                        this.showToast('success', toastMsg);
                    } catch (e) {
                        console.error(e);
                        this.saveError = 'Terjadi kesalahan jaringan saat menyimpan ke Spreadsheet.';
                        this.showToast('error', this.saveError);
                    } finally {
                        this.saving = false;
                    }
                },

                async confirmVillageAsValid() {
                    if (this.saving || !this.canConfirmVillageAsValid) return;

                    this.saving = true;
                    this.saveError = '';

                    try {
                        const res = await fetch(this.routes.update, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                rowIndex: this.activeRowMeta.rowIndex,
                                kabupaten: this.activeRowMeta.kabupaten,
                                kecamatan: this.activeRowMeta.kecamatan,
                                desa: this.activeRowMeta.desa,
                                confirmNoChanges: true,
                                updates: {},
                            }),
                        });

                        const json = await res.json().catch(() => ({}));
                        if (!res.ok || !json.success) {
                            this.saveError = json.message || json.error || ('Gagal mengonfirmasi data desa (HTTP ' + res.status + ').');
                            this.showToast('error', this.saveError);
                            return;
                        }

                        if (Array.isArray(json.columns)) {
                            this.applyRowResponse(json);
                        } else {
                            this.activeRowMeta.isUpdated = true;
                            this.activeRowMeta.keterangan = json.keterangan || 'Sudah Dicek / Sesuai';
                        }

                        this.syncActiveRowToRegions();
                        this.lastSavedAt = json.updatedAt || 'Baru saja';
                        this.showToast('success', 'Desa ' + this.activeRowMeta.desa + ' dikonfirmasi sudah sesuai dan tercatat di Spreadsheet!');
                    } catch (e) {
                        console.error(e);
                        this.saveError = 'Terjadi kesalahan jaringan saat mengonfirmasi data ke Spreadsheet.';
                        this.showToast('error', this.saveError);
                    } finally {
                        this.saving = false;
                    }
                },

                syncActiveRowToRegions() {
                    /* Sinkronkan juga PKB/NIP/Keterangan di daftar regions lokal */
                    const idx = this.regions.findIndex(r => r.rowIndex === this.activeRowMeta.rowIndex);
                    if (idx !== -1) {
                        this.regions[idx].pkb = this.activeRowMeta.pkb;
                        this.regions[idx].nip = this.activeRowMeta.nip;
                        this.regions[idx].keterangan = this.activeRowMeta.keterangan;
                        this.regions[idx].isUpdated = Boolean(this.activeRowMeta.isUpdated);
                        this.summary.updatedDesaCount = this.regions.filter(r => r.isUpdated).length;
                    }
                },

                showToast(type, message) {
                    clearTimeout(this._toastTimer);
                    this.toast = { show: true, type, message };
                    this._toastTimer = setTimeout(() => {
                        this.toast.show = false;
                    }, type === 'error' ? 6000 : 4000);
                },

                openStatusModal(tab = 'not_updated') {
                    const allowed = ['updated', 'not_updated', 'all', 'kecamatan_not_updated'];
                    this.statusModalTab = allowed.includes(tab) ? tab : 'not_updated';
                    this.statusModalSearch = '';
                    this.statusModalKabupaten = '';
                    this.statusModalKecFilter = 'zero';
                    this.statusModalLimit = 100;
                    this.statusModalOpen = true;
                },

                closeStatusModal() {
                    this.statusModalOpen = false;
                },

                setStatusModalTab(tab) {
                    const allowed = ['updated', 'not_updated', 'all', 'kecamatan_not_updated'];
                    this.statusModalTab = allowed.includes(tab) ? tab : 'not_updated';
                    this.statusModalLimit = 100;
                },

                loadMoreStatusModal() {
                    this.statusModalLimit += 100;
                },

                openVillageFromModal(item) {
                    this.statusModalOpen = false;
                    this.openVillageRow(item);
                },

                openKecamatanFromModal(kec) {
                    if (!kec) return;
                    this.selectedKabupaten = kec.kabupaten || '';
                    this.selectedKecamatan = kec.kecamatan || '';
                    this.desaSearch = '';
                    this.desaFilter = kec.notUpdatedDesa > 0 ? 'not_updated' : 'all';
                    this.statusModalOpen = false;
                    this.goToStep(2);
                },

                get validationModalCol() {
                    if (this.validationModalColIndex === null) return null;
                    return this.columns.find(c => Number(c.colIndex) === Number(this.validationModalColIndex)) || null;
                },

                get validationModalRows() {
                    const col = this.validationModalCol;
                    if (!col || !col.validation) return [];
                    const map = (col.validation && col.validation.villageValues) ? col.validation.villageValues : {};
                    const isPerPkb = col.validation.ruleType === 'per_pkb';
                    const currentPkbKey = String(col.validation.currentPkbKey || '');
                    const rows = (this.kecamatanVillages || []).map(v => {
                        const isCurrent = Boolean(v.isCurrent || Number(v.rowIndex) === Number(this.activeRowMeta.rowIndex));
                        const rawValue = isCurrent
                            ? String(this.draftValues[col.colIndex] ?? '').trim()
                            : String(map[String(v.rowIndex)] ?? '').trim();
                        const vPkbKey = String(v.pkbKey || '');
                        return {
                            rowIndex: v.rowIndex,
                            kodeDesa: v.kodeDesa || '',
                            desa: v.desa || '',
                            pkb: isCurrent ? (this.activeRowMeta.pkb || v.pkb || '') : (v.pkb || ''),
                            pkbKey: vPkbKey,
                            isSamePkb: isPerPkb && currentPkbKey !== '' && vPkbKey === currentPkbKey,
                            isCurrent,
                            rawValue,
                            numericValue: this.parseNumeric(rawValue),
                        };
                    });
                    return rows.sort((a, b) => {
                        if (a.isCurrent !== b.isCurrent) return a.isCurrent ? -1 : 1;
                        if (a.isSamePkb !== b.isSamePkb) return a.isSamePkb ? -1 : 1;
                        return Number(a.rowIndex) - Number(b.rowIndex);
                    });
                },

                get liveValidationModalPkbBreakdown() {
                    const col = this.validationModalCol;
                    if (!col || !col.validation || col.validation.ruleType !== 'per_pkb') return [];
                    const live = this.liveValidation(col);
                    const list = Array.isArray(col.validation.pkbBreakdown) ? col.validation.pkbBreakdown : [];
                    return list.map(item => {
                        const isCur = Boolean(item.isCurrentPkb);
                        const total = isCur ? live.liveTotal : this.roundTwo(item.total || 0);
                        const target = Number(item.target || live.perPkbTarget || 132);
                        const diff = this.roundTwo(total - target);
                        return {
                            ...item,
                            total,
                            target,
                            diff,
                            absDiff: Math.abs(diff),
                            matched: Math.abs(diff) < 1e-6,
                        };
                    });
                },

                get filteredValidationModalRows() {
                    const q = String(this.validationModalSearch || '').trim().toLowerCase();
                    if (!q) return this.validationModalRows;
                    return this.validationModalRows.filter(v => (
                        String(v.desa || '').toLowerCase().includes(q)
                        || String(v.kodeDesa || '').toLowerCase().includes(q)
                        || String(v.pkb || '').toLowerCase().includes(q)
                        || String(v.rawValue || '').toLowerCase().includes(q)
                    ));
                },

                openValidationBreakdown(col) {
                    if (!col || !col.validation) return;
                    this.validationModalColIndex = col.colIndex;
                    this.validationModalSearch = '';
                },

                closeValidationBreakdown() {
                    this.validationModalColIndex = null;
                    this.validationModalSearch = '';
                },

                openOtherVillageFromValidation(v) {
                    if (!v || !v.rowIndex || v.isCurrent) return;
                    if (this.modifiedCount > 0) {
                        const ok = window.confirm('Ada ' + this.modifiedCount + ' perubahan yang belum disimpan di desa ini. Yakin ingin pindah ke Desa ' + v.desa + ' tanpa menyimpan?');
                        if (!ok) return;
                    }
                    const match = this.regions.find(r => Number(r.rowIndex) === Number(v.rowIndex));
                    const target = match || {
                        rowIndex: v.rowIndex,
                        kabupaten: this.activeRowMeta.kabupaten,
                        kecamatan: this.activeRowMeta.kecamatan,
                        desa: v.desa,
                    };
                    this.closeValidationBreakdown();
                    this.openVillageRow(target);
                },
            };
        };

        document.addEventListener('alpine:init', function () {
            if (window.Alpine && typeof window.Alpine.data === 'function') {
                window.Alpine.data('skpDesaApp', window.skpDesaApp);
            }
        });
    </script>

    <div x-data="skpDesaApp()"
        @keydown.escape.window="if (validationModalColIndex !== null) { closeValidationBreakdown(); } else if (statusModalOpen) { closeStatusModal(); }"
        class="min-h-screen bg-slate-50 py-6 sm:py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto space-y-6">

            {{-- HEADER HALAMAN --}}
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-7 flex flex-col gap-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold">
                            <i class="fa-solid fa-table-cells"></i>
                            <span>Spreadsheet Indikator SKP Per Desa (Aceh)</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Update Indikator SKP Desa
                        </h1>
                        <p class="text-sm sm:text-base text-slate-600 max-w-2xl">
                            Pilih Kabupaten, Kecamatan, dan Desa, lalu perbarui nama PKB, NIP, serta 37 indikator SKP desa langsung ke Google Spreadsheet.
                        </p>
                    </div>

                    @if($isConfigured)
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="loadRegions(true)"
                                    :disabled="loadingRegions"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 text-sm font-bold shadow-sm transition cursor-pointer disabled:opacity-50">
                                <i class="fa-solid fa-arrows-rotate" :class="loadingRegions ? 'fa-spin text-sky-600' : 'text-slate-600'"></i>
                                <span x-text="loadingRegions ? 'Menyegarkan...' : 'Segarkan Data'">Segarkan Data</span>
                            </button>
                        </div>
                    @endif
                </div>

                @if($isConfigured)
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <button type="button"
                                    @click="openStatusModal('updated')"
                                    :disabled="loadingRegions"
                                    class="group text-left rounded-2xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/70 hover:border-emerald-300 px-4 py-3.5 transition cursor-pointer flex items-center justify-between gap-3 disabled:opacity-60 disabled:cursor-wait">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <i class="fa-solid fa-circle-check text-base"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-800">Desa Sudah Update</div>
                                        <div x-show="loadingRegions" class="h-6 w-24 rounded-md bg-emerald-200/80 animate-pulse mt-1"></div>
                                        <div x-show="!loadingRegions" style="display: none;">
                                            <div class="text-lg sm:text-xl font-extrabold text-emerald-900">
                                                <span x-text="formatNum(updatedDesaCount)">0</span>
                                                <span class="text-xs sm:text-sm font-bold text-emerald-700">desa</span>
                                            </div>
                                            <div class="text-[11px] font-semibold text-emerald-700/90"
                                                 x-text="'dari ' + formatNum(totalDesaCount) + ' desa'"></div>
                                        </div>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-emerald-200 text-emerald-800 text-xs font-bold shrink-0 group-hover:border-emerald-300">
                                    <span>Lihat detail</span>
                                    <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition"></i>
                                </span>
                            </button>

                            <button type="button"
                                    @click="openStatusModal('not_updated')"
                                    :disabled="loadingRegions"
                                    class="group text-left rounded-2xl border border-rose-200 bg-rose-50/70 hover:bg-rose-100/70 hover:border-rose-300 px-4 py-3.5 transition cursor-pointer flex items-center justify-between gap-3 disabled:opacity-60 disabled:cursor-wait">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <i class="fa-solid fa-clock text-base"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold uppercase tracking-wider text-rose-800">Desa Belum Update</div>
                                        <div x-show="loadingRegions" class="h-6 w-24 rounded-md bg-rose-200/80 animate-pulse mt-1"></div>
                                        <div x-show="!loadingRegions" style="display: none;">
                                            <div class="text-lg sm:text-xl font-extrabold text-rose-900">
                                                <span x-text="formatNum(notUpdatedDesaCount)">0</span>
                                                <span class="text-xs sm:text-sm font-bold text-rose-700">desa</span>
                                            </div>
                                            <div class="text-[11px] font-semibold text-rose-700/90"
                                                 x-text="'dari ' + formatNum(totalDesaCount) + ' desa'"></div>
                                        </div>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-rose-200 text-rose-800 text-xs font-bold shrink-0 group-hover:border-rose-300">
                                    <span>Lihat detail</span>
                                    <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition"></i>
                                </span>
                            </button>

                            <button type="button"
                                    @click="openStatusModal('kecamatan_not_updated')"
                                    :disabled="loadingRegions"
                                    class="group text-left rounded-2xl border border-amber-200 bg-amber-50/70 hover:bg-amber-100/70 hover:border-amber-300 px-4 py-3.5 transition cursor-pointer flex flex-col justify-between gap-2.5 disabled:opacity-60 disabled:cursor-wait">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                            <i class="fa-solid fa-map-location-dot text-base"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold uppercase tracking-wider text-amber-900">Kecamatan Belum Update</div>
                                            <div x-show="loadingRegions" class="h-6 w-24 rounded-md bg-amber-200/80 animate-pulse mt-1"></div>
                                            <div x-show="!loadingRegions" style="display: none;" class="text-lg sm:text-xl font-extrabold text-amber-950">
                                                <span x-text="formatNum(zeroUpdatedKecamatanCount)">0</span>
                                                <span class="text-xs sm:text-sm font-bold text-amber-800">dari <span x-text="formatNum(totalKecamatanCount)">0</span> kec.</span>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-amber-200 text-amber-900 text-xs font-bold shrink-0 group-hover:border-amber-300">
                                        <span>Lihat detail</span>
                                        <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition"></i>
                                    </span>
                                </div>
                                <div x-show="!loadingRegions" style="display: none;"
                                     class="pt-2 border-t border-amber-200/70 flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800"
                                          x-text="'Belum mulai: ' + formatNum(zeroUpdatedKecamatanCount)"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900"
                                          x-text="'Sebagian: ' + formatNum(partialUpdatedKecamatanCount)"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800"
                                          x-text="'Selesai: ' + formatNum(completedKecamatanCount)"></span>
                                </div>
                            </button>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-slate-600">
                                <span>
                                    Progres Update:
                                    <strong class="text-slate-900" x-text="loadingRegions ? '...' : (formatNum(updatedDesaCount) + ' / ' + formatNum(totalDesaCount) + ' desa')">...</strong>
                                </span>
                                <span class="font-bold text-emerald-700" x-text="loadingRegions ? '...' : (updateProgressPercent + '%')">...</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                     :style="{ width: updateProgressPercent + '%' }"></div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- PANDUAN SETUP JIKA BELUM DIKONFIGURASI --}}
            @if(!$isConfigured)
                <div class="bg-white rounded-3xl border border-amber-300 shadow-sm p-6 sm:p-8 space-y-5">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-plug-circle-exclamation text-2xl"></i>
                        </div>
                        <div class="space-y-1">
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">
                                Integrasi Google Spreadsheet SKP Desa Belum Dihubungkan
                            </h2>
                            <p class="text-sm sm:text-base text-slate-600">
                                Halaman ini sudah siap dipakai, tinggal menghubungkan URL Web App Google Apps Script dari file Excel SKP Per Desa Anda.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-sky-600 text-white text-xs font-bold">1</span>
                            <h3 class="text-sm font-bold text-slate-900">Upload Excel ke Google Drive</h3>
                            <p class="text-xs sm:text-sm text-slate-600">
                                Unggah file <strong>ACEH - SKP PER DESA FINAL.xlsx</strong> ke Google Drive, lalu buka dengan Google Spreadsheet dan pilih <em>File &rarr; Simpan sebagai Google Spreadsheet</em>.
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-sky-600 text-white text-xs font-bold">2</span>
                            <h3 class="text-sm font-bold text-slate-900">Pasang Kode Apps Script</h3>
                            <p class="text-xs sm:text-sm text-slate-600">
                                Buka <em>Ekstensi &rarr; Apps Script</em>, tempel kode dari <code class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 text-xs">laporan-pkl/docs/google-apps-script-skp-desa.gs</code>, lalu <em>Terapkan sebagai Aplikasi Web</em> (akses: Siapa saja).
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-sky-600 text-white text-xs font-bold">3</span>
                            <h3 class="text-sm font-bold text-slate-900">Isi URL di .env Server</h3>
                            <p class="text-xs sm:text-sm text-slate-600">
                                Salin URL <code class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 text-xs">.../exec</code> ke variabel <code class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 text-xs">SKP_DESA_SCRIPT_URL</code> di file <code class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 text-xs">.env</code>, lalu segarkan halaman ini.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- WORKSPACE UTAMA --}}
            <div x-show="isConfigured" @if(!$isConfigured) style="display: none;" @endif class="space-y-6">

                {{-- STEPPER 3 LANGKAH INTERAKTIF --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <button type="button"
                            @click="goToStep(1)"
                            class="flex items-center gap-3.5 p-4 rounded-2xl border bg-white shadow-sm transition text-left cursor-pointer hover:border-sky-400"
                            :class="step === 1 ? 'border-sky-500 bg-sky-50/70 ring-2 ring-sky-500/30' : (selectedKabupaten && selectedKecamatan ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200')">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0"
                            :class="step > 1 && selectedKabupaten && selectedKecamatan ? 'bg-emerald-600 text-white' : (step === 1 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-600')">
                            <i class="fa-solid fa-check" x-show="step > 1 && selectedKabupaten && selectedKecamatan" style="display: none;"></i>
                            <span x-show="!(step > 1 && selectedKabupaten && selectedKecamatan)">1</span>
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 truncate">1. Pilih Wilayah</div>
                            <div class="text-xs text-slate-500 truncate"
                                x-text="selectedKecamatan ? (selectedKabupaten + ' - ' + selectedKecamatan) : 'Pilih Kabupaten &amp; Kecamatan'">
                                Pilih Kabupaten &amp; Kecamatan
                            </div>
                        </div>
                    </button>

                    <button type="button"
                            @click="if (selectedKabupaten && selectedKecamatan) goToStep(2)"
                            :disabled="!selectedKabupaten || !selectedKecamatan"
                            class="flex items-center gap-3.5 p-4 rounded-2xl border bg-white shadow-sm transition text-left disabled:opacity-60 disabled:cursor-not-allowed"
                            :class="step === 2 ? 'border-sky-500 bg-sky-50/70 ring-2 ring-sky-500/30 cursor-pointer' : (selectedRow ? 'border-emerald-200 bg-emerald-50/40 cursor-pointer hover:border-sky-400' : 'border-slate-200')">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0"
                            :class="step > 2 && selectedRow ? 'bg-emerald-600 text-white' : (step === 2 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-600')">
                            <i class="fa-solid fa-check" x-show="step > 2 && selectedRow" style="display: none;"></i>
                            <span x-show="!(step > 2 && selectedRow)">2</span>
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 truncate">2. Pilih Desa</div>
                            <div class="text-xs text-slate-500 truncate"
                                x-text="selectedRow ? selectedRow.desa : (selectedKecamatan ? filteredDesaList.length + ' desa tersedia' : 'Menunggu wilayah')">
                                Menunggu wilayah
                            </div>
                        </div>
                    </button>

                    <div class="flex items-center gap-3.5 p-4 rounded-2xl border bg-white shadow-sm transition text-left"
                        :class="step === 3 ? 'border-sky-500 bg-sky-50/70 ring-2 ring-sky-500/30' : 'border-slate-200'">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0"
                            :class="step === 3 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-600'">
                            3
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 truncate">3. Edit &amp; Simpan Indikator</div>
                            <div class="text-xs text-slate-500 truncate"
                                x-text="step === 3 && selectedRow ? (modifiedCount > 0 ? modifiedCount + ' kolom diubah' : 'Siap diedit') : 'PKB, NIP, &amp; 37 Indikator'">
                                PKB, NIP, &amp; 37 Indikator
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ERROR GLOBAL WILAYAH --}}
                <div x-show="regionsError" style="display: none;"
                    class="rounded-2xl border border-red-200 bg-red-50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-red-800">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-circle-exclamation text-lg mt-0.5 shrink-0"></i>
                        <div>
                            <div class="text-sm font-bold">Gagal memuat data wilayah dari Spreadsheet</div>
                            <p class="text-xs sm:text-sm mt-0.5" x-text="regionsError"></p>
                        </div>
                    </div>
                    <button type="button" @click="loadRegions(true)"
                            class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-bold shrink-0 transition cursor-pointer">
                        Coba Lagi
                    </button>
                </div>

                {{-- ================= LANGKAH 1: PILIH KABUPATEN & KECAMATAN ================= --}}
                <section x-show="step === 1" class="space-y-6">
                    {{-- RINGKASAN DATA SHEET --}}
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kabupaten / Kota</div>
                            <div x-show="loadingRegions" class="h-7 w-16 rounded-lg bg-slate-200 animate-pulse mt-1.5"></div>
                            <div x-show="!loadingRegions" class="text-2xl font-extrabold text-slate-900 mt-1" x-text="summary.totalKabupaten || kabupatenOptions.length || '—'">—</div>
                        </div>
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Kecamatan</div>
                            <div x-show="loadingRegions" class="h-7 w-16 rounded-lg bg-slate-200 animate-pulse mt-1.5"></div>
                            <div x-show="!loadingRegions" class="text-2xl font-extrabold text-slate-900 mt-1" x-text="summary.totalKecamatan || '—'">—</div>
                        </div>
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Desa</div>
                            <div x-show="loadingRegions" class="h-7 w-20 rounded-lg bg-sky-100 animate-pulse mt-1.5"></div>
                            <div x-show="!loadingRegions" class="text-2xl font-extrabold text-sky-700 mt-1" x-text="summary.totalDesa || regions.length || '—'">—</div>
                        </div>
                        <div class="bg-white rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-sm">
                            <div class="text-xs font-semibold text-amber-800 uppercase tracking-wider">Desa PKB Kosong</div>
                            <div x-show="loadingRegions" class="h-7 w-16 rounded-lg bg-amber-200/70 animate-pulse mt-1.5"></div>
                            <div x-show="!loadingRegions" class="text-2xl font-extrabold text-amber-700 mt-1" x-text="summary.emptyPkbCount ?? '—'">—</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        {{-- PANEL KIRI: PILIH KABUPATEN -> KECAMATAN --}}
                        <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
                            <div class="border-b border-slate-100 pb-4">
                                <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-map-location-dot text-sky-600"></i>
                                    <span>Pilih Wilayah Kabupaten &amp; Kecamatan</span>
                                </h2>
                                <p class="text-sm text-slate-500 mt-0.5">
                                    Pilih wilayah tugas terlebih dahulu untuk melihat daftar desa di kecamatan tersebut.
                                </p>
                            </div>

                            <div x-show="loadingRegions" class="rounded-2xl border-2 border-sky-200 bg-sky-50/80 p-5 flex items-center gap-4 text-sky-900">
                                <div class="w-10 h-10 rounded-full border-4 border-sky-200 border-t-sky-600 animate-spin shrink-0"></div>
                                <div>
                                    <div class="text-sm sm:text-base font-bold">Sedang Memuat Data Wilayah...</div>
                                    <p class="text-xs sm:text-sm text-sky-800 mt-0.5">Mengambil daftar 23 Kabupaten/Kota, Kecamatan, dan Desa dari Google Spreadsheet.</p>
                                </div>
                            </div>

                            <div x-show="!loadingRegions" class="space-y-4">
                                <div>
                                    <label for="skp-kabupaten" class="block text-sm font-bold text-slate-700 mb-1.5">
                                        1. Kabupaten / Kota
                                    </label>
                                    <select id="skp-kabupaten"
                                            x-model="selectedKabupaten"
                                            @change="onKabupatenChange()"
                                            class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-base font-medium focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none">
                                        <option value="">— Pilih Kabupaten / Kota —</option>
                                        <template x-for="kab in kabupatenOptions" :key="kab.name">
                                            <option :value="kab.name" x-text="kab.name + ' (' + kab.count + ' desa)'"></option>
                                        </template>
                                    </select>
                                </div>

                                <div>
                                    <label for="skp-kecamatan" class="block text-sm font-bold text-slate-700 mb-1.5">
                                        2. Kecamatan
                                    </label>
                                    <select id="skp-kecamatan"
                                            x-model="selectedKecamatan"
                                            :disabled="!selectedKabupaten"
                                            class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-base font-medium focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none disabled:bg-slate-100 disabled:text-slate-400">
                                        <option value="" x-text="selectedKabupaten ? '— Pilih Kecamatan —' : 'Pilih Kabupaten terlebih dahulu'"></option>
                                        <template x-for="kec in kecamatanOptions" :key="kec.name">
                                            <option :value="kec.name" x-text="(kec.kode ? kec.kode + ' - ' : '') + kec.name + ' (' + kec.count + ' desa)'"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-xs text-slate-500" x-show="cachedAt">
                                        <i class="fa-regular fa-clock mr-1"></i>
                                        Diperbarui: <span x-text="cachedAt"></span>
                                    </span>
                                    <button type="button"
                                            @click="goToStep(2)"
                                            :disabled="!selectedKabupaten || !selectedKecamatan"
                                            class="ml-auto inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm sm:text-base font-bold shadow-sm transition cursor-pointer disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                                        <span>Lanjut ke Pilih Desa</span>
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- PANEL KANAN: CARI CEPAT DESA / PKB / NIP --}}
                        <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-4">
                            <div class="border-b border-slate-100 pb-4">
                                <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-magnifying-glass text-indigo-600"></i>
                                    <span>Cari Cepat Desa / PKB / NIP</span>
                                </h2>
                                <p class="text-sm text-slate-500 mt-0.5">
                                    Langsung lompat ke desa tertentu tanpa memilih kabupaten satu per satu.
                                </p>
                            </div>

                            <div class="relative">
                                <input type="text"
                                    x-model.trim="quickSearch"
                                    :disabled="loadingRegions"
                                    :placeholder="loadingRegions ? 'Menunggu data wilayah selesai dimuat...' : 'Ketik min. 2 huruf (misal: Keude, Aziza, 1984...)'"
                                    class="w-full min-h-[46px] pl-10 pr-9 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-slate-900 text-sm sm:text-base focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none disabled:opacity-60">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                                <button type="button"
                                        x-show="quickSearch"
                                        @click="quickSearch = ''"
                                        style="display: none;"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                            <div x-show="quickSearch.length < 2" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-5 text-center text-xs sm:text-sm text-slate-500">
                                Ketik nama desa, nama PKB, atau NIP (minimal 2 karakter) untuk menampilkan hasil cepat dari <span class="font-semibold text-slate-700" x-text="regions.length || 0"></span> desa.
                            </div>

                            <div x-show="quickSearch.length >= 2" style="display: none;" class="space-y-2 max-h-[340px] overflow-y-auto pr-1">
                                <template x-if="quickSearchResults.length === 0">
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-center text-sm text-slate-500">
                                        Tidak ditemukan desa/PKB yang cocok dengan "<span class="font-semibold" x-text="quickSearch"></span>".
                                    </div>
                                </template>
                                <template x-for="item in quickSearchResults" :key="item.rowIndex">
                                    <button type="button"
                                            @click="openVillageRow(item)"
                                            class="w-full text-left p-3.5 rounded-xl border border-slate-200 hover:border-sky-400 hover:bg-sky-50/50 transition cursor-pointer flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="text-sm font-bold text-slate-900 truncate" x-text="item.desa"></span>
                                                <span x-show="item.kodeDesa" style="display: none;"
                                                      class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold shrink-0"
                                                      x-text="item.kodeDesa"></span>
                                                <span x-show="item.isUpdated" style="display: none;"
                                                      class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold shrink-0">
                                                    Sudah Diubah
                                                </span>
                                            </div>
                                            <div class="text-xs text-slate-500 truncate" x-text="item.kecamatan + ' · ' + item.kabupaten"></div>
                                            <div class="text-xs mt-1 truncate" :class="item.pkb ? 'text-sky-700 font-medium' : 'text-amber-700 font-semibold'"
                                                x-text="item.pkb ? ('PKB: ' + item.pkb + (item.nip ? ' (' + item.nip + ')' : '')) : 'PKB belum diisi'"></div>
                                        </div>
                                        <span class="px-2.5 py-1.5 rounded-lg bg-sky-100 text-sky-700 text-xs font-bold shrink-0">
                                            Edit <i class="fa-solid fa-arrow-right ml-1"></i>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ================= LANGKAH 2: PILIH DESA DI KECAMATAN ================= --}}
                <section x-show="step === 2" style="display: none;" class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-sky-700">
                                <span x-text="selectedKabupaten"></span> &bull; KEC. <span x-text="selectedKecamatan"></span>
                            </div>
                            <h2 class="text-xl font-bold text-slate-900 mt-0.5">
                                Pilih Desa yang Akan Diperbarui
                            </h2>
                            <p class="text-sm text-slate-500">
                                Menampilkan <span class="font-semibold text-slate-700" x-text="filteredDesaList.length"></span> dari <span class="font-semibold text-slate-700" x-text="desaInSelectedKecamatan.length"></span> desa di kecamatan ini.
                            </p>
                        </div>
                        <button type="button"
                                @click="goToStep(1)"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition cursor-pointer shrink-0">
                            <i class="fa-solid fa-arrow-left"></i>
                            <span>Ganti Wilayah</span>
                        </button>
                    </div>

                    {{-- FILTER DESA --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="relative flex-1 max-w-md">
                            <input type="text"
                                x-model.trim="desaSearch"
                                placeholder="Cari nama desa, nama PKB, atau NIP..."
                                class="w-full min-h-[44px] pl-10 pr-4 py-2 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-slate-900 text-sm sm:text-base focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="desaFilter = 'all'"
                                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer"
                                    :class="desaFilter === 'all' ? 'bg-sky-600 text-white border-sky-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'">
                                Semua Desa (<span x-text="desaInSelectedKecamatan.length"></span>)
                            </button>
                            <button type="button"
                                    @click="desaFilter = 'not_updated'"
                                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer"
                                    :class="desaFilter === 'not_updated' ? 'bg-slate-800 text-white border-slate-800 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'">
                                Belum Diubah (<span x-text="notUpdatedInKecamatanCount"></span>)
                            </button>
                            <button type="button"
                                    @click="desaFilter = 'updated'"
                                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer"
                                    :class="desaFilter === 'updated' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'">
                                Sudah Diubah (<span x-text="updatedInKecamatanCount"></span>)
                            </button>
                            <button type="button"
                                    @click="desaFilter = 'empty_pkb'"
                                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer"
                                    :class="desaFilter === 'empty_pkb' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'">
                                PKB Kosong (<span x-text="emptyPkbInKecamatanCount"></span>)
                            </button>
                        </div>
                    </div>

                    <div x-show="loadingRow" style="display: none;"
                        class="rounded-2xl border border-sky-200 bg-sky-50 p-4 flex items-center gap-3 text-sky-800 text-sm font-medium">
                        <i class="fa-solid fa-spinner fa-spin text-base"></i>
                        <span>Mengambil 37 indikator desa dari Google Spreadsheet...</span>
                    </div>

                    <div x-show="rowError" style="display: none;"
                        class="rounded-2xl border border-red-200 bg-red-50 p-4 flex items-start gap-2.5 text-red-700 text-sm">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                        <span x-text="rowError"></span>
                    </div>

                    {{-- GRID DESA --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <template x-for="d in filteredDesaList" :key="d.rowIndex">
                            <button type="button"
                                    @click="openVillageRow(d)"
                                    :disabled="loadingRow"
                                    class="group text-left rounded-2xl border border-slate-200 bg-slate-50/60 hover:bg-white hover:border-sky-400 hover:shadow-md p-4 transition cursor-pointer flex flex-col justify-between gap-3 disabled:opacity-60">
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-sky-700 leading-snug" x-text="d.desa"></h3>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <span x-show="d.kodeDesa" style="display: none;"
                                                  class="px-2 py-0.5 rounded-md bg-sky-100 text-sky-700 text-[11px] font-bold"
                                                  x-text="d.kodeDesa"></span>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-600 text-[11px] font-semibold"
                                                x-text="'Baris ' + d.rowIndex"></span>
                                        </div>
                                    </div>

                                    <div class="space-y-1 text-xs sm:text-sm">
                                        <div class="flex items-center gap-1.5" :class="d.pkb ? 'text-slate-700' : 'text-amber-700 font-semibold'">
                                            <i class="fa-solid fa-user-tie w-4 text-center" :class="d.pkb ? 'text-sky-600' : 'text-amber-600'"></i>
                                            <span class="truncate" x-text="d.pkb || 'PKB belum diisi'"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-slate-500">
                                            <i class="fa-regular fa-id-card w-4 text-center text-slate-400"></i>
                                            <span class="truncate" x-text="d.nip || 'NIP kosong'"></span>
                                        </div>
                                        <div class="pt-1 flex flex-wrap items-center gap-1.5">
                                            <span x-show="d.isUpdated" style="display: none;"
                                                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                                                <i class="fa-solid fa-circle-check text-[10px]"></i>
                                                <span>Sudah Diubah</span>
                                            </span>
                                            <span x-show="!d.isUpdated"
                                                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-600 text-[11px] font-semibold">
                                                <span>Belum Diubah</span>
                                            </span>
                                        </div>
                                        <div x-show="d.keterangan" style="display: none;"
                                             class="text-[11px] text-emerald-700 truncate"
                                             x-text="d.keterangan"></div>
                                    </div>
                                </div>

                                <div class="pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-xs font-bold text-sky-700">
                                    <span>Buka &amp; Edit Indikator</span>
                                    <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition"></i>
                                </div>
                            </button>
                        </template>
                    </div>

                    <template x-if="filteredDesaList.length === 0">
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                            Tidak ada desa yang sesuai dengan filter saat ini.
                        </div>
                    </template>
                </section>

                {{-- ================= LANGKAH 3: EDIT DATA PKB & 37 INDIKATOR ================= --}}
                <section x-show="step === 3" style="display: none;" class="space-y-6">

                    {{-- STICKY HEADER ACTION BAR --}}
                    <div class="sticky top-20 z-30 bg-white/95 backdrop-blur rounded-2xl border border-slate-200 shadow-md p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-sky-700"
                                    x-text="(activeRowMeta.kodeDesa ? 'Kode ' + activeRowMeta.kodeDesa + ' · ' : '') + activeRowMeta.kabupaten + ' · KEC. ' + activeRowMeta.kecamatan"></span>
                                <span x-show="modifiedCount > 0" style="display: none;"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                                    <i class="fa-solid fa-pen"></i>
                                    <span x-text="modifiedCount + ' perubahan belum disimpan'"></span>
                                </span>
                                <span x-show="modifiedCount === 0 && lastSavedAt" style="display: none;"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span x-text="'Tersimpan ' + lastSavedAt"></span>
                                </span>
                            </div>
                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 truncate mt-0.5">
                                Desa <span x-text="activeRowMeta.desa"></span>
                            </h2>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="goToStep(2)"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Ganti Desa</span>
                            </button>
                            <button type="button"
                                    x-show="canConfirmVillageAsValid"
                                    @click="confirmVillageAsValid()"
                                    :disabled="saving"
                                    style="display: none;"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer disabled:opacity-60">
                                <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-circle-check'"></i>
                                <span x-text="saving ? 'Menyimpan...' : 'Konfirmasi Data Sudah Sesuai'">Konfirmasi Data Sudah Sesuai</span>
                            </button>
                            <button type="button"
                                    @click="saveChanges()"
                                    :disabled="saving || modifiedCount === 0"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer"
                                    :class="modifiedCount > 0 && !saving ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i>
                                <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                            </button>
                        </div>
                    </div>

                    {{-- ERROR SIMPAN --}}
                    <div x-show="saveError" style="display: none;"
                        class="rounded-2xl border border-red-200 bg-red-50 p-4 flex items-start gap-2.5 text-red-700 text-sm font-medium">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                        <span x-text="saveError"></span>
                    </div>

                    {{-- KARTU IDENTITAS DESA & DATA PKB --}}
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h3 class="text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-id-badge text-sky-600"></i>
                                    <span>Identitas Wilayah &amp; Data PKB</span>
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-500">
                                    Wilayah Kabupaten/Kecamatan/Desa dikunci agar tidak tertukar. Nama PKB &amp; NIP dapat diubah jika petugas berganti.
                                </p>
                            </div>
                        </div>

                        {{-- READONLY WILAYAH --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                            <template x-for="col in identityColumns" :key="col.colIndex">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between gap-1">
                                        <span x-text="col.header"></span>
                                        <i class="fa-solid fa-lock text-slate-400"></i>
                                    </div>
                                    <div class="text-sm sm:text-base font-bold text-slate-800 mt-1" x-text="col.value || '—'"></div>
                                </div>
                            </template>
                        </div>

                        {{-- EDITABLE NAMA PKB & NIP --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                            <template x-for="col in pkbColumns" :key="col.colIndex">
                                <div class="rounded-2xl border p-4 space-y-2 transition"
                                    :class="isModified(col.colIndex) ? 'border-amber-400 bg-amber-50/40' : 'border-slate-200 bg-white'">
                                    <div class="flex items-center justify-between gap-2">
                                        <label :for="'skp-col-' + col.colIndex" class="text-sm font-bold text-slate-800 flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-bold" x-text="'Kolom ' + col.colLetter"></span>
                                            <span x-text="col.header"></span>
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <span x-show="isModified(col.colIndex)" style="display: none;"
                                                class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                                                Diubah
                                            </span>
                                            <button type="button"
                                                    x-show="isModified(col.colIndex)"
                                                    @click="revertColumn(col.colIndex)"
                                                    style="display: none;"
                                                    class="text-xs font-bold text-slate-600 hover:text-slate-900 underline cursor-pointer">
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                    <input :id="'skp-col-' + col.colIndex"
                                        type="text"
                                        x-model="draftValues[col.colIndex]"
                                        :placeholder="String(col.header || '').trim().toUpperCase() === 'NIP' ? 'Contoh: 198409062010011009' : 'Masukkan nama PKB/PPPK...'"
                                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-slate-900 text-base font-medium outline-none transition"
                                        :class="isModified(col.colIndex) ? 'border-amber-400 bg-white focus:ring-2 focus:ring-amber-400/25' : 'border-slate-300 bg-slate-50 focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20'">
                                </div>
                            </template>
                        </div>

                        {{-- STATUS KETERANGAN OTOMATIS DI SPREADSHEET --}}
                        <div class="rounded-2xl border px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                             :class="activeRowMeta.isUpdated ? 'border-emerald-200 bg-emerald-50/70' : 'border-slate-200 bg-slate-50'">
                            <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"
                                      :class="activeRowMeta.isUpdated ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">
                                    <i class="fa-solid" :class="activeRowMeta.isUpdated ? 'fa-circle-check' : 'fa-clock'"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold uppercase tracking-wider flex items-center gap-1.5"
                                         :class="activeRowMeta.isUpdated ? 'text-emerald-800' : 'text-slate-600'">
                                        <span>Status Kolom KETERANGAN</span>
                                        <i class="fa-solid fa-lock text-[10px] opacity-70"></i>
                                    </div>
                                    <div class="text-xs sm:text-sm font-semibold mt-0.5 break-words"
                                         :class="activeRowMeta.isUpdated ? 'text-emerald-900' : 'text-slate-600'"
                                         x-text="activeRowMeta.keterangan || (redIndicatorCount > 0 ? ('Belum diubah — masih ada ' + redIndicatorCount + ' indikator merah yang perlu diperbarui lalu disimpan.') : 'Belum tercatat di kolom KETERANGAN. Karena tidak ada indikator merah, Anda dapat klik Konfirmasi Data Sudah Sesuai.')">
                                    </div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold shrink-0 self-start sm:self-center"
                                  :class="activeRowMeta.isUpdated ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700'"
                                  x-text="activeRowMeta.isUpdated ? 'Sudah Diubah' : 'Belum Diubah'"></span>
                        </div>
                    </div>

                    {{-- KARTU 37 INDIKATOR SKP DESA --}}
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-list-check text-emerald-600"></i>
                                    <span>Indikator SKP Per Desa (<span x-text="indicatorColumns.length"></span> Indikator)</span>
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-500">
                                    Ubah angka/isian yang diperlukan. Klik tombol <strong>Tidak Ada</strong> jika kegiatan/target tidak dilaksanakan di desa ini.
                                </p>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">
                                Menampilkan <span class="font-bold text-slate-800" x-text="filteredIndicatorColumns.length"></span> indikator
                            </span>
                        </div>

                        {{-- FILTER & PENCARIAN INDIKATOR --}}
                        <div class="space-y-3 bg-slate-50 rounded-2xl border border-slate-200 p-4">
                            <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                                <div class="relative flex-1">
                                    <input type="text"
                                        x-model.trim="indicatorSearch"
                                        placeholder="Cari nama indikator (contoh: mCPR, GENTING, BKL, Elsimil, UPPKA...)"
                                        class="w-full min-h-[44px] pl-10 pr-9 py-2 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm sm:text-base focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none">
                                    <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                                    <button type="button"
                                            x-show="indicatorSearch"
                                            @click="indicatorSearch = ''"
                                            style="display: none;"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>

                                {{-- FILTER STATUS --}}
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" @click="statusFilter = 'all'"
                                            class="px-3 py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                            :class="statusFilter === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                                        Semua
                                    </button>
                                    <button type="button" @click="statusFilter = 'filled'"
                                            class="px-3 py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                            :class="statusFilter === 'filled' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                                        Terisi / Ada
                                    </button>
                                    <button type="button" @click="statusFilter = 'tidak_ada'"
                                            class="px-3 py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                            :class="statusFilter === 'tidak_ada' ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                                        Tidak Ada
                                    </button>
                                    <button type="button" @click="statusFilter = 'modified'"
                                            class="px-3 py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                            :class="statusFilter === 'modified' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                                        Diubah (<span x-text="modifiedCount"></span>)
                                    </button>
                                </div>
                            </div>

                            {{-- FILTER WARNA --}}
                            <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-200/80">
                                <span class="text-xs font-bold text-slate-500 mr-1">Warna Sel:</span>
                                <button type="button" @click="colorFilter = 'all'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer"
                                        :class="colorFilter === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'">
                                    Semua Warna (<span x-text="indicatorColumns.length"></span>)
                                </button>
                                <button type="button" @click="colorFilter = 'red'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                        :class="colorFilter === 'red' ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100'">
                                    <i class="fa-solid fa-thumbtack text-[11px]"></i>
                                    <span>Merah &middot; Dipin (<span x-text="redIndicatorCount"></span>)</span>
                                </button>
                                <button type="button" @click="colorFilter = 'other'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                        :class="colorFilter === 'other' ? 'bg-sky-600 text-white border-sky-600 shadow-sm' : 'bg-sky-50 text-sky-800 border-sky-200 hover:bg-sky-100'">
                                    <span>Biru / Netral (<span x-text="otherIndicatorCount"></span>)</span>
                                </button>
                                <button type="button" @click="colorFilter = 'green'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                        :class="colorFilter === 'green' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'">
                                    <i class="fa-solid fa-circle-check text-[11px]"></i>
                                    <span>Hijau (<span x-text="greenIndicatorCount"></span>)</span>
                                </button>
                            </div>

                            {{-- FILTER KATEGORI --}}
                            <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-200/80">
                                <span class="text-xs font-bold text-slate-500 mr-1">Kategori:</span>
                                <template x-for="cat in availableCategories" :key="cat">
                                    <button type="button"
                                            @click="categoryFilter = cat"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition cursor-pointer"
                                            :class="categoryFilter === cat ? 'bg-sky-600 text-white border-sky-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-sky-300'"
                                            x-text="cat">
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- DAFTAR INDIKATOR TERKELOMPOK (MERAH DIPIN ATAS -> NETRAL -> HIJAU BAWAH) --}}
                        <div class="space-y-6">
                            <template x-for="group in indicatorGroups" :key="group.key">
                                <div class="space-y-3">
                                    <div class="rounded-2xl border px-4 py-3 space-y-2"
                                        :class="group.headerClass">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <i :class="group.icon" class="text-base shrink-0"></i>
                                                <div class="min-w-0">
                                                    <div class="text-sm font-extrabold" x-text="group.title"></div>
                                                    <div class="text-xs opacity-80" x-text="group.subtitle"></div>
                                                </div>
                                            </div>
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold shrink-0"
                                                :class="group.badgeClass"
                                                x-text="group.items.length + ' indikator'"></span>
                                        </div>
                                        <div x-show="group.note" style="display: none;"
                                            class="rounded-xl bg-white/80 border border-rose-200/80 px-3 py-2 text-xs font-semibold text-rose-900 flex items-start gap-2">
                                            <i class="fa-solid fa-circle-info text-rose-600 mt-0.5 shrink-0"></i>
                                            <span x-text="group.note"></span>
                                        </div>
                                    </div>

                                    <div class="space-y-3.5">
                                        <template x-for="col in group.items" :key="col.colIndex">
                                            <div class="rounded-2xl border p-4 sm:p-5 transition space-y-3"
                                                :class="indicatorCardClass(col)">
                                                <div class="flex flex-wrap items-start justify-between gap-2">
                                                    <div class="space-y-1 flex-1 min-w-0">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="px-2 py-0.5 rounded-md bg-sky-100 text-sky-800 text-[11px] font-bold"
                                                                x-text="'#' + col.indicatorNumber + ' · Kolom ' + col.colLetter"></span>
                                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] font-semibold"
                                                                x-text="col.category"></span>

                                                            <span x-show="col.colorGroup === 'red'" style="display: none;"
                                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-bold">
                                                                <span x-show="hasVisibleBgSwatch(col)" class="w-2.5 h-2.5 rounded-full border border-black/15 inline-block" :style="{ backgroundColor: col.bgColor }"></span>
                                                                <i class="fa-solid fa-thumbtack text-[10px]"></i>
                                                                <span>Merah · Dipin</span>
                                                            </span>
                                                            <span x-show="col.colorGroup === 'green'" style="display: none;"
                                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold">
                                                                <span x-show="hasVisibleBgSwatch(col)" class="w-2.5 h-2.5 rounded-full border border-black/15 inline-block" :style="{ backgroundColor: col.bgColor }"></span>
                                                                <span>Hijau</span>
                                                            </span>
                                                            <span x-show="col.colorGroup === 'blue'" style="display: none;"
                                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 border border-sky-200 text-[11px] font-bold">
                                                                <span x-show="hasVisibleBgSwatch(col)" class="w-2.5 h-2.5 rounded-full border border-black/15 inline-block" :style="{ backgroundColor: col.bgColor }"></span>
                                                                <span>Biru</span>
                                                            </span>

                                                            <span x-show="col.validation" style="display: none;"
                                                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-200 text-[11px] font-bold">
                                                                <i class="fa-solid fa-bullseye text-[10px]"></i>
                                                                <span x-text="(liveValidation(col).ruleType === 'per_pkb' ? 'Target PKB: ' : 'Target Kec: ') + formatNum(liveValidation(col).target)"></span>
                                                            </span>

                                                            <span x-show="isModified(col.colIndex)" style="display: none;"
                                                                class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                                                                Diubah
                                                            </span>
                                                        </div>
                                                        <label :for="'skp-col-' + col.colIndex"
                                                            class="block text-sm sm:text-base font-bold text-slate-900 leading-snug"
                                                            x-text="col.header"></label>
                                                        <p x-show="col.hint" class="text-xs text-slate-500" x-text="col.hint"></p>
                                                    </div>
                                                </div>

                                                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                                    <input :id="'skp-col-' + col.colIndex"
                                                        type="text"
                                                        x-model="draftValues[col.colIndex]"
                                                        placeholder="Isi angka / teks atau klik Tidak Ada..."
                                                        class="flex-1 min-h-[44px] px-4 py-2.5 rounded-xl border text-slate-900 text-base font-medium outline-none transition"
                                                        :class="isModified(col.colIndex) ? 'border-amber-400 bg-white focus:ring-2 focus:ring-amber-400/25' : 'border-slate-300 bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20'">

                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <button type="button"
                                                                @click="setTidakAda(col.colIndex)"
                                                                class="px-3.5 py-2.5 min-h-[44px] rounded-xl border text-xs sm:text-sm font-bold transition cursor-pointer whitespace-nowrap"
                                                                :class="isTidakAdaValue(draftValues[col.colIndex]) ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                                                            Tidak Ada
                                                        </button>
                                                        <button type="button"
                                                                x-show="isModified(col.colIndex)"
                                                                @click="revertColumn(col.colIndex)"
                                                                style="display: none;"
                                                                class="px-3.5 py-2.5 min-h-[44px] rounded-xl border border-amber-300 bg-white hover:bg-amber-50 text-amber-900 text-xs sm:text-sm font-bold transition cursor-pointer whitespace-nowrap">
                                                            Batal
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- VALIDASI TARGET KECAMATAN LANGSUNG (DAPAT DIKLIK UNTUK RINCIAN DESA LAIN) --}}
                                                <button type="button"
                                                     x-show="col.validation"
                                                     @click="openValidationBreakdown(col)"
                                                     style="display: none;"
                                                     class="w-full text-left rounded-xl border px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs transition cursor-pointer hover:ring-2 hover:ring-offset-1"
                                                     :class="liveValidation(col).matched ? 'bg-emerald-50/90 border-emerald-200 text-emerald-900 hover:ring-emerald-300' : 'bg-rose-50/90 border-rose-200 text-rose-900 hover:ring-rose-300'">
                                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                                        <span x-show="liveValidation(col).ruleType !== 'per_pkb'">
                                                            Target Kec. <strong x-text="activeRowMeta.kecamatan"></strong>:
                                                            <strong x-text="formatNum(liveValidation(col).target)"></strong>
                                                        </span>
                                                        <span x-show="liveValidation(col).ruleType === 'per_pkb'" style="display: none;">
                                                            Target PKB
                                                            <strong x-text="liveValidation(col).currentPkbName || '(Belum Diisi)'"></strong>:
                                                            <strong x-text="formatNum(liveValidation(col).target)"></strong>
                                                        </span>
                                                        <span class="opacity-50">&bull;</span>
                                                        <span class="underline decoration-dotted underline-offset-2">
                                                            <span x-text="liveValidation(col).ruleType === 'per_pkb' ? 'Desa lain PKB ini:' : 'Desa lain:'">Desa lain:</span>
                                                            <strong x-text="formatNum(liveValidation(col).otherDesaTotal)"></strong>
                                                        </span>
                                                        <span class="opacity-50">&bull;</span>
                                                        <span>
                                                            <span x-text="liveValidation(col).ruleType === 'per_pkb' ? 'Total PKB ini:' : 'Total gabungan:'">Total gabungan:</span>
                                                            <strong x-text="formatNum(liveValidation(col).liveTotal)"></strong>
                                                        </span>
                                                    </div>
                                                    <div class="font-bold flex flex-wrap items-center gap-2 shrink-0">
                                                        <span class="inline-flex items-center gap-1.5">
                                                            <i class="fa-solid" :class="liveValidation(col).matched ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-rose-600'"></i>
                                                            <span x-show="liveValidation(col).ruleType === 'per_pkb' && liveValidation(col).hasEmptyPkb" style="display: none;">
                                                                Nama PKB/NIP desa ini kosong — isi dulu agar validasi 132/PKB aktif
                                                            </span>
                                                            <span x-show="liveValidation(col).matched">
                                                                <span x-text="liveValidation(col).ruleType === 'per_pkb' ? 'Sesuai target PKB (132) — otomatis Hijau untuk desa PKB ini saat disimpan' : 'Sesuai target — otomatis Hijau se-kecamatan saat disimpan'"></span>
                                                            </span>
                                                            <span x-show="!liveValidation(col).matched && !(liveValidation(col).ruleType === 'per_pkb' && liveValidation(col).hasEmptyPkb)"
                                                                  x-text="(liveValidation(col).diff < 0 ? 'Kurang ' : 'Lebih ') + formatNum(liveValidation(col).absDiff) + ' dari target' + (liveValidation(col).neededForThisVillage >= 0 ? ' (saran desa ini: ' + formatNum(liveValidation(col).neededForThisVillage) + ')' : '')">
                                                            </span>
                                                        </span>
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/85 border text-[11px] font-bold"
                                                              :class="liveValidation(col).matched ? 'border-emerald-300 text-emerald-800' : 'border-rose-300 text-rose-800'">
                                                            <span x-text="liveValidation(col).ruleType === 'per_pkb' ? 'Lihat rincian PKB &amp; desa' : 'Lihat rincian desa'">Lihat rincian desa</span>
                                                            <i class="fa-solid fa-up-right-from-square text-[9px]"></i>
                                                        </span>
                                                    </div>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <template x-if="filteredIndicatorColumns.length === 0">
                                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                                    Tidak ada indikator yang cocok dengan pencarian atau filter.
                                </div>
                            </template>
                        </div>

                        {{-- FOOTER SIMPAN --}}
                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <button type="button"
                                    @click="goToStep(2)"
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Kembali ke Daftar Desa</span>
                            </button>

                            <div class="flex flex-wrap items-center justify-end gap-2.5">
                                <button type="button"
                                        x-show="canConfirmVillageAsValid"
                                        @click="confirmVillageAsValid()"
                                        :disabled="saving"
                                        style="display: none;"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm sm:text-base font-bold shadow-sm transition cursor-pointer disabled:opacity-60">
                                    <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-circle-check'"></i>
                                    <span x-text="saving ? 'Menyimpan...' : 'Konfirmasi Data Sudah Sesuai'">Konfirmasi Data Sudah Sesuai</span>
                                </button>

                                <button type="button"
                                        @click="saveChanges()"
                                        :disabled="saving || modifiedCount === 0"
                                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-sm sm:text-base font-bold shadow-sm transition cursor-pointer"
                                        :class="modifiedCount > 0 && !saving ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-200 text-slate-500 cursor-not-allowed'">
                                    <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i>
                                    <span x-text="saving ? 'Menyimpan ke Spreadsheet...' : ('Simpan Perubahan' + (modifiedCount > 0 ? ' (' + modifiedCount + ' kolom)' : ''))">
                                        Simpan Perubahan
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- POPUP DETAIL STATUS UPDATE DESA (BISA DICARI) --}}
        <div x-show="statusModalOpen"
            x-transition.opacity.duration.150ms
            @click.self="closeStatusModal()"
            style="display: none;"
            role="dialog"
            aria-modal="true"
            aria-labelledby="skp-status-modal-title"
            class="fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden">
                {{-- HEADER MODAL --}}
                <div class="p-4 sm:p-6 border-b border-slate-100 flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <h3 id="skp-status-modal-title" class="text-lg sm:text-xl font-extrabold text-slate-900">
                            Detail Status Update Desa
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500">
                            Klik desa untuk langsung membuka dan mengedit indikatornya.
                        </p>
                    </div>
                    <button type="button"
                            @click="closeStatusModal()"
                            aria-label="Tutup"
                            class="w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-slate-900 flex items-center justify-center transition cursor-pointer shrink-0">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- TAB STATUS, PENCARIAN & FILTER KABUPATEN --}}
                <div class="p-4 sm:px-6 bg-slate-50 border-b border-slate-200 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="setStatusModalTab('not_updated')"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                :class="statusModalTab === 'not_updated' ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-rose-50'">
                            <i class="fa-solid fa-clock text-xs"></i>
                            <span>Belum Update (<span x-text="formatNum(notUpdatedDesaCount)">0</span>)</span>
                        </button>
                        <button type="button"
                                @click="setStatusModalTab('updated')"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                :class="statusModalTab === 'updated' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-emerald-50'">
                            <i class="fa-solid fa-circle-check text-xs"></i>
                            <span>Sudah Update (<span x-text="formatNum(updatedDesaCount)">0</span>)</span>
                        </button>
                        <button type="button"
                                @click="setStatusModalTab('all')"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer"
                                :class="statusModalTab === 'all' ? 'bg-slate-800 text-white border-slate-800 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                            Semua Desa (<span x-text="formatNum(totalDesaCount)">0</span>)
                        </button>
                        <button type="button"
                                @click="setStatusModalTab('kecamatan_not_updated')"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                :class="statusModalTab === 'kecamatan_not_updated' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-amber-50'">
                            <i class="fa-solid fa-map-location-dot text-xs"></i>
                            <span>Kec. Belum Update (<span x-text="formatNum(zeroUpdatedKecamatanCount)">0</span>)</span>
                        </button>
                    </div>

                    <div x-show="statusModalTab === 'kecamatan_not_updated'" style="display: none;" class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                                @click="statusModalKecFilter = 'zero'; statusModalLimit = 100"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer"
                                :class="statusModalKecFilter === 'zero' ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-rose-50'">
                            Belum Sama Sekali (<span x-text="formatNum(zeroUpdatedKecamatanCount)">0</span>)
                        </button>
                        <button type="button"
                                @click="statusModalKecFilter = 'partial'; statusModalLimit = 100"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer"
                                :class="statusModalKecFilter === 'partial' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-amber-50'">
                            Sebagian Update (<span x-text="formatNum(partialUpdatedKecamatanCount)">0</span>)
                        </button>
                        <button type="button"
                                @click="statusModalKecFilter = 'incomplete'; statusModalLimit = 100"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer"
                                :class="statusModalKecFilter === 'incomplete' ? 'bg-slate-800 text-white border-slate-800 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'">
                            Semua Belum Selesai (<span x-text="formatNum(incompleteKecamatanCount)">0</span>)
                        </button>
                        <button type="button"
                                @click="statusModalKecFilter = 'completed'; statusModalLimit = 100"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer"
                                :class="statusModalKecFilter === 'completed' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-emerald-50'">
                            Lengkap 100% (<span x-text="formatNum(completedKecamatanCount)">0</span>)
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <div class="relative sm:col-span-7">
                            <input type="text"
                                x-model.trim="statusModalSearch"
                                @input="statusModalLimit = 100"
                                :placeholder="statusModalTab === 'kecamatan_not_updated' ? 'Cari nama kecamatan, kode kecamatan, atau kabupaten...' : 'Cari nama desa, kecamatan, kabupaten, nama PKB, NIP, atau keterangan...'"
                                class="w-full min-h-[44px] pl-10 pr-9 py-2 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <button type="button"
                                    x-show="statusModalSearch"
                                    @click="statusModalSearch = ''; statusModalLimit = 100"
                                    style="display: none;"
                                    aria-label="Hapus pencarian"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="sm:col-span-5">
                            <select x-model="statusModalKabupaten"
                                    @change="statusModalLimit = 100"
                                    aria-label="Filter Kabupaten atau Kota"
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm font-medium focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none">
                                <option value="">Semua Kabupaten / Kota</option>
                                <template x-for="kab in modalKabupatenOptions" :key="kab.name">
                                    <option :value="kab.name"
                                            x-text="kab.name + ' (Sudah: ' + kab.updated + ' / Belum: ' + kab.notUpdated + ')'"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div class="text-xs font-semibold text-slate-600">
                        <span x-show="statusModalTab !== 'kecamatan_not_updated'">
                            Menampilkan <strong class="text-slate-900" x-text="formatNum(visibleStatusModalList.length)">0</strong>
                            dari <strong class="text-slate-900" x-text="formatNum(filteredStatusModalList.length)">0</strong> desa
                        </span>
                        <span x-show="statusModalTab === 'kecamatan_not_updated'" style="display: none;">
                            Menampilkan <strong class="text-slate-900" x-text="formatNum(visibleStatusModalKecamatanList.length)">0</strong>
                            dari <strong class="text-slate-900" x-text="formatNum(filteredStatusModalKecamatanList.length)">0</strong> kecamatan
                        </span>
                    </div>
                </div>

                {{-- DAFTAR DESA / KECAMATAN SCROLLABLE --}}
                <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                    <div x-show="statusModalTab !== 'kecamatan_not_updated'" class="space-y-2.5">
                        <template x-if="filteredStatusModalList.length === 0">
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                                Tidak ada desa yang sesuai dengan kata kunci pencarian atau filter saat ini.
                            </div>
                        </template>

                        <template x-for="item in visibleStatusModalList" :key="item.rowIndex">
                            <div class="rounded-2xl border border-slate-200 bg-white hover:border-sky-300 hover:bg-sky-50/30 p-3.5 sm:p-4 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm sm:text-base font-extrabold text-slate-900" x-text="item.desa"></span>
                                        <span x-show="item.kodeDesa" style="display: none;"
                                              class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-bold"
                                              x-text="item.kodeDesa"></span>
                                        <span x-show="item.isUpdated" style="display: none;"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                                            <i class="fa-solid fa-circle-check text-[10px]"></i>
                                            <span>Sudah Update</span>
                                        </span>
                                        <span x-show="!item.isUpdated"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold">
                                            <i class="fa-solid fa-clock text-[10px]"></i>
                                            <span>Belum Update</span>
                                        </span>
                                    </div>

                                    <div class="text-xs text-slate-600">
                                        <span x-show="item.kodeKecamatan" style="display: none;" x-text="item.kodeKecamatan + ' - '"></span>
                                        <span x-text="item.kecamatan + ' · ' + item.kabupaten"></span>
                                    </div>

                                    <div class="text-xs font-medium" :class="item.pkb ? 'text-sky-700' : 'text-amber-700 font-semibold'"
                                         x-text="item.pkb ? ('PKB: ' + item.pkb + (item.nip ? ' (' + item.nip + ')' : '')) : 'PKB belum diisi'"></div>

                                    <div x-show="item.keterangan" style="display: none;"
                                         class="text-[11px] font-semibold text-emerald-700 break-words"
                                         x-text="item.keterangan"></div>
                                </div>

                                <button type="button"
                                        @click="openVillageFromModal(item)"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer shrink-0">
                                    <span>Buka &amp; Edit</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </template>

                        <div x-show="filteredStatusModalList.length > statusModalLimit" style="display: none;" class="pt-2 text-center">
                            <button type="button"
                                    @click="loadMoreStatusModal()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                                <i class="fa-solid fa-angles-down"></i>
                                <span x-text="'Tampilkan 100 Desa Berikutnya (sisa ' + formatNum(filteredStatusModalList.length - statusModalLimit) + ' desa)'"></span>
                            </button>
                        </div>
                    </div>

                    <div x-show="statusModalTab === 'kecamatan_not_updated'" style="display: none;" class="space-y-2.5">
                        <template x-if="filteredStatusModalKecamatanList.length === 0">
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                                Tidak ada kecamatan yang sesuai dengan filter atau kata kunci pencarian saat ini.
                            </div>
                        </template>

                        <template x-for="kec in visibleStatusModalKecamatanList" :key="kec.key">
                            <div class="rounded-2xl border border-slate-200 bg-white hover:border-amber-300 hover:bg-amber-50/25 p-3.5 sm:p-4 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm sm:text-base font-extrabold text-slate-900" x-text="'KEC. ' + kec.kecamatan"></span>
                                        <span x-show="kec.kodeKecamatan" style="display: none;"
                                              class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-bold"
                                              x-text="kec.kodeKecamatan"></span>
                                        <span x-show="kec.updatedDesa === 0"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold">
                                            <i class="fa-solid fa-clock text-[10px]"></i>
                                            <span>Belum Update</span>
                                        </span>
                                        <span x-show="kec.updatedDesa > 0 && kec.notUpdatedDesa > 0" style="display: none;"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                                            <i class="fa-solid fa-hourglass-half text-[10px]"></i>
                                            <span>Sebagian</span>
                                        </span>
                                        <span x-show="kec.totalDesa > 0 && kec.notUpdatedDesa === 0" style="display: none;"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                                            <i class="fa-solid fa-circle-check text-[10px]"></i>
                                            <span>Lengkap 100%</span>
                                        </span>
                                    </div>

                                    <div class="text-xs font-medium text-slate-600" x-text="kec.kabupaten"></div>

                                    <div class="space-y-2 max-w-lg pt-0.5">
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">
                                                <span>Total:</span>
                                                <strong class="text-slate-900" x-text="formatNum(kec.totalDesa) + ' desa'"></strong>
                                            </span>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">
                                                <i class="fa-solid fa-circle-check text-[10px] text-emerald-600"></i>
                                                <span>Sudah:</span>
                                                <strong x-text="formatNum(kec.updatedDesa) + ' desa'"></strong>
                                            </span>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-semibold"
                                                  :class="kec.notUpdatedDesa > 0 ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-slate-100 text-slate-500'">
                                                <i class="fa-solid fa-clock text-[10px]" :class="kec.notUpdatedDesa > 0 ? 'text-rose-600' : 'text-slate-400'"></i>
                                                <span>Belum:</span>
                                                <strong x-text="formatNum(kec.notUpdatedDesa) + ' desa'"></strong>
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                                     :style="{ width: kec.progressPercent + '%' }"></div>
                                            </div>
                                            <span class="text-xs font-bold shrink-0"
                                                  :class="kec.progressPercent >= 100 ? 'text-emerald-700' : (kec.progressPercent > 0 ? 'text-amber-700' : 'text-slate-500')"
                                                  x-text="kec.progressPercent + '%'"></span>
                                        </div>
                                    </div>
                                </div>

                                <button type="button"
                                        @click="openKecamatanFromModal(kec)"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer shrink-0">
                                    <span>Lihat Desa</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </template>

                        <div x-show="filteredStatusModalKecamatanList.length > statusModalLimit" style="display: none;" class="pt-2 text-center">
                            <button type="button"
                                    @click="loadMoreStatusModal()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                                <i class="fa-solid fa-angles-down"></i>
                                <span x-text="'Tampilkan 100 Kecamatan Berikutnya (sisa ' + formatNum(filteredStatusModalKecamatanList.length - statusModalLimit) + ' kec)'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- FOOTER MODAL --}}
                <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs text-slate-500">
                        Status diambil otomatis dari kolom KETERANGAN di Google Spreadsheet.
                    </span>
                    <button type="button"
                            @click="closeStatusModal()"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 text-xs sm:text-sm font-bold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- POPUP RINCIAN NILAI DESA PER KECAMATAN UNTUK VALIDASI TARGET --}}
        <div x-show="validationModalCol !== null"
            x-transition.opacity.duration.150ms
            @click.self="closeValidationBreakdown()"
            style="display: none;"
            role="dialog"
            aria-modal="true"
            aria-labelledby="skp-validation-modal-title"
            class="fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden">
                {{-- HEADER MODAL --}}
                <div class="p-4 sm:p-6 border-b border-slate-100 flex items-start justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[11px] font-bold"
                                  x-text="validationModalCol ? ('Kolom ' + validationModalCol.colLetter) : ''"></span>
                            <span class="text-xs font-bold text-slate-500"
                                  x-text="'KEC. ' + activeRowMeta.kecamatan + ' · ' + activeRowMeta.kabupaten"></span>
                        </div>
                        <h3 id="skp-validation-modal-title"
                            class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug"
                            x-text="validationModalCol ? validationModalCol.header : ''"></h3>
                        <p class="text-xs text-slate-500">
                            Berikut rincian angka dari setiap desa di kecamatan ini agar mudah mengecek sumber perhitungan total gabungan.
                        </p>
                    </div>
                    <button type="button"
                            @click="closeValidationBreakdown()"
                            aria-label="Tutup"
                            class="w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-slate-900 flex items-center justify-center transition cursor-pointer shrink-0">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- RINGKASAN HITUNGAN + PENCARIAN --}}
                <div class="p-4 sm:px-6 bg-slate-50 border-b border-slate-200 space-y-3">
                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 px-3 py-2.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700"
                                 x-text="validationModalCol && liveValidation(validationModalCol).ruleType === 'per_pkb' ? 'Target Per PKB' : 'Target Kecamatan'">Target Kecamatan</div>
                            <div class="text-base sm:text-lg font-extrabold text-indigo-950 mt-0.5"
                                 x-text="validationModalCol ? formatNum(liveValidation(validationModalCol).target) : '0'"></div>
                            <div x-show="validationModalCol && liveValidation(validationModalCol).ruleType === 'per_pkb'"
                                 style="display: none;"
                                 class="text-[11px] font-semibold text-indigo-700 mt-0.5">
                                1 orang PKB harus 132
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500"
                                 x-text="validationModalCol && liveValidation(validationModalCol).ruleType === 'per_pkb' ? 'Desa Lain (PKB Ini)' : 'Desa Lain'">Desa Lain</div>
                            <div class="text-base sm:text-lg font-extrabold text-slate-900 mt-0.5"
                                 x-text="validationModalCol ? formatNum(liveValidation(validationModalCol).otherDesaTotal) : '0'"></div>
                        </div>
                        <div class="rounded-xl border px-3 py-2.5"
                             :class="validationModalCol && liveValidation(validationModalCol).matched ? 'border-emerald-200 bg-emerald-50/80' : 'border-rose-200 bg-rose-50/80'">
                            <div class="text-[11px] font-bold uppercase tracking-wider"
                                 :class="validationModalCol && liveValidation(validationModalCol).matched ? 'text-emerald-700' : 'text-rose-700'"
                                 x-text="validationModalCol && liveValidation(validationModalCol).ruleType === 'per_pkb' ? 'Total PKB Ini' : 'Total Gabungan'">Total Gabungan</div>
                            <div class="text-base sm:text-lg font-extrabold mt-0.5"
                                 :class="validationModalCol && liveValidation(validationModalCol).matched ? 'text-emerald-900' : 'text-rose-900'"
                                 x-text="validationModalCol ? formatNum(liveValidation(validationModalCol).liveTotal) : '0'"></div>
                        </div>
                    </div>

                    {{-- REKAP PER PKB UNTUK INDIKATOR KIE 132 --}}
                    <div x-show="validationModalCol && liveValidation(validationModalCol).ruleType === 'per_pkb' && liveValidationModalPkbBreakdown.length > 0"
                         style="display: none;"
                         class="rounded-2xl border border-slate-200 bg-white p-3 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 flex items-center justify-between gap-2">
                            <span>Cek Target 132 Per Orang PKB di Kec. <span x-text="activeRowMeta.kecamatan"></span></span>
                            <span class="text-slate-500" x-text="liveValidationModalPkbBreakdown.length + ' PKB'"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <template x-for="p in liveValidationModalPkbBreakdown" :key="p.key">
                                <div class="rounded-xl border px-3 py-2 flex items-center justify-between gap-2 text-xs"
                                     :class="p.matched ? 'border-emerald-200 bg-emerald-50/60' : 'border-rose-200 bg-rose-50/60'">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate flex items-center gap-1.5">
                                            <span class="truncate" x-text="p.pkb"></span>
                                            <span x-show="p.isCurrentPkb" style="display: none;"
                                                  class="px-1.5 py-0.5 rounded bg-sky-600 text-white text-[9px] font-bold shrink-0">PKB ini</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500" x-text="p.villageCount + ' desa'"></div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="font-extrabold" :class="p.matched ? 'text-emerald-800' : 'text-rose-800'"
                                             x-text="formatNum(p.total) + ' / ' + formatNum(p.target)"></div>
                                        <div class="text-[10px] font-bold" :class="p.matched ? 'text-emerald-700' : 'text-rose-700'"
                                             x-text="p.matched ? 'Sesuai (Hijau)' : ((p.diff < 0 ? 'Kurang ' : 'Lebih ') + formatNum(p.absDiff))"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="relative">
                        <input type="text"
                            x-model.trim="validationModalSearch"
                            placeholder="Cari nama desa, kode desa, atau nama PKB..."
                            class="w-full min-h-[42px] pl-10 pr-9 py-2 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <button type="button"
                                x-show="validationModalSearch"
                                @click="validationModalSearch = ''"
                                style="display: none;"
                                aria-label="Hapus pencarian"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                {{-- DAFTAR NILAI PER DESA --}}
                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-2.5">
                    <template x-if="validationModalRows.length === 0">
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-center text-xs sm:text-sm text-amber-900 space-y-1">
                            <div class="font-bold">Rincian per desa belum tersedia dari Google Apps Script.</div>
                            <p class="text-xs text-amber-800">Pastikan kode Apps Script terbaru sudah diterapkan (*Kelola deployment → Versi baru*), lalu buka ulang desa ini.</p>
                        </div>
                    </template>

                    <template x-if="validationModalRows.length > 0 && filteredValidationModalRows.length === 0">
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">
                            Tidak ada desa yang cocok dengan pencarian "<span class="font-semibold" x-text="validationModalSearch"></span>".
                        </div>
                    </template>

                    <template x-for="v in filteredValidationModalRows" :key="v.rowIndex">
                        <div class="rounded-2xl border p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition"
                             :class="v.isCurrent ? 'border-sky-300 bg-sky-50/70' : 'border-slate-200 bg-white hover:border-slate-300'">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-slate-900" x-text="v.desa"></span>
                                    <span x-show="v.kodeDesa" style="display: none;"
                                          class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-bold"
                                          x-text="v.kodeDesa"></span>
                                    <span x-show="v.isCurrent" style="display: none;"
                                          class="px-2 py-0.5 rounded-full bg-sky-600 text-white text-[10px] font-bold">
                                        Desa ini (sedang dibuka)
                                    </span>
                                    <span x-show="!v.isCurrent && v.isSamePkb" style="display: none;"
                                          class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-bold">
                                        PKB sama
                                    </span>
                                </div>
                                <div class="text-xs" :class="v.pkb ? 'text-slate-600' : 'text-amber-700 font-semibold'"
                                     x-text="v.pkb ? ('PKB: ' + v.pkb) : 'PKB belum diisi'"></div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <div class="text-left sm:text-right">
                                    <div class="text-sm font-extrabold"
                                         :class="v.numericValue > 0 ? 'text-slate-900' : 'text-slate-400'"
                                         x-text="v.rawValue || '0 (kosong)'"></div>
                                    <div x-show="v.rawValue && String(v.numericValue) !== v.rawValue.replace(',', '.')"
                                         style="display: none;"
                                         class="text-[11px] text-slate-500"
                                         x-text="'Dihitung: ' + formatNum(v.numericValue)"></div>
                                </div>

                                <button type="button"
                                        x-show="!v.isCurrent"
                                        @click="openOtherVillageFromValidation(v)"
                                        class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-sky-50 hover:border-sky-300 text-slate-800 hover:text-sky-800 text-xs font-bold transition cursor-pointer">
                                    Buka <i class="fa-solid fa-arrow-right ml-1"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- FOOTER MODAL --}}
                <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs text-slate-500"
                          x-text="'Total dihitung dari ' + validationModalRows.length + ' desa di Kec. ' + activeRowMeta.kecamatan + '.'"></span>
                    <button type="button"
                            @click="closeValidationBreakdown()"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 text-xs sm:text-sm font-bold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- OVERLAY LOADING UTAMA (TERLIHAT JELAS SAAT MEMUAT WILAYAH ATAU DESA) --}}
        <div x-show="loadingRegions || loadingRow"
            x-transition.opacity.duration.150ms
            @if(!$isConfigured) style="display: none;" @endif
            class="fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full p-6 sm:p-8 text-center space-y-4">
                <div class="w-14 h-14 mx-auto rounded-full border-4 border-sky-100 border-t-sky-600 animate-spin"></div>
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold">
                        <i class="fa-solid fa-cloud-arrow-down"></i>
                        <span x-text="loadingRow ? 'Membuka Data Desa' : 'Menghubungkan Spreadsheet'">Menghubungkan Spreadsheet</span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900"
                        x-text="loadingRow ? ('Memuat Indikator' + (loadingVillageName ? ' Desa ' + loadingVillageName : '...')) : 'Memuat Data Wilayah...'">
                        Memuat Data Wilayah...
                    </h3>
                    <p class="text-sm text-slate-600"
                    x-text="loadingRow ? 'Mohon tunggu sebentar, sedang mengambil 37 indikator &amp; warna sel dari Google Spreadsheet.' : 'Mohon tunggu sebentar, sedang mengambil daftar Kabupaten, Kecamatan, dan Desa dari Google Spreadsheet.'">
                        Mohon tunggu sebentar, sedang mengambil daftar Kabupaten, Kecamatan, dan Desa dari Google Spreadsheet.
                    </p>
                </div>
            </div>
        </div>

        {{-- TOAST NOTIFIKASI --}}
        <div x-show="toast.show"
            x-transition
            style="display: none;"
            class="fixed bottom-5 right-5 z-50 max-w-md rounded-2xl shadow-xl border px-4 py-3.5 flex items-center gap-3 text-sm font-bold"
            :class="toast.type === 'success' ? 'bg-emerald-600 border-emerald-500 text-white' : 'bg-red-600 border-red-500 text-white'">
            <i class="fa-solid text-lg shrink-0" :class="toast.type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'"></i>
            <span x-text="toast.message"></span>
        </div>
    </div>
    </x-layout>

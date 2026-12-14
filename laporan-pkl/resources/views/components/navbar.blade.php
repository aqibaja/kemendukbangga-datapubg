@php
    $presentationLinks = \Illuminate\Support\Facades\Cache::remember('navbar_presentation_links', 300, function () {
        return \Illuminate\Support\Facades\Schema::hasTable('presentation_links')
            ? \App\Models\PresentationLink::all()->keyBy('key')
            : collect();
    });

    $apelSenin = $presentationLinks->get('apel_senin')?->url ?? 'https://s.id/APELYOK';
    $zoomPresensi = $presentationLinks->get('zoom_presensi')?->url ?? 'https://forms.gle/XkWbaiBoRmqTBAd9A';

    $innovations = \Illuminate\Support\Facades\Cache::remember('navbar_active_innovations', 300, function () {
        return \Illuminate\Support\Facades\Schema::hasTable('innovations')
            ? \App\Models\Innovation::where('is_active', true)->orderBy('order', 'asc')->orderBy('id', 'asc')->get()
            : collect();
    });

    $isAdmin = auth()->check() && auth()->user()->id_role == 1;

    $isDataActive = request()->is('datas', 'data/*', 'laporan-capaian*', 'update-k0-sppg');
    $isLayananActive = request()->is('zoomdesk', 'sppd*', 'surat-tugas*');
    $isTentangActive = request()->is('about', 'contact');

    $dataSubmenus = [
        [
            'url' => '/datas',
            'active' => request()->is('datas', 'data/*'),
            'icon' => 'fa-solid fa-database',
            'title' => 'Data & Dashboard',
            'desc' => 'Kumpulan dashboard & data publik',
        ],
        [
            'url' => '/laporan-capaian',
            'active' => request()->is('laporan-capaian*'),
            'icon' => 'fa-solid fa-chart-line',
            'title' => 'Laporan Capaian',
            'desc' => 'Rekap capaian program bulanan',
        ],
        [
            'url' => '/update-k0-sppg',
            'active' => request()->is('update-k0-sppg'),
            'icon' => 'fa-solid fa-file-pen',
            'title' => 'Update K0 SPPG',
            'desc' => 'Pemutakhiran data K0 SPPG',
        ],
    ];

    $layananSubmenus = [
        [
            'url' => '/zoomdesk',
            'active' => request()->is('zoomdesk'),
            'icon' => 'fa-solid fa-desktop',
            'title' => 'Zoom Desk',
            'desc' => 'Jadwal & ruang rapat Zoom',
        ],
        [
            'url' => '/sppd',
            'active' => request()->is('sppd*', 'surat-tugas*'),
            'icon' => 'fa-solid fa-file-signature',
            'title' => 'SPPD',
            'desc' => 'Buat dokumen SPPD dari surat tugas',
        ],
    ];

    $tentangSubmenus = [
        [
            'url' => '/about',
            'active' => request()->is('about'),
            'icon' => 'fa-solid fa-circle-info',
            'title' => 'Informasi',
            'desc' => 'Profil & informasi portal',
        ],
        [
            'url' => '/contact',
            'active' => request()->is('contact'),
            'icon' => 'fa-solid fa-envelope',
            'title' => 'Kontak',
            'desc' => 'Hubungi tim pengelola',
        ],
    ];
@endphp

<header x-data="{ openMenu: false }"
        @keydown.escape.window="openMenu = false"
        class="sticky top-0 z-50 bg-gradient-to-r from-[#d8f6fc] via-[#eaf9ff] to-[#f4fcff] border-b border-sky-200/90 shadow-sm print:hidden">

    <div class="h-16 sm:h-20 px-3 sm:px-4 lg:px-6 xl:px-8 flex items-center justify-between gap-2 lg:gap-4">

        {{-- KIRI: LOGO --}}
        <div class="shrink-0 flex items-center h-full py-1.5">
            <a href="/" class="flex items-center h-full px-1.5 sm:px-2 hover:bg-black/5 transition rounded-xl">
                <img src="{{ asset('public/image/bkkbn.png') }}"
                     alt="Kemendukbangga / BKKBN"
                     class="h-11 sm:h-14 lg:h-15 w-auto object-contain">
            </a>
        </div>

        {{-- TENGAH: NAVIGASI DESKTOP --}}
        <nav class="hidden lg:flex items-center justify-center gap-1 xl:gap-1.5" aria-label="Menu Utama">
            @if(!$isAdmin)
                <x-nav-link href="/" :active="request()->is('/')">
                    <i class="fa-solid fa-house text-sm shrink-0"></i>
                    <span>Beranda</span>
                </x-nav-link>

                {{-- DROPDOWN: DATA & LAPORAN --}}
                <div class="relative"
                     x-data="{ open: false }"
                     @keydown.escape.window="open = false"
                     @click.outside="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm transition-all duration-200 whitespace-nowrap cursor-pointer {{ $isDataActive ? 'bg-white/95 text-slate-900 font-semibold shadow-sm ring-1 ring-slate-900/10' : 'font-medium text-slate-700 hover:bg-white/75 hover:text-slate-900' }}"
                            :class="open ? 'bg-white text-slate-900 shadow-sm' : ''">
                        <i class="fa-solid fa-database text-sm shrink-0"></i>
                        <span>Data & Laporan</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"
                           :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1.5 scale-95"
                         style="display: none;"
                         class="absolute left-0 top-full pt-2 z-50 w-72">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 p-2 space-y-1 ring-1 ring-black/5">
                            @foreach($dataSubmenus as $item)
                                <a href="{{ $item['url'] }}"
                                   class="group/item flex items-center gap-3 px-3 py-2.5 rounded-xl border transition-all duration-150 {{ $item['active'] ? 'bg-sky-50 border-sky-200 text-sky-900' : 'border-transparent hover:bg-slate-50 hover:border-slate-200/70 text-slate-700' }}">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ $item['active'] ? 'bg-sky-600 text-white' : 'bg-sky-100 text-sky-700 group-hover/item:bg-sky-600 group-hover/item:text-white' }}">
                                        <i class="{{ $item['icon'] }} text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold truncate">{{ $item['title'] }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $item['desc'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- DROPDOWN: LAYANAN --}}
                <div class="relative"
                     x-data="{ open: false }"
                     @keydown.escape.window="open = false"
                     @click.outside="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm transition-all duration-200 whitespace-nowrap cursor-pointer {{ $isLayananActive ? 'bg-white/95 text-slate-900 font-semibold shadow-sm ring-1 ring-slate-900/10' : 'font-medium text-slate-700 hover:bg-white/75 hover:text-slate-900' }}"
                            :class="open ? 'bg-white text-slate-900 shadow-sm' : ''">
                        <i class="fa-solid fa-briefcase text-sm shrink-0"></i>
                        <span>Layanan</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"
                           :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1.5 scale-95"
                         style="display: none;"
                         class="absolute left-0 top-full pt-2 z-50 w-72">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 p-2 space-y-1 ring-1 ring-black/5">
                            @foreach($layananSubmenus as $item)
                                <a href="{{ $item['url'] }}"
                                   class="group/item flex items-center gap-3 px-3 py-2.5 rounded-xl border transition-all duration-150 {{ $item['active'] ? 'bg-sky-50 border-sky-200 text-sky-900' : 'border-transparent hover:bg-slate-50 hover:border-slate-200/70 text-slate-700' }}">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ $item['active'] ? 'bg-sky-600 text-white' : 'bg-indigo-100 text-indigo-700 group-hover/item:bg-indigo-600 group-hover/item:text-white' }}">
                                        <i class="{{ $item['icon'] }} text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold truncate">{{ $item['title'] }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $item['desc'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- DROPDOWN: INOVASI --}}
                <div class="relative"
                     x-data="{ openInovasi: false }"
                     @keydown.escape.window="openInovasi = false"
                     @click.outside="openInovasi = false">
                    <button type="button"
                            @click="openInovasi = !openInovasi"
                            :aria-expanded="openInovasi.toString()"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-white/75 hover:text-slate-900 transition-all duration-200 whitespace-nowrap cursor-pointer"
                            :class="openInovasi ? 'bg-white text-slate-900 shadow-sm' : ''">
                        <i class="fa-solid fa-lightbulb text-sm text-amber-600 shrink-0"></i>
                        <span>Inovasi</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"
                           :class="openInovasi ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="openInovasi"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1.5 scale-95"
                         style="display: none;"
                         class="absolute left-1/2 -translate-x-1/2 top-full pt-2 z-50 w-72 sm:w-80">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 p-2 overflow-hidden ring-1 ring-black/5">
                            <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between mb-1">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Inovasi Website</span>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">{{ $innovations->count() }} Website</span>
                            </div>

                            <div class="max-h-[320px] overflow-y-auto space-y-1 py-1 pr-0.5">
                                @forelse($innovations as $inno)
                                    <a href="{{ $inno->url }}" target="_blank" rel="noopener noreferrer"
                                       class="group/item flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-gradient-to-r hover:from-amber-50/60 hover:to-orange-50/60 border border-transparent hover:border-amber-200/50 transition-all duration-200">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 group-hover/item:bg-amber-500 group-hover/item:text-white transition-colors duration-200 shadow-sm">
                                                <i class="{{ $inno->icon ?: 'fa-solid fa-lightbulb' }} text-sm"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-slate-800 group-hover/item:text-amber-600 truncate transition-colors">
                                                    {{ $inno->title }}
                                                </div>
                                                @if($inno->description)
                                                    <div class="text-xs text-slate-500 truncate group-hover/item:text-slate-600">
                                                        {{ $inno->description }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-400 group-hover/item:text-amber-600 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all shrink-0"></i>
                                    </a>
                                @empty
                                    <div class="py-6 px-4 text-center">
                                        <div class="w-10 h-10 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                                            <i class="fa-solid fa-lightbulb text-lg"></i>
                                        </div>
                                        <p class="text-xs font-medium text-slate-600">Belum ada inovasi</p>
                                        <p class="text-xs text-slate-400 mt-0.5">Link inovasi dapat ditambahkan dari Dashboard Admin</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DROPDOWN: TENTANG --}}
                <div class="relative"
                     x-data="{ open: false }"
                     @keydown.escape.window="open = false"
                     @click.outside="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm transition-all duration-200 whitespace-nowrap cursor-pointer {{ $isTentangActive ? 'bg-white/95 text-slate-900 font-semibold shadow-sm ring-1 ring-slate-900/10' : 'font-medium text-slate-700 hover:bg-white/75 hover:text-slate-900' }}"
                            :class="open ? 'bg-white text-slate-900 shadow-sm' : ''">
                        <i class="fa-solid fa-circle-info text-sm shrink-0"></i>
                        <span>Tentang</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"
                           :class="open ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1.5 scale-95"
                         style="display: none;"
                         class="absolute right-0 top-full pt-2 z-50 w-64">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 p-2 space-y-1 ring-1 ring-black/5">
                            @foreach($tentangSubmenus as $item)
                                <a href="{{ $item['url'] }}"
                                   class="group/item flex items-center gap-3 px-3 py-2.5 rounded-xl border transition-all duration-150 {{ $item['active'] ? 'bg-sky-50 border-sky-200 text-sky-900' : 'border-transparent hover:bg-slate-50 hover:border-slate-200/70 text-slate-700' }}">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ $item['active'] ? 'bg-sky-600 text-white' : 'bg-teal-100 text-teal-700 group-hover/item:bg-teal-600 group-hover/item:text-white' }}">
                                        <i class="{{ $item['icon'] }} text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold truncate">{{ $item['title'] }}</div>
                                        <div class="text-xs text-slate-500 truncate">{{ $item['desc'] }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                {{-- MENU ADMIN --}}
                <x-nav-link href="/admin/employees" :active="request()->is('admin/employees*')">
                    <i class="fa-solid fa-users text-sm shrink-0"></i>
                    <span>Master Pegawai</span>
                </x-nav-link>
                <x-nav-link href="/admin/qr-sessions" :active="request()->is('admin/qr-sessions*')">
                    <i class="fa-solid fa-qrcode text-sm shrink-0"></i>
                    <span>Sesi QR</span>
                </x-nav-link>
                <x-nav-link href="/admin/leaves" :active="request()->is('admin/leaves*')">
                    <i class="fa-solid fa-notes-medical text-sm shrink-0"></i>
                    <span>Izin & Sakit</span>
                </x-nav-link>
                <x-nav-link href="{{ route('admin.voting.index') }}" :active="request()->is('admin/voting*') || request()->is('admin/pkb-employees*')">
                    <i class="fa-solid fa-vote-yea text-sm shrink-0"></i>
                    <span>Voting ASN</span>
                </x-nav-link>
                <x-nav-link href="/user" :active="request()->is('user')">
                    <i class="fa-solid fa-gear text-sm shrink-0"></i>
                    <span>Pengaturan</span>
                </x-nav-link>
            @endif
        </nav>

        {{-- KANAN DESKTOP --}}
        <div class="hidden lg:flex items-center shrink-0 gap-2">
            @auth
                @php
                    $nama = auth()->user()->nama;
                    $inisial = strtoupper(substr($nama, 0, 1));
                @endphp

                <a href="/user"
                   title="Pengaturan Akun"
                   class="flex items-center gap-2.5 pl-1.5 pr-3.5 py-1.5 rounded-full bg-white/70 hover:bg-white border border-slate-200/80 shadow-sm transition">
                    <div class="w-8 h-8 rounded-full {{ $isAdmin ? 'bg-gradient-to-br from-emerald-500 to-emerald-600' : 'bg-gradient-to-br from-blue-500 to-blue-600' }} text-white flex items-center justify-center text-xs font-bold shadow-sm shrink-0">
                        {{ $inisial }}
                    </div>
                    <div class="flex flex-col leading-tight min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider {{ $isAdmin ? 'text-emerald-600' : 'text-blue-600' }}">
                            {{ $isAdmin ? 'Admin' : 'User' }}
                        </span>
                        <span class="text-xs font-semibold text-slate-800 max-w-[140px] xl:max-w-[180px] truncate">
                            {{ $nama }}
                        </span>
                    </div>
                    <i class="fa-solid fa-gear text-xs text-slate-400"></i>
                </a>
            @else
                <a href="{{ $apelSenin }}"
                   class="inline-flex items-center gap-1.5 px-2.5 xl:px-3.5 py-2 rounded-lg bg-white text-slate-800 border border-slate-300/90 hover:bg-slate-50 shadow-sm transition text-xs xl:text-sm font-semibold whitespace-nowrap">
                    <i class="fa-solid fa-clipboard-check text-emerald-600"></i>
                    <span><span class="hidden 2xl:inline">Presensi </span>Apel Senin</span>
                </a>

                <a href="{{ $zoomPresensi }}"
                   class="inline-flex items-center gap-1.5 px-2.5 xl:px-3.5 py-2 rounded-lg bg-blue-600 text-white border border-blue-700/30 hover:bg-blue-700 shadow-sm transition text-xs xl:text-sm font-semibold whitespace-nowrap">
                    <i class="fa-solid fa-video"></i>
                    <span><span class="hidden 2xl:inline">Presensi </span>Zoom</span>
                </a>

                <a href="/login"
                   title="Masuk / Login"
                   aria-label="Login"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white/90 text-slate-800 border border-slate-300 hover:bg-white hover:text-slate-900 shadow-sm transition text-xs xl:text-sm font-semibold whitespace-nowrap">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk</span>
                </a>
            @endauth
        </div>

        {{-- KANAN MOBILE: QUICK PRESENSI + BURGER --}}
        <div class="lg:hidden flex items-center gap-1.5 shrink-0">
            <a href="{{ $apelSenin }}"
               class="h-10 px-2.5 inline-flex items-center justify-center gap-1 rounded-lg bg-white text-slate-800 border border-slate-300/90 hover:bg-slate-50 shadow-sm transition text-xs font-bold"
               title="Presensi Apel Senin"
               aria-label="Presensi Apel Senin">
                <i class="fa-solid fa-clipboard-check text-emerald-600 text-sm"></i>
                <span class="hidden sm:inline">Apel</span>
            </a>

            <a href="{{ $zoomPresensi }}"
               class="h-10 px-2.5 inline-flex items-center justify-center gap-1 rounded-lg bg-blue-600 text-white border border-blue-700/30 hover:bg-blue-700 shadow-sm transition text-xs font-bold"
               title="Presensi Zoom"
               aria-label="Presensi Zoom">
                <i class="fa-solid fa-video text-sm"></i>
                <span class="hidden sm:inline">Zoom</span>
            </a>

            @auth
                @php $inisial = strtoupper(substr(auth()->user()->nama, 0, 1)); @endphp
                <a href="/user"
                   title="Pengaturan Akun"
                   class="w-10 h-10 rounded-full {{ $isAdmin ? 'bg-emerald-600' : 'bg-blue-600' }} text-white flex items-center justify-center text-xs font-bold shadow-sm">
                    {{ $inisial }}
                </a>
            @endauth

            <button type="button"
                    @click="openMenu = !openMenu"
                    aria-label="Toggle Menu"
                    :aria-expanded="openMenu.toString()"
                    class="h-10 px-2.5 inline-flex items-center justify-center gap-1.5 rounded-lg bg-white/75 hover:bg-white border border-slate-300/80 transition text-slate-800 text-xs font-bold">
                <i class="fa-solid text-base" :class="openMenu ? 'fa-xmark' : 'fa-bars'"></i>
                <span>Menu</span>
            </button>
        </div>
    </div>

    {{-- BACKDROP MOBILE --}}
    <div x-show="openMenu"
         x-transition.opacity.duration.200ms
         @click="openMenu = false"
         style="display: none;"
         class="fixed inset-x-0 top-16 sm:top-20 bottom-0 bg-slate-900/30 backdrop-blur-[2px] z-40 lg:hidden"></div>

    {{-- PANEL MENU MOBILE (FULL-WIDTH SCROLLABLE SHEET) --}}
    <div x-show="openMenu"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         @click.outside="openMenu = false"
         style="display: none;"
         class="absolute inset-x-0 top-full z-50 lg:hidden bg-white border-t border-slate-200 shadow-2xl max-h-[calc(100vh-4rem)] sm:max-h-[calc(100vh-5rem)] overflow-y-auto px-4 py-4 space-y-3">

        @if(!$isAdmin)
            {{-- AKSI CEPAT PRESENSI --}}
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ $apelSenin }}"
                   class="flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold hover:bg-emerald-100 transition text-center">
                    <i class="fa-solid fa-clipboard-check text-emerald-600 shrink-0"></i>
                    <span class="truncate">Presensi Apel Senin</span>
                </a>
                <a href="{{ $zoomPresensi }}"
                   class="flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition text-center shadow-sm">
                    <i class="fa-solid fa-video shrink-0"></i>
                    <span class="truncate">Presensi Zoom</span>
                </a>
            </div>

            {{-- AKSES CEPAT SPPD MOBILE --}}
            <a href="/sppd"
               class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl text-sm font-bold transition {{ request()->is('sppd*', 'surat-tugas*') ? 'bg-sky-600 text-white shadow-sm' : 'bg-sky-50 border border-sky-200 text-sky-900 hover:bg-sky-100' }}">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-file-signature w-5 text-center {{ request()->is('sppd*', 'surat-tugas*') ? 'text-white' : 'text-sky-600' }}"></i>
                    <span>Buat Dokumen SPPD</span>
                </span>
                <i class="fa-solid fa-chevron-right text-xs opacity-70"></i>
            </a>

            {{-- BERANDA --}}
            <a href="/"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->is('/') ? 'bg-sky-50 text-sky-900 ring-1 ring-sky-200' : 'text-slate-700 hover:bg-slate-50' }}">
                <i class="fa-solid fa-house w-5 text-center text-sky-600"></i>
                <span>Beranda</span>
            </a>

            {{-- ACCORDION: DATA & LAPORAN --}}
            <div x-data="{ open: {{ $isDataActive ? 'true' : 'false' }} }" class="rounded-xl border border-slate-200/80 overflow-hidden">
                <button type="button"
                        @click="open = !open"
                        class="w-full flex items-center justify-between px-3 py-2.5 text-sm font-semibold {{ $isDataActive ? 'bg-sky-50 text-sky-900' : 'bg-slate-50/70 text-slate-700' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-database w-5 text-center text-sky-600"></i>
                        <span>Data & Laporan</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="open" x-transition style="display: none;" class="p-1.5 space-y-1 bg-white">
                    @foreach($dataSubmenus as $item)
                        <a href="{{ $item['url'] }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition {{ $item['active'] ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                            <i class="{{ $item['icon'] }} w-5 text-center text-sky-600 text-xs"></i>
                            <span>{{ $item['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- ACCORDION: LAYANAN --}}
            <div x-data="{ open: {{ $isLayananActive ? 'true' : 'false' }} }" class="rounded-xl border border-slate-200/80 overflow-hidden">
                <button type="button"
                        @click="open = !open"
                        class="w-full flex items-center justify-between px-3 py-2.5 text-sm font-semibold {{ $isLayananActive ? 'bg-sky-50 text-sky-900' : 'bg-slate-50/70 text-slate-700' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-briefcase w-5 text-center text-indigo-600"></i>
                        <span>Layanan</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="open" x-transition style="display: none;" class="p-1.5 space-y-1 bg-white">
                    @foreach($layananSubmenus as $item)
                        <a href="{{ $item['url'] }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition {{ $item['active'] ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                            <i class="{{ $item['icon'] }} w-5 text-center text-indigo-600 text-xs"></i>
                            <span>{{ $item['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- ACCORDION: INOVASI --}}
            <div x-data="{ open: false }" class="rounded-xl border border-slate-200/80 overflow-hidden">
                <button type="button"
                        @click="open = !open"
                        class="w-full flex items-center justify-between px-3 py-2.5 text-sm font-semibold bg-slate-50/70 text-slate-700">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-lightbulb w-5 text-center text-amber-500"></i>
                        <span>Inovasi</span>
                        <span class="text-[10px] font-bold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">{{ $innovations->count() }}</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="open" x-transition style="display: none;" class="p-1.5 space-y-1 bg-white">
                    @forelse($innovations as $inno)
                        <a href="{{ $inno->url }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs font-medium text-slate-700 hover:text-amber-700 hover:bg-amber-50/60 transition">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <i class="{{ $inno->icon ?: 'fa-solid fa-lightbulb' }} text-amber-500 w-4 text-center shrink-0"></i>
                                <span class="truncate">{{ $inno->title }}</span>
                            </span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-slate-400 shrink-0"></i>
                        </a>
                    @empty
                        <div class="px-3 py-2 text-xs text-slate-400 italic">Belum ada inovasi</div>
                    @endforelse
                </div>
            </div>

            {{-- ACCORDION: TENTANG --}}
            <div x-data="{ open: {{ $isTentangActive ? 'true' : 'false' }} }" class="rounded-xl border border-slate-200/80 overflow-hidden">
                <button type="button"
                        @click="open = !open"
                        class="w-full flex items-center justify-between px-3 py-2.5 text-sm font-semibold {{ $isTentangActive ? 'bg-sky-50 text-sky-900' : 'bg-slate-50/70 text-slate-700' }}">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-circle-info w-5 text-center text-teal-600"></i>
                        <span>Tentang</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="open" x-transition style="display: none;" class="p-1.5 space-y-1 bg-white">
                    @foreach($tentangSubmenus as $item)
                        <a href="{{ $item['url'] }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition {{ $item['active'] ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                            <i class="{{ $item['icon'] }} w-5 text-center text-teal-600 text-xs"></i>
                            <span>{{ $item['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            {{-- PANEL ADMIN MOBILE --}}
            <div class="space-y-1">
                <div class="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Panel Admin</div>
                <a href="/admin/employees" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->is('admin/employees*') ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-users w-5 text-center text-sky-600"></i>
                    <span>Master Pegawai</span>
                </a>
                <a href="/admin/qr-sessions" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->is('admin/qr-sessions*') ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-qrcode w-5 text-center text-sky-600"></i>
                    <span>Sesi QR</span>
                </a>
                <a href="/admin/leaves" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->is('admin/leaves*') ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-notes-medical w-5 text-center text-sky-600"></i>
                    <span>Izin & Sakit</span>
                </a>
                <a href="{{ route('admin.voting.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->is('admin/voting*') || request()->is('admin/pkb-employees*') ? 'bg-sky-50 text-sky-900 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-vote-yea w-5 text-center text-sky-600"></i>
                    <span>Voting ASN KEREN</span>
                </a>
            </div>
        @endif

        {{-- FOOTER MOBILE: USER / LOGIN --}}
        <div class="border-t border-slate-100 pt-3">
            @auth
                @php
                    $nama = auth()->user()->nama;
                    $inisial = strtoupper(substr($nama, 0, 1));
                @endphp
                <div class="flex items-center justify-between gap-3 bg-slate-50 rounded-xl p-2.5 border border-slate-200/70">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full {{ $isAdmin ? 'bg-emerald-600' : 'bg-blue-600' }} text-white flex items-center justify-center text-xs font-bold shrink-0">
                            {{ $inisial }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wider {{ $isAdmin ? 'text-emerald-600' : 'text-blue-600' }}">
                                {{ $isAdmin ? 'Admin' : 'User' }}
                            </div>
                            <div class="text-xs font-semibold text-slate-800 truncate">{{ $nama }}</div>
                        </div>
                    </div>
                    <a href="/user"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 shrink-0">
                        <i class="fa-solid fa-gear"></i>
                        <span>Pengaturan</span>
                    </a>
                </div>
            @else
                <a href="/login"
                   class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk / Login</span>
                </a>
            @endauth
        </div>
    </div>
</header>

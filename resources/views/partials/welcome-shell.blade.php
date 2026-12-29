@php
    $settings = $props['settings'] ?? [];
    $schoolName = data_get($settings, 'school_name') ?: 'SMP Negeri 5 Sambas';
    $tagline = data_get($settings, 'school_tagline') ?: 'Berkarakter, Berprestasi, dan Berwawasan Global';
    $npsn = data_get($settings, 'npsn') ?: '30100301';
    $accreditation = data_get($settings, 'accreditation') ?: 'A';
    $ppdbYear = data_get($settings, 'ppdb_year') ?: '2026/2027';
    $logoUrl = data_get($settings, 'school_logo') ?: '/images/logo-sm.webp';
    $heroBannerImage = data_get($settings, 'hero_banner_image');
    $heroBannerCaption = data_get($settings, 'hero_banner_caption');
    $speech = data_get($settings, 'principal_speech') ?: 'Selamat datang di Portal Resmi SMP Negeri 5 Sambas...';
    $principal = $props['principal'] ?? null;
    $principalName = data_get($principal, 'name') ?: (data_get($settings, 'principal_name') ?: 'Dr. Kaspullah, S.Ag., M.S.I');
    $principalPosition = data_get($principal, 'position') ?: 'Kepala Sekolah';
    $principalPhoto = data_get($principal, 'photo_url') ?: data_get($principal, 'photo');
    $announcements = collect($props['announcements'] ?? [])->take(3);
    $menuItems = data_get($props, 'primaryMenu.root_items') ?: [
        ['label' => 'Beranda', 'url' => '/'],
        ['label' => 'Profil Sekolah', 'url' => '#'],
        ['label' => 'Berita', 'url' => '/berita'],
        ['label' => 'Ekstrakurikuler', 'url' => '/ekstrakurikuler'],
        ['label' => 'Prestasi', 'url' => '/prestasi'],
        ['label' => 'Agenda', 'url' => '/agenda'],
        ['label' => 'Galeri', 'url' => '/galeri'],
    ];
@endphp
<div class="min-h-screen bg-canvas-paper text-ink font-sans flex flex-col">
    <div class="bg-prussian text-canvas-paper py-1.5 sm:py-2 px-3 sm:px-4 border-b border-prussian-hover">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 text-[11px] sm:text-xs">
            <div class="flex items-center gap-2 sm:gap-3.5 min-w-0 truncate">
                <span class="inline-flex items-center gap-1 font-mono shrink-0">
                    <span class="text-canvas-subtle/70">NPSN:</span> {{ $npsn }}
                </span>
                <span class="text-canvas-subtle/40">•</span>
                <span class="inline-flex items-center gap-1 truncate">
                    <span class="text-canvas-subtle/70 hidden xs:inline">Akreditasi:</span>
                    <span class="font-semibold">{{ $accreditation }}</span>
                </span>
            </div>
            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <a href="/dashboard" class="px-2 sm:px-2.5 py-0.5 rounded border border-canvas-subtle/30 text-canvas-paper font-medium whitespace-nowrap text-[10px] sm:text-xs">
                    Login Portal
                </a>
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 bg-surface-card/95 border-b border-line shadow-xs">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 flex items-center justify-between h-16 sm:h-20">
            <a href="/" class="flex items-center gap-2 sm:gap-2.5 xl:gap-3 shrink-0 mr-2 xl:mr-4">
                <img src="{{ $logoUrl }}" alt="{{ $schoolName }}" width="44" height="44" class="w-9 h-9 sm:w-10 sm:h-10 xl:w-11 xl:h-11 object-contain drop-shadow-xs shrink-0">
                <div class="font-serif font-bold text-base sm:text-xl lg:text-base xl:text-xl text-ink tracking-tight leading-tight whitespace-nowrap">
                    {{ $schoolName }}
                </div>
            </a>

            <nav class="hidden lg:flex items-center gap-0.5 xl:gap-1" aria-label="Navigasi Utama">
                @foreach($menuItems as $idx => $item)
                    @php
                        $label = data_get($item, 'label', '');
                        $url = data_get($item, 'url', '#');
                        $isHome = $idx === 0 || $url === '/';
                    @endphp
                    <a href="{{ $url }}" class="relative px-2 xl:px-3 py-1.5 text-xs xl:text-sm font-medium rounded inline-flex items-center {{ $isHome ? 'text-prussian font-bold bg-prussian/[0.08]' : 'text-ink' }}">
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="hidden lg:flex items-center gap-2 xl:gap-3 shrink-0 ml-1">
                <a href="/ppdb" class="inline-flex items-center gap-1.5 px-2.5 xl:px-3.5 py-1.5 rounded bg-terracotta text-white text-xs xl:text-sm font-semibold tracking-wide shadow-xs">
                    <span>Info SPMB</span>
                </a>
            </div>

            <div class="flex lg:hidden items-center gap-1.5 sm:gap-2 shrink-0">
                <a href="/ppdb" class="px-2.5 sm:px-3 py-1.5 rounded bg-terracotta text-white text-xs font-semibold">SPMB</a>
                <span class="p-1.5 sm:p-2 rounded border border-line text-ink text-xs" aria-hidden="true">☰</span>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <section class="max-w-7xl mx-auto px-3 sm:px-6 pt-4 sm:pt-6 pb-12">
            @if(!empty($heroBannerImage))
                <div class="relative mb-6 sm:mb-8 rounded-lg overflow-hidden border border-stone-300/80 shadow-xs min-h-[260px] sm:min-h-[360px] md:min-h-[400px] flex flex-col justify-end">
                    <img src="{{ $heroBannerImage }}" alt="{{ $heroBannerCaption ?: $schoolName }}" width="1280" height="400" fetchpriority="high" class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-[#0F2228]/70"></div>
                    <div class="relative z-10 p-4 sm:p-8 md:p-10 max-w-3xl">
                        <h1 class="font-serif text-2xl sm:text-4xl md:text-5xl font-bold text-white tracking-tight leading-tight">{{ $schoolName }}</h1>
                        <p class="text-white/90 text-sm sm:text-base md:text-lg mt-2 font-normal leading-relaxed max-w-2xl">{{ $tagline }}</p>
                    </div>
                </div>
            @else
                <div class="border-b border-line pb-5 sm:pb-6 mb-6 sm:mb-8 flex flex-col md:flex-row md:items-end justify-between gap-3 sm:gap-4">
                    <div>
                        <h1 class="font-serif text-2xl sm:text-4xl md:text-5xl font-bold text-ink mt-1 tracking-tight">{{ $schoolName }}</h1>
                        <p class="text-ink-secondary text-sm sm:text-base md:text-lg mt-1.5 max-w-2xl font-normal leading-relaxed">{{ $tagline }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-sm bg-canvas-subtle text-ink-secondary text-[11px] sm:text-xs font-medium border border-line">
                            <span class="w-2 h-2 rounded-full bg-status-published"></span>
                            Tahun Ajaran Aktif {{ $ppdbYear }}
                        </span>
                    </div>
                </div>
            @endif

            <div class="mt-6 sm:mt-8">
                <div class="scroll-stack-card p-4 sm:p-6 lg:p-8">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-stretch">
                        <div class="lg:col-span-7 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-2 mb-3">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-prussian">Sambutan Kepala Sekolah</span>
                                </div>
                                <blockquote class="font-serif italic text-ink text-sm sm:text-base lg:text-lg leading-relaxed pl-3.5 border-l-2 border-prussian my-2">
                                    &ldquo;{{ $speech }}&rdquo;
                                </blockquote>
                            </div>
                            <div class="mt-5 pt-3.5 border-t border-line/60 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                                    @if(!empty($principalPhoto))
                                        <img src="{{ $principalPhoto }}" alt="{{ $principalName }}" width="44" height="44" class="w-10 h-10 sm:w-11 sm:h-11 rounded-full object-cover object-top border border-stone-300/80 shrink-0 bg-stone-100">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-xs sm:text-sm font-bold text-ink truncate">{{ $principalName }}</div>
                                        <div class="text-[11px] sm:text-xs text-ink-muted truncate">{{ $principalPosition }}</div>
                                    </div>
                                </div>
                                <a href="/guru-dan-staf" class="text-xs font-semibold text-prussian inline-flex items-center gap-1 shrink-0 ml-auto sm:ml-0">
                                    <span>Lihat Profil GTK</span>
                                </a>
                            </div>
                        </div>

                        <div class="lg:col-span-5 bg-canvas-subtle/50 rounded-lg border border-line p-4 sm:p-5 flex flex-col justify-between mt-4 lg:mt-0">
                            <div>
                                <div class="flex items-center justify-between pb-2.5 border-b border-line mb-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-ink">Pengumuman Resmi</span>
                                    <span class="text-[11px] text-ink-muted font-mono">Warta Terbaru</span>
                                </div>
                                <div class="space-y-3">
                                    @forelse($announcements as $item)
                                        <div class="pb-2.5 border-b border-line/40 last:border-0 last:pb-0">
                                            <a href="/berita/{{ data_get($item, 'slug') }}" class="text-xs sm:text-sm font-semibold text-ink line-clamp-2">
                                                {{ data_get($item, 'title') }}
                                            </a>
                                        </div>
                                    @empty
                                        <p class="text-xs text-ink-muted italic py-4 text-center">Belum ada pengumuman terbaru.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

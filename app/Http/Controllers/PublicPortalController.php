<?php

namespace App\Http\Controllers;

use App\Models\AcademicAgenda;
use App\Models\Achievement;
use App\Models\ContactMessage;
use App\Models\Extracurricular;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Setting;
use App\Models\StaffDirectory;
use App\Models\Taxonomy;
use App\Services\ActivityLogger;
use App\Support\SeoMetadata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class PublicPortalController extends Controller
{
    /**
     * Halaman Beranda Publik Portal Sekolah
     */
    public function home(): Response
    {
        $settings = Setting::allGrouped();

        if (!empty($settings['hero_banner_image'])) {
            $banner = $settings['hero_banner_image'];
            if (!str_starts_with($banner, 'http://') && !str_starts_with($banner, 'https://') && !str_starts_with($banner, '/')) {
                $settings['hero_banner_image'] = '/storage/' . ltrim($banner, '/');
            }
        }

        $primaryMenu = Menu::getByLocation('header_primary');

        $pinnedPost = Post::published()
            ->posts()
            ->where('is_pinned', true)
            ->with(['author', 'categories'])
            ->latest('published_at')
            ->first();

        if (!$pinnedPost) {
            $pinnedPost = Post::published()
                ->posts()
                ->with(['author', 'categories'])
                ->latest('published_at')
                ->first();
        }

        $latestPosts = Post::published()
            ->posts()
            ->when($pinnedPost, fn ($q) => $q->where('id', '!=', $pinnedPost->id))
            ->with(['categories'])
            ->latest('published_at')
            ->take(4)
            ->get();

        $announcements = Post::published()
            ->announcements()
            ->latest('published_at')
            ->take(3)
            ->get();

        $upcomingAgendas = AcademicAgenda::upcoming()
            ->take(4)
            ->get();

        $achievements = Achievement::latest('year')
            ->take(4)
            ->get();

        $principal = StaffDirectory::active()->kepsek()->first()
            ?? StaffDirectory::kepsek()->first()
            ?? StaffDirectory::active()->where('position', 'like', '%Kepala Sekolah%')->first();

        return $this->renderPublic('welcome', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'pinnedPost' => $pinnedPost,
            'latestPosts' => $latestPosts,
            'announcements' => $announcements,
            'upcomingAgendas' => $upcomingAgendas,
            'achievements' => $achievements,
            'principal' => $principal,
            'formToken' => Crypt::encryptString((string) microtime(true)),
        ], [
            'ogImage' => $settings['hero_banner_image'] ?? '/images/logo.png',
            'keywords' => 'SMP Negeri 5 Sambas, SMPN 5 Sambas, sekolah menengah pertama sambas, SPMB SMPN 5 Sambas, PPDB SMPN 5 Sambas, sekolah unggul sambas, pendidikan sambas kalbar',
            'jsonLd' => SeoMetadata::schoolJsonLd($settings),
        ]);
    }

    /**
     * Halaman Direktori & Arsip Warta, Berita & Artikel Sekolah
     */
    public function posts(Request $request): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        $query = Post::published()
            ->with(['author:id,name', 'categories'])
            ->latest('published_at');

        // Filter tipe konten (post / announcement / all)
        $type = $request->query('type');
        if ($type && in_array($type, ['post', 'announcement'])) {
            $query->where('type', $type);
        } else {
            $query->whereIn('type', ['post', 'announcement']);
        }

        // Pencarian judul / ringkasan
        if ($request->filled('q')) {
            $keyword = trim($request->query('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('excerpt', 'like', "%{$keyword}%");
            });
        }

        // Filter kategori
        if ($request->filled('category')) {
            $categorySlug = $request->query('category');
            $query->whereHas('categories', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        // Berita unggulan (featured) di halaman 1 saat tanpa pencarian/filter
        $featuredPost = null;
        if (!$request->filled('q') && !$request->filled('category') && !$request->filled('type') && (int) $request->query('page', 1) === 1) {
            $featuredPost = Post::published()
                ->where('type', 'post')
                ->where('is_pinned', true)
                ->with(['author:id,name', 'categories'])
                ->latest('published_at')
                ->first();

            if (!$featuredPost) {
                $featuredPost = Post::published()
                    ->whereIn('type', ['post', 'announcement'])
                    ->with(['author:id,name', 'categories'])
                    ->latest('published_at')
                    ->first();
            }

            if ($featuredPost) {
                $query->where('id', '!=', $featuredPost->id);
            }
        }

        $posts = $query->paginate(9)->withQueryString();

        // Kategori yang memiliki postingan aktif
        $categories = Taxonomy::where('type', 'category')
            ->withCount(['posts' => fn($q) => $q->published()])
            ->get();

        return $this->renderPublic('news-directory', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'posts' => $posts,
            'categories' => $categories,
            'featuredPost' => $featuredPost,
            'filters' => [
                'q' => $request->query('q', ''),
                'category' => $request->query('category', ''),
                'type' => $request->query('type', ''),
            ],
        ], [
            'title' => 'Berita & Warta Terkini',
            'description' => 'Pusat informasi, warta pendidikan, prestasi, dan pengumuman resmi SMP Negeri 5 Sambas. Temukan update kegiatan siswa dan program sekolah terbaru.',
            'keywords' => 'berita SMP Negeri 5 Sambas, warta sekolah sambas, pengumuman smpn 5 sambas, artikel pendidikan sambas',
        ]);
    }

    /**
     * Detail Berita, Pengumuman, atau Halaman Statis
     */
    public function post(string $slug): Response
    {
        $post = Post::where('slug', $slug)
            ->with(['author', 'categories', 'tags'])
            ->firstOrFail();

        $isLive = in_array($post->status, ['published', 'scheduled'], true)
            && $post->published_at !== null
            && ! \Illuminate\Support\Carbon::parse($post->published_at)->isFuture();

        if (! $isLive) {
            $user = auth()->user();
            $canPreview = $user && ($user->hasAnyRole(['Super Admin', 'Editor']) || $user->id === $post->author_id);
            if (! $canPreview) {
                abort(404);
            }
        }

        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        $relatedPosts = Post::published()
            ->where('type', $post->type)
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->take(3)
            ->get();

        $schoolName = (string) ($settings['school_name'] ?? 'SMP Negeri 5 Sambas');
        $seoTitle = $post->meta_title ?: $post->title;
        $seoDescription = $post->meta_description ?: ($post->excerpt ?: "{$post->title} - {$schoolName}");
        $canonicalPath = $post->type === 'page' ? "/{$post->slug}" : "/berita/{$post->slug}";
        $authorName = $post->author->name ?? $schoolName;
        $publishedAt = $post->published_at ? \Illuminate\Support\Carbon::parse($post->published_at)->toAtomString() : null;
        $updatedAt = $post->updated_at ? \Illuminate\Support\Carbon::parse($post->updated_at)->toAtomString() : $publishedAt;
        $articleImage = $post->featured_image ? SeoMetadata::toAbsoluteUrl((string) $post->featured_image) : null;

        return $this->renderPublic('post-detail', [
            'post' => $post,
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'relatedPosts' => $relatedPosts,
        ], [
            'title' => $seoTitle,
            'description' => $seoDescription,
            'canonical' => url($canonicalPath),
            'ogType' => 'article',
            'ogImage' => $articleImage,
            'author' => $authorName,
            'publishedAt' => $publishedAt,
            'updatedAt' => $updatedAt,
            'jsonLd' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => $post->type === 'post' ? 'NewsArticle' : 'Article',
                'headline' => $seoTitle,
                'description' => $seoDescription,
                'mainEntityOfPage' => url($canonicalPath),
                'image' => $articleImage ? [$articleImage] : null,
                'datePublished' => $publishedAt,
                'dateModified' => $updatedAt,
                'author' => [
                    '@type' => 'Person',
                    'name' => $authorName,
                ],
                'publisher' => [
                    '@type' => 'EducationalOrganization',
                    'name' => $schoolName,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => SeoMetadata::toAbsoluteUrl((string) ($settings['school_logo'] ?? '/images/logo.png')),
                    ],
                ],
            ], fn ($value) => $value !== null),
        ]);
    }

    /**
     * Direktori Guru & GTK
     */
    public function staff(): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        $staff = StaffDirectory::active()
            ->get()
            ->groupBy('category');

        return $this->renderPublic('staff-directory', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'staff' => $staff,
        ], [
            'title' => 'Direktori Guru & Tenaga Kependidikan',
            'description' => 'Profil lengkap kepala sekolah, dewan guru, dan tenaga kependidikan SMP Negeri 5 Sambas. Pendidik profesional dan berdedikasi membimbing generasi unggul di Sambas.',
            'keywords' => 'guru SMP Negeri 5 Sambas, kepala sekolah smpn 5 sambas, tenaga kependidikan sambas, dewan guru smpn 5 sambas',
        ]);
    }

    /**
     * Direktori Ekstrakurikuler
     */
    public function extracurriculars(): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');
        $ekskul = Extracurricular::active()->get();

        return $this->renderPublic('extracurricular-directory', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'extracurriculars' => $ekskul,
        ], [
            'title' => 'Kegiatan Ekstrakurikuler Siswa',
            'description' => 'Daftar kegiatan ekstrakurikuler di SMP Negeri 5 Sambas: Pramuka, Paskibra, PMR, OSN, seni budaya, dan olahraga untuk pengembangan minat serta karakter siswa.',
            'keywords' => 'ekstrakurikuler SMP Negeri 5 Sambas, ekskul smpn 5 sambas, kegiatan siswa sambas, pramuka smpn 5 sambas',
        ]);
    }

    /**
     * Direktori Prestasi Siswa
     */
    public function achievements(): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');
        $achievements = Achievement::orderByDesc('year')->latest()->get();

        return $this->renderPublic('achievement-directory', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'achievements' => $achievements,
        ], [
            'title' => 'Rekapitulasi Prestasi Siswa',
            'description' => 'Katalog pencapaian prestasi akademik dan non-akademik siswa-siswi SMP Negeri 5 Sambas di tingkat kabupaten, provinsi, nasional, dan internasional.',
            'keywords' => 'prestasi siswa SMP Negeri 5 Sambas, juara osn sambas, prestasi smpn 5 sambas, kejuaraan pelajar sambas',
        ]);
    }

    /**
     * Kalender & Agenda Akademik
     */
    public function agendas(): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');
        $agendas = AcademicAgenda::active()->orderByDesc('start_date')->get();

        return $this->renderPublic('academic-agenda', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'agendas' => $agendas,
        ], [
            'title' => 'Kalender & Agenda Akademik',
            'description' => 'Kalender pendidikan dan jadwal kegiatan akademik SMP Negeri 5 Sambas. Pelaksanaan ujian, masa libur, dan agenda sekolah resmi terlengkap.',
            'keywords' => 'agenda SMP Negeri 5 Sambas, kalender akademik smpn 5 sambas, jadwal ujian sambas, kegiatan sekolah sambas',
        ]);
    }

    /**
     * Halaman Informasi PPDB
     */
    public function ppdb(): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        $ppdbYear = (string) ($settings['ppdb_year'] ?? '2026/2027');
        $schoolName = (string) ($settings['school_name'] ?? 'SMP Negeri 5 Sambas');

        return $this->renderPublic('ppdb-info', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
        ], [
            'title' => "Informasi SPMB (PPDB) Tahun Ajaran {$ppdbYear}",
            'description' => "Sistem Penerimaan Murid Baru (SPMB/PPDB) {$schoolName} Tahun Ajaran {$ppdbYear} GRATIS. Ketahui jadwal, syarat berkas, jalur zonasi, afirmasi, prestasi, dan mutasi.",
            'keywords' => "SPMB {$schoolName}, PPDB {$schoolName}, pendaftaran siswa baru sambas, SPMB SMP sambas {$ppdbYear}, syarat masuk SMPN 5 sambas",
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'EducationalOccupationalProgram',
                'name' => "SPMB (PPDB) {$schoolName} Tahun Ajaran {$ppdbYear}",
                'description' => "Informasi resmi Sistem Penerimaan Murid Baru (SPMB/PPDB) {$schoolName} Tahun Ajaran {$ppdbYear} tanpa biaya pendaftaran.",
                'provider' => [
                    '@type' => 'School',
                    'name' => $schoolName,
                    'address' => (string) ($settings['address'] ?? $settings['school_address'] ?? 'Kabupaten Sambas, Kalimantan Barat'),
                ],
            ],
        ]);
    }

    /**
     * Direktori Sarana & Fasilitas Sekolah
     */
    public function facilities(Request $request): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        $query = Facility::active()->orderBy('sort_order', 'asc')->latest('id');

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->filled('q')) {
            $keyword = trim($request->query('q'));
            $query->where(function ($sub) use ($keyword) {
                $sub->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhere('location', 'like', "%{$keyword}%");
            });
        }

        $facilities = $query->get();
        $categories = Facility::active()->distinct()->whereNotNull('category')->pluck('category');

        return $this->renderPublic('facility-directory', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'facilities' => $facilities,
            'categories' => $categories,
            'filters' => [
                'category' => $request->query('category', ''),
                'q' => $request->query('q', ''),
            ],
        ], [
            'title' => 'Sarana & Fasilitas Pembelajaran',
            'description' => 'Jelajahi sarana prasarana dan fasilitas pendukung pembelajaran di SMP Negeri 5 Sambas: Laboratorium Komputer, Laboratorium IPA, Perpustakaan, Sarana Olahraga, dan Musholla.',
            'keywords' => 'fasilitas SMP Negeri 5 Sambas, sarana prasarana smpn 5 sambas, lab komputer sambas, perpustakaan smpn 5 sambas',
        ]);
    }

    /**
     * Halaman Galeri Foto & Dokumentasi Kegiatan
     */
    public function galleries(Request $request): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        $query = Gallery::active()->orderBy('sort_order', 'asc')->latest('event_date')->latest('id');

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->filled('q')) {
            $keyword = trim($request->query('q'));
            $query->where(function ($sub) use ($keyword) {
                $sub->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $galleries = $query->get();
        $categories = Gallery::active()->distinct()->whereNotNull('category')->pluck('category');

        return $this->renderPublic('gallery-directory', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'galleries' => $galleries,
            'categories' => $categories,
            'filters' => [
                'category' => $request->query('category', ''),
                'q' => $request->query('q', ''),
            ],
        ], [
            'title' => 'Galeri & Dokumentasi Kegiatan',
            'description' => 'Koleksi foto kegiatan belajar, upacara, ekstrakurikuler, dan dokumentasi program sekolah di SMP Negeri 5 Sambas.',
            'keywords' => 'galeri SMP Negeri 5 Sambas, foto smpn 5 sambas, kegiatan sekolah sambas, dokumentasi smpn 5 sambas',
        ]);
    }

    /**
     * Halaman Kontak & Formulir Aspirasi / Buku Tamu
     */
    public function contact(): Response
    {
        $settings = Setting::allGrouped();
        $primaryMenu = Menu::getByLocation('header_primary');

        return $this->renderPublic('contact', [
            'settings' => $settings,
            'primaryMenu' => $primaryMenu,
            'formToken' => Crypt::encryptString((string) microtime(true)),
        ], [
            'title' => 'Hubungi Kami & Layanan Aspirasi',
            'description' => 'Hubungi SMP Negeri 5 Sambas melalui telepon, WhatsApp, email resmi, atau kirimkan formulir pesan dan aspirasi secara langsung.',
            'keywords' => 'kontak SMP Negeri 5 Sambas, telepon smpn 5 sambas, alamat smpn 5 sambas, email humas smpn 5 sambas',
        ]);
    }

    /**
     * Render halaman publik Inertia dengan metadata SEO server-side untuk crawler.
     *
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $seoOverrides
     */
    private function renderPublic(string $component, array $props, array $seoOverrides = []): Response
    {
        $settings = is_array($props['settings'] ?? null) ? $props['settings'] : [];

        return Inertia::render($component, $props)
            ->withViewData([
                'seo' => SeoMetadata::build($settings, $seoOverrides),
            ]);
    }

    /**
     * Simpan Pesan Kontak / Aspirasi dari Publik
     *
     * Pipeline Anti-Spam 5 Lapis:
     * 1. Cek Honeypot (Jika terisi -> Silent Drop)
     * 2. Cek Speed-Trap (< 3 detik -> Silent Drop)
     * 3. Cek ReCAPTCHA v3
     * 4. Cek Blacklist Kata Kunci & Tautan (Judol / Link Flood / Kata Kasar)
     * 5. Cek Duplikasi Pesan (Anti-Flood)
     * -> Simpan ke Database & Notifikasi Admin
     */
    public function storeContactMessage(Request $request): RedirectResponse
    {
        // =========================================================================
        // LAPISAN 1: Cek Honeypot Trap (Jika terisi -> Silent Drop)
        // =========================================================================
        if ($request->filled('website') || $request->filled('honeypot') || !empty($request->input('website')) || !empty($request->input('honeypot'))) {
            Log::info("[Anti-Spam L1: Honeypot] Bot terdeteksi mengisi input perangkap dari IP: {$request->ip()}. Silent drop.");
            return redirect()->back()->with('success', 'Terima kasih, pesan Anda telah berhasil dikirimkan ke pihak sekolah.');
        }

        // =========================================================================
        // LAPISAN 2: Cek Speed-Trap (< 3 detik -> Silent Drop)
        // =========================================================================
        $formToken = $request->input('form_token');
        $isSpeedTrapTriggered = false;

        if (empty($formToken)) {
            // Jika dikirim langsung tanpa token (skrip bot langsung tembak endpoint)
            if (! app()->environment('testing')) {
                $isSpeedTrapTriggered = true;
            }
        } else {
            try {
                $renderedAt = (float) Crypt::decryptString($formToken);
                $elapsed = microtime(true) - $renderedAt;

                // Manusia normal membutuhkan minimal 3 detik untuk membaca dan mengetik
                if ($elapsed < 3.0) {
                    $isSpeedTrapTriggered = true;
                }
            } catch (\Throwable $e) {
                // Token korup atau dimanipulasi
                $isSpeedTrapTriggered = true;
            }
        }

        if ($isSpeedTrapTriggered) {
            Log::info("[Anti-Spam L2: Speed-Trap] Pengiriman terlalu cepat (< 3s) atau token tidak valid dari IP: {$request->ip()}. Silent drop.");
            return redirect()->back()->with('success', 'Terima kasih, pesan Anda telah berhasil dikirimkan ke pihak sekolah.');
        }

        // =========================================================================
        // LAPISAN 3: Cek ReCAPTCHA v3
        // =========================================================================
        $recaptcha = app(\App\Services\RecaptchaService::class);
        if (! $recaptcha->verify($request->input('recaptcha_token'), 'contact_submit', $request->ip())) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['message' => 'Verifikasi keamanan reCAPTCHA tidak valid atau terdeteksi aktivitas mencurigakan. Silakan coba kembali.']);
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        // =========================================================================
        // LAPISAN 4: Cek Blacklist Kata Kunci & Tautan (Judol / Link Flood / Kata Kasar)
        // =========================================================================
        $contentFilter = app(\App\Services\ContentFilterService::class);
        $fullTextToCheck = trim(($validated['name'] ?? '') . ' ' . ($validated['subject'] ?? '') . ' ' . ($validated['message'] ?? ''));
        $inspection = $contentFilter->inspect($fullTextToCheck);

        if (! $inspection['is_clean']) {
            if ($inspection['type'] === 'profanity') {
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'message' => 'Mohon gunakan bahasa yang santun dan membangun. Pesan Anda terdeteksi mengandung kata yang tidak sesuai dengan norma dan etika komunikasi sekolah.',
                    ]);
            }

            // Untuk bot judi online, link flood, atau domain berbahaya: silent drop
            Log::info("[Anti-Spam L4: Content Filter] Spam terdeteksi ({$inspection['type']}) dari IP: {$request->ip()}. Silent drop.");
            return redirect()->back()->with('success', 'Terima kasih, pesan Anda telah berhasil dikirimkan ke pihak sekolah.');
        }

        // =========================================================================
        // LAPISAN 5: Cek Duplikasi Pesan (Anti-Flood)
        // =========================================================================
        $cleanMessage = strip_tags(trim($validated['message']));
        $cleanName = !empty($validated['name']) ? strip_tags(trim($validated['name'])) : 'Anonim';
        $cleanEmail = !empty($validated['email']) ? strtolower(trim($validated['email'])) : 'anonim@smpn5sambas.sch.id';
        $cleanSubject = !empty($validated['subject']) ? strip_tags(trim($validated['subject'])) : 'Saran & Aspirasi Anonim';

        // Cek duplikasi identik dari IP yang sama dalam 1 jam terakhir
        $isDuplicateFromIp = ContactMessage::where('ip_address', $request->ip())
            ->where('message', $cleanMessage)
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        // Cek duplikasi botnet (pesan persis sama lintas IP dalam 15 menit terakhir)
        $isGlobalDuplicate = ContactMessage::where('message', $cleanMessage)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->exists();

        if ($isDuplicateFromIp || $isGlobalDuplicate) {
            Log::info("[Anti-Spam L5: Anti-Flood] Pesan duplikat identik terdeteksi dari IP: {$request->ip()}. Silent drop.");
            return redirect()->back()->with('success', 'Terima kasih, pesan Anda telah berhasil dikirimkan ke pihak sekolah.');
        }

        // =========================================================================
        // SIMPAN KE BASIS DATA & NOTIFIKASI ADMIN
        // =========================================================================
        $contactMessage = ContactMessage::create([
            'name' => $cleanName,
            'email' => $cleanEmail,
            'phone' => !empty($validated['phone']) ? strip_tags(trim($validated['phone'])) : null,
            'subject' => $cleanSubject,
            'message' => $cleanMessage,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'is_read' => false,
        ]);

        // Catat ke Log Aktivitas CMS agar termonitor di Dashboard Admin & Activity Logs
        ActivityLogger::log(
            'create',
            'Pesan Masuk',
            "Pesan aspirasi baru diterima dari '{$cleanName}' [{$cleanEmail}]: {$cleanSubject}",
            $contactMessage,
            [
                'name' => $cleanName,
                'email' => $cleanEmail,
                'subject' => $cleanSubject,
                'ip' => $request->ip(),
            ]
        );

        Log::info("[Notifikasi Admin] Pesan masuk baru #{$contactMessage->id} dari {$cleanName} ({$cleanEmail}) berhasil disimpan.");

        return redirect()->back()->with('success', 'Terima kasih, pesan Anda telah berhasil dikirimkan ke pihak sekolah.');
    }
}

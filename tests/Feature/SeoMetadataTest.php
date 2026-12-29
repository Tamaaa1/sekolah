<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public pages render server-side SEO meta tags, Open Graph, canonical, and JSON-LD', function () {
    Setting::set('school_name', 'SMP Negeri 5 Sambas', 'general');
    Setting::set('school_tagline', 'Berakhlak, Berprestasi, dan Terampil Menghadapi Tantangan Masa Depan', 'general');

    $home = $this->get('/');
    $home->assertOk();
    $home->assertSee('<meta name="description"', false);
    $home->assertSee('<link rel="canonical"', false);
    $home->assertSee('property="og:title"', false);
    $home->assertSee('property="og:image"', false);
    $home->assertSee('name="twitter:card"', false);
    $home->assertSee('application/ld+json', false);
    $home->assertSee('"@type":"School"', false);
    $home->assertSee('Sambutan Kepala Sekolah', false);
    $home->assertSee('/images/logo-sm.webp', false);

    $ppdb = $this->get('/ppdb');
    $ppdb->assertOk();
    $ppdb->assertSee('SPMB (PPDB)', false);
    $ppdb->assertSee('EducationalOccupationalProgram', false);
});

test('non-form public pages omit eager recaptcha script while article pages render NewsArticle schema', function () {
    $author = User::factory()->create(['name' => 'Tim Humas']);
    $post = Post::create([
        'title' => 'Kegiatan Lomba Sekolah',
        'slug' => 'kegiatan-lomba-sekolah',
        'excerpt' => 'Ringkasan kegiatan lomba siswa SMPN 5 Sambas.',
        'content' => 'Isi berita lengkap.',
        'type' => 'post',
        'status' => 'published',
        'published_at' => now()->subDay(),
        'author_id' => $author->id,
    ]);

    config(['services.recaptcha.site_key' => 'test-site-key']);

    $home = $this->get('/');
    $home->assertOk();
    $home->assertDontSee('google.com/recaptcha/api.js', false);

    $berita = $this->get('/berita');
    $berita->assertOk();
    $berita->assertDontSee('google.com/recaptcha/api.js', false);

    $article = $this->get('/berita/' . $post->slug);
    $article->assertOk();
    $article->assertSee('"@type":"NewsArticle"', false);
    $article->assertSee('property="article:published_time"', false);
    $article->assertSee('Ringkasan kegiatan lomba siswa SMPN 5 Sambas.', false);
});

test('login page renders noindex robots meta and sitemap returns cacheable XML', function () {
    $login = $this->get('/login');
    $login->assertOk();
    $login->assertSee('content="noindex, nofollow"', false);

    $sitemap = $this->get('/sitemap.xml');
    $sitemap->assertOk();
    $sitemap->assertHeader('Content-Type', 'application/xml; charset=utf-8');
    $sitemap->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
});

test('google site verification meta tag renders when configured', function () {
    config(['services.google.site_verification' => 'test-gsc-token']);

    $home = $this->get('/');
    $home->assertOk();
    $home->assertSee('<meta name="google-site-verification" content="test-gsc-token">', false);
});

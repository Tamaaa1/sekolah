<?php

namespace App\Support;

use Illuminate\Support\Str;

class SeoMetadata
{
    /**
     * Bangun metadata SEO server-side yang selaras dengan komponen SeoHead React.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function build(array $settings = [], array $overrides = []): array
    {
        $schoolName = (string) ($settings['school_name'] ?? config('app.name', 'SMP Negeri 5 Sambas'));
        $tagline = (string) ($settings['school_tagline'] ?? 'Berakhlak, Berprestasi, dan Terampil Menghadapi Tantangan Masa Depan');
        $rawTitle = isset($overrides['title']) ? trim((string) $overrides['title']) : '';

        if ($rawTitle === '') {
            $fullTitle = "{$schoolName} - {$tagline}";
        } elseif (str_contains($rawTitle, $schoolName)) {
            $fullTitle = $rawTitle;
        } else {
            $fullTitle = "{$rawTitle} | {$schoolName}";
        }

        $defaultDescription = "Portal Resmi {$schoolName}, Sambas, Kalimantan Barat. Informasi profil sekolah, Sistem Penerimaan Murid Baru (SPMB/PPDB), direktori guru, fasilitas, warta kegiatan, dan agenda pendidikan terkini.";
        $description = trim((string) ($overrides['description'] ?? ($settings['school_description'] ?? $defaultDescription)));
        if ($description === '') {
            $description = $defaultDescription;
        }
        $description = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? $description), 160, '...');

        $defaultKeywords = "SMP Negeri 5 Sambas, SMPN 5 Sambas, sekolah menengah pertama sambas, SPMB SMPN 5 Sambas, PPDB SMPN 5 Sambas, sekolah unggul sambas, pendidikan sambas kalbar";
        $keywords = trim((string) ($overrides['keywords'] ?? $defaultKeywords));

        $canonical = (string) ($overrides['canonical'] ?? self::resolveCanonical());
        $noIndex = (bool) ($overrides['noIndex'] ?? false);
        $robots = $noIndex
            ? 'noindex, nofollow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

        $defaultImage = (string) ($settings['hero_banner_image'] ?? '/images/logo.png');
        $rawImage = (string) ($overrides['ogImage'] ?? $defaultImage);
        if ($rawImage === '') {
            $rawImage = '/images/logo.png';
        }
        $ogImage = self::toAbsoluteUrl($rawImage);

        return [
            'title' => $fullTitle,
            'description' => $description,
            'keywords' => $keywords,
            'author' => (string) ($overrides['author'] ?? $schoolName),
            'robots' => $robots,
            'canonical' => $canonical,
            'ogType' => (string) ($overrides['ogType'] ?? 'website'),
            'siteName' => $schoolName,
            'ogImage' => $ogImage,
            'publishedAt' => $overrides['publishedAt'] ?? null,
            'updatedAt' => $overrides['updatedAt'] ?? null,
            'jsonLd' => $overrides['jsonLd'] ?? null,
        ];
    }

    /**
     * Fallback metadata SEO untuk rute non-PublicPortalController (mis. login, error, admin).
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function defaultForRequest(array $settings = []): array
    {
        $isPrivate = request()->is(
            'admin',
            'admin/*',
            'dashboard',
            'settings',
            'settings/*',
            'login',
            'register',
            'forgot-password',
            'reset-password*',
            'confirm-password*',
            'two-factor-challenge*',
            'email/*',
            'user/*'
        );

        return self::build($settings, [
            'noIndex' => $isPrivate,
        ]);
    }

    /**
     * Bangun skema JSON-LD School resmi untuk beranda dan publisher.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public static function schoolJsonLd(array $settings = []): array
    {
        $schoolName = (string) ($settings['school_name'] ?? 'SMP Negeri 5 Sambas');
        $tagline = (string) ($settings['school_tagline'] ?? 'Berakhlak, Berprestasi, dan Terampil Menghadapi Tantangan Masa Depan');
        $logo = self::toAbsoluteUrl((string) ($settings['school_logo'] ?? '/images/logo.png'));
        $image = ! empty($settings['hero_banner_image'])
            ? self::toAbsoluteUrl((string) $settings['hero_banner_image'])
            : $logo;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'School',
            'name' => $schoolName,
            'alternateName' => ['SMPN 5 Sambas', 'SMP Negeri 5 Sambas'],
            'description' => (string) ($settings['school_description'] ?? "{$schoolName} - {$tagline}. Portal informasi resmi, SPMB/PPDB, warta kegiatan, dan agenda pendidikan."),
            'url' => url('/'),
            'logo' => $logo,
            'image' => $image,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => (string) ($settings['address'] ?? $settings['school_address'] ?? 'Jl. Raya Semberang, Desa Sumber Harapan'),
                'addressLocality' => 'Sambas',
                'addressRegion' => 'Kalimantan Barat',
                'postalCode' => '79462',
                'addressCountry' => 'ID',
            ],
            'telephone' => $settings['phone'] ?? $settings['school_phone'] ?? null,
            'email' => $settings['email'] ?? $settings['school_email'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public static function toAbsoluteUrl(string $pathOrUrl): string
    {
        if (str_starts_with($pathOrUrl, 'http://') || str_starts_with($pathOrUrl, 'https://')) {
            return $pathOrUrl;
        }

        return url('/' . ltrim($pathOrUrl, '/'));
    }

    private static function resolveCanonical(): string
    {
        $path = '/' . ltrim(request()->path(), '/');

        return $path === '/' ? url('/') : url($path);
    }
}

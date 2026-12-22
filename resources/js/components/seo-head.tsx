import { Head, usePage } from '@inertiajs/react';

type SeoHeadProps = {
    title?: string;
    description?: string;
    keywords?: string;
    canonicalUrl?: string;
    ogImage?: string | null;
    ogType?: 'website' | 'article';
    author?: string;
    publishedAt?: string | null;
    updatedAt?: string | null;
    jsonLd?: Record<string, any> | Array<Record<string, any>>;
    noIndex?: boolean;
};

export default function SeoHead({
    title,
    description,
    keywords,
    canonicalUrl,
    ogImage,
    ogType = 'website',
    author = 'SMP Negeri 5 Sambas',
    publishedAt,
    updatedAt,
    jsonLd,
    noIndex = false,
}: SeoHeadProps) {
    const page = usePage<{ settings?: Record<string, any> }>();
    const settings = page.props.settings || {};

    const defaultSchoolName = settings.school_name || 'SMP Negeri 5 Sambas';
    const defaultTagline =
        settings.school_tagline || 'Berakhlak, Berprestasi, dan Terampil Menghadapi Tantangan Masa Depan';
    const defaultDescription =
        description ||
        `Portal Resmi ${defaultSchoolName}, Sambas, Kalimantan Barat. Informasi profil sekolah, Sistem Penerimaan Murid Baru (SPMB/PPDB), prestasi siswa, warta kegiatan, serta agenda pendidikan terkini.`;

    const fullTitle = title
        ? title.includes(defaultSchoolName)
            ? title
            : `${title} | ${defaultSchoolName}`
        : `${defaultSchoolName} - ${defaultTagline}`;

    const defaultKeywords =
        keywords ||
        `SMP Negeri 5 Sambas, SMPN 5 Sambas, sekolah menengah pertama sambas, SPMB SMPN 5 Sambas, PPDB SMPN 5 Sambas, sekolah unggul sambas, pendidikan sambas kalbar, prestasi siswa smpn 5 sambas`;

    // Resolve current clean canonical URL without query/hash noise
    const currentPath =
        typeof window !== 'undefined'
            ? `${window.location.origin}${window.location.pathname}`
            : (page.url || '/').split('?')[0];
    const resolvedCanonical = canonicalUrl || currentPath;

    // Resolve absolute OG Image URL
    const defaultImage = settings.hero_banner_image || '/images/logo.png';
    const rawImage = ogImage || defaultImage;
    const resolvedImage =
        typeof window !== 'undefined' && rawImage && rawImage.startsWith('/')
            ? `${window.location.origin}${rawImage}`
            : rawImage;

    return (
        <Head>
            {/* Primary Page Title */}
            <title>{fullTitle}</title>

            {/* Standard Meta Tags */}
            <meta head-key="meta-title" name="title" content={fullTitle} />
            <meta head-key="meta-description" name="description" content={defaultDescription} />
            <meta head-key="meta-keywords" name="keywords" content={defaultKeywords} />
            <meta head-key="meta-author" name="author" content={author} />
            <meta
                head-key="meta-robots"
                name="robots"
                content={
                    noIndex
                        ? 'noindex, nofollow'
                        : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
                }
            />
            <meta
                head-key="meta-googlebot"
                name="googlebot"
                content={
                    noIndex
                        ? 'noindex, nofollow'
                        : 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1'
                }
            />

            {/* Canonical Link */}
            <link head-key="link-canonical" rel="canonical" href={resolvedCanonical} />

            {/* Open Graph / Facebook Meta Tags */}
            <meta head-key="og:type" property="og:type" content={ogType} />
            <meta head-key="og:url" property="og:url" content={resolvedCanonical} />
            <meta head-key="og:title" property="og:title" content={fullTitle} />
            <meta head-key="og:description" property="og:description" content={defaultDescription} />
            <meta head-key="og:site_name" property="og:site_name" content={defaultSchoolName} />
            <meta head-key="og:locale" property="og:locale" content="id_ID" />
            {resolvedImage && <meta head-key="og:image" property="og:image" content={resolvedImage} />}

            {/* Article Specific Open Graph Tags */}
            {ogType === 'article' && publishedAt && (
                <meta head-key="article:published_time" property="article:published_time" content={publishedAt} />
            )}
            {ogType === 'article' && updatedAt && (
                <meta head-key="article:modified_time" property="article:modified_time" content={updatedAt} />
            )}
            {ogType === 'article' && author && (
                <meta head-key="article:author" property="article:author" content={author} />
            )}

            {/* Twitter Card Meta Tags */}
            <meta head-key="twitter:card" name="twitter:card" content="summary_large_image" />
            <meta head-key="twitter:url" name="twitter:url" content={resolvedCanonical} />
            <meta head-key="twitter:title" name="twitter:title" content={fullTitle} />
            <meta head-key="twitter:description" name="twitter:description" content={defaultDescription} />
            {resolvedImage && <meta head-key="twitter:image" name="twitter:image" content={resolvedImage} />}

            {/* Structured Data (Schema.org JSON-LD) */}
            {jsonLd && (
                <script head-key="json-ld" type="application/ld+json">
                    {JSON.stringify(jsonLd)}
                </script>
            )}
        </Head>
    );
}

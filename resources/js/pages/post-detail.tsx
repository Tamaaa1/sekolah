import { Fragment, type ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { toast } from 'sonner';
import PublicLayout from '@/layouts/public-layout';
import SeoHead from '@/components/seo-head';
import {
    ArrowDownTrayIcon,
    CalendarDaysIcon,
    DocumentArrowDownIcon,
    ShareIcon,
    UserIcon,
} from '@heroicons/react/24/outline';

type Category = {
    id: number;
    name: string;
    slug: string;
};

type Author = {
    id: number;
    name: string;
};

type Post = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: any;
    type: string;
    is_pinned: boolean;
    published_at: string | null;
    categories?: Category[];
    author?: Author;
    featured_image?: string | null;
    file_attachment?: string | null;
    meta_title?: string | null;
    meta_description?: string | null;
};

type PostDetailProps = {
    post: Post;
    settings: Record<string, any>;
    primaryMenu: any;
    relatedPosts: Post[];
};

const isSafeUrl = (url?: string | null): boolean => {
    if (!url) return false;
    const trimmed = url.trim();
    return (
        (trimmed.startsWith('/') && !trimmed.startsWith('//')) ||
        trimmed.startsWith('https://') ||
        trimmed.startsWith('http://')
    );
};

export default function PostDetail({
    post,
    settings,
    primaryMenu,
    relatedPosts = [],
}: PostDetailProps) {
    const schoolName = settings?.school_name || 'SMP Negeri 5 Sambas';

    const formatDate = (dateStr: string | null) => {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    };

    const renderTextWithInlineImages = (rawText: string, keyPrefix: string): ReactNode[] => {
        const segments = rawText.split(/\r?\n{2,}/);
        const nodes: ReactNode[] = [];

        segments.forEach((segment, segIdx) => {
            const trimmed = segment.trim();
            if (!trimmed) return;

            const imageMatch = trimmed.match(/^!\[(.*?)\]\(([^)\s]+)\)$/);
            if (imageMatch && isSafeUrl(imageMatch[2])) {
                const caption = imageMatch[1].trim();
                nodes.push(
                    <figure key={`${keyPrefix}-img-${segIdx}`} className="my-6">
                        <img
                            src={imageMatch[2]}
                            alt={caption || post.title}
                            loading="lazy"
                            className="w-full rounded border border-line object-cover"
                        />
                        {caption && (
                            <figcaption className="text-xs text-ink-muted text-center mt-2 italic">
                                {caption}
                            </figcaption>
                        )}
                    </figure>
                );
                return;
            }

            const headingMatch = trimmed.match(/^#{1,3}\s+(.+)$/);
            if (headingMatch) {
                nodes.push(
                    <h2
                        key={`${keyPrefix}-h-${segIdx}`}
                        className="font-serif text-2xl sm:text-3xl font-bold text-ink mt-8 mb-3"
                    >
                        {headingMatch[1]}
                    </h2>
                );
                return;
            }

            // Handle inline markdown images inside mixed paragraphs
            const inlineImageRegex = /!\[([^\]]*)\]\(([^)\s]+)\)/g;
            if (inlineImageRegex.test(trimmed)) {
                inlineImageRegex.lastIndex = 0;
                const parts: ReactNode[] = [];
                let lastIndex = 0;
                let match: RegExpExecArray | null;
                while ((match = inlineImageRegex.exec(trimmed)) !== null) {
                    const before = trimmed.slice(lastIndex, match.index).trim();
                    if (before) {
                        parts.push(
                            <p
                                key={`${keyPrefix}-p-${segIdx}-${lastIndex}`}
                                className="text-ink-secondary text-base sm:text-lg leading-relaxed my-4 whitespace-pre-line"
                            >
                                {before}
                            </p>
                        );
                    }
                    if (isSafeUrl(match[2])) {
                        parts.push(
                            <figure key={`${keyPrefix}-fig-${segIdx}-${match.index}`} className="my-6">
                                <img
                                    src={match[2]}
                                    alt={match[1].trim() || post.title}
                                    loading="lazy"
                                    className="w-full rounded border border-line object-cover"
                                />
                                {match[1].trim() && (
                                    <figcaption className="text-xs text-ink-muted text-center mt-2 italic">
                                        {match[1].trim()}
                                    </figcaption>
                                )}
                            </figure>
                        );
                    }
                    lastIndex = match.index + match[0].length;
                }
                const after = trimmed.slice(lastIndex).trim();
                if (after) {
                    parts.push(
                        <p
                            key={`${keyPrefix}-p-${segIdx}-end`}
                            className="text-ink-secondary text-base sm:text-lg leading-relaxed my-4 whitespace-pre-line"
                        >
                            {after}
                        </p>
                    );
                }
                nodes.push(<Fragment key={`${keyPrefix}-frag-${segIdx}`}>{parts}</Fragment>);
                return;
            }

            nodes.push(
                <p
                    key={`${keyPrefix}-p-${segIdx}`}
                    className="text-ink-secondary text-base sm:text-lg leading-relaxed my-4 whitespace-pre-line"
                >
                    {trimmed}
                </p>
            );
        });

        return nodes;
    };

    const renderContent = () => {
        if (!post.content) {
            return (
                <p className="text-ink-secondary text-base leading-relaxed">
                    {post.excerpt}
                </p>
            );
        }

        if (Array.isArray(post.content)) {
            return post.content.map((block: any, idx: number) => {
                if (block?.type === 'heading') {
                    return (
                        <h2
                            key={idx}
                            className="font-serif text-2xl sm:text-3xl font-bold text-ink mt-8 mb-3"
                        >
                            {block.content}
                        </h2>
                    );
                }
                if (block?.type === 'image') {
                    const imgUrl = block.url || block.content;
                    if (!isSafeUrl(imgUrl)) return null;
                    return (
                        <figure key={idx} className="my-6">
                            <img
                                src={imgUrl}
                                alt={block.caption || post.title}
                                loading="lazy"
                                className="w-full rounded border border-line object-cover"
                            />
                            {block.caption && (
                                <figcaption className="text-xs text-ink-muted text-center mt-2 italic">
                                    {block.caption}
                                </figcaption>
                            )}
                        </figure>
                    );
                }

                const text = typeof block === 'string' ? block : block?.content || '';
                if (!text) return null;
                return (
                    <Fragment key={idx}>
                        {renderTextWithInlineImages(String(text), `blk-${idx}`)}
                    </Fragment>
                );
            });
        }

        if (typeof post.content === 'string') {
            if (/<[a-z][\s\S]*>/i.test(post.content)) {
                return (
                    <div
                        className="prose prose-slate max-w-none text-ink-secondary leading-relaxed"
                        dangerouslySetInnerHTML={{ __html: post.content }}
                    />
                );
            }
            return renderTextWithInlineImages(post.content, 'str');
        }

        return null;
    };

    const handleShare = async () => {
        try {
            if (navigator.share) {
                await navigator.share({ title: post.title, url: window.location.href });
                return;
            }
            await navigator.clipboard.writeText(window.location.href);
            toast.success('Tautan artikel berhasil disalin.');
        } catch (err: any) {
            if (err?.name === 'AbortError') return;
            try {
                await navigator.clipboard.writeText(window.location.href);
                toast.success('Tautan artikel berhasil disalin.');
            } catch {
                toast.error('Gagal menyalin tautan secara otomatis.');
            }
        }
    };

    const authorName = post.author?.name || schoolName;
    const seoTitle = post.meta_title || post.title;
    const seoDescription = post.meta_description || post.excerpt || `${post.title} - ${schoolName}`;
    const originUrl = typeof window !== 'undefined' ? window.location.origin : '';
    const rawLogo = settings?.school_logo || '/images/logo.png';
    const absoluteLogo = rawLogo.startsWith('/') && originUrl ? `${originUrl}${rawLogo}` : rawLogo;

    const articleSchema = {
        '@context': 'https://schema.org',
        '@type': post.type === 'post' ? 'NewsArticle' : 'Article',
        headline: seoTitle,
        description: seoDescription,
        image: post.featured_image ? [post.featured_image] : undefined,
        datePublished: post.published_at || undefined,
        dateModified: post.published_at || undefined,
        author: {
            '@type': 'Person',
            name: authorName,
        },
        publisher: {
            '@type': 'EducationalOrganization',
            name: schoolName,
            logo: {
                '@type': 'ImageObject',
                url: absoluteLogo,
            },
        },
    };

    const getPostUrl = (item: Post) =>
        item.type === 'page' ? `/${item.slug}` : `/berita/${item.slug}`;

    return (
        <PublicLayout settings={settings} primaryMenu={primaryMenu}>
            <SeoHead
                title={seoTitle}
                description={seoDescription}
                ogType="article"
                ogImage={post.featured_image}
                author={authorName}
                publishedAt={post.published_at}
                jsonLd={articleSchema}
            />

            <div className="max-w-4xl mx-auto px-4 sm:px-6 py-10">
                {/* Article Header */}
                <header className="border-b border-line pb-6 mb-8">
                    <div className="flex flex-wrap items-center gap-2 mb-3">
                        <span className="px-2.5 py-0.5 rounded text-xs font-bold uppercase tracking-wider bg-prussian-light text-prussian">
                            {post.type === 'post'
                                ? 'Berita'
                                : post.type === 'announcement'
                                ? 'Pengumuman'
                                : 'Halaman Profil'}
                        </span>
                        {post.categories &&
                            post.categories.map((c) => (
                                <span
                                    key={c.id}
                                    className="px-2 py-0.5 rounded text-xs font-medium bg-canvas-subtle text-ink-secondary"
                                >
                                    {c.name}
                                </span>
                            ))}
                    </div>

                    <h1 className="font-serif text-3xl sm:text-4xl md:text-5xl font-bold text-ink leading-tight">
                        {post.title}
                    </h1>

                    {post.excerpt && (
                        <p className="mt-4 text-base sm:text-lg text-ink-secondary italic leading-relaxed pl-4 border-l-2 border-prussian">
                            {post.excerpt}
                        </p>
                    )}

                    <div className="mt-6 pt-4 border-t border-line/60 flex flex-wrap items-center justify-between gap-4 text-xs text-ink-muted">
                        <div className="flex items-center gap-4">
                            <span className="inline-flex items-center gap-1.5">
                                <UserIcon className="w-4 h-4 text-prussian" />
                                {post.author?.name || `Humas ${schoolName}`}
                            </span>
                            <span>•</span>
                            <span className="inline-flex items-center gap-1.5">
                                <CalendarDaysIcon className="w-4 h-4 text-prussian" />
                                {formatDate(post.published_at)}
                            </span>
                        </div>

                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                onClick={handleShare}
                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-line text-xs font-medium hover:bg-canvas-subtle transition-colors"
                            >
                                <ShareIcon className="w-3.5 h-3.5" />
                                <span>Bagikan</span>
                            </button>
                        </div>
                    </div>
                </header>

                {/* Featured Image */}
                {post.featured_image && isSafeUrl(post.featured_image) && (
                    <figure className="mb-8">
                        <img
                            src={post.featured_image}
                            alt={post.title}
                            className="w-full max-h-[460px] object-cover rounded border border-line"
                        />
                    </figure>
                )}

                {/* Article Content */}
                <article className="bg-white rounded border border-line p-6 sm:p-10 shadow-xs mb-8">
                    {renderContent()}
                </article>

                {/* PDF / Document Attachment */}
                {post.file_attachment && isSafeUrl(post.file_attachment) && (
                    <div className="bg-canvas-subtle rounded border border-line p-5 mb-12 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div className="flex items-start gap-3">
                            <div className="p-2.5 rounded bg-terracotta-light text-terracotta shrink-0">
                                <DocumentArrowDownIcon className="w-6 h-6" />
                            </div>
                            <div>
                                <h2 className="font-serif font-bold text-base text-ink">
                                    Dokumen Lampiran Resmi
                                </h2>
                                <p className="text-xs text-ink-secondary mt-0.5">
                                    Unduh berkas surat edaran atau lampiran resmi terkait informasi ini.
                                </p>
                            </div>
                        </div>

                        <a
                            href={post.file_attachment}
                            target="_blank"
                            rel="noopener noreferrer"
                            download
                            className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-terracotta hover:bg-terracotta-hover text-white text-xs font-bold transition-colors shrink-0"
                        >
                            <ArrowDownTrayIcon className="w-4 h-4" />
                            <span>Unduh Dokumen</span>
                        </a>
                    </div>
                )}

                {/* Related Posts */}
                {relatedPosts.length > 0 && (
                    <div className="border-t border-line pt-8">
                        <h3 className="font-serif text-xl font-bold text-ink mb-4">
                            Informasi Terkait Lainnya
                        </h3>
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            {relatedPosts.map((r) => (
                                <Link
                                    key={r.id}
                                    href={getPostUrl(r)}
                                    className="bg-white rounded border border-line p-4 block hover:border-line-strong transition-all group"
                                >
                                    <div className="text-[11px] text-ink-muted mb-1">
                                        {formatDate(r.published_at)}
                                    </div>
                                    <h4 className="font-serif font-bold text-sm text-ink group-hover:text-prussian transition-colors line-clamp-2">
                                        {r.title}
                                    </h4>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}

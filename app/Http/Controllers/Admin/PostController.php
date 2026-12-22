<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Taxonomy;
use App\Rules\SafeUrl;
use App\Services\ActivityLogger;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('view posts'), 403, 'Anda tidak memiliki hak akses untuk melihat daftar konten.');

        $isContributor = $user->hasRole('Contributor');
        $type = $request->query('type', 'post');
        if ($isContributor && $type !== 'post') {
            abort(403, 'Kontributor hanya berhak mengelola Berita & Artikel.');
        }

        $status = $request->query('status');

        $baseQuery = Post::query()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($isContributor, fn ($q) => $q->where('author_id', $user->id));

        $query = (clone $baseQuery)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with(['author', 'categories'])
            ->latest('created_at');

        $posts = $query->paginate(15)->withQueryString();
        $counts = [
            'all' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->where('status', 'published')->count(),
            'scheduled' => (clone $baseQuery)->where('status', 'scheduled')->count(),
            'pending_review' => (clone $baseQuery)->where('status', 'pending_review')->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
        ];

        return Inertia::render('admin/posts/index', [
            'posts' => $posts,
            'currentType' => $type,
            'currentStatus' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, Post $post): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('edit posts'), 403, 'Anda tidak memiliki hak akses untuk membuka konten ini.');

        if ($user->hasRole('Contributor') && ($post->author_id !== $user->id || $post->type !== 'post')) {
            abort(403, 'Kontributor hanya berhak membuka artikel yang dibuat sendiri.');
        }

        return redirect()->route('admin.posts.edit', $post);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('create posts'), 403, 'Anda tidak memiliki hak akses untuk membuat konten.');

        $type = $request->query('type', 'post');
        if ($user->hasRole('Contributor') && $type !== 'post') {
            abort(403, 'Kontributor hanya berhak membuat Berita & Artikel.');
        }

        $categories = Taxonomy::where('type', 'category')->get();
        $tags = Taxonomy::where('type', 'tag')->get();

        return Inertia::render('admin/posts/form', [
            'post' => null,
            'type' => $type,
            'categories' => $categories,
            'tags' => $tags,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('create posts'), 403, 'Anda tidak memiliki hak akses untuk membuat konten.');

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:posts,slug',
            'excerpt' => 'nullable|string',
            'content' => 'nullable',
            'type' => 'required|in:post,page,announcement',
            'status' => 'required|in:draft,pending_review,scheduled,published',
            'featured_image' => ['nullable', 'string', 'max:255', new SafeUrl],
            'file_attachment' => ['nullable', 'string', 'max:255', new SafeUrl],
            'is_pinned' => 'boolean',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'published_at' => 'nullable|date',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:taxonomies,id',
        ]);

        if ($user->hasRole('Contributor')) {
            if (($validated['type'] ?? '') !== 'post') {
                abort(403, 'Kontributor hanya berhak membuat Berita & Artikel.');
            }
            $validated['is_pinned'] = false;
            if (in_array($validated['status'], ['published', 'scheduled'], true)) {
                $validated['status'] = 'pending_review';
            }
        }

        if (($validated['type'] ?? '') !== 'post') {
            $validated['is_pinned'] = false;
        }

        $validated['author_id'] = $user->id;
        $validated['slug'] = $this->generateUniqueSlug(! empty($validated['slug']) ? $validated['slug'] : $validated['title']);

        if (in_array($validated['status'], ['published', 'scheduled'], true) && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $validated['content'] = $this->normalizeAndSanitizeContent($validated['content'] ?? null);

        $post = Post::create($validated);

        if (! empty($validated['category_ids'])) {
            $post->taxonomies()->sync($validated['category_ids']);
        }

        if ($post->type === 'page') {
            Cache::forget('school_menu_header_primary');
        }

        $module = match ($post->type) {
            'announcement' => 'Pengumuman',
            'page' => 'Halaman Statis',
            default => 'Berita & Artikel',
        };
        ActivityLogger::log('create', $module, "Menambahkan {$module} baru: '{$post->title}'", $post);

        return redirect()->route('admin.posts.index', ['type' => $post->type])
            ->with('success', 'Konten berhasil disimpan.');
    }

    public function edit(Post $post): Response
    {
        $user = request()->user();
        abort_unless($user?->can('edit posts'), 403, 'Anda tidak memiliki hak akses untuk menyunting konten.');

        if ($user->hasRole('Contributor') && ($post->author_id !== $user->id || $post->type !== 'post')) {
            abort(403, 'Kontributor hanya berhak menyunting artikel yang dibuat sendiri.');
        }

        $post->load(['categories', 'tags']);
        $categories = Taxonomy::where('type', 'category')->get();
        $tags = Taxonomy::where('type', 'tag')->get();

        return Inertia::render('admin/posts/form', [
            'post' => $post,
            'type' => $post->type,
            'categories' => $categories,
            'tags' => $tags,
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('edit posts'), 403, 'Anda tidak memiliki hak akses untuk menyunting konten.');

        if ($user->hasRole('Contributor') && ($post->author_id !== $user->id || $post->type !== 'post')) {
            abort(403, 'Kontributor hanya berhak menyunting artikel yang dibuat sendiri.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:posts,slug,' . $post->id,
            'excerpt' => 'nullable|string',
            'content' => 'nullable',
            'type' => 'required|in:post,page,announcement',
            'status' => 'required|in:draft,pending_review,scheduled,published',
            'featured_image' => ['nullable', 'string', 'max:255', new SafeUrl],
            'file_attachment' => ['nullable', 'string', 'max:255', new SafeUrl],
            'is_pinned' => 'boolean',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'published_at' => 'nullable|date',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:taxonomies,id',
        ]);

        if ($user->hasRole('Contributor')) {
            if (($validated['type'] ?? $post->type) !== 'post') {
                abort(403, 'Kontributor hanya berhak mengelola Berita & Artikel.');
            }
            $validated['is_pinned'] = false;
            if (in_array($validated['status'], ['published', 'scheduled'], true)) {
                $validated['status'] = 'pending_review';
            }
        }

        if (($validated['type'] ?? $post->type) !== 'post') {
            $validated['is_pinned'] = false;
        }

        $validated['slug'] = $this->generateUniqueSlug($validated['slug'], $post->id);

        if (in_array($validated['status'], ['published', 'scheduled'], true) && empty($validated['published_at'])) {
            $validated['published_at'] = $post->published_at ?? now();
        }

        $validated['content'] = $this->normalizeAndSanitizeContent($validated['content'] ?? null);

        $wasPage = $post->type === 'page';
        $post->update($validated);

        if (isset($validated['category_ids'])) {
            $post->taxonomies()->sync($validated['category_ids']);
        }

        if ($wasPage || ($validated['type'] ?? null) === 'page') {
            Cache::forget('school_menu_header_primary');
        }

        $module = match ($post->type) {
            'announcement' => 'Pengumuman',
            'page' => 'Halaman Statis',
            default => 'Berita & Artikel',
        };
        ActivityLogger::log('update', $module, "Memperbarui {$module}: '{$post->title}'", $post);

        return redirect()->route('admin.posts.index', ['type' => $post->type])
            ->with('success', 'Konten berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $user = request()->user();
        abort_unless($user?->can('delete posts'), 403, 'Anda tidak memiliki hak akses untuk menghapus konten.');

        if ($user->hasRole('Contributor') && ($post->author_id !== $user->id || $post->type !== 'post')) {
            abort(403, 'Kontributor hanya berhak menghapus artikel yang dibuat sendiri.');
        }

        $type = $post->type;
        $title = $post->title;
        $module = match ($type) {
            'announcement' => 'Pengumuman',
            'page' => 'Halaman Statis',
            default => 'Berita & Artikel',
        };

        $post->delete();

        if ($type === 'page') {
            Cache::forget('school_menu_header_primary');
        }

        ActivityLogger::log('delete', $module, "Menghapus {$module}: '{$title}'");

        return redirect()->route('admin.posts.index', ['type' => $type])
            ->with('success', 'Konten berhasil dihapus.');
    }

    protected function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($source) ?: 'konten';
        $slug = $baseSlug;
        $counter = 1;

        while (
            Post::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Parse editor text (including markdown images/headings) or block array into sanitized blocks.
     *
     * @return array<int, array<string, mixed>>|null
     */
    protected function normalizeAndSanitizeContent(mixed $content): ?array
    {
        if ($content === null) {
            return null;
        }

        if (is_array($content)) {
            $sanitized = HtmlSanitizer::clean($content);

            return is_array($sanitized) ? $sanitized : null;
        }

        if (! is_string($content)) {
            return null;
        }

        $trimmed = trim($content);
        if ($trimmed === '') {
            return [];
        }

        $chunks = preg_split('/\R{2,}/', $trimmed) ?: [$trimmed];
        $blocks = [];

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            if (preg_match('/^!\[(.*?)\]\(([^)\s]+)\)$/', $chunk, $matches)) {
                $caption = trim($matches[1]);
                $url = trim($matches[2]);
                if (SafeUrl::isSafe($url)) {
                    $blocks[] = [
                        'type' => 'image',
                        'url' => $url,
                        'caption' => $caption !== '' ? $caption : null,
                    ];
                }
                continue;
            }

            if (preg_match('/^#{1,3}\s+(.+)$/', $chunk, $matches)) {
                $blocks[] = [
                    'type' => 'heading',
                    'content' => HtmlSanitizer::cleanString(trim($matches[1])),
                ];
                continue;
            }

            $blocks[] = [
                'type' => 'paragraph',
                'content' => HtmlSanitizer::cleanString($chunk),
            ];
        }

        return $blocks;
    }
}

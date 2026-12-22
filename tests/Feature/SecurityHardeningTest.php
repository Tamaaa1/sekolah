<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Services\RecaptchaService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('sole super admin cannot delete their own account via profile settings', function () {
    $this->seed(RolePermissionSeeder::class);

    $superAdmin = User::role('Super Admin')->firstOrFail();

    $response = $this->actingAs($superAdmin)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response->assertSessionHasErrors('password');
    expect($superAdmin->fresh())->not->toBeNull();
});

test('setting controller refuses deleting protected files outside brochure or banner prefixes', function () {
    Storage::fake('public');
    Storage::disk('public')->put('uploads/.htaccess', 'Require all denied');

    $this->seed(RolePermissionSeeder::class);
    $superAdmin = User::role('Super Admin')->firstOrFail();

    Setting::set('ppdb_brochure_url', '/storage/uploads/.htaccess', 'ppdb');

    $response = $this->actingAs($superAdmin)
        ->put(route('admin.settings.update'), [
            'school_name' => 'SMP Negeri 5 Sambas',
            'npsn' => '30106210',
            'accreditation' => 'B',
            'principal_name' => 'Kepala Sekolah',
            'remove_ppdb_brochure' => true,
        ]);

    $response->assertSessionHasNoErrors();
    Storage::disk('public')->assertExists('uploads/.htaccess');
});

test('contributor cannot access or create pages announcements or pinned posts', function () {
    $this->seed(RolePermissionSeeder::class);
    $contributor = User::role('Contributor')->firstOrFail();

    $this->actingAs($contributor)
        ->get(route('admin.posts.index', ['type' => 'page']))
        ->assertForbidden();

    $this->actingAs($contributor)
        ->post(route('admin.posts.store'), [
            'title' => 'Pengumuman Ilegal',
            'type' => 'announcement',
            'status' => 'published',
        ])
        ->assertForbidden();

    $this->actingAs($contributor)
        ->post(route('admin.posts.store'), [
            'title' => 'Artikel Siswa',
            'type' => 'post',
            'status' => 'published',
            'is_pinned' => true,
        ])
        ->assertRedirect();

    $created = Post::where('title', 'Artikel Siswa')->firstOrFail();
    expect($created->status)->toBe('pending_review');
    expect($created->is_pinned)->toBeFalse();
});

test('gallery store rejects unsafe javascript image urls', function () {
    $this->seed(RolePermissionSeeder::class);
    $superAdmin = User::role('Super Admin')->firstOrFail();

    $this->actingAs($superAdmin)
        ->post(route('admin.galleries.store'), [
            'title' => 'Galeri Uji',
            'category' => 'Kegiatan Akademik',
            'cover_image' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('cover_image');
});

test('recaptcha service rejects mismatched action in production', function () {
    app()->detectEnvironment(fn () => 'production');
    config()->set('services.recaptcha.secret_key', 'test-secret');
    config()->set('services.recaptcha.minimum_score', 0.5);

    Http::fake([
        'https://www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true,
            'score' => 0.9,
            'action' => 'contact_submit',
        ]),
    ]);

    $service = app(RecaptchaService::class);
    expect($service->verify('valid-token', 'login', '127.0.0.1'))->toBeFalse();
    expect($service->verify('valid-token', 'contact_submit', '127.0.0.1'))->toBeTrue();
});

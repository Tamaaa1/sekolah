<?php

use App\Http\Controllers\Admin\AcademicAgendaController;
use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExtracurricularController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffDirectoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Public Portal Sekolah
|--------------------------------------------------------------------------
*/

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/berita', [PublicPortalController::class, 'posts'])->name('public.posts');
Route::redirect('/artikel', '/berita', 301);
Route::redirect('/pengumuman', '/berita?type=announcement', 302)->name('public.announcements');
Route::get('/guru-dan-staf', [PublicPortalController::class, 'staff'])->name('public.staff');
Route::get('/fasilitas', [PublicPortalController::class, 'facilities'])->name('public.facilities');
Route::get('/ekstrakurikuler', [PublicPortalController::class, 'extracurriculars'])->name('public.extracurriculars');
Route::get('/prestasi', [PublicPortalController::class, 'achievements'])->name('public.achievements');
Route::get('/agenda', [PublicPortalController::class, 'agendas'])->name('public.agendas');
Route::get('/ppdb', [PublicPortalController::class, 'ppdb'])->name('public.ppdb');
Route::get('/galeri', [PublicPortalController::class, 'galleries'])->name('public.galleries');
Route::get('/kontak', [PublicPortalController::class, 'contact'])->name('public.contact');
Route::post('/kontak', [PublicPortalController::class, 'storeContactMessage'])->name('public.contact.store')->middleware('throttle:5,1');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

/*
|--------------------------------------------------------------------------
| Admin & Dashboard CMS Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('/dashboard', '/admin/dashboard')->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::resource('posts', PostController::class);
        Route::resource('staff', StaffDirectoryController::class)->except(['create', 'show', 'edit'])->middleware('can:manage staff');
        Route::resource('extracurriculars', ExtracurricularController::class)->except(['create', 'show', 'edit'])->middleware('can:manage extracurriculars');
        Route::resource('facilities', FacilityController::class)->except(['create', 'show', 'edit'])->middleware('can:manage facilities');
        Route::resource('galleries', GalleryController::class)->except(['create', 'show', 'edit'])->middleware('can:manage galleries');
        Route::get('messages', [ContactMessageController::class, 'index'])->name('messages.index')->middleware('can:manage messages');
        Route::patch('messages/{message}/read', [ContactMessageController::class, 'toggleRead'])->name('messages.toggle-read')->middleware('can:manage messages');
        Route::delete('messages/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy')->middleware('can:manage messages');
        Route::resource('achievements', AchievementController::class)->except(['create', 'show', 'edit'])->middleware('can:manage achievements');
        Route::resource('agendas', AcademicAgendaController::class)->except(['create', 'show', 'edit'])->middleware('can:manage agendas');
        Route::resource('media', MediaController::class)->only(['index', 'store', 'destroy'])->middleware('can:manage media');
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('can:manage settings');
        Route::match(['put', 'post'], 'settings', [SettingController::class, 'update'])->name('settings.update')->middleware('can:manage settings');
        Route::get('menus', [MenuController::class, 'index'])->name('menus.index')->middleware('can:manage menus');
        Route::post('menus/{menu}/items', [MenuController::class, 'storeItem'])->name('menus.items.store')->middleware('can:manage menus');
        Route::delete('menus/items/{item}', [MenuController::class, 'destroyItem'])->name('menus.items.destroy')->middleware('can:manage menus');
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index')->middleware('role:Super Admin');
        Route::delete('activity-logs', [ActivityLogController::class, 'clear'])->name('activity-logs.clear')->middleware('role:Super Admin');
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit'])->middleware('role:Super Admin');
    });
});

require __DIR__.'/settings.php';

/*
|--------------------------------------------------------------------------
| Dynamic Content Catch-All (Posts, Pages, Announcements)
|--------------------------------------------------------------------------
*/
Route::get('/berita/{slug}', [PublicPortalController::class, 'post'])->name('public.post.berita');
Route::get('/{slug}', [PublicPortalController::class, 'post'])->name('public.post');

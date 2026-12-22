<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicAgenda;
use App\Models\Achievement;
use App\Models\ContactMessage;
use App\Models\Extracurricular;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\Media;
use App\Models\Post;
use App\Models\StaffDirectory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $isContributor = $user?->hasRole('Contributor') ?? false;
        $canManageMessages = $user?->can('manage messages') ?? false;

        $recentPostsQuery = Post::latest();
        if ($isContributor && $user) {
            $recentPostsQuery->where('author_id', $user->id);
        }

        return Inertia::render('dashboard', [
            'postCount' => Post::where('type', 'post')->when($isContributor && $user, fn ($q) => $q->where('author_id', $user->id))->count(),
            'announcementCount' => Post::where('type', 'announcement')->when($isContributor && $user, fn ($q) => $q->where('author_id', $user->id))->count(),
            'staffCount' => StaffDirectory::count(),
            'agendaCount' => AcademicAgenda::count(),
            'extracurricularCount' => Extracurricular::count(),
            'facilityCount' => Facility::count(),
            'galleryCount' => Gallery::count(),
            'unreadMessageCount' => $canManageMessages ? ContactMessage::where('is_read', false)->count() : 0,
            'canManageMessages' => $canManageMessages,
            'achievementCount' => Achievement::count(),
            'mediaCount' => Media::count(),
            'recentPosts' => $recentPostsQuery->take(5)->get(),
        ]);
    }
}

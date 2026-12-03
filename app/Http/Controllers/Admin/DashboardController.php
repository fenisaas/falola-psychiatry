<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Support\TestimonialCatalog;
use App\Support\WebsiteOverview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, WebsiteOverview $website): View
    {
        $now = now(config('admin.timezone'));
        $checklist = $website->checklist();
        $complete = count(array_filter($checklist, fn (array $item): bool => $item['complete']));

        return view('admin.dashboard', [
            'administrator' => $request->user('admin'),
            'now' => $now,
            'greeting' => match (true) {
                $now->hour < 12 => 'Good morning',
                $now->hour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'publishedPages' => $website->publishedPages(),
            'mediaFiles' => $website->mediaFiles(),
            'checklist' => $checklist,
            'completion' => (int) round($complete * 100 / count($checklist)),
            'completeItems' => $complete,
            'recentActivity' => AdminActivity::query()->where('is_content', true)->latest('id')->limit(4)->get(),
        ]);
    }

    public function preview(): View
    {
        return view('home', [
            'testimonials' => TestimonialCatalog::all(),
            'adminPreview' => true,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\{AppSetting, BlogPost, MediaFile, RoomCategory};
use App\Services\DailyBookingService;
use App\Services\HomepageAnnouncement;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index(DailyBookingService $bookingService)
    {
        $settings=array_replace(WebsiteController::defaults(),AppSetting::whereIn('key',WebsiteController::SETTING_KEYS)->pluck('value','key')->all());
        $categories=RoomCategory::with(['thumbnail'=>fn($query)=>$query->metadata(),'rooms'=>fn($query)=>$query->orderBy('floor')->orderBy('number')])->withCount('rooms')->orderBy('name')->get();
        foreach ($categories as $category) {
            $category->availableMonthlyIds = $bookingService->monthlyAvailableRooms($category)->pluck('id')->all();
        }
        $hero=MediaFile::metadata()->where('kind','HERO')->latest()->first();
        $promoBanner=MediaFile::metadata()->where('kind','PROMO_BANNER')->latest()->first();
        $announcement = HomepageAnnouncement::current();
        $announcementImage = HomepageAnnouncement::isActive($announcement) ? HomepageAnnouncement::media($announcement) : null;
        $showAnnouncement = HomepageAnnouncement::isActive($announcement)
            && ($announcement['type'] === 'text' || $announcementImage !== null);
        // Keep the homepage available during the short interval before the new blog migration is applied.
        $latestPosts = Schema::hasTable('blog_posts')
            ? BlogPost::published()->orderByDesc('published_at')->orderByDesc('id')->limit(3)->get(['id','title','slug','excerpt','published_at'])
            : collect();
        return response()->view('home',compact('settings','categories','hero','promoBanner','announcement','announcementImage','showAnnouncement','latestPosts'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function category(RoomCategory $category, DailyBookingService $bookingService)
    {
        $settings=array_replace(WebsiteController::defaults(),AppSetting::whereIn('key',WebsiteController::SETTING_KEYS)->pluck('value','key')->all());
        $category->load(['photos'=>fn($query)=>$query->metadata(),'thumbnail'=>fn($query)=>$query->metadata(),'rooms'=>fn($query)=>$query->orderBy('floor')->orderBy('number')]);
        $category->availableMonthlyIds = $bookingService->monthlyAvailableRooms($category)->pluck('id')->all();
        return view('category-facilities',compact('settings','category'));
    }
}

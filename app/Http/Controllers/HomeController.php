<?php

namespace App\Http\Controllers;

use App\Models\{AppSetting, MediaFile, RoomCategory};
use App\Services\DailyBookingService;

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
        return view('home',compact('settings','categories','hero','promoBanner'));
    }

    public function category(RoomCategory $category, DailyBookingService $bookingService)
    {
        $settings=array_replace(WebsiteController::defaults(),AppSetting::whereIn('key',WebsiteController::SETTING_KEYS)->pluck('value','key')->all());
        $category->load(['photos'=>fn($query)=>$query->metadata(),'rooms'=>fn($query)=>$query->orderBy('floor')->orderBy('number')]);
        $category->availableMonthlyIds = $bookingService->monthlyAvailableRooms($category)->pluck('id')->all();
        return view('category-facilities',compact('settings','category'));
    }
}


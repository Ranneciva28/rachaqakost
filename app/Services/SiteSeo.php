<?php

namespace App\Services;

use App\Http\Controllers\WebsiteController;
use App\Models\AppSetting;

class SiteSeo
{
    public static function canonical(string $path): string
    {
        return rtrim(config('app.url'),'/').'/'.ltrim($path,'/');
    }

    public static function settings(): array
    {
        return array_replace(WebsiteController::defaults(),AppSetting::whereIn('key',WebsiteController::SETTING_KEYS)->pluck('value','key')->all());
    }

    public static function whatsapp(array $settings, string $topic = 'kamar'): string
    {
        $number = preg_replace('/\D+/', '', $settings['site_admin_whatsapp']);
        if (str_starts_with($number, '0')) $number = '62'.substr($number,1);
        $message = str_replace('{kategori}',$topic,$settings['site_whatsapp_message']);
        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}

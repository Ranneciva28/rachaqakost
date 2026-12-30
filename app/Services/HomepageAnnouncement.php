<?php

namespace App\Services;

use App\Models\{AppSetting, MediaFile};

class HomepageAnnouncement
{
    public const KEY = 'site_popup_announcement';
    public const MEDIA_KIND = 'ANNOUNCEMENT';
    public const TIMEZONE = 'Asia/Jakarta';

    public static function current(): array
    {
        return self::decode(AppSetting::where('key', self::KEY)->value('value'));
    }

    public static function decode(?string $value): array
    {
        $saved = json_decode($value ?? '', true);

        return array_replace([
            'revision' => null, 'type' => 'text', 'title' => '', 'message' => '',
            'media_id' => null, 'expires_at' => null, 'cta_label' => '', 'cta_url' => '',
        ], is_array($saved) ? $saved : []);
    }

    public static function isActive(array $announcement): bool
    {
        return !empty($announcement['revision'])
            && ($announcement['expires_at'] === null || $announcement['expires_at'] > now()->getTimestamp());
    }

    public static function media(array $announcement): ?MediaFile
    {
        if ($announcement['type'] !== 'image' || !$announcement['media_id']) {
            return null;
        }

        return MediaFile::metadata()->where('kind', self::MEDIA_KIND)->find($announcement['media_id']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Services\HomepageAnnouncement;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function show(Request $request, MediaFile $media)
    {
        if ($media->kind === HomepageAnnouncement::MEDIA_KIND) {
            $announcement = HomepageAnnouncement::current();
            abort_unless($announcement['type'] === 'image' && (int) $announcement['media_id'] === (int) $media->id
                && (HomepageAnnouncement::isActive($announcement) || $request->user()?->isOwner()), 404);
            return $this->stream($media, ['Content-Type'=>$media->mime_type, 'Content-Length'=>(string)$media->size,
                'X-Content-Type-Options'=>'nosniff', 'Cache-Control'=>'private, no-store']);
        }
        abort_unless(in_array($media->kind,['HERO','CATEGORY','LOGO','FAVICON','PROMO_BANNER'],true),404);
        return $this->stream($media,['Content-Type'=>$media->mime_type,'Content-Length'=>(string)$media->size,
            'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'public, max-age=604800, immutable']);
    }

    private function stream(MediaFile $media,array $headers)
    {
        $contents=$media->contents;
        return response()->stream(function()use($contents){
            if(is_resource($contents)){
                $metadata=stream_get_meta_data($contents);
                if($metadata['seekable']??false)rewind($contents);
                fpassthru($contents);
                return;
            }
            echo $contents;
        },200,$headers);
    }
}

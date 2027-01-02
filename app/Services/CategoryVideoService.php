<?php

namespace App\Services;

use App\Models\RoomCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryVideoService
{
    public const MAX_MB = 50;
    public const DIRECTORY = 'category-videos';

    public static function path(string $token): string
    {
        abort_unless(Str::isUuid($token), 404);
        return self::DIRECTORY.'/'.$token.'.mp4';
    }

    public function replace(RoomCategory $category, UploadedFile $file): void
    {
        $token = (string) Str::uuid();
        $path = self::path($token);
        try {
            if (Storage::disk('local')->putFileAs(self::DIRECTORY, $file, $token.'.mp4') !== $path) {
                throw ValidationException::withMessages(['video'=>'Video tidak berhasil disimpan. Periksa kapasitas dan izin penyimpanan server.']);
            }
            // Only a completed file is made public. Serialize concurrent edits to the same category.
            $old = DB::transaction(function () use ($category, $token, $file) {
                $locked = RoomCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
                $old = $locked->main_video_token;
                $locked->forceFill([
                    'main_video_token'=>$token,
                    'main_video_name'=>Str::limit($file->getClientOriginalName(), 200, ''),
                ])->save();
                return $old;
            });
        } catch (\Throwable $error) {
            $this->removeFile($token);
            throw $error;
        }
        // The former file is no longer referenced; clean it up only after commit.
        $this->removeFile($old);
    }

    public function remove(RoomCategory $category): void
    {
        $old = DB::transaction(function () use ($category) {
            $locked = RoomCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $old = $locked->main_video_token;
            $locked->forceFill(['main_video_token'=>null, 'main_video_name'=>null])->save();
            return $old;
        });
        $this->removeFile($old);
    }

    public function removeFile(?string $token): void
    {
        if (!$token || !Str::isUuid($token)) return;
        try {
            if (!Storage::disk('local')->delete(self::path($token))) {
                Log::warning('Unable to remove unreferenced category video.', ['token'=>$token]);
            }
        } catch (\Throwable $error) {
            Log::warning('Unable to remove unreferenced category video.', ['token'=>$token, 'exception'=>get_class($error)]);
        }
    }
}

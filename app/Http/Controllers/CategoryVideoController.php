<?php

namespace App\Http\Controllers;

use App\Models\RoomCategory;
use App\Services\CategoryVideoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoryVideoController extends Controller
{
    public function show(RoomCategory $category, string $token)
    {
        abort_unless($category->main_video_token === $token, 404);
        $file = Storage::disk('local')->path(CategoryVideoService::path($token));
        abort_unless(is_file($file) && is_readable($file), 404);

        // Symfony BinaryFileResponse streams from disk and handles HEAD / HTTP byte ranges.
        return response()->file($file, [
            'Content-Type'=>'video/mp4',
            'Content-Disposition'=>'inline',
            'X-Content-Type-Options'=>'nosniff',
            'Cache-Control'=>'public, max-age=0, must-revalidate',
        ]);
    }

    public function store(Request $request, RoomCategory $category, CategoryVideoService $videos)
    {
        abort_unless($request->user()->isOwner(), 403);
        $data = $request->validate([
            'video'=>['required', 'file', 'mimetypes:video/mp4', 'extensions:mp4', 'max:'.(CategoryVideoService::MAX_MB * 1024)],
        ], [
            'video.required'=>'Pilih video MP4 terlebih dahulu.',
            'video.file'=>'File video tidak dapat dibaca.',
            'video.mimetypes'=>'Format video harus MP4.',
            'video.extensions'=>'Gunakan ekstensi .mp4.',
            'video.max'=>'Ukuran video maksimal '.CategoryVideoService::MAX_MB.' MB.',
            'video.uploaded'=>'Upload video gagal. Periksa batas upload PHP/web server dan ukuran video.',
        ]);
        $videos->replace($category, $data['video']);
        return redirect()->route('dashboard', ['tab'=>'website'])->with('success', 'Video utama kategori '.$category->name.' berhasil disimpan.');
    }

    public function destroy(Request $request, RoomCategory $category, CategoryVideoService $videos)
    {
        abort_unless($request->user()->isOwner(), 403);
        $videos->remove($category);
        return redirect()->route('dashboard', ['tab'=>'website'])->with('success', 'Video utama kategori '.$category->name.' dihapus.');
    }
}

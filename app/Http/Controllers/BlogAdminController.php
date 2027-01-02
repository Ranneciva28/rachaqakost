<?php

namespace App\Http\Controllers;

use App\Models\{BlogPost,MediaFile};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->owner($request);
        $posts = BlogPost::orderByDesc('updated_at')->paginate(20);
        return view('blog.admin.index',compact('posts'));
    }

    public function create(Request $request)
    {
        $this->owner($request);
        return $this->form(new BlogPost());
    }

    public function edit(Request $request, BlogPost $post)
    {
        $this->owner($request);
        return $this->form($post);
    }

    public function store(Request $request)
    {
        $this->owner($request);
        if (!$request->filled('slug') && is_string($request->input('title'))) {
            $request->merge(['slug'=>Str::slug($request->input('title'))]);
        }
        $data = $this->validated($request,true);
        $data['published_at'] = $data['is_published'] ? now() : null;
        $post = BlogPost::create($data);
        return redirect()->route('admin.blog.edit',$post)->with('success','Artikel berhasil disimpan.');
    }

    public function update(Request $request, BlogPost $post)
    {
        $this->owner($request);
        $data = $this->validated($request,false);
        // Keep the permalink stable even if the title changes or the article is unpublished.
        if ($data['is_published'] && !$post->published_at) $data['published_at'] = now();
        $post->update($data);
        return redirect()->route('admin.blog.edit',$post)->with('success','Artikel berhasil diperbarui.');
    }

    public function destroy(Request $request, BlogPost $post)
    {
        $this->owner($request);
        $post->delete();
        return redirect()->route('admin.blog.index')->with('success','Artikel dihapus. Foto galeri tidak diubah.');
    }

    private function form(BlogPost $post)
    {
        $covers = MediaFile::metadata()->whereIn('kind',['HERO','CATEGORY'])->orderBy('kind')->orderBy('id')->get();
        return view('blog.admin.form',compact('post','covers'));
    }

    private function validated(Request $request, bool $create): array
    {
        $rules = [
            'title'=>['required','string','max:160'],
            'excerpt'=>['required','string','max:350'],
            'body'=>['required','string','max:25000'],
            'seo_title'=>['nullable','string','max:80'],
            'seo_description'=>['nullable','string','max:180'],
            'cover_media_id'=>['nullable','integer',Rule::exists('media_files','id')->where(fn($q)=>$q->whereIn('kind',['HERO','CATEGORY']))],
            'is_published'=>['required','boolean'],
        ];
        if ($create) $rules['slug'] = ['required','string','max:140','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('blog_posts','slug')];
        return $request->validate($rules,[
            'slug.unique'=>'Slug ini sudah digunakan artikel lain.',
            'slug.regex'=>'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'cover_media_id.exists'=>'Pilih foto properti atau kategori yang tersedia.',
        ]);
    }

    private function owner(Request $request): void
    {
        abort_unless($request->user()->isOwner(),403);
    }
}

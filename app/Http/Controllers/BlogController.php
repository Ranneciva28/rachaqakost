<?php

namespace App\Http\Controllers;

use App\Models\{BlogPost,MediaFile};
use App\Services\SiteSeo;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::published()->with('cover')->orderByDesc('published_at')->orderByDesc('id')->paginate(9);
        abort_if($posts->currentPage() > $posts->lastPage(),404);
        $canonical = SiteSeo::canonical(route('blog.index',[],false).($posts->currentPage() > 1 ? '?page='.$posts->currentPage() : ''));
        $settings = SiteSeo::settings();
        $waUrl = SiteSeo::whatsapp($settings);
        $fallbackCover = $this->fallbackCover();
        return view('blog.index',compact('posts','canonical','waUrl','fallbackCover'));
    }

    public function show(string $slug)
    {
        $post = BlogPost::published()->with('cover')->where('slug',$slug)->firstOrFail();
        return $this->renderArticle($post,false);
    }

    public function preview(Request $request, BlogPost $post)
    {
        abort_unless($request->user()->isOwner(),403);
        return $this->renderArticle($post,true);
    }

    private function renderArticle(BlogPost $post, bool $preview)
    {
        $post->loadMissing('cover');
        $settings = SiteSeo::settings();
        $waUrl = SiteSeo::whatsapp($settings,'penginapan');
        $cover = $post->cover ?? $this->fallbackCover();
        $coverUrl = $cover ? SiteSeo::canonical(route('media.public',$cover,false)) : null;
        $canonical = SiteSeo::canonical(route('blog.show',$post->slug,false));
        $related = BlogPost::published()->where('id','!=',$post->id)->orderByDesc('published_at')->limit(3)->get(['id','title','slug','excerpt']);
        $schema = [
            '@context'=>'https://schema.org',
            '@type'=>'BlogPosting',
            'headline'=>$post->title,
            'description'=>$post->meta_description,
            'datePublished'=>$post->published_at?->toIso8601String(),
            'dateModified'=>$post->updated_at?->toIso8601String(),
            'inLanguage'=>'id-ID',
            'mainEntityOfPage'=>['@type'=>'WebPage','@id'=>$canonical],
            'author'=>['@type'=>'Organization','name'=>'Rachaqa Kost','url'=>SiteSeo::canonical('/')],
            'publisher'=>['@type'=>'Organization','name'=>'Rachaqa Kost','url'=>SiteSeo::canonical('/')],
        ];
        if ($coverUrl) $schema['image'] = [$coverUrl];
        $response = response()->view('blog.show',compact('post','waUrl','cover','coverUrl','canonical','related','schema','preview'));
        if ($preview) $response->header('X-Robots-Tag','noindex, nofollow')->header('Cache-Control','private, no-store');
        return $response;
    }

    private function fallbackCover(): ?MediaFile
    {
        return MediaFile::metadata()->where('kind','CATEGORY')->where('is_thumbnail',true)->orderBy('id')->first()
            ?? MediaFile::metadata()->where('kind','HERO')->latest()->first();
    }
}

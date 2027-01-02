<?php

namespace App\Http\Controllers;

use App\Models\{BlogPost,RoomCategory};
use App\Services\SiteSeo;

class SeoController extends Controller
{
    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /panel',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /reservasi-admin',
            'Disallow: /reservasi/status/',
            'Disallow: /formpenghuni/',
            'Disallow: /tenants',
            'Disallow: /keuangan',
            'Disallow: /imports',
            'Disallow: /simulasi-bisnis',
            'Sitemap: '.SiteSeo::canonical('/sitemap.xml'),
        ];
        return response(implode("\n",$lines)."\n",200,['Content-Type'=>'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $urls = [
            [SiteSeo::canonical('/'),null],
            [SiteSeo::canonical(route('blog.index',[],false)),null],
        ];
        foreach (RoomCategory::orderBy('id')->get(['id','updated_at']) as $category) {
            $urls[] = [SiteSeo::canonical(route('categories.facilities',$category,false)),$category->updated_at?->toAtomString()];
        }
        foreach (BlogPost::published()->orderBy('id')->get(['slug','updated_at']) as $post) {
            $urls[] = [SiteSeo::canonical(route('blog.show',$post->slug,false)),$post->updated_at?->toAtomString()];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$url,$lastmod]) {
            $xml .= '  <url><loc>'.htmlspecialchars($url,ENT_XML1 | ENT_QUOTES,'UTF-8').'</loc>';
            if ($lastmod) $xml .= '<lastmod>'.$lastmod.'</lastmod>';
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>';
        return response($xml,200,['Content-Type'=>'application/xml; charset=UTF-8']);
    }
}

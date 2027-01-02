<?php

namespace Tests\Feature;

use App\Models\{AppSetting, BlogPost, MediaFile, RoomCategory, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogSeoTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create(['name'=>'Owner Blog','email'=>'owner-blog@example.test','password'=>'secret123','role'=>'OWNER']);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'title'=>'Panduan menginap untuk perjalanan dinas',
            'excerpt'=>'Informasi perjalanan ke Cilegon.',
            'body'=>"## Persiapan\n\nPilih kamar sesuai kebutuhan. [Kamar](/#pilihan-kamar)",
            'is_published'=>'0','seo_title'=>'Panduan perjalanan Cilegon','seo_description'=>'Informasi menginap di Cilegon.',
        ], $overrides);
    }

    public function test_launch_article_public_seo_and_homepage_links(): void
    {
        config(['app.url'=>'https://rachaqakost.web.id']);
        AppSetting::create(['key'=>'site_admin_whatsapp','value'=>'081234567890']);
        $category = RoomCategory::create(['name'=>'VIP','color'=>'#174d43','daily_price'=>150000,'weekly_price'=>750000,'monthly_price'=>1600000]);
        $cover = $this->media('CATEGORY',['room_category_id'=>$category->id,'is_thumbnail'=>true]);
        $post = BlogPost::published()->sole();
        $url = 'https://rachaqakost.web.id/blog/penginapan-dekat-rs-krakatau-medika-cilegon';
        $this->assertSame('penginapan-dekat-rs-krakatau-medika-cilegon',$post->slug);
        $article = $this->get(route('blog.show',$post->slug))->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">',false)
            ->assertSee('Penginapan Dekat RS Krakatau Medika Cilegon')
            ->assertSee('Jl. Semang Raya No. 1')
            ->assertSee('https://rskm.ihc.id/tentang-kami.html',false)
            ->assertSee('penginapan independen')
            ->assertSee(route('media.public',$cover),false)
            ->assertSee('https://wa.me/6281234567890',false)
            ->assertSee('<h2>Di mana lokasi RS Krakatau Medika?</h2>',false)
            ->assertSee('href="/#pilihan-kamar"',false)
            ->assertDontSee('noindex,nofollow',false);
        $this->assertSame(1,preg_match('~<script type="application/ld\+json">\s*(.*?)\s*</script>~s',$article->getContent(),$matches));
        $schema = json_decode($matches[1],true,512,JSON_THROW_ON_ERROR);
        $this->assertSame('BlogPosting',$schema['@type']);
        $this->assertSame($url,$schema['mainEntityOfPage']['@id']);
        $this->assertNotEmpty($schema['datePublished']);
        $this->assertSame('https://rachaqakost.web.id/media/'.$cover->id,$schema['image'][0]);
        $index=$this->get(route('blog.index'))->assertOk()->assertSee($post->title)->assertSee(route('blog.show',$post->slug),false);
        $this->get(route('home'))->assertOk()->assertSee($post->title)->assertSee(route('blog.index'),false)->assertSee(route('blog.show',$post->slug),false);
        $this->get('/blog?page=2')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type','application/xml; charset=UTF-8')
            ->assertSee('<loc>'.$url.'</loc>',false)
            ->assertSee('<loc>https://rachaqakost.web.id/blog</loc>',false)
            ->assertSee('<loc>https://rachaqakost.web.id/kategori-kamar/'.$category->id.'</loc>',false)
            ->assertDontSee('/panel/')->assertDontSee('/reservasi/status/');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://rachaqakost.web.id/sitemap.xml')
            ->assertSee('Disallow: /panel')->assertDontSee('Disallow: /blog');
        $this->fixture('blog-index',$index->getContent());
        $this->fixture('blog-article',$article->getContent());
    }

    public function test_owner_can_manage_drafts_publish_and_delete_without_deleting_gallery(): void
    {
        $owner=$this->owner();
        $cover=$this->media('HERO');
        $this->actingAs($owner)->post(route('admin.blog.store'),$this->payload(['cover_media_id'=>$cover->id]))->assertRedirect();
        $post=BlogPost::where('slug','panduan-menginap-untuk-perjalanan-dinas')->firstOrFail();
        $this->assertFalse($post->is_published);
        $this->assertNull($post->published_at);
        $this->get(route('blog.show',$post->slug))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($post->slug);
        $this->get(route('blog.index'))->assertDontSee($post->title);
        $this->get(route('home'))->assertDontSee($post->title);
        $preview=$this->get(route('admin.blog.preview',$post))->assertOk()->assertHeader('X-Robots-Tag','noindex, nofollow')->assertSee('Pratinjau admin')->assertDontSee('application/ld+json',false);
        $admin=$this->get(route('admin.blog.index'))->assertOk()->assertSee('Draft')->assertSee('Blog &amp; SEO',false);
        $edit=$this->get(route('admin.blog.edit',$post))->assertOk()->assertSee('seo-description')->assertSee('Simpan artikel');
        $this->fixture('blog-admin',$admin->getContent());
        $this->fixture('blog-edit',$edit->getContent());

        $this->patch(route('admin.blog.update',$post),$this->payload([
            'title'=>'Panduan menginap Cilegon terbaru','slug'=>'slug-baru-diabaikan','is_published'=>'1',
            'cover_media_id'=>$cover->id,
            'body'=>"## Informasi penting\n\n<script>alert(1)</script>\n\n[Tautan tidak aman](javascript:alert%281%29)\n\n**Kamar nyaman**",
        ]))->assertRedirect();
        $post->refresh();
        $this->assertSame('panduan-menginap-untuk-perjalanan-dinas',$post->slug);
        $this->assertTrue($post->is_published);
        $publishedAt=$post->published_at;
        $this->assertNotNull($publishedAt);
        $this->get(route('blog.show',$post->slug))->assertOk()->assertSee('Panduan menginap Cilegon terbaru')
            ->assertSee('<h2>Informasi penting</h2>',false)->assertSee('<strong>Kamar nyaman</strong>',false)
            ->assertDontSee('<script>alert(1)</script>',false)->assertDontSee('href="javascript:',false)
            ->assertSee(route('media.public',$cover),false)
            ->assertSee('Panduan perjalanan Cilegon');
        $this->get('/sitemap.xml')->assertSee($post->slug);
        $this->patch(route('admin.blog.update',$post),$this->payload())->assertRedirect();
        $this->assertTrue($publishedAt->eq($post->fresh()->published_at));
        $this->get(route('blog.show',$post->slug))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($post->slug);
        $this->delete(route('admin.blog.destroy',$post))->assertRedirect(route('admin.blog.index'));
        $this->assertDatabaseMissing('blog_posts',['id'=>$post->id]);
        $this->assertDatabaseHas('media_files',['id'=>$cover->id]);
    }

    public function test_owner_validation_and_private_route_permissions(): void
    {
        $post=BlogPost::published()->sole();
        $this->get(route('admin.blog.index'))->assertRedirect(route('login'));
        $staff=User::create(['name'=>'Penjaga Blog','email'=>'staff-blog@example.test','password'=>'secret123','role'=>'PENJAGA']);
        $this->actingAs($staff)->get(route('admin.blog.index'))->assertForbidden();
        $this->get(route('admin.blog.preview',$post))->assertForbidden();
        $this->post(route('admin.blog.store'),$this->payload())->assertForbidden();
        $this->patch(route('admin.blog.update',$post),$this->payload())->assertForbidden();
        $this->delete(route('admin.blog.destroy',$post))->assertForbidden();
        $this->actingAs($this->owner());
        $this->post(route('admin.blog.store'),$this->payload(['slug'=>$post->slug]))->assertSessionHasErrors('slug');
        $this->post(route('admin.blog.store'),$this->payload(['slug'=>'bad/slug']))->assertSessionHasErrors('slug');
        $this->post(route('admin.blog.store'),$this->payload(['title'=>['invalid']]))->assertSessionHasErrors('title');
        $logo=$this->media('LOGO');
        $this->post(route('admin.blog.store'),$this->payload(['cover_media_id'=>$logo->id]))->assertSessionHasErrors('cover_media_id');
        $this->assertDatabaseCount('blog_posts',1);
    }

    private function media(string $kind, array $extra = []): MediaFile
    {
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aP1sAAAAASUVORK5CYII=');
        $stream=fopen('php://temp','r+');
        fwrite($stream,$png);
        rewind($stream);
        try {
            return MediaFile::create(array_replace(['kind'=>$kind,'original_name'=>strtolower($kind).'.png','mime_type'=>'image/png','size'=>strlen($png),'contents'=>$stream,'position'=>0],$extra));
        } finally { fclose($stream); }
    }

    private function fixture(string $name,string $html): void
    {
        if (getenv('RK_MOBILE_BROWSER_FIXTURES') !== '1') return;
        $dir=storage_path('framework/testing/mobile-fixtures');
        if (!is_dir($dir)) mkdir($dir,0755,true);
        file_put_contents($dir.'/'.$name.'.html',$html);
    }
}

<?php

namespace Tests\Feature;

use App\Models\{MediaFile, RoomCategory, Room, User};
use App\Services\CategoryVideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryVideoTest extends TestCase
{
    use RefreshDatabase;

    private array $tempVideos = [];

    protected function tearDown(): void
    {
        foreach ($this->tempVideos as $temp) @unlink($temp);
        parent::tearDown();
    }

    private function category(string $name = 'Premium'): RoomCategory
    {
        return RoomCategory::create(['name'=>$name,'color'=>'#174d43','daily_price'=>150000,'weekly_price'=>750000,'monthly_price'=>1400000]);
    }

    private function user(string $role = 'OWNER'): User
    {
        return User::create(['name'=>$role,'email'=>strtolower($role).'@example.test','password'=>'secret123','role'=>$role]);
    }

    private function sample(): string
    {
        return base64_decode(file_get_contents(base_path('tests/Fixtures/category-video.mp4.b64')), true);
    }

    private function video(string $name = 'tour.mp4'): UploadedFile
    {
        $temp = tempnam(sys_get_temp_dir(), 'rk-mp4-');
        $this->tempVideos[] = $temp;
        file_put_contents($temp, $this->sample());
        return new UploadedFile($temp, $name, 'video/mp4', UPLOAD_ERR_OK, true);
    }

    public function test_single_video_upload_public_byte_ranges_and_responsive_views(): void
    {
        Storage::fake('local');
        $owner = $this->user();
        $category = $this->category();
        $other = $this->category('VIP');
        $url = route('categories.facilities',$category);
        $this->get($url)->assertOk()->assertDontSee('class="category-main-video"',false);
        $this->actingAs($owner)->post(route('website.category-video.store',$category),['video'=>$this->video()])
            ->assertRedirect(route('dashboard',['tab'=>'website']));
        $category->refresh();
        $token = $category->main_video_token;
        $path = CategoryVideoService::path($token);
        Storage::disk('local')->assertExists($path);
        $this->assertSame('tour.mp4',$category->main_video_name);
        $this->assertSame($this->sample(),Storage::disk('local')->get($path));
        $this->assertNull($other->fresh()->main_video_token);
        $public = $this->get($url)->assertOk()
            ->assertSee('Video utama Premium')
            ->assertSee('controls playsinline preload="none"',false)
            ->assertSee($category->mainVideoUrl(),false)
            ->assertDontSee(' autoplay',false);
        $admin = $this->get(route('dashboard',['tab'=>'website']))->assertOk()
            ->assertSee('Video utama')->assertSee('1/1 video')->assertSee('0/1 video')
            ->assertSee('Ganti video')->assertSee('Hapus video')->assertSee('tour.mp4');
        $this->get(route('home'))->assertOk()
            ->assertSee($url.'#video-utama',false)
            ->assertSee('Lihat Video &amp; Fasilitas',false)
            ->assertSee('data-room-video-url="'.$category->mainVideoUrl().'"',false)
            ->assertSee('id="rk-room-video-dialog"',false)
            ->assertSee('class="rk-room-play"',false)
            ->assertDontSee('<source src=',false);
        $this->fixture('category-video-public',$public->getContent());
        $this->fixture('category-video-admin',$admin->getContent());

        auth()->logout();
        $videoUrl=$category->mainVideoUrl();
        $file=$this->get($videoUrl)->assertOk()->assertHeader('Content-Type','video/mp4')
            ->assertHeader('Content-Length',(string)strlen($this->sample()))
            ->assertHeader('Accept-Ranges','bytes')
            ->assertHeader('X-Content-Type-Options','nosniff');
        $this->head($videoUrl)->assertOk()->assertHeader('Content-Length',(string)strlen($this->sample()));
        $this->get($videoUrl,['Range'=>'bytes=0-31'])->assertStatus(206)
            ->assertHeader('Content-Range','bytes 0-31/'.strlen($this->sample()))
            ->assertHeader('Content-Length','32');
        $this->get($videoUrl,['Range'=>'bytes=-16'])->assertStatus(206)->assertHeader('Content-Length','16');
        $this->get($videoUrl,['Range'=>'bytes=999999-'])->assertStatus(416);
        $this->get(route('categories.video',[$other,$token]))->assertNotFound();

        $this->actingAs($owner)->post(route('website.category-video.store',$category),['video'=>$this->video('new-tour.mp4')])->assertRedirect();
        $category->refresh();
        $this->assertNotSame($token,$category->main_video_token);
        $this->assertSame('new-tour.mp4',$category->main_video_name);
        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertExists(CategoryVideoService::path($category->main_video_token));
        $this->get($videoUrl)->assertNotFound();
        $newUrl = $category->mainVideoUrl();
        $newPath = CategoryVideoService::path($category->main_video_token);
        $this->delete(route('website.category-video.destroy',$category))->assertRedirect();
        $this->assertNull($category->fresh()->main_video_token);
        Storage::disk('local')->assertMissing($newPath);
        $this->get($newUrl)->assertNotFound();
        $this->get($url)->assertOk()->assertDontSee('class="category-main-video"',false);
        $this->get(route('home'))->assertOk()->assertDontSee('id="rk-room-video-dialog"',false)->assertDontSee('data-room-video-url=',false);
        $this->assertSame([],Storage::disk('local')->allFiles(CategoryVideoService::DIRECTORY));
    }

    public function test_homepage_video_popup_has_distinct_triggers_and_lazy_source(): void
    {
        Storage::fake('local');
        $owner=$this->user();
        $premium=$this->category('Premium');
        $vip=$this->category('VIP');
        $economy=$this->category('Ekonomi');

        foreach ([$premium,$vip] as $category) {
            $this->actingAs($owner)->post(route('website.category-video.store',$category),['video'=>$this->video()])->assertRedirect();
            $category->refresh();
        }

        // One video has a thumbnail; the other must still expose a play affordance.
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aP1sAAAAASUVORK5CYII=');
        $stream=fopen('php://temp','r+');
        fwrite($stream,$png);
        rewind($stream);
        try {
            $photo=MediaFile::create(['kind'=>'CATEGORY','room_category_id'=>$premium->id,'is_thumbnail'=>true,'original_name'=>'room.png','mime_type'=>'image/png','size'=>strlen($png),'contents'=>$stream,'position'=>0]);
        } finally { fclose($stream); }

        $response=$this->get(route('home'))->assertOk()
            ->assertSee(route('media.public',$photo),false)
            ->assertSee('data-room-video-url="'.$premium->mainVideoUrl().'"',false)
            ->assertSee('data-room-video-url="'.$vip->mainVideoUrl().'"',false)
            ->assertSee('aria-label="Putar video kamar Premium"',false)
            ->assertSee('aria-label="Putar video kamar VIP"',false)
            ->assertSee('aria-label="Lihat fasilitas kamar Ekonomi"',false)
            ->assertDontSee('aria-label="Putar video kamar Ekonomi"',false)
            ->assertSee('id="rk-room-video-player" controls playsinline preload="none"',false)
            ->assertDontSee('<source src=',false)
            ->assertDontSee('Tarif harian mulai dari');
        $html=$response->getContent();
        $this->assertSame(2,substr_count($html,'data-room-video-url='));
        $this->assertSame(1,substr_count($html,'id="rk-room-video-dialog"'));
        $this->assertSame(2,substr_count($html,'class="rk-room-play"'));
        $this->fixture('home-category-video',$html);
    }

    public function test_video_permissions_and_validation_preserve_existing_video(): void
    {
        Storage::fake('local');
        $category = $this->category();
        $upload = route('website.category-video.store',$category);
        $delete = route('website.category-video.destroy',$category);
        $this->post($upload,['video'=>$this->video()])->assertRedirect(route('login'));
        $this->actingAs($this->user('PENJAGA'))->post($upload,['video'=>$this->video()])->assertForbidden();
        $this->delete($delete)->assertForbidden();
        $this->actingAs($this->user())->post($upload,['video'=>$this->video()])->assertRedirect();
        $category->refresh();
        $token=$category->main_video_token;
        $this->post($upload,['video'=>$this->video('tour.mov')])->assertSessionHasErrors('video');
        $this->post($upload,['video'=>UploadedFile::fake()->createWithContent('large.mp4',$this->sample())->mimeType('video/mp4')->size(51201)])->assertSessionHasErrors('video');
        // A real, non-video file with an MP4 extension must be rejected by MIME detection.
        $tmp=tempnam(sys_get_temp_dir(),'rk-video-');
        file_put_contents($tmp,'<?php echo 1;');
        try {
            $file=new UploadedFile($tmp,'fake.mp4','video/mp4',UPLOAD_ERR_OK,true);
            $this->post($upload,['video'=>$file])->assertSessionHasErrors('video');
        } finally {
            @unlink($tmp);
        }
        $this->assertSame($token,$category->fresh()->main_video_token);
        Storage::disk('local')->assertExists(CategoryVideoService::path($token));
        $this->assertCount(1,Storage::disk('local')->allFiles(CategoryVideoService::DIRECTORY));
    }

    public function test_category_deletion_cleans_video_only_when_category_can_be_deleted(): void
    {
        Storage::fake('local');
        $owner=$this->user();
        $category=$this->category();
        $room=Room::create(['number'=>'101','room_category_id'=>$category->id,'floor'=>1,'status'=>'KOSONG']);
        $this->actingAs($owner)->post(route('website.category-video.store',$category),['video'=>$this->video()])->assertRedirect();
        $category->refresh();
        $path=CategoryVideoService::path($category->main_video_token);
        $this->delete(route('categories.destroy',$category))->assertSessionHasErrors('category');
        Storage::disk('local')->assertExists($path);
        $this->assertDatabaseHas('room_categories',['id'=>$category->id]);
        $room->delete();
        $this->delete(route('categories.destroy',$category))->assertRedirect();
        $this->assertDatabaseMissing('room_categories',['id'=>$category->id]);
        Storage::disk('local')->assertMissing($path);
    }

    private function fixture(string $name, string $html): void
    {
        if (getenv('RK_MOBILE_BROWSER_FIXTURES') !== '1') return;
        $dir=storage_path('framework/testing/mobile-fixtures');
        if (!is_dir($dir)) mkdir($dir,0755,true);
        file_put_contents($dir.'/'.$name.'.html',$html);
    }
}

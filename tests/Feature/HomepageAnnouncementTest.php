<?php

namespace Tests\Feature;

use App\Models\{MediaFile, User};
use App\Services\HomepageAnnouncement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class HomepageAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create(['name'=>'Owner Announcement','email'=>'announcement@example.test','password'=>'secret123','role'=>'OWNER']);
    }

    private function fields(array $changes = []): array
    {
        return array_replace([
            'announcement_type' => 'text',
            'announcement_title' => 'Promo Rachaqa',
            'announcement_message' => 'Informasi untuk pengunjung.',
            'announcement_duration' => 'unlimited',
            'announcement_cta_label' => 'Reservasi sekarang',
            'announcement_cta_url' => 'https://rachaqakost.web.id/#pilihan-kamar',
        ], $changes);
    }

    private function image(string $name = 'poster.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aP1sAAAAASUVORK5CYII='
        ));
    }

    public function test_default_is_hidden_and_only_owner_can_publish_or_remove(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('id="rk-announcement"', false);
        $this->patch(route('website.announcement.update'), $this->fields())->assertRedirect(route('login'));
        $staff = User::create(['name'=>'Penjaga','email'=>'announcement-staff@example.test','password'=>'secret123','role'=>'PENJAGA']);
        $this->actingAs($staff)->patch(route('website.announcement.update'), $this->fields())->assertForbidden();
        $this->delete(route('website.announcement.destroy'))->assertForbidden();
        $this->get(route('dashboard', ['tab'=>'website']))->assertOk()->assertDontSee('Terbitkan announcement');
    }

    public function test_text_popup_publishes_escapes_text_republishes_and_removes(): void
    {
        $this->actingAs($this->owner())->patch(route('website.announcement.update'), $this->fields([
            'announcement_message'=>'<script>alert(1)</script> Promo',
        ]))->assertRedirect(route('dashboard', ['tab'=>'website']));
        $revision = HomepageAnnouncement::current()['revision'];
        $this->get(route('dashboard', ['tab'=>'website']))->assertOk()->assertSee('Hapus announcement')->assertSee('Tanpa batas');
        $this->get(route('home'))->assertOk()->assertSee('id="rk-announcement"', false)
            ->assertSee('Promo Rachaqa')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('https://rachaqakost.web.id/#pilihan-kamar', false);
        $this->patch(route('website.announcement.update'), $this->fields([
            'announcement_cta_label'=>null, 'announcement_cta_url'=>null,
        ]))->assertRedirect();
        $this->assertNotSame($revision, HomepageAnnouncement::current()['revision']);
        $this->get(route('home'))->assertDontSee('data-announcement-cta', false)->assertSee('Tutup pengumuman');
        $this->delete(route('website.announcement.destroy'))->assertRedirect();
        $this->get(route('home'))->assertDontSee('id="rk-announcement"', false);
    }

    public function test_limited_duration_uses_wib_and_expires_at_exact_end(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-30 10:00:00', 'Asia/Jakarta'));
        $this->actingAs($this->owner())->patch(route('website.announcement.update'), $this->fields([
            'announcement_duration'=>'until', 'announcement_end'=>'2026-12-30T11:00',
        ]))->assertRedirect();
        $this->assertSame(now()->addHour()->getTimestamp(), HomepageAnnouncement::current()['expires_at']);
        $this->get(route('home'))->assertSee('id="rk-announcement"', false);
        $this->travel(59)->minutes();
        $this->get(route('home'))->assertSee('id="rk-announcement"', false);
        $this->travel(1)->minutes();
        $this->get(route('home'))->assertDontSee('id="rk-announcement"', false);
        $this->get(route('dashboard', ['tab'=>'website']))->assertSee('Tidak aktif');
        $this->patch(route('website.announcement.update'), $this->fields())->assertRedirect();
        $this->travel(2)->days();
        $this->get(route('home'))->assertSee('id="rk-announcement"', false);
    }

    public function test_image_upload_replace_expiry_preview_switch_and_delete(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-30 10:00:00', 'Asia/Jakarta'));
        $owner = $this->owner();
        $fields = $this->fields(['announcement_type'=>'image','announcement_message'=>null]);
        $this->actingAs($owner)->patch(route('website.announcement.update'), $fields + ['announcement_image'=>$this->image()])->assertRedirect();
        $first = HomepageAnnouncement::current()['media_id'];
        $this->assertDatabaseHas('media_files', ['id'=>$first,'kind'=>'ANNOUNCEMENT']);
        $this->get(route('home'))->assertSee(route('media.public',$first), false);
        $this->get(route('media.public',$first))->assertOk()->assertHeader('Content-Type','image/png');
        $this->patch(route('website.announcement.update'), $fields)->assertRedirect();
        $this->assertSame($first, HomepageAnnouncement::current()['media_id']);
        $this->patch(route('website.announcement.update'), array_replace($fields, [
            'announcement_image'=>$this->image('replacement.png'),
            'announcement_duration'=>'until', 'announcement_end'=>'2026-12-30T11:00',
        ]))->assertRedirect();
        $second = HomepageAnnouncement::current()['media_id'];
        $this->assertNotSame($first,$second);
        $this->assertDatabaseMissing('media_files', ['id'=>$first]);
        $this->travel(1)->hour();
        $this->get(route('media.public',$second))->assertOk(); // Owner preview of expired image.
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('home'))->assertDontSee('id="rk-announcement"', false);
        $this->get(route('media.public',$second))->assertNotFound();
        $this->actingAs($owner)->patch(route('website.announcement.update'), $this->fields())->assertRedirect();
        $this->assertDatabaseMissing('media_files', ['id'=>$second]);
        $this->patch(route('website.announcement.update'), $fields + ['announcement_image'=>$this->image()])->assertRedirect();
        $id = HomepageAnnouncement::current()['media_id'];
        $this->delete(route('website.announcement.destroy'))->assertRedirect();
        $this->assertDatabaseMissing('media_files', ['id'=>$id]);
        $this->get(route('home'))->assertDontSee('id="rk-announcement"', false);
        $this->assertSame(0, MediaFile::where('kind','ANNOUNCEMENT')->count());
    }

    public function test_validation_rejects_invalid_content_and_keeps_published_announcement(): void
    {
        $this->actingAs($this->owner())->patch(route('website.announcement.update'), $this->fields())->assertRedirect();
        $before = HomepageAnnouncement::current();
        foreach ([
            ['announcement_message'=>null],
            ['announcement_type'=>'image'],
            ['announcement_duration'=>'until','announcement_end'=>'2020-01-01T00:00'],
            ['announcement_duration'=>'until','announcement_end'=>null],
            ['announcement_cta_url'=>'javascript:alert(1)'],
            ['announcement_cta_label'=>null],
            ['announcement_cta_url'=>null],
            ['announcement_type'=>'image','announcement_image'=>UploadedFile::fake()->create('bad.pdf',100,'application/pdf')],
        ] as $invalid) {
            $this->from(route('dashboard',['tab'=>'website']))->patch(route('website.announcement.update'), $this->fields($invalid))
                ->assertRedirect(route('dashboard',['tab'=>'website']))->assertSessionHasErrors();
            $this->assertSame($before, HomepageAnnouncement::current());
        }
    }

    public function test_export_browser_fixtures(): void
    {
        $this->actingAs($this->owner())->patch(route('website.announcement.update'), $this->fields([
            'announcement_message'=>str_repeat("Informasi terbaru untuk penghuni dan pengunjung Rachaqa Kost.\n", 25),
            'announcement_cta_url'=>'https://rachaqakost.web.id/announcement-target',
        ]))->assertRedirect();
        $this->fixture('popup-text', $this->get(route('home'))->assertOk()->getContent());
        $this->patch(route('website.announcement.update'), $this->fields([
            'announcement_type'=>'image', 'announcement_message'=>null, 'announcement_image'=>$this->image(),
            'announcement_cta_url'=>'https://rachaqakost.web.id/announcement-target',
        ]))->assertRedirect();
        $this->fixture('popup-image', $this->get(route('home'))->assertOk()->getContent());
        $this->fixture('popup-admin', $this->get(route('dashboard',['tab'=>'website']))->assertOk()->getContent());
    }

    private function fixture(string $name, string $html): void
    {
        if (getenv('RK_MOBILE_BROWSER_FIXTURES') !== '1') return;
        $dir = storage_path('framework/testing/mobile-fixtures');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir.'/'.$name.'.html', $html);
    }
}

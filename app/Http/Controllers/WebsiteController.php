<?php

namespace App\Http\Controllers;

use App\Models\{AppSetting, MediaFile, RoomCategory};
use App\Services\BrandImageService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class WebsiteController extends Controller
{
    public const SETTING_KEYS=['site_hero_title','site_hero_subtitle','site_about','site_address','site_facilities','site_admin_whatsapp','site_whatsapp_message','site_promo_banner_url','site_promo_banner_width','site_promo_banner_height','site_promo_banner_max_mb'];

    public static function defaults():array{return['site_hero_title'=>'Hunian nyaman untuk keseharian yang lebih tenang.','site_hero_subtitle'=>'RachaqaKost menghadirkan kamar yang nyaman, terawat, dan mudah dijangkau.','site_about'=>'Temukan pilihan kamar sesuai kebutuhan harian, mingguan, maupun bulanan dengan pengelolaan yang responsif.','site_address'=>'Alamat RachaqaKost dapat diatur melalui panel Owner.','site_facilities'=>"Kamar nyaman\nLingkungan terawat\nPengelola responsif",'site_admin_whatsapp'=>'6282213630344','site_whatsapp_message'=>'Halo Admin RachaqaKost, saya tertarik dengan kategori {kategori}. Apakah masih tersedia?','site_promo_banner_url'=>'','site_promo_banner_width'=>'1280','site_promo_banner_height'=>'360','site_promo_banner_max_mb'=>'5'];}

    public function updateContent(Request $request)
    {
        $this->owner($request);$data=$request->validate([
            'site_hero_title'=>['required','string','max:120'],'site_hero_subtitle'=>['required','string','max:250'],
            'site_about'=>['required','string','max:2000'],'site_address'=>['required','string','max:500'],
            'site_facilities'=>['required','string','max:2000'],'site_admin_whatsapp'=>['required','string','max:30','regex:/^[0-9+() .-]{9,30}$/'],
            'site_whatsapp_message'=>['required','string','max:1000'],
        ]);
        DB::transaction(function()use($data,$request){foreach($data as $key=>$value)AppSetting::updateOrCreate(['key'=>$key],['value'=>$value,'updated_by'=>$request->user()->id]);});
        return back()->with('success','Konten homepage dan nomor WhatsApp diperbarui.');
    }

    public function uploadHero(Request $request)
    {
        $this->owner($request);$data=$request->validate(['photo'=>['required','image','mimes:jpg,jpeg,png,webp','max:5120']]);$file=$data['photo'];
        DB::transaction(function()use($file){MediaFile::where('kind','HERO')->delete();$this->createMedia($file,['kind'=>'HERO']);});
        return back()->with('success','Foto utama homepage diperbarui.');
    }

    public function updatePromoBanner(Request $request)
    {
        $this->owner($request);
        $data=$request->validate([
            'site_promo_banner_url'=>['nullable','url:http,https','max:2000'],
            'site_promo_banner_width'=>['required','integer','min:320','max:2560'],
            'site_promo_banner_height'=>['required','integer','min:100','max:1440'],
            'site_promo_banner_max_mb'=>['required','integer','min:1','max:25'],
        ],[
            'site_promo_banner_url.url'=>'URL tujuan banner harus berupa alamat HTTP atau HTTPS yang valid.',
            'site_promo_banner_width.min'=>'Lebar banner minimal 320 px.',
            'site_promo_banner_width.max'=>'Lebar banner maksimal 2.560 px.',
            'site_promo_banner_height.min'=>'Tinggi banner minimal 100 px.',
            'site_promo_banner_height.max'=>'Tinggi banner maksimal 1.440 px.',
            'site_promo_banner_max_mb.max'=>'Batas upload banner maksimal 25 MB.',
        ]);

        DB::transaction(function()use($data,$request){
            foreach($data as $key=>$value)AppSetting::updateOrCreate(['key'=>$key],['value'=>(string)($value??''),'updated_by'=>$request->user()->id]);
        });

        return back()->with('success','Pengaturan ukuran dan tautan banner promosi diperbarui.');
    }

    public function uploadPromoBanner(Request $request)
    {
        $this->owner($request);
        $maxMb=(int)(AppSetting::where('key','site_promo_banner_max_mb')->value('value')?:self::defaults()['site_promo_banner_max_mb']);
        $maxMb=max(1,min(25,$maxMb));
        $data=$request->validate([
            'banner'=>['required','image','mimes:jpg,jpeg,png,webp','max:'.($maxMb*1024),'dimensions:min_width=320,min_height=100,max_width=6000,max_height=6000'],
        ],[
            'banner.required'=>'Pilih gambar banner promosi terlebih dahulu.',
            'banner.image'=>'File banner harus berupa gambar.',
            'banner.mimes'=>'Format banner harus JPG, PNG, atau WEBP.',
            'banner.max'=>'Ukuran banner melebihi batas upload '.$maxMb.' MB.',
            'banner.dimensions'=>'Dimensi gambar banner minimal 320×100 px dan maksimal 6000×6000 px.',
        ]);

        DB::transaction(function()use($data){
            MediaFile::where('kind','PROMO_BANNER')->delete();
            $this->createMedia($data['banner'],['kind'=>'PROMO_BANNER']);
        });

        return back()->with('success','Gambar banner promosi berhasil diperbarui.');
    }

    public function uploadLogo(Request $request, BrandImageService $images)
    {
        $this->owner($request);
        $data = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096'],
        ]);
        $variants = $images->variants($data['logo']);

        DB::transaction(function () use ($variants) {
            MediaFile::whereIn('kind', ['LOGO', 'FAVICON'])->delete();
            foreach ($variants as $variant) {
                MediaFile::create($variant);
            }
        });

        return back()->with('success', 'Logo diperbarui. Versi antarmuka dan favicon sudah disesuaikan otomatis.');
    }

    public function deleteLogo(Request $request)
    {
        $this->owner($request);
        MediaFile::whereIn('kind', ['LOGO', 'FAVICON'])->delete();

        return back()->with('success', 'Logo dihapus dan tampilan kembali memakai logo bawaan.');
    }

    public function uploadCategoryPhotos(Request $request,RoomCategory $category)
    {
        $this->owner($request);$data=$request->validate(['photos'=>['required','array','max:8'],'photos.*'=>['required','image','mimes:jpg,jpeg,png,webp','max:5120']]);
        $existing=$category->photos()->count();abort_if($existing+count($data['photos'])>8,422,'Maksimal 8 foto untuk setiap kategori kamar.');
        $hasThumbnail=$category->photos()->where('is_thumbnail',true)->exists();
        DB::transaction(function()use($category,$data,$existing,$hasThumbnail){foreach($data['photos'] as $offset=>$file)$this->createMedia($file,['kind'=>'CATEGORY','room_category_id'=>$category->id,'position'=>$existing+$offset+1,'is_thumbnail'=>!$hasThumbnail&&$offset===0]);});
        return back()->with('success','Foto kategori '.$category->name.' ditambahkan.');
    }

    public function setCategoryThumbnail(Request $request,RoomCategory $category,MediaFile $media)
    {
        $this->owner($request);
        abort_unless($media->kind==='CATEGORY'&&(int)$media->room_category_id===(int)$category->id,404);
        DB::transaction(function()use($category,$media){$category->photos()->update(['is_thumbnail'=>false]);$media->update(['is_thumbnail'=>true]);});
        return back()->with('success',$media->original_name.' dijadikan thumbnail kategori '.$category->name.'.');
    }

    public function updateCategoryFacilities(Request $request,RoomCategory $category)
    {
        $this->owner($request);
        $data=$request->validate([
            'facilities'=>['nullable','string','max:6000'],
        ],[
            'facilities.max'=>'Daftar fasilitas terlalu panjang. Maksimal 6.000 karakter.',
        ]);
        $facilities=collect(preg_split('/\r\n|\r|\n/',(string)($data['facilities']??'')))
            ->map(fn($facility)=>trim($facility))->filter()->unique()->take(50)->values()->all();
        $category->update(['facilities'=>$facilities]);
        return back()->with('success','Fasilitas kategori '.$category->name.' diperbarui.');
    }

    public function deleteMedia(Request $request,MediaFile $media)
    {
        $this->owner($request);abort_unless(in_array($media->kind,['HERO','CATEGORY','PROMO_BANNER'],true),404);
        DB::transaction(function()use($media){$wasThumbnail=$media->kind==='CATEGORY'&&$media->is_thumbnail;$categoryId=$media->room_category_id;$media->delete();if($wasThumbnail&&$categoryId)MediaFile::where('kind','CATEGORY')->where('room_category_id',$categoryId)->orderBy('position')->orderBy('id')->first()?->update(['is_thumbnail'=>true]);});
        return back()->with('success','Foto dihapus dari homepage.');
    }

    private function createMedia(UploadedFile $file,array $attributes):MediaFile
    {
        $stream=fopen($file->getRealPath(),'rb');
        throw_if($stream===false,\RuntimeException::class,'File upload tidak dapat dibaca.');
        try{
            return MediaFile::create(array_merge([
                'original_name'=>$file->getClientOriginalName(),
                'mime_type'=>$file->getMimeType()?:'application/octet-stream',
                'size'=>$file->getSize(),'contents'=>$stream,'position'=>0,
            ],$attributes));
        }finally{
            fclose($stream);
        }
    }
    private function owner(Request $request):void{abort_unless($request->user()->isOwner(),403);}
}

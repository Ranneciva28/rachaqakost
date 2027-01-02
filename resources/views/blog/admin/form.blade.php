@extends('blog.admin.layout')
@section('title'){{ $post->exists ? 'Edit artikel' : 'Artikel baru' }}@endsection
@section('content')
<section class="panel rk-editor-panel">
    <div class="rk-editor-heading">
        <div><h2>{{ $post->exists ? 'Edit artikel' : 'Artikel baru' }}</h2><p>URL yang sudah dibuat tetap sama agar tautan pencarian tidak rusak.</p></div>
        <div class="rk-editor-actions"><a href="{{ route('admin.blog.index') }}" class="btn secondary">← Daftar artikel</a>@if($post->exists)<a href="{{ route('admin.blog.preview',$post) }}" class="btn secondary" target="_blank" rel="noopener">Pratinjau ↗</a>@endif</div>
    </div>
    <form action="{{ $post->exists ? route('admin.blog.update',$post) : route('admin.blog.store') }}" method="post" class="rk-editor-form">
        @csrf
        @if($post->exists)@method('PATCH')@endif
        <div class="rk-editor-main">
            <label for="blog-title">Judul artikel</label><input id="blog-title" name="title" value="{{ old('title',$post->title) }}" required maxlength="160">
            <label for="blog-slug">Slug / URL artikel</label><input id="blog-slug" name="slug" value="{{ $post->exists?$post->slug:old('slug') }}" maxlength="140" placeholder="otomatis-dari-judul" @if($post->exists)readonly @endif><small>{{ $post->exists?'Slug dikunci agar URL tetap stabil.':'Kosongkan jika ingin slug dibuat otomatis dari judul.' }}</small>
            <label for="blog-excerpt">Ringkasan artikel</label><textarea id="blog-excerpt" name="excerpt" required maxlength="350" rows="3">{{ old('excerpt',$post->excerpt) }}</textarea>
            <label for="blog-body">Isi artikel (Markdown)</label>
            <p class="rk-editor-hint">Gunakan ## untuk subjudul, **teks** untuk cetak tebal, - untuk daftar, dan [teks](URL) untuk tautan. HTML tidak dirender.</p>
            <textarea id="blog-body" name="body" rows="24" maxlength="25000" required>{{ old('body',$post->body) }}</textarea>
        </div>
        <div class="rk-editor-side">
            <h3>Status &amp; foto</h3>
            <label for="blog-status">Status</label><select name="is_published" id="blog-status"><option value="0" @selected(!(bool)old('is_published',$post->is_published))>Draft</option><option value="1" @selected((bool)old('is_published',$post->is_published))>Terbit</option></select>
            <label for="blog-cover">Foto sampul</label><select id="blog-cover" name="cover_media_id"><option value="">Otomatis (foto kamar/properti)</option>@foreach($covers as $cover)<option value="{{ $cover->id }}" @selected((string)old('cover_media_id',$post->cover_media_id)===(string)$cover->id)>{{ $cover->original_name }} — {{ $cover->kind==='HERO'?'Properti':'Kamar' }}</option>@endforeach</select>
            <small>Gunakan foto yang telah diunggah ke Homepage/Galeri agar visual tetap autentik.</small>
            <h3>SEO artikel</h3>
            <label for="seo-title">Judul SEO</label><input id="seo-title" name="seo_title" maxlength="80" value="{{ old('seo_title',$post->seo_title) }}" placeholder="Otomatis dari judul artikel"><small>Idealnya sekitar 50–65 karakter. Gunakan judul yang menjawab kebutuhan pembaca.</small>
            <label for="seo-description">Meta description</label><textarea id="seo-description" name="seo_description" maxlength="180" rows="4" placeholder="Otomatis dari ringkasan artikel">{{ old('seo_description',$post->seo_description) }}</textarea><small>Ringkasan singkat sekitar 150–160 karakter untuk hasil pencarian.</small>
            @if($post->exists)<div class="rk-editor-url"><strong>URL publik</strong><span>{{ \App\Services\SiteSeo::canonical(route('blog.show',$post->slug,false)) }}</span></div>@endif
            <button class="btn" type="submit">Simpan artikel</button>
        </div>
    </form>
</section>
@if($post->exists)
<section class="panel rk-editor-panel rk-editor-delete">
    <div class="rk-editor-heading"><div><h2>Hapus artikel</h2><p>Artikel akan dihapus dari blog dan sitemap. Foto galeri tidak ikut terhapus. Gunakan Draft jika hanya ingin menyembunyikan sementara.</p></div>
        <form method="post" action="{{ route('admin.blog.destroy',$post) }}" onsubmit="return confirm('Hapus artikel ini secara permanen?')">@csrf @method('DELETE')<button type="submit" class="btn danger">Hapus artikel</button></form>
    </div>
</section>
@endif
@endsection

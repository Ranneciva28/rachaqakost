@extends('blog.admin.layout')
@section('title','Artikel blog')
@section('content')
<section class="panel rk-editor-panel">
    <div class="rk-editor-heading"><div><h2>Daftar artikel</h2><p>Artikel terbit muncul di website dan sitemap. Draft hanya dapat dilihat Owner.</p></div>
        <div class="rk-editor-actions"><a class="btn secondary" href="{{ route('blog.index') }}" target="_blank" rel="noopener">Lihat blog ↗</a><a class="btn" href="{{ route('admin.blog.create') }}">+ Artikel baru</a></div>
    </div>
    <div class="rk-admin-posts">
        @forelse($posts as $post)
            <article class="rk-admin-post">
                <div class="rk-admin-post-main">
                    <span class="rk-blog-status {{ $post->is_published ? 'published' : '' }}">{{ $post->is_published ? 'Terbit' : 'Draft' }}</span>
                    <h3>{{ $post->title }}</h3>
                    <p>{{ $post->excerpt }}</p>
                    <small>/blog/{{ $post->slug }} · Diperbarui {{ $post->updated_at->translatedFormat('d M Y') }}</small>
                </div>
                <div class="rk-editor-actions">
                    <a class="btn" href="{{ route('admin.blog.edit',$post) }}">Edit</a>
                    <a class="btn secondary" href="{{ route('admin.blog.preview',$post) }}" target="_blank" rel="noopener">Pratinjau</a>
                    @if($post->is_published)<a class="btn secondary" href="{{ route('blog.show',$post->slug) }}" target="_blank" rel="noopener">Buka ↗</a>@endif
                </div>
            </article>
        @empty
            <p class="rk-admin-empty">Belum ada artikel. Buat artikel pertama untuk blog Rachaqa Kost.</p>
        @endforelse
    </div>
    @if($posts->hasPages())
        <div class="rk-editor-actions rk-editor-pagination">
            @if($posts->previousPageUrl())<a class="btn secondary" href="{{ $posts->previousPageUrl() }}">← Sebelumnya</a>@endif
            <span>Halaman {{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
            @if($posts->nextPageUrl())<a class="btn secondary" href="{{ $posts->nextPageUrl() }}">Berikutnya →</a>@endif
        </div>
    @endif
</section>
<section class="panel rk-editor-panel">
    <div class="rk-editor-heading"><div><h2>SEO teknis</h2><p>Kirim sitemap ke Google Search Console setelah domain terverifikasi.</p></div></div>
    <div class="rk-editor-seo-links"><a class="btn secondary" href="{{ route('seo.sitemap') }}" target="_blank" rel="noopener">Sitemap XML ↗</a><a class="btn secondary" href="{{ route('seo.robots') }}" target="_blank" rel="noopener">Robots.txt ↗</a><a class="btn secondary" href="https://search.google.com/search-console" target="_blank" rel="noopener">Search Console ↗</a></div>
</section>
@endsection

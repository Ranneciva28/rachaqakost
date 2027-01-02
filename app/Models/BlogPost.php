<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = [
        'title','slug','excerpt','body','seo_title','seo_description','cover_media_id',
        'is_published','published_at',
    ];

    protected $casts = ['is_published'=>'boolean','published_at'=>'datetime'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published',true)->whereNotNull('published_at')->where('published_at','<=',now());
    }

    public function cover()
    {
        return $this->belongsTo(MediaFile::class,'cover_media_id')->metadata()->whereIn('kind',['HERO','CATEGORY']);
    }

    public function getMetaTitleAttribute(): string
    {
        return $this->seo_title ?: Str::limit($this->title,65,'…').' | Rachaqa Kost';
    }

    public function getMetaDescriptionAttribute(): string
    {
        return $this->seo_description ?: Str::limit($this->excerpt,160,'…');
    }

    public function getRenderedBodyAttribute(): string
    {
        // Only safe Markdown is rendered; raw HTML/script and unsafe link protocols are stripped.
        return Str::markdown($this->body, ['html_input'=>'strip','allow_unsafe_links'=>false,'max_nesting_level'=>20]);
    }

    public function getReadingMinutesAttribute(): int
    {
        return max(1,(int)ceil(str_word_count(strip_tags($this->body))/200));
    }
}

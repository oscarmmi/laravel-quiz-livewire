<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question_text',
        'code_snippet',
        'answer_explanation',
        'more_info_link',
        'video_url',
        'video_status',
        'type',
        'version',
    ];

    protected $casts = [
        'type' => \App\Enums\QuestionType::class,
    ];

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(Option::class);
    }

    public function shuffledOptions(): HasMany
    {
        return $this->hasMany(Option::class)->inRandomOrder();
    }

    public function quizzes()
    {
        return $this->belongsToMany(Quiz::class);
    }

    public function hasVideo(): bool
    {
        return filled($this->video_url);
    }

    public function youtubeVideoId(): ?string
    {
        if (! $this->hasVideo()) {
            return null;
        }

        $url = trim((string) $this->video_url);

        if (preg_match('~(?:youtube\.com/(?:shorts/|embed/|watch\?(?:[^#]*&)?v=)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function videoEmbedUrl(): ?string
    {
        $videoId = $this->youtubeVideoId();

        return $videoId ? "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0" : null;
    }
}

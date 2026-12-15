<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Test extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'quiz_id',
        'status',
        'current_step',
        'result',
        'ip_address',
        'time_spent',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'current_step' => 'integer',
        'completed_at' => 'datetime',
        'created_by' => \App\Enums\TestCreatedBy::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'answers', 'test_id', 'question_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}

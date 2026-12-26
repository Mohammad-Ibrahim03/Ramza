<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Review extends Model
{
    use HasFactory, HasUuids;

    public const CRITERIA = [
        'quality_rating' => 'Work quality',
        'brief_alignment_rating' => 'Brief alignment',
        'communication_rating' => 'Communication',
        'on_time_delivery_rating' => 'On-time delivery',
        'feedback_handling_rating' => 'Feedback handling',
    ];

    public static function overall(array $scores): int
    {
        $scores = array_filter(array_intersect_key($scores, self::CRITERIA), fn ($score) => $score !== null);

        return (int) round(array_sum($scores) / count($scores));
    }

    protected $table = 'reviews';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function clientAuthor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class,'reviewer_id')->where('role','client')->where('is_active',true);
    }

    public function reactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reaction::class, 'review_id');
    }

    protected function casts(): array
    {
        return ['comment_hidden_at' => 'datetime'];
    }
}

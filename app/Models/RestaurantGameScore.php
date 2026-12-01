<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantGameScore extends Model
{
    protected $fillable = [
        'game_session_id',
        'guest_name',
        'score',
        'answers_count',
    ];

    protected $casts = [
        'score' => 'integer',
        'answers_count' => 'integer',
    ];

    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(RestaurantGameSession::class, 'game_session_id');
    }
}

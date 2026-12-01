<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestaurantGameSession extends Model
{
    protected $fillable = [
        'vendor_id',
        'table_session_id',
        'game_type',
        'status',
        'questions_json',
        'reward_note',
    ];

    protected $casts = [
        'questions_json' => 'array',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(RestaurantGameScore::class, 'game_session_id')->orderByDesc('score');
    }
}

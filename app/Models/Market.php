<?php

namespace App\Models;

use Database\Factories\MarketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['game_id', 'name', 'slug', 'opening_time', 'closing_time', 'result_time', 'is_active', 'sort_order'])]
class Market extends Model
{
    /** @use HasFactory<MarketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'game_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }
}

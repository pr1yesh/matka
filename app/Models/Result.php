<?php

namespace App\Models;

use Database\Factories\ResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['game_id', 'market_id', 'winning_selection', 'payout_multiplier', 'settled', 'declared_by', 'declared_at'])]
class Result extends Model
{
    /** @use HasFactory<ResultFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'payout_multiplier' => 'decimal:2',
            'settled' => 'boolean',
            'declared_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function declarer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declared_by');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }
}

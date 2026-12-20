<?php

namespace App\Models;

use Database\Factories\WalletFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Fillable(['user_id', 'balance'])]
class Wallet extends Model
{
    /** @use HasFactory<WalletFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['balance' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function credit(string $amount, string $type = 'credit', ?string $description = null, ?string $reference = null): WalletTransaction
    {
        return DB::transaction(function () use ($amount, $type, $description, $reference) {
            $wallet = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $before = $wallet->balance;
            $after = round((float) $before + (float) $amount, 2);

            $wallet->update(['balance' => $after]);

            return $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'reference' => $reference,
                'description' => $description,
                'processed_at' => now(),
            ]);
        });
    }

    public function debit(string $amount, string $type = 'debit', ?string $description = null, ?string $reference = null): WalletTransaction
    {
        return DB::transaction(function () use ($amount, $type, $description, $reference) {
            $wallet = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ((float) $wallet->balance < (float) $amount) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            $before = $wallet->balance;
            $after = round((float) $before - (float) $amount, 2);

            $wallet->update(['balance' => $after]);

            return $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'reference' => $reference,
                'description' => $description,
                'processed_at' => now(),
            ]);
        });
    }
}

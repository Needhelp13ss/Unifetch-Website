<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletRequest extends Model
{
    protected $fillable = ['user_id', 'kind', 'amount', 'method', 'account', 'status', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getMethodLabelAttribute(): string
    {
        return $this->method === 'gcash' ? 'GCash' : 'QR PH';
    }

    public function getKindLabelAttribute(): string
    {
        return $this->kind === 'topup' ? 'Add money' : 'Cash out';
    }
}

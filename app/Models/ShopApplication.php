<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopApplication extends Model
{
    protected $fillable = ['user_id', 'shop_name', 'tagline', 'location', 'campus_location_id', 'phone', 'details', 'status', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(CampusLocation::class, 'campus_location_id');
    }
}

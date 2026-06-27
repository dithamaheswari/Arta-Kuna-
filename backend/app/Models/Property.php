<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasFactory;

    /**
     * Attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'condition',
        'weight',
        'dimensions',
        'origin',
        'pickup_address',
        'starting_price',
        'bid_increment',
        'current_highest_bid',
        'buy_now_price',
        'start_at',
        'end_at',
        'status',
        'winner_id'
    ];

    /**
     * Attributes that should be cast to native types.
     */
    protected $casts = [
        'weight' => 'decimal:2',
        'starting_price' => 'decimal:2',
        'bid_increment' => 'decimal:2',
        'current_highest_bid' => 'decimal:2',
        'buy_now_price' => 'decimal:2',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    /**
     * Get the user who owns this property (the seller).
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the winner user of this property auction.
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * Get the galleries for this property.
     */
    public function galleries(): HasMany
    {
        return $this->hasMany(PropertyGallery::class);
    }

    /**
     * Get the bids placed on this property.
     */
    public function bids(): HasMany
    {
        return $this->hasMany(PropertyBid::class);
    }
}
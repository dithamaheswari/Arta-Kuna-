<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyBid extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'user_id',
        'bid_amount',
        'is_outbid'
    ];

    protected $casts = [
        'bid_amount' => 'decimal:2',
        'is_outbid' => 'boolean'
    ];

    /**
     * Get the property of this bid.
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Get the user who placed this bid.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

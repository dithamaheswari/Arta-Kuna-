<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyGallery extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'image_path'
    ];

    /**
     * Get the property associated with this gallery image.
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

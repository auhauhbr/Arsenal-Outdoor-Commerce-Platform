<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['alt' => 'array'];

    public static function available(): array
    {
        return array_map(fn ($path) => '/images/gear/'.basename($path), glob(public_path('images/gear/*.webp')));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

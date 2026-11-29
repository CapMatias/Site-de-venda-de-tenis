<?php

namespace App\Models;

use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    protected $fillable = ['product_color_id', 'path', 'alt', 'position'];

    /** @return BelongsTo<ProductColor, $this> */
    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    /** Public URL: absolute paths (seed placeholders, CDN) pass through; others come from the storage disk. */
    public function url(): string
    {
        return str_starts_with($this->path, 'http') || str_starts_with($this->path, '/')
            ? $this->path
            : Storage::url($this->path);
    }
}

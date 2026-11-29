<?php

namespace App\Models;

use App\Enums\Gender;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Searchable;

/**
 * @property Gender $gender
 * @property Carbon|null $launched_at
 * @property array<string, string>|null $specs
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, Searchable;

    protected $fillable = [
        'name', 'slug', 'reference', 'description', 'brand_id', 'category_id', 'gender', 'specs',
        'is_active', 'is_featured', 'launched_at', 'rating_avg', 'rating_count', 'sales_count',
        'seo_title', 'seo_description', 'google_category', 'ncm', 'tax_origin',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'specs' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'launched_at' => 'date',
            'rating_avg' => 'float',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return array<string, mixed> */
    #[SearchUsingFullText(['name', 'description'])]
    public function toSearchableArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
        ];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductColor, $this> */
    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class)->orderBy('position');
    }

    /** @return HasManyThrough<Variant, ProductColor, $this> */
    public function variants(): HasManyThrough
    {
        return $this->hasManyThrough(Variant::class, ProductColor::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return HasMany<Wishlist, $this> */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    /** @param Builder<Product> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('products.is_active', true);
    }
}

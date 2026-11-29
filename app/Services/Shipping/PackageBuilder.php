<?php

namespace App\Services\Shipping;

use App\Data\Package;
use App\Models\Variant;

/**
 * Each pair travels in its own shoe box (variant weight and size). Boxes are stacked into one
 * volume up to the Correios limits and split into more volumes above that (docs/05 §5.1).
 */
class PackageBuilder
{
    public const MAX_WEIGHT_GRAMS = 30000;

    public const MAX_SIDE_CM = 100;

    public const MAX_SUM_CM = 200;

    // Smallest box Correios accepts.
    private const MIN_HEIGHT_CM = 2;

    private const MIN_WIDTH_CM = 11;

    private const MIN_LENGTH_CM = 16;

    /**
     * @param  iterable<array{variant: Variant, quantity: int}>  $items
     * @return list<Package>
     */
    public function build(iterable $items): array
    {
        $packages = [];
        $current = null;

        foreach ($items as $item) {
            $variant = $item['variant'];
            $box = new Package($variant->weight_grams, $variant->height_cm, $variant->width_cm, $variant->length_cm);

            for ($i = 0; $i < $item['quantity']; $i++) {
                if ($current !== null && $this->fits($this->stack($current, $box))) {
                    $current = $this->stack($current, $box);

                    continue;
                }
                if ($current !== null) {
                    $packages[] = $current;
                }
                $current = $box;
            }
        }
        if ($current !== null) {
            $packages[] = $current;
        }

        return array_map(fn (Package $p) => new Package(
            max(1, $p->weightGrams),
            max(self::MIN_HEIGHT_CM, $p->heightCm),
            max(self::MIN_WIDTH_CM, $p->widthCm),
            max(self::MIN_LENGTH_CM, $p->lengthCm),
        ), $packages);
    }

    private function stack(Package $volume, Package $box): Package
    {
        return new Package(
            $volume->weightGrams + $box->weightGrams,
            $volume->heightCm + $box->heightCm,
            max($volume->widthCm, $box->widthCm),
            max($volume->lengthCm, $box->lengthCm),
        );
    }

    private function fits(Package $volume): bool
    {
        return $volume->weightGrams <= self::MAX_WEIGHT_GRAMS
            && max($volume->heightCm, $volume->widthCm, $volume->lengthCm) <= self::MAX_SIDE_CM
            && $volume->heightCm + $volume->widthCm + $volume->lengthCm <= self::MAX_SUM_CM;
    }
}

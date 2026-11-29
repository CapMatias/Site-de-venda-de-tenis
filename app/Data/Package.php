<?php

namespace App\Data;

/** One shipping volume (cm and grams), built by PackageBuilder. */
final readonly class Package
{
    public function __construct(
        public int $weightGrams,
        public int $heightCm,
        public int $widthCm,
        public int $lengthCm,
    ) {}
}

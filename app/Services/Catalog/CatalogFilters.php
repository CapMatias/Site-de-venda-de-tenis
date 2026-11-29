<?php

namespace App\Services\Catalog;

use App\Enums\Gender;
use Illuminate\Http\Request;

/**
 * Listing state parsed from the URL (docs/03 §3.3): filters and sort live in the
 * query string so a listing is shareable. Context (gender page, category page,
 * brand page, offers, search term) comes from the route, not the user.
 */
final class CatalogFilters
{
    public const SORTS = [
        'relevancia' => 'Relevância',
        'mais-vendidos' => 'Mais vendidos',
        'lancamentos' => 'Lançamentos',
        'menor-preco' => 'Menor preço',
        'maior-preco' => 'Maior preço',
        'maior-desconto' => 'Maior desconto',
        'melhor-avaliados' => 'Melhor avaliados',
    ];

    public const DISCOUNTS = [10, 20, 30];

    /** Multi-value groups and their URL parameter names. */
    public const GROUPS = ['tamanho', 'marca', 'genero', 'categoria', 'cor'];

    /**
     * @param  list<string>  $sizes
     * @param  list<string>  $brands
     * @param  list<string>  $genders
     * @param  list<string>  $categories
     * @param  list<string>  $colors
     */
    public function __construct(
        public ?Gender $contextGender = null,
        public ?string $contextCategory = null,
        public ?string $contextBrand = null,
        public bool $offersOnly = false,
        public ?string $term = null,
        public array $sizes = [],
        public array $brands = [],
        public array $genders = [],
        public array $categories = [],
        public array $colors = [],
        public ?int $priceMinCents = null,
        public ?int $priceMaxCents = null,
        public ?int $minDiscount = null,
        public bool $availableOnly = false,
        public string $sort = 'relevancia',
    ) {}

    /** @param array{gender?: ?Gender, category?: ?string, brand?: ?string, offers?: bool, term?: ?string} $context */
    public static function fromRequest(Request $request, array $context = []): self
    {
        $list = fn (string $key): array => array_values(array_unique(array_filter(
            array_map(fn ($v) => trim((string) $v), explode(',', (string) $request->query($key, ''))),
            fn (string $v) => $v !== '' && preg_match('/^[a-z0-9-]{1,40}$/', $v) === 1,
        )));
        $reais = fn (string $key): ?int => is_numeric($request->query($key)) && $request->query($key) >= 0
            ? (int) round(((float) $request->query($key)) * 100)
            : null;

        $sort = (string) $request->query('ordem', 'relevancia');
        $discount = (int) $request->query('desconto', 0);

        return new self(
            contextGender: $context['gender'] ?? null,
            contextCategory: $context['category'] ?? null,
            contextBrand: $context['brand'] ?? null,
            offersOnly: $context['offers'] ?? false,
            term: $context['term'] ?? null,
            sizes: $list('tamanho'),
            brands: $list('marca'),
            genders: array_values(array_filter($list('genero'), fn ($g) => Gender::tryFrom($g) !== null)),
            categories: $list('categoria'),
            colors: $list('cor'),
            priceMinCents: $reais('preco_min'),
            priceMaxCents: $reais('preco_max'),
            minDiscount: in_array($discount, self::DISCOUNTS, true) ? $discount : null,
            availableOnly: $request->boolean('disponivel'),
            sort: array_key_exists($sort, self::SORTS) ? $sort : 'relevancia',
        );
    }

    /**
     * Copy with one group replaced (used for facet counts).
     *
     * @param  list<string|int|bool>  $values
     */
    public function with(string $group, array $values): self
    {
        $clone = clone $this;
        match ($group) {
            'tamanho' => $clone->sizes = $values,
            'marca' => $clone->brands = $values,
            'genero' => $clone->genders = $values,
            'categoria' => $clone->categories = $values,
            'cor' => $clone->colors = $values,
            'desconto' => $clone->minDiscount = isset($values[0]) ? (int) $values[0] : null,
            'disponivel' => $clone->availableOnly = (bool) ($values[0] ?? false),
            default => throw new \InvalidArgumentException("Unknown filter group [{$group}]"),
        };

        return $clone;
    }

    /**
     * Applied user filters, in URL form (for chips and links).
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'tamanho' => implode(',', $this->sizes),
            'marca' => implode(',', $this->brands),
            'genero' => implode(',', $this->genders),
            'categoria' => implode(',', $this->categories),
            'cor' => implode(',', $this->colors),
            'preco_min' => $this->priceMinCents !== null ? (string) intdiv($this->priceMinCents, 100) : '',
            'preco_max' => $this->priceMaxCents !== null ? (string) intdiv($this->priceMaxCents, 100) : '',
            'desconto' => $this->minDiscount ? (string) $this->minDiscount : '',
            'disponivel' => $this->availableOnly ? '1' : '',
            'ordem' => $this->sort !== 'relevancia' ? $this->sort : '',
        ], fn ($v) => $v !== '');
    }

    public function hasUserFilters(): bool
    {
        return array_diff_key($this->toQuery(), ['ordem' => true]) !== [];
    }
}

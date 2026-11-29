<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Enums\Gender;
use App\Enums\ReviewFit;
use App\Enums\ReviewStatus;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * 40 fictional sneakers: invented brands and models, 2–4 colors each, sizes 34–44
 * (kids 26–35), varied stock with some sold out, local SVG placeholder images.
 */
class CatalogSeeder extends Seeder
{
    private const BRANDS = ['Nuvra', 'Vértice', 'Andarilho', 'Ritmo Urbano', 'Kaeté', 'Solaris Sport'];

    /** slug => [name, suffix, base price in reais] */
    private const CATEGORIES = [
        'corrida' => ['Corrida', 'Run', 449],
        'casual' => ['Casual', 'Street', 329],
        'treino' => ['Treino', 'Train', 379],
        'caminhada' => ['Caminhada', 'Walk', 299],
        'skate' => ['Skate', 'Skate', 279],
    ];

    private const MODELS = [
        'Aurora', 'Brisa', 'Cometa', 'Duna', 'Eclipse', 'Falcão', 'Gávea', 'Horizonte', 'Ícaro', 'Jade',
        'Kuarup', 'Lume', 'Maré', 'Nimbo', 'Órbita', 'Pampa', 'Quasar', 'Rota', 'Serra', 'Trilho',
        'Urbe', 'Vento', 'Xingu', 'Zênite', 'Atlas', 'Bossa', 'Cais', 'Delta', 'Esfera', 'Farol',
        'Garoa', 'Ipê', 'Jangada', 'Lagoa', 'Mirante', 'Nascente', 'Oásis', 'Praia', 'Rio', 'Sol',
    ];

    /** [name, hex] */
    private const COLORS = [
        ['Preto', '15181C'], ['Branco', 'F5F5F4'], ['Cinza', '9CA3AF'], ['Azul-marinho', '1E3A8A'],
        ['Vermelho', 'B91C1C'], ['Verde-oliva', '4D5B2A'], ['Areia', 'D6C7A1'], ['Rosa', 'F472B6'],
        ['Laranja', 'F97316'], ['Azul', '2563EB'], ['Verde-água', '14B8A6'], ['Preto/Branco', '27272A'],
    ];

    public function run(): void
    {
        mt_srand(2026); // deterministic catalog

        $brands = collect(self::BRANDS)->map(fn (string $name) => Brand::query()->create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]));

        $categories = collect(self::CATEGORIES)->map(fn (array $c, string $slug) => Category::query()->create([
            'name' => $c[0],
            'slug' => $slug,
            'position' => array_search($slug, array_keys(self::CATEGORIES), true),
        ]));

        $genders = [Gender::Male, Gender::Female, Gender::Unisex, Gender::Kids];
        $categorySlugs = array_keys(self::CATEGORIES);

        foreach (self::MODELS as $i => $model) {
            $brand = $brands[$i % $brands->count()];
            $categorySlug = $categorySlugs[$i % count($categorySlugs)];
            [$categoryName, $suffix, $basePrice] = self::CATEGORIES[$categorySlug];
            $gender = $genders[$i % 4];
            $name = "Tênis {$brand->name} {$model} {$suffix}".($gender === Gender::Kids ? ' Infantil' : '');

            $product = Product::query()->create([
                'name' => $name,
                'slug' => Str::slug($name),
                'reference' => 'REF-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'description' => $this->description($model, $categoryName, $gender),
                'brand_id' => $brand->id,
                'category_id' => $categories[$categorySlug]->id,
                'gender' => $gender,
                'specs' => $this->specs($categorySlug),
                'is_active' => true,
                'is_featured' => $i % 7 === 0,
                'launched_at' => now()->subDays(mt_rand(0, 360)),
                'sales_count' => mt_rand(0, 900),
                'seo_title' => $name, // the page template appends the brand
                'seo_description' => "Compre {$name} com frete pelos Correios, até 10x sem juros e desconto no Pix.",
                'google_category' => 'Apparel & Accessories > Shoes',
            ]);

            $this->seedColors($product, $i, $basePrice, $gender);
        }

        $this->seedReviews();

        Coupon::query()->create(['code' => 'BEMVINDO10', 'type' => CouponType::Percent, 'value' => 10, 'first_purchase_only' => true]);
        Coupon::query()->create(['code' => 'FRETEGRATIS', 'type' => CouponType::FreeShipping, 'value' => 0, 'min_order_cents' => 19900]);

        Banner::query()->create(['title' => 'Nova coleção de corrida', 'image_desktop' => '/placeholder/banner/0F766E/desktop.svg', 'image_mobile' => '/placeholder/banner/0F766E/mobile.svg', 'url' => '/corrida', 'position' => 0]);
        Banner::query()->create(['title' => 'Ofertas da semana', 'image_desktop' => '/placeholder/banner/F97316/desktop.svg', 'image_mobile' => '/placeholder/banner/F97316/mobile.svg', 'url' => '/ofertas', 'position' => 1]);
    }

    private function seedColors(Product $product, int $index, int $basePrice, Gender $gender): void
    {
        $colorCount = 2 + $index % 3; // 2–4 colors
        $offset = $index % count(self::COLORS);
        $sizes = $gender === Gender::Kids ? range(26, 35) : range(34, 44);
        $priceCents = ($basePrice + mt_rand(-4, 12) * 10) * 100 - 10; // ends in ,90
        $productSoldOut = in_array($index, [9, 27], true);

        for ($c = 0; $c < $colorCount; $c++) {
            [$colorName, $hex] = self::COLORS[($offset + $c * 5) % count(self::COLORS)];
            $onSale = mt_rand(1, 100) <= 35;

            $color = $product->colors()->create([
                'name' => $colorName,
                'slug' => Str::slug($colorName),
                'hex' => "#{$hex}",
                'price_cents' => $priceCents,
                'sale_price_cents' => $onSale ? (int) (round($priceCents * (100 - mt_rand(10, 35)) / 100 / 1000) * 1000 - 10) : null,
                'position' => $c,
            ]);

            foreach ([1, 2, 3] as $n) {
                $color->images()->create([
                    'path' => "/placeholder/tenis/{$hex}/{$n}.svg",
                    'alt' => "{$product->name} na cor {$colorName}, foto {$n}",
                    'position' => $n - 1,
                ]);
            }

            $colorSoldOut = $productSoldOut || ($c === $colorCount - 1 && $index % 5 === 0);

            foreach ($sizes as $size) {
                $color->variants()->create([
                    'size' => (string) $size,
                    'sku' => sprintf('%s-C%d-%d', $product->reference, $c + 1, $size),
                    'ean' => '789'.str_pad((string) mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT).mt_rand(0, 9),
                    'stock' => $colorSoldOut || mt_rand(1, 100) <= 18 ? 0 : mt_rand(1, 12),
                    'weight_grams' => $gender === Gender::Kids ? 600 : 1000,
                ]);
            }
        }
    }

    /** Approved reviews from fake customers; product rating is recalculated from them. */
    private function seedReviews(): void
    {
        $customers = User::factory()->count(12)->create();
        $titles = [5 => 'Perfeito!', 4 => 'Muito bom', 3 => 'Bom, mas pode melhorar', 2 => 'Esperava mais', 1 => 'Não gostei'];
        $bodies = [
            5 => 'Confortável desde o primeiro uso e muito bonito pessoalmente. Recomendo!',
            4 => 'Gostei bastante do conforto e do acabamento. Chegou antes do prazo.',
            3 => 'É confortável, mas a palmilha poderia ser mais macia para usar o dia todo.',
            2 => 'O material é bom, porém achei a forma um pouco apertada no peito do pé.',
            1 => 'Não serviu bem e achei o solado duro para caminhar longas distâncias.',
        ];

        Product::query()->orderBy('id')->each(function (Product $product, int $i) use ($customers, $titles, $bodies) {
            if ($i % 5 === 4) {
                return; // some products without reviews
            }

            foreach ($customers->shuffle()->take(mt_rand(2, 8)) as $customer) {
                $rating = [5, 5, 5, 4, 4, 4, 3, 2, 1][mt_rand(0, 8)];
                $product->reviews()->forceCreate([ // forceCreate: seed needs past created_at
                    'user_id' => $customer->id,
                    'rating' => $rating,
                    'title' => $titles[$rating],
                    'body' => $bodies[$rating],
                    'fit' => [ReviewFit::TrueToSize, ReviewFit::TrueToSize, ReviewFit::TrueToSize, ReviewFit::Small, ReviewFit::Large][mt_rand(0, 4)],
                    'status' => ReviewStatus::Approved,
                    'store_reply' => $rating <= 2 ? 'Sentimos muito! Nossa equipe entrou em contato para ajudar com a troca.' : null,
                    'created_at' => now()->subDays(mt_rand(1, 200)),
                ]);
            }

            $product->update([
                'rating_avg' => round((float) $product->reviews()->avg('rating'), 2),
                'rating_count' => $product->reviews()->count(),
            ]);
        });
    }

    /** @return array<string, string> */
    private function specs(string $category): array
    {
        return [
            'Cabedal' => $category === 'skate' ? 'Camurça sintética' : 'Tecido respirável',
            'Entressola' => in_array($category, ['corrida', 'treino'], true) ? 'Espuma de alto retorno' : 'EVA',
            'Solado' => 'Borracha antiderrapante',
            'Drop' => $category === 'corrida' ? '8 mm' : '6 mm',
            'Indicação' => match ($category) {
                'corrida' => 'Corridas de rua e treinos de 5 a 21 km',
                'treino' => 'Musculação e treinos funcionais',
                'caminhada' => 'Caminhadas diárias',
                'skate' => 'Skate e uso urbano',
                default => 'Uso diário',
            },
        ];
    }

    private function description(string $model, string $category, Gender $gender): string
    {
        $audience = $gender === Gender::Kids ? 'para os pequenos acompanharem o ritmo do dia' : 'para acompanhar o seu ritmo';

        return "<p>O {$model} foi pensado {$audience}: leve, confortável e com acabamento resistente.</p>"
            ."<p>Ideal para {$category}, tem cabedal que deixa o pé respirar, palmilha macia e solado com boa aderência no asfalto e em pisos lisos.</p>";
    }
}

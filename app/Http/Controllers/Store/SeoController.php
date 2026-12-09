<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\Catalog\GoogleShoppingFeed;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use XMLWriter;

/** sitemap.xml, robots.txt and the Google Shopping feed (docs/03 §3.12), cached for one hour. */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', 3600, function () {
            $urls = [['/', null]];
            foreach ([...array_keys(CatalogController::GENDER_PAGES), 'ofertas', 'marcas'] as $segment) {
                $urls[] = ["/{$segment}", null];
            }
            foreach (Category::query()->pluck('slug') as $slug) {
                $urls[] = ["/{$slug}", null];
            }
            foreach (Brand::query()->pluck('slug') as $slug) {
                $urls[] = ["/marca/{$slug}", null];
            }
            foreach (Product::query()->active()->get(['slug', 'updated_at']) as $product) {
                $urls[] = ["/produto/{$product->slug}", $product->updated_at?->toAtomString()];
            }
            foreach (Page::SLUGS as $slug) {
                $urls[] = ["/{$slug}", null];
            }

            $writer = new XMLWriter;
            $writer->openMemory();
            $writer->startDocument('1.0', 'UTF-8');
            $writer->startElement('urlset');
            $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
            foreach ($urls as [$path, $lastmod]) {
                $writer->startElement('url');
                $writer->writeElement('loc', url($path));
                if ($lastmod !== null) {
                    $writer->writeElement('lastmod', $lastmod);
                }
                $writer->endElement();
            }
            $writer->endElement();
            $writer->endDocument();

            return $writer->outputMemory();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (['/admin', '/conta', '/checkout', '/carrinho', '/favoritos', '/busca'] as $path) {
            $lines[] = "Disallow: {$path}";
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function googleFeed(GoogleShoppingFeed $feed): Response
    {
        $xml = Cache::remember('feeds.google', 3600, fn () => $feed->xml());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

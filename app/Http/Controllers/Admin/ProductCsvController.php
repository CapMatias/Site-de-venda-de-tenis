<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Variant;
use App\Services\Audit;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Exportar e importar produtos/estoque por SKU (docs/06). Import never creates products. */
class ProductCsvController extends Controller
{
    public function export(): StreamedResponse
    {
        $rows = Variant::query()->with('color.product')->orderBy('product_color_id')->orderBy('size')->lazy()
            ->map(fn (Variant $v) => [
                $v->sku, $v->color->product->name, $v->color->name, $v->size,
                number_format($v->color->price_cents / 100, 2, ',', ''),
                $v->color->sale_price_cents !== null ? number_format($v->color->sale_price_cents / 100, 2, ',', '') : '',
                $v->stock, $v->ean ?? '',
            ]);

        return Csv::download('produtos-'.now()->format('Y-m-d').'.csv', ['sku', 'produto', 'cor', 'tamanho', 'preco', 'preco_promocional', 'estoque', 'ean'], $rows);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $rows = Csv::read((string) $request->file('file')?->getRealPath());
        if ($rows === [] || ! array_key_exists('sku', $rows[0])) {
            return back()->with('error', 'O arquivo precisa ter a coluna "sku" (use o modelo exportado).');
        }

        $updated = 0;
        $errors = [];
        DB::transaction(function () use ($rows, $request, &$updated, &$errors) {
            foreach ($rows as $line => $row) {
                $variant = Variant::query()->with('color')->where('sku', $row['sku'] ?? '')->first();
                if ($variant === null) {
                    $errors[] = 'Linha '.($line + 2).': SKU não encontrado ('.($row['sku'] ?? '').').';

                    continue;
                }
                if (isset($row['estoque']) && $row['estoque'] !== '') {
                    if (! ctype_digit($row['estoque'])) {
                        $errors[] = 'Linha '.($line + 2).': estoque inválido.';

                        continue;
                    }
                    $delta = (int) $row['estoque'] - $variant->stock;
                    if ($delta !== 0) {
                        StockController::move($variant, $delta, 'importacao', $request->user()?->id);
                    }
                }
                $color = $variant->color;
                if (isset($row['preco']) && ($price = Csv::cents($row['preco'])) !== null) {
                    $color->price_cents = $price;
                }
                if (array_key_exists('preco_promocional', $row)) {
                    $color->sale_price_cents = Csv::cents($row['preco_promocional']);
                }
                if ($color->sale_price_cents !== null && $color->sale_price_cents >= $color->price_cents) {
                    $errors[] = 'Linha '.($line + 2).': preço promocional maior que o preço.';
                    $color->refresh();

                    continue;
                }
                Audit::save('color.updated', $color);
                $updated++;
            }
        });
        Audit::log('product.csv_import', null, [], ['rows' => count($rows), 'updated' => $updated]);

        return back()->with($errors === [] ? 'success' : 'error', "{$updated} linha(s) atualizada(s).".($errors === [] ? '' : ' '.implode(' ', array_slice($errors, 0, 5))));
    }
}

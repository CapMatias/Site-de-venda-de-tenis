<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Commercial rules read through App\Services\Settings (only keys the code actually reads). */
class SettingsController extends Controller
{
    /** key => [label, rules, kind] ; kind "money" is typed in reais and stored in cents. */
    public const FIELDS = [
        'Pagamento' => [
            'pix_discount_percent' => ['Desconto no Pix (%)', ['integer', 'min:0', 'max:30']],
            'pix_expires_minutes' => ['Validade do Pix (minutos)', ['integer', 'min:10', 'max:1440']],
            'boleto_due_days' => ['Vencimento do boleto (dias)', ['integer', 'min:1', 'max:10']],
            'max_installments_no_interest' => ['Parcelas sem juros', ['integer', 'min:1', 'max:12']],
            'min_installment_cents' => ['Parcela mínima (R$)', ['numeric', 'min:5'], 'money'],
        ],
        'Frete' => [
            'handling_days' => ['Dias de separação', ['integer', 'min:0', 'max:15']],
            'shipping_extra_cents' => ['Margem fixa por pedido (R$)', ['numeric', 'min:0'], 'money'],
            'shipping_extra_percent' => ['Margem percentual (%)', ['integer', 'min:0', 'max:100']],
            'free_shipping_min_cents' => ['Frete grátis a partir de (R$, 0 = desligado)', ['numeric', 'min:0'], 'money'],
            'free_shipping_states' => ['UFs com frete grátis (vazio = todas)', ['string', 'max:120', 'regex:/^([A-Za-z]{2}(\s*,\s*[A-Za-z]{2})*)?$/'], 'states'],
        ],
        'Loja' => [
            'max_quantity_per_item' => ['Quantidade máxima por item', ['integer', 'min:1', 'max:20']],
            'low_stock_threshold' => ['Limite de estoque baixo', ['integer', 'min:0', 'max:50']],
            'regret_days' => ['Prazo de arrependimento (dias)', ['integer', 'min:7', 'max:30']],
            'exchange_days' => ['Prazo de troca (dias)', ['integer', 'min:7', 'max:90']],
            'defect_days' => ['Prazo para defeito (dias)', ['integer', 'min:30', 'max:365']],
        ],
        'WhatsApp' => [
            'whatsapp_enabled' => ['Botão de WhatsApp ligado', ['boolean'], 'bool'],
            'whatsapp_number' => ['Número (DDI + DDD, só dígitos)', ['nullable', 'regex:/^\d{12,13}$/'], 'text'],
            'whatsapp_hours_start' => ['Atendimento começa (hora, seg. a sex.)', ['integer', 'min:0', 'max:23']],
            'whatsapp_hours_end' => ['Atendimento termina (hora)', ['integer', 'min:1', 'max:24', 'gt:whatsapp_hours_start']],
            'whatsapp_message' => ['Mensagem padrão', ['required', 'string', 'max:200'], 'text'],
            'whatsapp_message_product' => ['Mensagem no produto ({nome}, {cor}, {url})', ['required', 'string', 'max:200'], 'text'],
            'whatsapp_message_order' => ['Mensagem no pedido ({numero})', ['required', 'string', 'max:200'], 'text'],
        ],
        'Analytics (carrega só após consentimento)' => [
            'ga4_id' => ['ID do Google Analytics 4 (G-…)', ['nullable', 'regex:/^G-[A-Z0-9]{4,15}$/'], 'text'],
            'meta_pixel_id' => ['ID do Meta Pixel', ['nullable', 'regex:/^\d{6,20}$/'], 'text'],
        ],
    ];

    public function edit(Settings $settings): Response
    {
        $groups = [];
        foreach (self::FIELDS as $group => $fields) {
            foreach ($fields as $key => $field) {
                $value = $settings->get($key);
                $groups[$group][] = ['key' => $key, 'label' => $field[0], 'kind' => $field[2] ?? 'int', 'value' => match ($field[2] ?? null) {
                    'money' => ((int) $value) / 100,
                    'states' => implode(', ', (array) $value),
                    default => $value,
                }];
            }
        }

        return Inertia::render('Admin/Settings', ['groups' => $groups]);
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $fields = array_merge(...array_values(self::FIELDS));
        $data = $request->validate(array_map(fn (array $f) => [in_array($f[2] ?? null, ['states', 'text'], true) ? 'nullable' : 'required', ...$f[1]], $fields));

        $before = $after = [];
        foreach ($fields as $key => $field) {
            $value = match ($field[2] ?? null) {
                'money' => (int) round((float) $data[$key] * 100),
                'states' => array_values(array_filter(array_map(fn ($uf) => strtoupper(trim($uf)), explode(',', (string) $data[$key])))),
                'bool' => (bool) $data[$key],
                'text' => filled($data[$key]) ? trim((string) $data[$key]) : null,
                default => (int) $data[$key],
            };
            if ($value !== $settings->get($key)) {
                $before[$key] = $settings->get($key);
                $after[$key] = $value;
                $settings->set($key, $value);
            }
        }
        if ($after !== []) {
            Audit::log('settings.updated', null, $before, $after);
        }

        return back()->with('success', 'Configurações salvas.');
    }
}

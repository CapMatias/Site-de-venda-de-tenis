<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Mail\ContactMail;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Institutional pages and the contact form (docs/03 §3.11). */
class PageController extends Controller
{
    public function show(string $page): Response
    {
        $model = Page::query()->where('slug', $page)->firstOrFail();
        $body = strtr($model->body, $this->tokens());

        return Inertia::render('Store/Page', [
            'page' => [
                'slug' => $model->slug,
                'title' => $model->title,
                'description' => strtr((string) $model->seo_description, $this->tokens()),
                'body' => $body,
            ],
            'canonical' => url("/{$model->slug}"),
            'faq' => $model->slug === 'faq' ? $this->faq($body) : null,
        ]);
    }

    public function contact(ContactRequest $request): RedirectResponse
    {
        // Honeypot: bots fill the hidden field; they get the same answer and nothing is sent.
        if (blank($request->input('website'))) {
            ContactMail::deliver($request->safe()->only(['name', 'email', 'order', 'message']));
        }

        return back()->with('success', 'Mensagem enviada! Respondemos em até 1 dia útil.');
    }

    /** @return array<string, string> */
    private function tokens(): array
    {
        return array_map('e', [
            '{loja}' => (string) config('brand.name'),
            '{empresa}' => (string) config('brand.legal.company_name'),
            '{cnpj}' => (string) config('brand.legal.cnpj'),
            '{endereco}' => (string) config('brand.legal.address'),
            '{email}' => (string) config('brand.contact.email'),
            '{arrependimento}' => (string) config('store.regret_days'),
            '{troca}' => (string) config('store.exchange_days'),
            '{defeito}' => (string) config('store.defect_days'),
        ]);
    }

    /**
     * FAQPage JSON-LD from the editor content: each <h2> is a question, the text until the next <h2> its answer.
     *
     * @return list<array{q: string, a: string}>
     */
    private function faq(string $body): array
    {
        preg_match_all('#<h2>(.*?)</h2>(.*?)(?=<h2>|$)#s', $body, $matches, PREG_SET_ORDER);

        return array_values(array_filter(array_map(fn (array $m) => [
            'q' => trim(html_entity_decode(strip_tags($m[1]))),
            'a' => trim(html_entity_decode(strip_tags($m[2]))),
        ], $matches), fn (array $item) => $item['q'] !== '' && $item['a'] !== ''));
    }
}

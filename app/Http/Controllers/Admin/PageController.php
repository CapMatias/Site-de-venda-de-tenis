<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Audit;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Text of the institutional pages (docs/03 §3.11). */
class PageController extends Controller
{
    public function edit(?Page $page = null): Response
    {
        $pages = Page::query()->orderBy('id')->get(['id', 'slug', 'title', 'seo_description', 'body', 'updated_at']);

        return Inertia::render('Admin/Pages', [
            'pages' => $pages->map(fn (Page $p) => ['slug' => $p->slug, 'title' => $p->title, 'updated' => $p->updated_at?->format('d/m/Y H:i')]),
            'current' => ($page ?? $pages->first())?->only(['slug', 'title', 'seo_description', 'body']),
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:100000'],
        ]);
        $body = HtmlSanitizer::clean($data['body']);
        if ($body === null) {
            return back()->withErrors(['body' => 'O texto da página não pode ficar vazio.']);
        }

        $page->fill([...$data, 'body' => $body]);
        Audit::save('page.updated', $page);

        return back()->with('success', 'Página salva.');
    }
}

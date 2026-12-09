<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Institutional page editable in the admin panel (docs/03 §3.11). */
class Page extends Model
{
    /** Fixed set: the footer links to these, so the admin edits text but never creates or deletes pages. */
    public const SLUGS = ['sobre', 'como-comprar', 'formas-de-pagamento', 'frete-e-entrega', 'trocas-e-devolucoes', 'privacidade', 'cookies', 'termos', 'faq', 'contato'];

    protected $fillable = ['slug', 'title', 'seo_description', 'body'];
}

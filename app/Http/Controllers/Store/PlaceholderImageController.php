<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * Original SVG placeholders for seeded products and banners until real photos exist.
 * Never use photos from other stores (docs/07 "Imagens").
 */
class PlaceholderImageController extends Controller
{
    public function shoe(string $hex, int $shot): Response
    {
        $color = '#'.strtoupper($hex);
        $transform = match ($shot) {
            2 => 'translate(400 0) scale(-1 1)',
            3 => 'translate(-120 -110) scale(1.5)',
            default => '',
        };
        $bg = $shot === 3 ? '#ECEEF0' : '#F6F7F8';

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" role="img" aria-label="Tênis">
  <rect width="400" height="400" fill="{$bg}"/>
  <g transform="{$transform}">
    <ellipse cx="205" cy="292" rx="150" ry="10" fill="#000" opacity=".08"/>
    <path d="M58 262 L352 262 Q356 286 330 288 L74 288 Q52 286 58 262 Z" fill="#FFFFFF" stroke="#D5D9DE" stroke-width="3"/>
    <path d="M60 262 C56 226 74 206 116 200 L176 190 C198 160 222 142 252 146 C276 150 292 178 312 204 C336 220 352 236 352 262 Z" fill="{$color}" stroke="#15181C" stroke-opacity=".25" stroke-width="3"/>
    <path d="M196 184 L214 214 M212 172 L232 204 M228 162 L250 194" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round" opacity=".85"/>
    <path d="M86 236 C140 228 210 226 300 232" stroke="#FFFFFF" stroke-width="5" fill="none" opacity=".5"/>
    <circle cx="300" cy="214" r="7" fill="#FFFFFF" opacity=".6"/>
  </g>
</svg>
SVG;

        return $this->svg($svg);
    }

    public function banner(string $hex, string $format): Response
    {
        $color = '#'.strtoupper($hex);
        [$w, $h] = $format === 'mobile' ? [800, 1000] : [1600, 600];
        $r = min($w, $h);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$w} {$h}" role="img" aria-label="Banner">
  <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$color}"/><stop offset="1" stop-color="#15181C"/></linearGradient></defs>
  <rect width="{$w}" height="{$h}" fill="url(#g)"/>
  <circle cx="{$w}" cy="0" r="{$r}" fill="#FFFFFF" opacity=".08"/>
  <circle cx="0" cy="{$h}" r="{$r}" fill="#FFFFFF" opacity=".05"/>
</svg>
SVG;

        return $this->svg($svg);
    }

    private function svg(string $svg): Response
    {
        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}

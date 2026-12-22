<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /skin-analysis/result',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $staticPages = [
            ['route' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['route' => route('products.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
            ['route' => route('quiz.show'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['route' => route('pages.story'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['route' => route('pages.contact'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['route' => route('pages.faq'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['route' => route('pages.shipping'), 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['route' => route('pages.returns'), 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['route' => route('pages.privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['route' => route('pages.terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
        ];

        $products = Product::query()->active()->orderBy('sort_order')->orderBy('id')->get(['slug', 'updated_at']);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('seo.sitemap', [
            'staticPages' => $staticPages,
            'products' => $products,
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

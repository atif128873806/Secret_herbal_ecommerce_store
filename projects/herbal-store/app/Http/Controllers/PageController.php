<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * The letter is written in admin. Until it is, sample stores show where it will go and a
     * store with real products shows nothing.
     */
    public function story(): View
    {
        $note = trim((string) Setting::get('story_note'));

        return view('pages.story', [
            'paragraphs' => preg_split('/\R{2,}/', $note, -1, PREG_SPLIT_NO_EMPTY),
            'showSampleNote' => $note === '' && $this->hasSampleProducts(),
            'hasIngredients' => Ingredient::forStorefront()->isNotEmpty(),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', $this->sharedData());
    }

    public function faq(): View
    {
        return view('pages.faq', $this->sharedData() + [
            'hasSamples' => $this->hasSampleProducts(),
        ]);
    }

    public function shipping(): View
    {
        return view('pages.shipping', $this->sharedData());
    }

    public function returns(): View
    {
        return view('pages.returns', $this->sharedData());
    }

    public function privacy(): View
    {
        return view('pages.privacy', $this->sharedData());
    }

    public function terms(): View
    {
        return view('pages.terms', $this->sharedData());
    }

    private function hasSampleProducts(): bool
    {
        return Product::query()->active()->where('is_demo', true)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function sharedData(): array
    {
        return [
            'contact' => Setting::contact(),
            'whatsappUrl' => Setting::whatsappUrl(),
            'deliveryFee' => Setting::deliveryFee(),
            'freeDeliveryThreshold' => Setting::freeDeliveryThreshold(),
        ];
    }
}

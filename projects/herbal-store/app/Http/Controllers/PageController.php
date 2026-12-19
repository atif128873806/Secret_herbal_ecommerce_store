<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\View\View;

class PageController extends Controller
{
    public function contact(): View
    {
        return view('pages.contact', $this->sharedData());
    }

    public function faq(): View
    {
        return view('pages.faq', $this->sharedData());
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

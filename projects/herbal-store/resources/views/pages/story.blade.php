@extends('layouts.storefront')

@section('title', 'Our story')
@section('meta_description', 'How Secret Herbals by Shazia Saeed works: simple routines, plainly explained ingredients, help choosing, and a call before every delivery.')
@section('body-class', 'story-page')

@php
    // Each chapter describes something the shop already does.
    $chapters = [
        [
            'stage' => 'seed', 'image' => 'routine', 'title' => 'Start with four steps',
            'text' => 'Cleanse, treat, moisturize, protect. Our shop is arranged around that order, so you can see what comes next and skip what you do not need.',
            'link' => ['Shop all products', route('products.index')],
        ],
        [
            'stage' => 'sprout', 'image' => 'label', 'title' => 'Say what things are',
            'text' => 'Names like mandelic acid can sound harder than they are. We explain where an ingredient comes from and how to use it carefully, in plain words.',
            'link' => $hasIngredients ? ['Meet the ingredients', route('home').'#ingredients'] : null,
        ],
        [
            'stage' => 'leaves', 'image' => 'mirror', 'title' => 'Help you choose',
            'text' => 'A few questions about your skin or hair lead to a morning and evening routine. It is cosmetic guidance, not a medical diagnosis.',
            'link' => ['Take the skin analysis', route('quiz.show')],
        ],
        [
            'stage' => 'flower', 'image' => 'door', 'title' => 'Bring it to your door',
            'text' => 'We call to confirm your order and agree a delivery date. You pay in cash when the parcel is in your hands.',
            'link' => ['How delivery works', route('pages.shipping')],
        ],
    ];
@endphp

@section('content')
    <section class="story-hero">
        @include('partials.art.story-bench')
        <div class="story-hero-copy">
            <h1>Care that fits an ordinary day</h1>
            <p>Secret Herbals by Shazia Saeed is skin and hair care for the routine you will actually keep.</p>
        </div>
    </section>

    <section class="story-path page-shell" aria-label="How we work" data-story-path>
        <div class="story-stem" aria-hidden="true"><span class="story-stem-line"></span><span class="story-bud"></span></div>
        @foreach ($chapters as $chapter)
            <article class="story-chapter" data-story-chapter>
                <div class="story-art-wrap" data-grow>
                    <div class="story-art"><img src="{{ \App\Support\PublicImage::url('images/story/'.$chapter['image'].'.svg') }}" alt="" width="420" height="540" loading="lazy"></div>
                </div>
                <div class="story-node" aria-hidden="true">@include('partials.story-stage', ['stage' => $chapter['stage']])</div>
                <div class="story-copy">
                    <h2>{{ $chapter['title'] }}</h2>
                    <p>{{ $chapter['text'] }}</p>
                    @if ($chapter['link'])
                        <a class="text-link" href="{{ $chapter['link'][1] }}">{{ $chapter['link'][0] }}</a>
                    @endif
                </div>
            </article>
        @endforeach
    </section>

    @if ($paragraphs || $showSampleNote)
        <section class="story-letter-section" aria-labelledby="story-letter-heading">
            <div class="story-letter" data-reveal>
                <h2 id="story-letter-heading">A letter from Shazia</h2>
                @forelse ($paragraphs as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @empty
                    <p>This space is for Shazia's own words: how Secret Herbals began, what matters when a product is made, and what customers can expect.</p>
                    <p class="story-letter-note">Demo preview: the real letter will replace this text before launch.</p>
                @endforelse
                <div class="story-letter-sign">
                    <span class="story-seal"><img src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-mark.svg') }}" alt="" width="181" height="248" loading="lazy"></span>
                    <p><strong>Shazia Saeed</strong><br>Secret Herbals</p>
                </div>
            </div>
        </section>
    @endif

    <section class="story-end page-shell" data-reveal>
        <h2>Find where to begin</h2>
        <div class="story-end-actions">
            <a class="button button-primary button-large" href="{{ route('quiz.show') }}">Take the skin analysis</a>
            <a class="button button-quiet button-large" href="{{ route('products.index') }}">Browse the shop</a>
        </div>
    </section>
@endsection

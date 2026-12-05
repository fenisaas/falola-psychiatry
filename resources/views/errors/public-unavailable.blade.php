@extends('layouts.app')

@section('title', 'Page temporarily unavailable | Falola Psychiatry Practice')

@section('content')
    <section class="bg-brand-ivory px-5 py-16 sm:px-8 sm:py-24 lg:py-28">
        <div class="mx-auto max-w-3xl text-center">
            <h1 class="text-balance font-serif text-4xl font-normal leading-tight tracking-[-0.035em] text-brand-green sm:text-6xl">
                This page is temporarily unavailable
            </h1>
            <p class="mx-auto mt-5 max-w-lg text-base leading-7 text-slate-700 sm:text-lg">
                Please try again shortly. You can check the Contact page for ways to reach the practice.
            </p>
            <div class="mt-8 flex justify-center">
                <x-site.button-link :href="route('contact')" icon="phone">
                    Contact the Practice
                </x-site.button-link>
            </div>
        </div>
    </section>
@endsection

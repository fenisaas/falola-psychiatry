@extends('admin.auth.layout')

@section('title', 'Administrator sign in')

@section('content')
    <form class="grid gap-4" method="POST" action="{{ route('admin.login.store') }}">
        @csrf
        <x-admin.field name="email" label="Email address" type="email" autocomplete="username" maxlength="254" required />
        <x-admin.field name="password" label="Password" type="password" autocomplete="current-password" required />
        <x-admin.button type="submit" class="min-h-11">Sign in</x-admin.button>
    </form>
    <a href="{{ route('admin.password.request') }}" class="mt-4 inline-flex text-sm font-semibold text-admin-forest hover:underline">Forgot your password?</a>
@endsection

@section('footer')
    <a href="{{ route('home') }}" class="text-sm font-semibold text-admin-forest hover:underline">Return to website</a>
@endsection

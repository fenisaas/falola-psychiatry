@extends('admin.layout')

@section('title', 'Add Administrator')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Admin Users', 'href' => route('admin.administrators.index')], ['label' => 'Add Administrator']]" />
    <x-admin.page-heading title="Add Administrator" />
    <x-admin.card class="max-w-xl">
        <form method="POST" action="{{ route('admin.administrators.store') }}" class="grid gap-4">
            @csrf
            <x-admin.field name="name" label="Display name" maxlength="120" required />
            <x-admin.field name="email" label="Email address" type="email" maxlength="254" autocomplete="off" required />
            <x-admin.field name="role" label="Role" element="select" hint="Owners can manage administrators, sensitive settings and activity logs. Editors can manage website content.">
                <option value="editor" @selected(old('role', 'editor') === 'editor')>Editor</option>
                <option value="owner" @selected(old('role') === 'owner')>Owner</option>
            </x-admin.field>
            <x-admin.field name="password" label="Temporary password" type="password" hint="Use at least 15 characters. The administrator must choose a new password at first sign-in." minlength="15" autocomplete="new-password" required />
            <x-admin.field name="password_confirmation" label="Confirm temporary password" type="password" autocomplete="new-password" required />
            <div class="flex flex-wrap gap-2">
                <x-admin.button type="submit">Create administrator</x-admin.button>
                <x-admin.button variant="outline" :href="route('admin.administrators.index')">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection

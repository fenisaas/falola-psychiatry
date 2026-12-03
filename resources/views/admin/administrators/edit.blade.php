@extends('admin.layout')

@section('title', 'Edit Administrator Access')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Admin Users', 'href' => route('admin.administrators.index')], ['label' => 'Edit Access']]" />
    <x-admin.page-heading title="Edit Administrator Access" />
    <x-admin.card class="max-w-xl" :title="$administrator->name" :description="$administrator->email">
        <form method="POST" action="{{ route('admin.administrators.update', $administrator) }}" class="grid gap-4">
            @csrf
            @method('PATCH')
            <x-admin.field name="role" label="Role" element="select">
                <option value="owner" @selected(old('role', $administrator->role->value) === 'owner')>Owner</option>
                <option value="editor" @selected(old('role', $administrator->role->value) === 'editor')>Editor</option>
            </x-admin.field>
            <x-admin.field name="active" label="Account access" element="select" hint="Access changes end the administrator’s current sessions.">
                <option value="1" @selected((string) old('active', (int) $administrator->active) === '1')>Active</option>
                <option value="0" @selected((string) old('active', (int) $administrator->active) === '0')>Inactive</option>
            </x-admin.field>
            <div class="flex flex-wrap gap-2">
                <x-admin.button type="submit">Save access</x-admin.button>
                <x-admin.button variant="outline" :href="route('admin.administrators.index')">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection

@extends('admin.layout')

@section('title', 'Admin Users')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Admin Users']]" />
    <x-admin.page-heading title="Admin Users" description="Manage who can access the website administration area.">
        <x-admin.button icon="plus" :href="route('admin.administrators.create')">Add administrator</x-admin.button>
    </x-admin.page-heading>

    <x-admin.card>
        <x-admin.table caption="Administrator accounts">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-3 py-3">Administrator</th>
                    <th scope="col" class="px-3 py-3">Role</th>
                    <th scope="col" class="px-3 py-3">Access</th>
                    <th scope="col" class="px-3 py-3">Two-factor</th>
                    <th scope="col" class="px-3 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($administrators as $person)
                <tr>
                    <td class="px-3 py-3">
                        <p class="font-bold">{{ $person->name }}</p>
                        <p class="break-all text-xs text-admin-muted">{{ $person->email }}</p>
                    </td>
                    <td class="px-3 py-3">{{ $person->role->label() }}</td>
                    <td class="px-3 py-3">
                        @if (!$person->active)
                            <x-admin.status>Inactive</x-admin.status>
                        @elseif ($person->must_change_password)
                            <x-admin.status tone="pending">Activation pending</x-admin.status>
                        @else
                            <x-admin.status tone="success">Active</x-admin.status>
                        @endif
                    </td>
                    <td class="px-3 py-3">{{ $person->two_factor_secret !== null ? 'Enabled' : 'Off' }}</td>
                    <td class="px-3 py-3 text-right">
                        <x-admin.button variant="outline" :href="route('admin.administrators.edit', $person)" :aria-label="'Edit access for '.$person->name">Edit access</x-admin.button>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <x-admin.pagination :paginator="$administrators" />
    </x-admin.card>
@endsection

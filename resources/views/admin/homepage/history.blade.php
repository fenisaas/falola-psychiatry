@extends('admin.layout')

@section('title', 'Homepage Revision History')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Homepage', 'href' => route('admin.homepage.edit')], ['label' => 'Revision History']]" />
    <x-admin.page-heading title="Revision History" description="Review homepage revisions and restore an earlier version as a new draft.">
        <x-admin.button variant="outline" :href="route('admin.homepage.edit')">Back to editor</x-admin.button>
    </x-admin.page-heading>

    @if ($errors->any())
        <x-admin.alert class="mb-4" tone="error">{{ $errors->first() }}</x-admin.alert>
    @endif

    <x-admin.card>
        <x-admin.table caption="Homepage revisions">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-3 py-3">Revision</th>
                    <th scope="col" class="px-3 py-3">Status</th>
                    <th scope="col" class="px-3 py-3">Created by</th>
                    <th scope="col" class="px-3 py-3">Created</th>
                    <th scope="col" class="px-3 py-3">Published</th>
                    <th scope="col" class="px-3 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>

            @foreach ($revisions as $revision)
                <tr>
                    <td class="px-3 py-3 font-bold">Revision {{ $revision->number }}</td>
                    <td class="px-3 py-3"><x-admin.status :tone="match ($revision->status) { 'published' => 'success', 'draft' => 'pending', default => 'neutral' }">{{ ucfirst($revision->status) }}</x-admin.status></td>
                    <td class="px-3 py-3">{{ $revision->creator?->name ?? 'Command line' }}</td>
                    <td class="px-3 py-3">{{ $revision->created_at->copy()->timezone(config('admin.timezone'))->format('M j, Y, g:i A T') }}</td>
                    <td class="px-3 py-3">{{ $revision->published_at?->copy()->timezone(config('admin.timezone'))->format('M j, Y, g:i A T') ?? '—' }}</td>
                    <td class="px-3 py-3">
                        <div class="flex flex-wrap justify-end gap-2">
                            <x-admin.button variant="outline" :href="route('admin.homepage.preview', ['revision' => $revision->id])" target="_blank" rel="noopener noreferrer">Preview</x-admin.button>
                            <form method="POST" action="{{ route('admin.homepage.restore', $revision) }}" x-data @submit="if (!window.confirm('Restore this revision as a new draft? Any current draft will move into revision history.')) $event.preventDefault()">
                                @csrf
                                <input type="hidden" name="version" value="{{ $currentVersion }}">
                                <x-admin.button type="submit" variant="outline">Restore as draft</x-admin.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <x-admin.pagination :paginator="$revisions" />
    </x-admin.card>
@endsection

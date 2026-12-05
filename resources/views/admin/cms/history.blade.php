@extends('admin.layout')

@section('title', $pageTitle.' Revision History')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => $pageTitle, 'href' => route($editorRoute.'.edit', $routeParameters)], ['label' => 'Revision History']]" />
    <x-admin.page-heading title="Revision History" description="Review earlier revisions and restore one as a new draft.">
        <x-admin.button variant="outline" :href="route($editorRoute.'.edit', $routeParameters)">Back to editor</x-admin.button>
    </x-admin.page-heading>

    @if ($editor === 'contact-information')
        <x-admin.alert class="mb-4">Review the telephone and office address when restoring an older revision. Restoring creates a private draft.</x-admin.alert>
    @endif

    @if ($errors->any())
        <x-admin.alert class="mb-4" tone="error">{{ $errors->first() }}</x-admin.alert>
    @endif

    <x-admin.card>
        <x-admin.table :caption="$pageTitle.' revisions'">
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-3 py-3">Revision</th>
                    <th scope="col" class="px-3 py-3">Status</th>
                    <th scope="col" class="px-3 py-3">Created by</th>
                    <th scope="col" class="px-3 py-3">Created</th>
                    <th scope="col" class="px-3 py-3">Published</th>
                    @isset($settingsSummaries)
                        <th scope="col" class="px-3 py-3">Changes</th>
                    @endisset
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
                    @isset($settingsSummaries)
                        <td class="px-3 py-3 text-sm text-admin-muted">{{ $settingsSummaries[$revision->id] }}</td>
                    @endisset
                    <td class="px-3 py-3">
                        <div class="flex flex-wrap justify-end gap-2">
                            <x-admin.button variant="outline" :href="route($editorRoute.'.preview', $routeParameters + ['revision' => $revision->id, 'history' => 1])" target="_blank" rel="noopener noreferrer">Preview</x-admin.button>
                            @if ($editor === 'appointment-integration')
                                <x-admin.button variant="outline" :href="route($editorRoute.'.preview', ['revision' => $revision->id, 'section' => 'portal'])" target="_blank" rel="noopener noreferrer">Portal Preview</x-admin.button>
                            @endif
                            <form method="POST" action="{{ route($editorRoute.'.restore', $routeParameters + ['revision' => $revision->id]) }}" x-data @submit="if (!window.confirm('Restore this revision as a new draft? Any current draft will move into revision history.')) $event.preventDefault()">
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

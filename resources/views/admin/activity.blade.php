@extends('admin.layout')

@section('title', 'Activity Logs')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Activity Logs']]" />
    <x-admin.page-heading title="Activity Logs" description="Review website changes and administrator account activity." />

    <x-admin.card>
        @if ($activities->isEmpty())
            <x-admin.empty-state title="No activity recorded" description="Website and administrator changes will appear here." />
        @else
            <x-admin.table caption="Website administration activity">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-3 py-3">Area</th>
                        <th scope="col" class="px-3 py-3">Action</th>
                        <th scope="col" class="px-3 py-3">Performed by</th>
                        <th scope="col" class="px-3 py-3">Date and time</th>
                        <th scope="col" class="px-3 py-3">Publication status</th>
                    </tr>
                </x-slot:head>
                @foreach ($activities as $activity)
                    @php($occurred = $activity->created_at->copy()->timezone(config('admin.timezone')))
                    <tr>
                        <td class="px-3 py-3 font-bold">{{ $activity->subject }}</td>
                        <td class="px-3 py-3">{{ $activity->action }}</td>
                        <td class="px-3 py-3">{{ $activity->actor_name }}</td>
                        <td class="px-3 py-3 text-nowrap text-admin-muted">
                            <time datetime="{{ $occurred->toIso8601String() }}">{{ $occurred->format('M j, Y, g:i A T') }}</time>
                        </td>
                        <td class="px-3 py-3">
                            @if ($activity->publication_status)
                                <x-admin.status :tone="$activity->publication_status === 'published' ? 'success' : 'pending'">{{ ucfirst($activity->publication_status) }}</x-admin.status>
                            @else
                                <span aria-label="No publication status">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <x-admin.pagination :paginator="$activities" />
        @endif
    </x-admin.card>
@endsection

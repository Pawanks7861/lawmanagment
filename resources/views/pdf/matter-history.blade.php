@extends('pdf.layout')

@section('content')
    <div class="section">
        <strong>{{ $matter->title }}</strong> ({{ $matter->matter_number }})<br>
        Client: {{ $matter->client?->name ?? '—' }} &middot; Status: {{ $matter->status }}
    </div>
    <table class="data">
        <thead>
            <tr>
                <th>When</th>
                <th>Event</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            @forelse($events as $event)
                <tr>
                    <td>{{ $fmt::datetime($event->occurred_at ?? $event->created_at) }}</td>
                    <td>{{ $event->title ?? $event->event_type }}</td>
                    <td>{{ $event->description }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No timeline events recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
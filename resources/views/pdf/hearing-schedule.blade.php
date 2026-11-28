@extends('pdf.layout')

@section('content')
    <div class="section">
        Period: {{ $fmt::date($from) }} — {{ $fmt::date($to) }}
    </div>
    <table class="data">
        <thead>
            <tr>
                <th>Date / time</th>
                <th>Matter</th>
                <th>Court</th>
                <th>Advocate</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hearings as $hearing)
                <tr>
                    <td>{{ $fmt::datetime($hearing->scheduled_at) }}</td>
                    <td>{{ $hearing->matter?->title ?? '—' }}</td>
                    <td>{{ $hearing->court?->name ?? '—' }}</td>
                    <td>{{ $hearing->assignedAdvocate?->name ?? '—' }}</td>
                    <td>{{ $hearing->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No hearings in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
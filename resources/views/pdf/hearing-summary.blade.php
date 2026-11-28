@extends('pdf.layout')

@section('content')
    <table class="data">
        <tr><th style="width: 140px;">Scheduled</th><td>{{ $fmt::datetime($hearing->scheduled_at) }}</td></tr>
        <tr><th>Matter</th><td>{{ $hearing->matter?->title ?? '—' }} ({{ $hearing->matter?->matter_number }})</td></tr>
        <tr><th>Court</th><td>{{ $hearing->court?->name ?? '—' }}</td></tr>
        <tr><th>Bench / room</th><td>{{ trim(($hearing->bench ?? '').' '.($hearing->courtroom ?? '')) ?: '—' }}</td></tr>
        <tr><th>Advocate</th><td>{{ $hearing->assignedAdvocate?->name ?? '—' }}</td></tr>
        <tr><th>Status</th><td>{{ $hearing->status }}</td></tr>
        <tr><th>Preparation</th><td>{{ $hearing->preparation_status ?? '—' }}</td></tr>
        <tr><th>Purpose</th><td>{{ $hearing->purpose ?? '—' }}</td></tr>
        <tr><th>Notes</th><td>{{ $hearing->notes ?? $hearing->remarks ?? '—' }}</td></tr>
    </table>

    @if($hearing->outcomes->isNotEmpty())
        <div class="report-title" style="font-size: 12px;">Outcomes</div>
        <table class="data">
            @foreach($hearing->outcomes as $outcome)
                <tr>
                    <td>{{ $fmt::datetime($outcome->created_at) }}</td>
                    <td>{{ $outcome->summary ?? $outcome->outcome ?? 'Outcome' }}</td>
                </tr>
            @endforeach
        </table>
    @endif
@endsection
@extends('pdf.layout')

@section('content')
    <div class="section">
        Diary date: {{ $diaryDate }}
        <br>
        <small>Item numbers and times appear only when recorded. Unverified court updates are never auto-confirmed.</small>
    </div>
    <table class="data">
        <thead>
            <tr>
                <th>Time</th>
                <th>Court / CR</th>
                <th>Case</th>
                <th>Item</th>
                <th>Purpose</th>
                <th>Advocate</th>
                <th>Prep</th>
                <th>Outcome / next</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hearings as $hearing)
                @php
                    $outcome = $hearing->outcomes->sortByDesc('id')->first();
                    $prep = $hearing->preparation_status instanceof \BackedEnum
                        ? $hearing->preparation_status->value
                        : $hearing->preparation_status;
                @endphp
                <tr>
                    <td>{{ $hearing->hearing_time ?: '—' }}</td>
                    <td>
                        {{ $hearing->court?->name ?? '—' }}
                        @if($hearing->courtroom)
                            <br>CR {{ $hearing->courtroom }}
                        @endif
                    </td>
                    <td>
                        {{ $hearing->courtCase?->case_number ?? $hearing->matter?->matter_number ?? '—' }}
                        <br>
                        <small>{{ $hearing->courtCase?->title ?: ($hearing->matter?->title ?: $hearing->title) }}</small>
                    </td>
                    <td>{{ $hearing->item_number ?: '—' }}</td>
                    <td>{{ $hearing->purpose ?: $hearing->title ?: '—' }}</td>
                    <td>{{ $hearing->assignedAdvocate?->name ?? '—' }}</td>
                    <td>{{ $prep ?: '—' }}</td>
                    <td>
                        {{ $outcome?->outcome ?: '—' }}
                        @if($outcome?->next_hearing_date)
                            <br><small>Next: {{ $fmt::date($outcome->next_hearing_date) }}</small>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">No hearings scheduled for this date.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection

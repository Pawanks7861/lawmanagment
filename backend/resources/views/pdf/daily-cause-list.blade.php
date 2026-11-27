@extends('pdf.layout')

@section('content')
    <div class="section">List date: <strong>{{ $fmt::date(\Illuminate\Support\Carbon::parse($listDate)) }}</strong></div>
    <table class="data">
        <thead>
            <tr>
                <th>#</th>
                <th>Court</th>
                <th>Item</th>
                <th>Case</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $entry)
                <tr>
                    <td>{{ $entry['serial'] ?? ($index + 1) }}</td>
                    <td>{{ $entry['court'] ?? '—' }}</td>
                    <td>{{ $entry['item'] ?? '—' }}</td>
                    <td>{{ $entry['case_number'] ?? '—' }}</td>
                    <td>{{ $entry['remarks'] ?? '' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No entries for this date.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
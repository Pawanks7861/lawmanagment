@extends('pdf.layout')

@section('content')
    <div class="section">
        <div class="label">Matter</div>
        <strong>{{ $matter->title }}</strong> ({{ $matter->matter_number }})<br>
        Client: {{ $matter->client?->name ?? '—' }}
    </div>
    <table class="data">
        <tr><th style="width: 140px;">Case number</th><td>{{ $courtCase->case_number ?? '—' }}</td></tr>
        <tr><th>CNR</th><td>{{ $courtCase->cnr_number ?? '—' }}</td></tr>
        <tr><th>Court</th><td>{{ $courtCase->court?->name ?? '—' }}</td></tr>
        <tr><th>Status</th><td>{{ $courtCase->status ?? '—' }}</td></tr>
        <tr><th>Filing date</th><td>{{ $fmt::date($courtCase->filing_date) }}</td></tr>
        <tr><th>Case type</th><td>{{ $courtCase->case_type ?? '—' }}</td></tr>
    </table>
@endsection
@extends('pdf.layout')

@section('content')
    <div class="section">
        <div class="label">Received from</div>
        <strong>{{ $payment->client?->name ?? '—' }}</strong>
    </div>
    <table class="data">
        <tr><th>Receipt #</th><td>{{ $payment->receipt_number ?? $payment->payment_number }}</td></tr>
        <tr><th>Payment date</th><td>{{ $fmt::date($payment->payment_date) }}</td></tr>
        <tr><th>Method</th><td>{{ $payment->payment_method ?? '—' }}</td></tr>
        <tr><th>Reference</th><td>{{ $payment->reference ?? '—' }}</td></tr>
        <tr><th class="gold">Amount</th><td class="gold">{{ $fmt::inr((string) $payment->amount) }}</td></tr>
        <tr><th>Recorded by</th><td>{{ $payment->recordedBy?->name ?? '—' }}</td></tr>
    </table>

    @if($payment->allocations->isNotEmpty())
        <div class="report-title" style="font-size: 12px;">Allocations</div>
        <table class="data">
            <thead><tr><th>Invoice</th><th style="text-align: right;">Amount</th></tr></thead>
            <tbody>
                @foreach($payment->allocations as $allocation)
                    <tr>
                        <td>{{ $allocation->invoice?->invoice_number ?? '—' }}</td>
                        <td style="text-align: right;">{{ $fmt::inr((string) $allocation->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
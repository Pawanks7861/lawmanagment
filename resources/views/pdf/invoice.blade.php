@extends('pdf.layout')

@section('content')
    <div class="section">
        <div class="label">Bill to</div>
        <strong>{{ $invoice->client?->name ?? '—' }}</strong><br>
        Invoice # {{ $invoice->invoice_number }}<br>
        Date: {{ $fmt::date($invoice->invoice_date) }}
        @if($invoice->due_date) &middot; Due: {{ $fmt::date($invoice->due_date) }}@endif
    </div>

    @if($invoice->matter)
        <div class="section">Matter: {{ $invoice->matter->title }} ({{ $invoice->matter->matter_number }})</div>
    @endif

    <table class="data">
        <thead>
            <tr>
                <th>Description</th>
                <th style="width: 80px; text-align: right;">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td style="text-align: right;">{{ $fmt::inr((string) $item->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div>Subtotal: {{ $fmt::inr((string) $invoice->subtotal) }}</div>
        @if((float) $invoice->discount_amount > 0)
            <div>Discount: {{ $fmt::inr((string) $invoice->discount_amount) }}</div>
        @endif
        @if((float) $invoice->tax_amount > 0)
            <div>Tax: {{ $fmt::inr((string) $invoice->tax_amount) }}</div>
        @endif
        <div class="gold">Total: {{ $fmt::inr((string) $invoice->total_amount) }}</div>
        <div>Outstanding: {{ $fmt::inr((string) $invoice->outstanding_amount) }}</div>
    </div>

    @if($invoice->notes)
        <div class="section" style="margin-top: 16px;"><span class="label">Notes</span><br>{{ $invoice->notes }}</div>
    @endif
@endsection
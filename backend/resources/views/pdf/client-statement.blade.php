@extends('pdf.layout')

@section('content')
    <div class="section">
        <strong>{{ $client->name }}</strong> ({{ $client->client_number }})<br>
        {{ $client->email }} {{ $client->mobile }}
    </div>

    <div class="report-title" style="font-size: 12px;">Invoices</div>
    <table class="data">
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th style="text-align: right;">Total</th>
                <th style="text-align: right;">Outstanding</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->invoice_number }}</td>
                    <td>{{ $fmt::date($invoice->invoice_date) }}</td>
                    <td style="text-align: right;">{{ $fmt::inr((string) $invoice->total_amount) }}</td>
                    <td style="text-align: right;">{{ $fmt::inr((string) $invoice->outstanding_amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="report-title" style="font-size: 12px; margin-top: 16px;">Payments</div>
    <table class="data">
        <thead>
            <tr>
                <th>Receipt</th>
                <th>Date</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payments as $payment)
                <tr>
                    <td>{{ $payment->receipt_number ?? $payment->payment_number }}</td>
                    <td>{{ $fmt::date($payment->payment_date) }}</td>
                    <td style="text-align: right;">{{ $fmt::inr((string) $payment->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
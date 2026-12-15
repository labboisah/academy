<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 34px; }
        body { color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        .heading td { vertical-align: middle; }
        .identity { width: 60%; }
        .logo { float: left; height: 58px; margin-right: 14px; width: 74px; }
        .academy { color: #011f5b; font-size: 18px; font-weight: bold; margin: 8px 0 4px; }
        .muted { color: #64748b; }
        .meta { text-align: right; }
        .label { color: #64748b; font-size: 9px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .invoice-title { color: #011f5b; font-size: 23px; font-weight: bold; margin: 0 0 5px; }
        .status { background: #f1f5f9; border-radius: 12px; display: inline-block; font-size: 9px; font-weight: bold; margin-top: 7px; padding: 5px 10px; text-transform: uppercase; }
        .recipient { background: #f8fafc; border: 1px solid #e2e8f0; margin-top: 28px; }
        .recipient td { padding: 14px; vertical-align: top; width: 50%; }
        .recipient .right { text-align: right; }
        .name { color: #0f172a; font-size: 14px; font-weight: bold; margin: 7px 0 4px; }
        .items { margin-top: 25px; }
        .items th { background: #f1f5f9; color: #475569; font-size: 9px; letter-spacing: .5px; text-transform: uppercase; }
        .items th, .items td { border-bottom: 1px solid #e2e8f0; padding: 10px 8px; }
        .amount { text-align: right; white-space: nowrap; }
        .quantity { text-align: center; }
        .summary { margin-left: auto; margin-top: 20px; width: 48%; }
        .summary td { padding: 6px 4px; }
        .summary .total td { border-top: 2px solid #011f5b; color: #011f5b; font-size: 13px; font-weight: bold; padding-top: 10px; }
        .summary .balance td { border-top: 1px solid #cbd5e1; color: #011f5b; font-size: 15px; font-weight: bold; padding-top: 10px; }
        .footer { border-top: 1px solid #e2e8f0; color: #64748b; margin-top: 34px; padding-top: 12px; text-align: center; }
    </style>
</head>
<body>
    <table class="heading">
        <tr>
            <td class="identity">
                <img class="logo" src="{{ $logoPath }}" alt="">
                <p class="academy">{{ config('academy.name') }}</p>
                <span class="muted">Official payment invoice</span>
            </td>
            <td class="meta">
                <p class="invoice-title">INVOICE</p>
                <strong>{{ $invoice->invoice_number }}</strong><br>
                <span class="muted">Issued {{ $invoice->created_at?->format('M j, Y') }}</span>
                @if ($invoice->due_on)<br><span class="muted">Due {{ $invoice->due_on->format('M j, Y') }}</span>@endif
                <br><span class="status">{{ $invoice->status }}</span>
            </td>
        </tr>
    </table>

    <table class="recipient">
        <tr>
            <td>
                <span class="label">Bill to</span>
                <p class="name">
                    {{ $invoice->applicant?->first_name ?? $invoice->studentEnrolment?->student?->user?->name }}
                    {{ $invoice->applicant?->last_name }}
                </p>
                @if ($invoice->applicant?->email)<span class="muted">{{ $invoice->applicant->email }}<br></span>@endif
                <span class="muted">{{ match ($invoice->invoice_type) { 'application' => 'Application fee', 'service' => 'Service fee', default => 'Tuition fee' } }}</span>
            </td>
            <td class="right">
                <span class="label">Programme and session</span>
                <p class="name">{{ $invoice->application?->programme?->name ?? $invoice->studentEnrolment?->programme?->name ?? 'Academy programme' }}</p>
                <span class="muted">{{ $invoice->application?->session?->name ?? $invoice->studentEnrolment?->session?->name }}</span>
                @if ($invoice->application?->family?->name)<br><span class="muted">{{ $invoice->application->family->name }}</span>@endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="quantity">Quantity</th>
                <th class="amount">Unit price</th>
                <th class="amount">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="quantity">{{ $item->quantity }}</td>
                    <td class="amount">{{ $invoice->currency }} {{ $item->unit_amount }}</td>
                    <td class="amount"><strong>{{ $invoice->currency }} {{ $item->line_total }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr><td>Subtotal</td><td class="amount">{{ $invoice->currency }} {{ $invoice->subtotal }}</td></tr>
        @if ($invoice->discount_total !== '0.00')
            <tr><td>Discount</td><td class="amount">-{{ $invoice->currency }} {{ $invoice->discount_total }}</td></tr>
        @endif
        <tr><td>Transaction charges</td><td class="amount">{{ $invoice->currency }} {{ $invoice->transaction_charges }}</td></tr>
        <tr><td>VAT ({{ rtrim(rtrim((string) $invoice->academy_vat_percentage, '0'), '.') }}%)</td><td class="amount">{{ $invoice->currency }} {{ $invoice->academy_vat }}</td></tr>
        <tr class="total"><td>Total payable</td><td class="amount">{{ $invoice->currency }} {{ $invoice->total }}</td></tr>
        <tr><td>Amount paid</td><td class="amount">{{ $invoice->currency }} {{ $invoice->paid_amount }}</td></tr>
        <tr class="balance"><td>Balance due</td><td class="amount">{{ $invoice->currency }} {{ $invoice->balance }}</td></tr>
    </table>

    <p class="footer">Thank you for choosing {{ config('academy.name') }}.</p>
</body>
</html>

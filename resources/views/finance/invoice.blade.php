<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 12px; }
        .header { border-bottom: 2px solid #011F5B; padding-bottom: 16px; }
        .title { color: #011F5B; font-size: 24px; margin: 0; }
        .muted { color: #64748b; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 10px 6px; text-align: left; }
        th:last-child, td:last-child { text-align: right; }
        .summary { width: 55%; margin-left: auto; margin-top: 20px; }
        .summary td { border: 0; padding: 6px; }
        .total td { border-top: 2px solid #011F5B; font-size: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="title">KernelBridge Academy</h1>
        <p class="muted">Invoice {{ $invoice->invoice_number }}</p>
    </div>
    <table>
        <tr>
            <td><strong>Candidate</strong><br>{{ $invoice->applicant?->first_name ?? $invoice->studentEnrolment?->student?->user?->name }} {{ $invoice->applicant?->last_name }}</td>
            <td><strong>Status</strong><br>{{ ucfirst($invoice->status) }}</td>
        </tr>
        <tr>
            <td><strong>Programme</strong><br>{{ $invoice->application?->programme?->name ?? $invoice->studentEnrolment?->programme?->name ?? 'Academy programme' }}</td>
            <td><strong>Session</strong><br>{{ $invoice->application?->session?->name ?? $invoice->studentEnrolment?->session?->name }}</td>
        </tr>
    </table>
    <table style="margin-top:20px">
        <thead><tr><th>Description</th><th>Amount</th></tr></thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr><td>{{ $item->description }}</td><td>{{ $invoice->currency }} {{ $item->line_total }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <table class="summary">
        <tr><td>Subtotal</td><td>{{ $invoice->currency }} {{ $invoice->subtotal }}</td></tr>
        @if ($invoice->discount_total !== '0.00')
            <tr><td>Discount</td><td>-{{ $invoice->currency }} {{ $invoice->discount_total }}</td></tr>
        @endif
        <tr><td>Transaction charges</td><td>{{ $invoice->currency }} {{ $invoice->transaction_charges }}</td></tr>
        <tr><td>VAT ({{ rtrim(rtrim((string) $invoice->academy_vat_percentage, '0'), '.') }}%)</td><td>{{ $invoice->currency }} {{ $invoice->academy_vat }}</td></tr>
        <tr class="total"><td>Total payable</td><td>{{ $invoice->currency }} {{ $invoice->total }}</td></tr>
        <tr><td>Balance</td><td>{{ $invoice->currency }} {{ $invoice->balance }}</td></tr>
    </table>
</body>
</html>

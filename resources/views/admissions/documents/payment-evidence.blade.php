@extends('admissions.documents.layout')

@section('document')
    <h1>{{ $template->title }}</h1>
    <p class="copy">{{ $template->body_text }}</p>

    <div class="panel" style="margin-top: 18px;">
        <strong>Candidate:</strong> {{ $candidateName }}<br>
        <strong>Programme:</strong> {{ $application->programme->name }}<br>
        <strong>Academic session:</strong> {{ $application->session->name }}<br>
        <strong>Statement date:</strong> {{ now()->format('d M Y') }}
    </div>

    <h2>Registration / tuition account summary</h2>
    @if ($invoiceTotals->isEmpty())
        <p>No registration/tuition invoice has been issued for this enrolment as of the statement date. The registration balance has not yet been assessed.</p>
    @else
        <table class="totals">
            <thead>
                <tr>
                    <th>Currency</th>
                    <th>Invoices</th>
                    <th>Total billed</th>
                    <th>Payments received</th>
                    <th>Outstanding balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoiceTotals as $invoiceTotal)
                    <tr>
                        <td>{{ $invoiceTotal->currency }}</td>
                        <td>{{ $invoiceTotal->invoice_count }}</td>
                        <td>{{ $invoiceTotal->total }}</td>
                        <td>{{ $invoiceTotal->paid_amount }}</td>
                        <td><strong>{{ $invoiceTotal->balance }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    <p class="muted" style="margin-top: 14px;">This evidence reflects recorded, non-void registration/tuition invoices only. Application fees and other invoice types are not included.</p>
@endsection

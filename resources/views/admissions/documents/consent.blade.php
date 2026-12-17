@extends('admissions.documents.layout')

@section('document')
    <h1>{{ $template->title }}</h1>
    <p class="eyebrow">Student rules and consent</p>
    <div class="panel copy">{{ $template->body_text }}</div>

    <h2>Application consent record</h2>
    <table class="details">
        <tr><th>Student consent recorded</th><td>{{ $application->student_consent ? 'Yes' : 'No' }}</td></tr>
        <tr><th>Guardian consent recorded</th><td>{{ $application->guardian_consent ? 'Yes' : 'No' }}</td></tr>
        <tr><th>Consent date</th><td>{{ $application->consented_at?->format('d M Y') ?? 'Not recorded' }}</td></tr>
    </table>

    <p class="copy" style="margin-top: 14px;">
        I confirm that I have read and understood the expectations above and agree to follow academy policies communicated to me.
    </p>
    <table class="signatures">
        <tr>
            <td><div class="line"></div>Student signature · {{ $candidateName }}</td>
            <td><div class="line"></div>Date</td>
        </tr>
        @if (filled(data_get($guardianInformation, 'name')))
            <tr>
                <td><div class="line"></div>Guardian signature · {{ data_get($guardianInformation, 'name') }}</td>
                <td><div class="line"></div>Date</td>
            </tr>
        @endif
    </table>
@endsection

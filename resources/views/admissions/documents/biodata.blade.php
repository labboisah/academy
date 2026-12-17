@extends('admissions.documents.layout')

@section('document')
    <h1>{{ $template->title }}</h1>
    <p class="copy">{{ $template->body_text }}</p>

    <h2>Candidate and admission details</h2>
    <table class="details">
        <tr><th>Candidate</th><td>{{ $candidateName }}</td></tr>
        <tr><th>Application reference</th><td>{{ $application->reference }}</td></tr>
        <tr><th>Programme</th><td>{{ $application->programme->name }}</td></tr>
        <tr><th>Academic session</th><td>{{ $application->session->name }}</td></tr>
        <tr><th>Date of birth</th><td>{{ data_get($personalInformation, 'date_of_birth') ?: 'Not supplied' }}</td></tr>
        <tr><th>Gender</th><td>{{ data_get($personalInformation, 'gender') ?: 'Not supplied' }}</td></tr>
        <tr><th>Nationality</th><td>{{ data_get($personalInformation, 'nationality') ?: 'Not supplied' }}</td></tr>
        <tr><th>Email</th><td>{{ $application->applicant?->email ?: 'Not supplied' }}</td></tr>
        <tr><th>Phone</th><td>{{ data_get($contactInformation, 'phone') ?: 'Not supplied' }}</td></tr>
        <tr><th>Alternative phone</th><td>{{ data_get($contactInformation, 'alternate_phone') ?: 'Not supplied' }}</td></tr>
        <tr><th>Address</th><td>{{ data_get($contactInformation, 'address') ?: 'Not supplied' }}</td></tr>
        <tr><th>State / LGA</th><td>{{ data_get($contactInformation, 'state') ?: 'Not supplied' }} / {{ data_get($contactInformation, 'local_government_area') ?: 'Not supplied' }}</td></tr>
    </table>

    <h2>Education and experience</h2>
    <table class="details">
        <tr><th>Highest qualification</th><td>{{ data_get($educationBackground, 'highest_qualification') ?: 'Not supplied' }}</td></tr>
        <tr><th>Institution</th><td>{{ data_get($educationBackground, 'institution') ?: 'Not supplied' }}</td></tr>
        <tr><th>Graduation year</th><td>{{ data_get($educationBackground, 'graduation_year') ?: 'Not supplied' }}</td></tr>
        <tr><th>Qualification details</th><td>{{ data_get($educationBackground, 'qualification_details') ?: 'Not supplied' }}</td></tr>
        <tr><th>Relevant experience</th><td>{{ data_get($experience, 'experience') ?: 'Not supplied' }}</td></tr>
        <tr><th>Interests</th><td>{{ data_get($experience, 'interests') ?: 'Not supplied' }}</td></tr>
        <tr><th>Expected outcome</th><td>{{ data_get($experience, 'expected_outcome') ?: 'Not supplied' }}</td></tr>
    </table>

    @if (filled(data_get($guardianInformation, 'name')))
        <h2>Guardian information</h2>
        <table class="details">
            <tr><th>Name</th><td>{{ data_get($guardianInformation, 'name') }}</td></tr>
            <tr><th>Relationship</th><td>{{ data_get($guardianInformation, 'relationship') ?: 'Not supplied' }}</td></tr>
            <tr><th>Phone</th><td>{{ data_get($guardianInformation, 'phone') ?: 'Not supplied' }}</td></tr>
            <tr><th>Email</th><td>{{ data_get($guardianInformation, 'email') ?: 'Not supplied' }}</td></tr>
        </table>
    @endif
@endsection

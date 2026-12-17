@extends('admissions.documents.layout')

@section('document')
    <p class="eyebrow">Official admission notice</p>
    <h1>{{ $template->title }}</h1>
    <p style="margin-top: 18px;">Dear {{ $candidateName }},</p>
    <p class="copy">{{ $template->body_text }}</p>
    <p>This letter confirms your admission to the following programme:</p>

    <div class="panel">
        <strong>Programme:</strong> {{ $application->programme->name }}<br>
        <strong>Academic session:</strong> {{ $application->session->name }}<br>
        <strong>Programme duration:</strong> {{ $duration }}<br>
        <strong>Application reference:</strong> {{ $application->reference }}
    </div>

    <h2>Courses</h2>
    @if ($courses->isNotEmpty())
        <ul class="courses">
            @foreach ($courses as $course)
                <li>{{ $course }}</li>
            @endforeach
        </ul>
    @else
        <p>The programme course list has not yet been configured.</p>
    @endif

    <p>Please retain this letter with your admission records. We look forward to supporting your learning at {{ $academyName }}.</p>
@endsection

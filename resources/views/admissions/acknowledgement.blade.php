<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Application acknowledgement</title>
    <style>
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1, h2 { color: #011F5B; }
        h1 { font-size: 22px; margin-bottom: 4px; }
        h2 { border-bottom: 1px solid #d5dbe5; font-size: 14px; margin-top: 20px; padding-bottom: 5px; }
        .muted { color: #586579; }
        .panel { background: #f5f7fa; border: 1px solid #d5dbe5; padding: 12px; }
        table { border-collapse: collapse; width: 100%; }
        td, th { border-bottom: 1px solid #d5dbe5; padding: 7px; text-align: left; }
    </style>
</head>
<body>
    <h1>Application acknowledgement</h1>
    <p class="muted">KernelBridge Academy · Generated {{ now()->format('d M Y H:i') }}</p>

    <div class="panel">
        <strong>Reference:</strong> {{ $application->reference }}<br>
        <strong>Applicant:</strong>
        {{ data_get($application->personal_information, 'first_name') }}
        {{ data_get($application->personal_information, 'middle_name') }}
        {{ data_get($application->personal_information, 'last_name') }}<br>
        <strong>Programme family:</strong> {{ $application->family->name }}<br>
        <strong>Programme:</strong> {{ $application->programme->name }}<br>
        <strong>Academic session:</strong> {{ $application->session->name }}<br>
        <strong>Submitted:</strong> {{ $application->submitted_at?->format('d M Y H:i') }}<br>
        <strong>Application fee:</strong> {{ $application->fee_currency }} {{ $application->application_fee }} (verified)
    </div>

    @if ($application->skills->isNotEmpty())
        <h2>Selected skills and programme tuition</h2>
        <table>
            <thead><tr><th>Skill</th><th>Fee</th><th>Duration</th></tr></thead>
            <tbody>
                @foreach ($application->skills as $skill)
                    <tr>
                        <td>{{ $skill->name }}</td>
                        <td>{{ $application->tuition_currency ?? $application->fee_currency }} {{ $skill->pivot->fee_amount }}</td>
                        <td>{{ $skill->pivot->duration_weeks !== null ? $skill->pivot->duration_weeks.' weeks' : 'Not recorded' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p><strong>Selected-skills tuition total:</strong> {{ $application->tuition_currency ?? $application->fee_currency }} {{ $application->tuition_total }}</p>
        <p><strong>Selected-skills training duration:</strong> {{ $application->training_duration_weeks !== null ? $application->training_duration_weeks.' weeks' : 'Not recorded' }}</p>
    @elseif ($application->modules->isNotEmpty())
        <h2>Previously selected modules and tuition</h2>
        <table>
            <thead><tr><th>Course</th><th>Module</th><th>Tuition</th></tr></thead>
            <tbody>
                @foreach ($application->modules as $module)
                    <tr>
                        <td>{{ $module->course->name }}</td>
                        <td>{{ $module->title }}</td>
                        <td>{{ $application->fee_currency }} {{ $module->pivot->tuition_amount }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p><strong>Previously selected-module tuition total:</strong> {{ $application->fee_currency }} {{ $application->tuition_total }}</p>
    @else
        <h2>Programme tuition</h2>
        <p><strong>General Skills tuition total:</strong> {{ $application->tuition_currency ?? $application->fee_currency }} {{ $application->tuition_total }}</p>
    @endif

    <h2>Contact</h2>
    <p>{{ data_get($application->contact_information, 'phone') }} · {{ data_get($application->contact_information, 'address') }}</p>
    <p class="muted">Keep this acknowledgement as evidence that your application was submitted. Admission is subject to review.</p>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px; }
        body { color: #172554; font-family: DejaVu Sans, sans-serif; text-align: center; }
        .frame { border: 8px double #011f5b; height: 480px; padding: 38px; position: relative; }
        .logo { display: block; margin: 0 auto 8px; width: 70px; }
        .academy { color: #011f5b; font-size: 15px; letter-spacing: 3px; text-transform: uppercase; }
        h1 { font-size: 34px; margin: 20px 0; }
        .recipient { border-bottom: 1px solid #94a3b8; font-size: 28px; margin: 24px auto; padding: 0 20px 10px; width: 70%; }
        .body { font-size: 15px; line-height: 1.8; margin: 0 auto; max-width: 760px; }
        .number { color: #475569; font-size: 12px; margin-top: 20px; }
        .signatory { bottom: 34px; left: 60px; position: absolute; text-align: left; }
        .qr { bottom: 20px; position: absolute; right: 24px; width: 118px; }
        .qr svg { height: 110px; width: 110px; }
    </style>
</head>
<body>
    @php
        $studentName = $certificate->studentEnrolment->student->user->name;
        $programmeName = $certificate->studentEnrolment->programme->name;
        $bodyText = strtr($certificate->template->body_text, [
            '{student_name}' => $studentName,
            '{programme}' => $programmeName,
            '{certificate_number}' => $certificate->certificate_number,
            '{issued_on}' => $certificate->issued_at->toDateString(),
        ]);
    @endphp
    <div class="frame">
        <img class="logo" src="{{ $logoPath }}" alt="">
        <p class="academy">{{ config('academy.name') }}</p>
        <h1>{{ $certificate->template->title }}</h1>
        <p>This certificate is proudly presented to</p>
        <p class="recipient">{{ $studentName }}</p>
        <p class="body">{{ $bodyText }}</p>
        <p class="number">Certificate no. {{ $certificate->certificate_number }} · {{ $programmeName }}</p>
        <div class="signatory">
            <p>____________________________</p>
            <strong>{{ $certificate->template->signatory_name }}</strong><br>
            <span>{{ $certificate->template->signatory_title }}</span>
        </div>
        <div class="qr">{!! $qrSvg !!}</div>
    </div>
</body>
</html>

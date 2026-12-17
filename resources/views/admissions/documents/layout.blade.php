<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $template->title }}</title>
    <style>
        @page { margin: 30px 36px; }
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.45; }
        h1, h2 { color: #011f5b; }
        h1 { font-size: 21px; margin: 20px 0 5px; }
        h2 { border-bottom: 1px solid #cbd5e1; font-size: 12px; margin: 17px 0 7px; padding-bottom: 4px; }
        p { margin: 6px 0; }
        .watermark { left: 115px; opacity: .055; position: fixed; top: 220px; width: 360px; z-index: -1; }
        .identity { border-bottom: 2px solid #011f5b; padding-bottom: 10px; width: 100%; }
        .identity td { vertical-align: middle; }
        .identity-logo { width: 76px; }
        .academy-name { color: #011f5b; font-size: 15px; font-weight: bold; }
        .academy-contact, .muted { color: #586579; font-size: 8px; }
        .reference { color: #011f5b; font-size: 9px; text-align: right; }
        .eyebrow { color: #586579; font-size: 8px; text-transform: uppercase; }
        .copy { line-height: 1.6; white-space: pre-line; }
        .details, .totals { border-collapse: collapse; width: 100%; }
        .details th, .details td, .totals th, .totals td { border-bottom: 1px solid #e2e8f0; padding: 6px 7px; text-align: left; vertical-align: top; }
        .details th { color: #334155; font-weight: bold; width: 26%; }
        .totals th { color: #334155; }
        .panel { background: #f5f7fa; border: 1px solid #d5dbe5; padding: 10px; }
        .courses { margin: 5px 0 10px; padding-left: 18px; }
        .signatures { border-collapse: collapse; margin-top: 20px; page-break-inside: avoid; width: 100%; }
        .signatures td { padding: 14px 8px 3px 0; vertical-align: bottom; width: 50%; }
        .registrar { border-top: 1px solid #cbd5e1; margin-top: 22px; padding-top: 12px; page-break-inside: avoid; }
        .registrar-table { border-collapse: collapse; width: 100%; }
        .registrar-table td { padding: 4px; text-align: center; vertical-align: bottom; }
        .line { border-top: 1px solid #475569; height: 24px; }
        .stamp { border: 1px dashed #64748b; color: #586579; height: 58px; padding-top: 5px; }
        .verification { border-top: 1px solid #cbd5e1; margin-top: 10px; padding-top: 8px; page-break-inside: avoid; }
        .verification td { vertical-align: middle; }
        .qr { text-align: right; width: 82px; }
        .qr svg { height: 76px; width: 76px; }
        .status { color: #047857; font-size: 9px; font-weight: bold; }
    </style>
</head>
<body>
    <img class="watermark" src="{{ $logoPath }}" alt="">
    <table class="identity">
        <tr>
            <td class="identity-logo"><img src="{{ $logoPath }}" alt="" style="max-width: 68px; max-height: 68px;"></td>
            <td>
                <div class="academy-name">{{ $academyName }}</div>
                @if (filled($academyProfile?->address))
                    <div class="academy-contact">{{ $academyProfile->address }}</div>
                @endif
                @if (filled($academyProfile?->phone) || filled($academyProfile?->email))
                    <div class="academy-contact">
                        {{ $academyProfile?->phone }}
                        @if (filled($academyProfile?->phone) && filled($academyProfile?->email))
                            ·
                        @endif
                        {{ $academyProfile?->email }}
                    </div>
                @endif
            </td>
            <td class="reference">
                <strong>Application reference</strong><br>
                {{ $application->reference }}<br>
                <span>{{ now()->format('d M Y') }}</span>
            </td>
        </tr>
    </table>

    @yield('document')

    <div class="registrar">
        <table class="registrar-table">
            <tr>
                <td><div class="line"></div>Registrar's signature</td>
                <td><div class="stamp">Official registrar stamp</div></td>
                <td><div class="line"></div>Date</td>
            </tr>
        </table>
    </div>

    <table class="verification">
        <tr>
            <td>
                <strong>Document verification</strong><br>
                Scan the unique QR code to verify this document with {{ $academyName }}.
            </td>
            <td class="qr">{!! $qrSvg !!}</td>
        </tr>
    </table>
</body>
</html>

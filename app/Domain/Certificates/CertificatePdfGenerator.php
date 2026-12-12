<?php

namespace App\Domain\Certificates;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

class CertificatePdfGenerator
{
    public function generate(Certificate $certificate, string $verificationUrl): string
    {
        $certificate->loadMissing([
            'template',
            'studentEnrolment.student.user',
            'studentEnrolment.programme',
        ]);
        $qrCode = new QrCode(
            data: $verificationUrl,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 220,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );
        $qrSvg = (new SvgWriter)->write($qrCode)->getString();

        return Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'logoPath' => public_path('images/kernelbridge-academy-logo.jpg'),
            'qrSvg' => $qrSvg,
            'verificationUrl' => $verificationUrl,
        ])->setPaper('a4', 'landscape')->output();
    }
}

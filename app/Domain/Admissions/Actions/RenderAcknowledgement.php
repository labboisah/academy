<?php

namespace App\Domain\Admissions\Actions;

use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;

class RenderAcknowledgement
{
    public function execute(Application $application): string
    {
        $application->loadMissing([
            'applicant',
            'family',
            'programme',
            'session',
            'modules.course',
            'skills',
            'payments',
        ]);

        return Pdf::loadView('admissions.acknowledgement', [
            'application' => $application,
        ])->setPaper('a4')->output();
    }
}

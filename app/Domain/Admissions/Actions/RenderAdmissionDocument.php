<?php

namespace App\Domain\Admissions\Actions;

use App\Domain\Finance\Actions\SummarizeRegistrationInvoices;
use App\Models\AcademyProfile;
use App\Models\AdmissionDocumentTemplate;
use App\Models\AdmissionDocumentVerification;
use App\Models\Application;
use App\Models\CourseModule;
use App\Models\ProgrammeCourse;
use App\Models\StudentEnrolment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

class RenderAdmissionDocument
{
    public function __construct(
        private readonly SummarizeRegistrationInvoices $summarizeRegistrationInvoices,
    ) {}

    public function execute(Application $application, string $documentKey, User $requestedBy): string
    {
        abort_unless($application->status === 'Approved', 404);
        abort_unless(array_key_exists($documentKey, AdmissionDocumentTemplate::DOCUMENTS), 404);

        $template = AdmissionDocumentTemplate::query()
            ->where('document_key', $documentKey)
            ->firstOrFail();
        $application->loadMissing([
            'applicant',
            'family',
            'programme',
            'session',
            'modules.course',
            'skills',
            'documents',
        ]);

        $enrolment = $application->student_id === null
            ? null
            : StudentEnrolment::query()
                ->where('student_id', $application->student_id)
                ->where('admission_programme_id', $application->admission_programme_id)
                ->where('academic_session_id', $application->academic_session_id)
                ->first();

        $courses = $application->modules
            ->map(fn (CourseModule $module): ?string => $module->course?->name)
            ->filter()
            ->unique()
            ->values();

        if ($courses->isEmpty()) {
            $courses = ProgrammeCourse::query()
                ->with('course')
                ->where('admission_programme_id', $application->admission_programme_id)
                ->orderBy('sequence')
                ->orderBy('id')
                ->get()
                ->map(fn (ProgrammeCourse $mapping): ?string => $mapping->course?->name)
                ->filter()
                ->unique()
                ->values();
        }

        $personalInformation = $application->personal_information ?? [];
        $candidateName = collect([
            data_get($personalInformation, 'first_name'),
            data_get($personalInformation, 'middle_name'),
            data_get($personalInformation, 'last_name'),
        ])->filter(fn (mixed $name): bool => filled($name))->implode(' ');

        if (blank($candidateName)) {
            $candidateName = trim(($application->applicant?->first_name ?? '').' '.($application->applicant?->last_name ?? ''));
        }

        $academyProfile = AcademyProfile::query()->oldest('id')->first();
        $academyName = filled($academyProfile?->name)
            ? $academyProfile->name
            : config('academy.name');

        $verificationToken = bin2hex(random_bytes(32));
        $verificationUrl = route('admissions.documents.verify', ['token' => $verificationToken]);
        $qrCode = new QrCode(
            data: $verificationUrl,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 180,
            margin: 8,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );
        $qrSvg = (new SvgWriter)->write($qrCode)->getString();
        $view = 'admissions.documents.'.$documentKey;

        $pdf = Pdf::loadView($view, [
            'application' => $application,
            'template' => $template,
            'academyProfile' => $academyProfile,
            'academyName' => $academyName,
            'logoPath' => public_path('images/kernelbridge-academy-logo.jpg'),
            'candidateName' => $candidateName,
            'personalInformation' => $personalInformation,
            'contactInformation' => $application->contact_information ?? [],
            'educationBackground' => $application->education_background ?? [],
            'experience' => $application->experience_interest_outcome ?? [],
            'guardianInformation' => $application->guardian_information ?? [],
            'courses' => $courses,
            'duration' => $application->training_duration_weeks !== null
                ? $application->training_duration_weeks.' weeks'
                : ($application->programme->duration_months !== null
                    ? $application->programme->duration_months.' months'
                    : 'Not recorded'),
            'invoiceTotals' => $this->summarizeRegistrationInvoices->execute($enrolment),
            'qrSvg' => $qrSvg,
        ])->setPaper('a4', 'portrait')->output();

        AdmissionDocumentVerification::query()->create([
            'application_id' => $application->id,
            'document_key' => $documentKey,
            'token_hash' => hash('sha256', $verificationToken),
            'requested_by' => $requestedBy->id,
        ]);

        return $pdf;
    }
}

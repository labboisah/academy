<?php

namespace App\Domain\Certificates\Actions;

use App\Domain\Certificates\CertificatePdfGenerator;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\StudentEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IssueCertificate
{
    public function __construct(
        private readonly AssessCertificateEligibility $eligibility,
        private readonly CertificatePdfGenerator $pdfGenerator,
    ) {}

    public function execute(User $actor, StudentEnrolment $enrolment, CertificateTemplate $template): Certificate
    {
        if (! $actor->hasPermissionTo('certificates.issue')) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $enrolment, $template): Certificate {
            $lockedEnrolment = StudentEnrolment::query()
                ->lockForUpdate()
                ->findOrFail($enrolment->id);
            if ($template->status !== 'active'
                || ($template->admission_programme_id !== null
                    && $template->admission_programme_id !== $lockedEnrolment->admission_programme_id)) {
                throw ValidationException::withMessages([
                    'template' => 'This certificate template is not active for the selected programme.',
                ]);
            }

            $eligibility = $this->eligibility->execute($lockedEnrolment, $template);
            if (! $eligibility['eligible']) {
                throw ValidationException::withMessages([
                    'eligibility' => $eligibility['issues'],
                ]);
            }

            if ($lockedEnrolment->certificates()->where('status', 'issued')->exists()) {
                throw ValidationException::withMessages([
                    'certificate' => 'An active certificate already exists for this enrolment.',
                ]);
            }

            $previousCertificate = $lockedEnrolment->certificates()
                ->where('status', 'revoked')
                ->latest('id')
                ->first();
            $verificationToken = bin2hex(random_bytes(32));
            $certificateNumber = 'KBA-'.now()->format('Y').'-'.Str::upper((string) Str::ulid());
            $certificate = Certificate::query()->create([
                'certificate_template_id' => $template->id,
                'student_enrolment_id' => $lockedEnrolment->id,
                'active_student_enrolment_id' => $lockedEnrolment->id,
                'reissued_from_id' => $previousCertificate?->id,
                'certificate_number' => $certificateNumber,
                'verification_token_hash' => hash('sha256', $verificationToken),
                'status' => 'issued',
                'issued_by' => $actor->id,
                'issued_at' => now(),
                'pdf_disk' => 'private',
                'pdf_path' => 'certificates/pending.pdf',
            ]);

            $pdfPath = 'certificates/'.$certificate->id.'/'.$certificateNumber.'.pdf';
            $verificationUrl = route('certificates.verify', ['token' => $verificationToken]);
            $pdf = $this->pdfGenerator->generate($certificate, $verificationUrl);
            Storage::disk('private')->put($pdfPath, $pdf);
            $certificate->update(['pdf_path' => $pdfPath]);

            return $certificate->refresh();
        });
    }
}

<?php

namespace App\Livewire\Admin;

use App\Domain\Certificates\Actions\IssueCertificate;
use App\Domain\Certificates\Actions\RevokeCertificate;
use App\Domain\Certificates\Actions\WaiveFinancialObligation;
use App\Models\AdmissionProgramme;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\StudentEnrolment;
use Livewire\Component;

class CertificateManager extends Component
{
    public string $templateName = '';

    public string $templateTitle = '';

    public string $templateBody = '';

    public string $signatoryName = '';

    public string $signatoryTitle = '';

    public ?int $programmeId = null;

    public string $passingScore = '50';

    public ?string $attendanceMinimum = null;

    public bool $requiresFinancialClearance = true;

    public bool $requiresGradedAssignments = true;

    public ?int $studentEnrolmentId = null;

    public ?int $templateId = null;

    public ?int $waiverEnrolmentId = null;

    public string $waiverReason = '';

    public ?int $revocationCertificateId = null;

    public string $revocationReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('certificates.view'), 403);
    }

    public function createTemplate(): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('certificates.manage'), 403);
        $validated = $this->validate([
            'templateName' => ['required', 'string', 'max:120'],
            'templateTitle' => ['required', 'string', 'max:160'],
            'templateBody' => ['required', 'string', 'max:5000'],
            'signatoryName' => ['required', 'string', 'max:120'],
            'signatoryTitle' => ['required', 'string', 'max:120'],
            'programmeId' => ['nullable', 'integer', 'exists:admission_programmes,id'],
            'passingScore' => ['required', 'numeric', 'min:0', 'max:100'],
            'attendanceMinimum' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'requiresFinancialClearance' => ['boolean'],
            'requiresGradedAssignments' => ['boolean'],
        ]);

        CertificateTemplate::query()->create([
            'name' => $validated['templateName'],
            'title' => $validated['templateTitle'],
            'body_text' => $validated['templateBody'],
            'signatory_name' => $validated['signatoryName'],
            'signatory_title' => $validated['signatoryTitle'],
            'admission_programme_id' => $validated['programmeId'],
            'passing_score' => $validated['passingScore'],
            'attendance_minimum' => $validated['attendanceMinimum'],
            'requires_financial_clearance' => $validated['requiresFinancialClearance'],
            'requires_graded_assignments' => $validated['requiresGradedAssignments'],
            'status' => 'active',
        ]);
        $this->reset([
            'templateName', 'templateTitle', 'templateBody',
            'signatoryName', 'signatoryTitle', 'programmeId',
        ]);
        session()->flash('status', 'Certificate template created.');
    }

    public function issue(IssueCertificate $issue): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('certificates.issue'), 403);
        $this->validate([
            'studentEnrolmentId' => ['required', 'integer', 'exists:student_enrolments,id'],
            'templateId' => ['required', 'integer', 'exists:certificate_templates,id'],
        ]);

        $certificate = $issue->execute(
            auth()->user(),
            StudentEnrolment::query()->findOrFail($this->studentEnrolmentId),
            CertificateTemplate::query()->findOrFail($this->templateId),
        );
        session()->flash('status', 'Certificate '.$certificate->certificate_number.' issued.');
    }

    public function waive(WaiveFinancialObligation $waive): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('certificates.manage'), 403);
        $this->validate([
            'waiverEnrolmentId' => ['required', 'integer', 'exists:student_enrolments,id'],
            'waiverReason' => ['required', 'string', 'max:1000'],
        ]);

        $waive->execute(
            auth()->user(),
            StudentEnrolment::query()->findOrFail($this->waiverEnrolmentId),
            $this->waiverReason,
        );
        $this->reset(['waiverEnrolmentId', 'waiverReason']);
        session()->flash('status', 'Financial waiver recorded with an audit reason.');
    }

    public function revoke(RevokeCertificate $revoke): void
    {
        abort_unless(auth()->user()?->hasPermissionTo('certificates.manage'), 403);
        $this->validate([
            'revocationCertificateId' => ['required', 'integer', 'exists:certificates,id'],
            'revocationReason' => ['required', 'string', 'max:1000'],
        ]);

        $revoke->execute(
            auth()->user(),
            Certificate::query()->findOrFail($this->revocationCertificateId),
            $this->revocationReason,
        );
        $this->reset(['revocationCertificateId', 'revocationReason']);
        session()->flash('status', 'Certificate revoked.');
    }

    public function render()
    {
        return view('livewire.admin.certificate-manager', [
            'programmes' => AdmissionProgramme::query()->where('status', 'active')->orderBy('name')->get(),
            'templates' => CertificateTemplate::query()->where('status', 'active')->orderBy('name')->get(),
            'enrolments' => StudentEnrolment::query()
                ->with(['student.user', 'programme', 'session'])
                ->where('status', 'active')
                ->latest('id')
                ->paginate(15),
            'certificates' => Certificate::query()
                ->with(['template', 'studentEnrolment.student.user', 'studentEnrolment.programme'])
                ->latest('id')
                ->paginate(15, pageName: 'certificates-page'),
            'canManage' => auth()->user()?->hasPermissionTo('certificates.manage') ?? false,
            'canIssue' => auth()->user()?->hasPermissionTo('certificates.issue') ?? false,
        ]);
    }
}

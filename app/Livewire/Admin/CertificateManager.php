<?php

namespace App\Livewire\Admin;

use App\Domain\Certificates\Actions\IssueCertificate;
use App\Domain\Certificates\Actions\RevokeCertificate;
use App\Domain\Certificates\Actions\WaiveFinancialObligation;
use App\Models\AdmissionProgramme;
use App\Models\Certificate;
use App\Models\CertificateFinancialWaiver;
use App\Models\CertificateTemplate;
use App\Models\StudentEnrolment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CertificateManager extends Component
{
    private const PAGE_SETTINGS = [
        'templates' => [
            'permission' => 'certificates.manage',
            'title' => 'Certificate templates',
            'description' => 'Create and review certificate templates and their eligibility requirements.',
        ],
        'issue' => [
            'permission' => 'certificates.issue',
            'title' => 'Issue certificate',
            'description' => 'Select an active enrolment and template; eligibility is checked before a certificate is issued.',
        ],
        'waiver' => [
            'permission' => 'certificates.manage',
            'title' => 'Financial waivers',
            'description' => 'Record authorized financial waivers with a reason and review previous decisions.',
        ],
        'revoke' => [
            'permission' => 'certificates.manage',
            'title' => 'Revoke certificate',
            'description' => 'Revoke an issued certificate with an auditable reason.',
        ],
        'register' => [
            'permission' => 'certificates.view',
            'title' => 'Certificate register',
            'description' => 'Review issued and revoked certificates and download available PDFs.',
        ],
    ];

    #[Locked]
    public string $page = 'register';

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

    public function mount(string $page = 'register'): void
    {
        abort_unless(array_key_exists($page, self::PAGE_SETTINGS), 404);
        $this->page = $page;

        abort_unless(
            auth()->user()?->hasPermissionTo(self::PAGE_SETTINGS[$page]['permission']),
            403,
        );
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

    public function render(): View
    {
        $pageData = match ($this->page) {
            'templates' => [
                'programmes' => AdmissionProgramme::query()
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get(),
                'templates' => CertificateTemplate::query()
                    ->with('programme')
                    ->latest('id')
                    ->paginate(15, pageName: 'templates-page'),
            ],
            'issue' => [
                'enrolments' => StudentEnrolment::query()
                    ->with(['student.user', 'programme', 'session'])
                    ->where('status', 'active')
                    ->latest('id')
                    ->paginate(15, pageName: 'issue-enrolments-page'),
                'templates' => CertificateTemplate::query()
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get(),
            ],
            'waiver' => [
                'enrolments' => StudentEnrolment::query()
                    ->with(['student.user', 'programme', 'session'])
                    ->where('status', 'active')
                    ->latest('id')
                    ->paginate(15, pageName: 'waiver-enrolments-page'),
                'waivers' => CertificateFinancialWaiver::query()
                    ->with(['studentEnrolment.student.user', 'studentEnrolment.programme', 'authorizer'])
                    ->latest('id')
                    ->paginate(15, pageName: 'waivers-page'),
            ],
            'revoke' => [
                'issuedCertificates' => Certificate::query()
                    ->with(['studentEnrolment.student.user', 'studentEnrolment.programme'])
                    ->where('status', 'issued')
                    ->latest('id')
                    ->paginate(15, pageName: 'issued-certificates-page'),
            ],
            'register' => [
                'certificates' => Certificate::query()
                    ->with(['template', 'studentEnrolment.student.user', 'studentEnrolment.programme'])
                    ->latest('id')
                    ->paginate(15, pageName: 'certificates-page'),
            ],
        };

        return view('livewire.admin.certificate-manager', [
            'pageTitle' => self::PAGE_SETTINGS[$this->page]['title'],
            'pageDescription' => self::PAGE_SETTINGS[$this->page]['description'],
        ] + $pageData);
    }
}

<?php

use App\Domain\Admissions\Actions\RenderAcknowledgement;
use App\Domain\Admissions\Actions\RenderAdmissionDocument;
use App\Domain\Assessments\Actions\AlignexHandshake;
use App\Domain\Finance\Actions\ReconcileApplicationPayment;
use App\Domain\Finance\Actions\ReconcilePayment;
use App\Domain\Finance\Actions\RenderInvoicePdf;
use App\Domain\Finance\Actions\StartApplicationPayment;
use App\Domain\Finance\Actions\StartInvoicePayment;
use App\Domain\Finance\Providers\FlutterwaveProvider;
use App\Domain\Finance\Providers\PaystackProvider;
use App\Domain\Learning\Actions\EnrolmentLearningAccess;
use App\Domain\Reporting\EnrolmentReportExport;
use App\Http\Controllers\CommunicationAttachmentController;
use App\Http\Controllers\ProfileAvatarController;
use App\Models\AcademyProfile;
use App\Models\AdmissionDocumentTemplate;
use App\Models\AdmissionDocumentVerification;
use App\Models\AlignexExamPackage;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Certificate;
use App\Models\CourseResult;
use App\Models\ExamDefinition;
use App\Models\Invoice;
use App\Models\LearningResource;
use App\Models\Payment;
use App\Models\StudentCourseEnrolment;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

Route::view('/', 'public.home')->name('home');
Route::view('/programmes', 'public.programmes')->name('programmes.index');
Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => view('auth.login'))->name('login');
    Route::get('/register', fn () => view('auth.register'))
        ->middleware('throttle:6,1')
        ->name('register');
    Route::get('/forgot-password', fn () => view('auth.forgot-password'))->name('password.request');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset-password', ['token' => $token]))
        ->name('password.reset');
});
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        if ($user->hasRole('Student')) {
            return redirect()->route('student.dashboard');
        }
        if ($user->hasRole('Instructor')) {
            return redirect()->route('instructor.dashboard');
        }
        if ($user->hasAnyRole([
            'Super Admin',
            'Academy Admin',
            'Admissions Officer',
            'Registrar',
            'Finance Officer',
        ])) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('admissions.applications');
    })->middleware(['active', 'verified'])->name('dashboard');

    Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('admissions.apply');
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface) {
            $message = 'A temporary network or mail-service issue prevented the verification email from being sent. Check your connection and try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 503);
            }

            return back()->with('status', 'verification-link-failed');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'A new verification link has been sent to your email address.',
            ]);
        }

        return back()->with('status', 'verification-link-sent');
    })->middleware('throttle:6,1')->name('verification.send');

    Route::view('/profile', 'profile.edit')->name('profile.edit');
    Route::get('/profile/avatar', ProfileAvatarController::class)->name('profile.avatar');
});
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');
Route::post('/webhooks/paystack', function (
    Request $request,
    ReconcilePayment $reconcilePayment,
) {
    $provider = new PaystackProvider;
    if (! $provider->verifyWebhookSignature($request->getContent(), $request->headers->all())) {
        abort(401);
    }

    $reference = (string) $request->input('data.reference', '');
    if ($reference === '' || $request->input('event') !== 'charge.success') {
        return response()->json(['status' => 'ignored']);
    }
    $payment = Payment::query()
        ->where('provider', 'paystack')
        ->where('provider_reference', $reference)
        ->firstOrFail();
    if ($payment->status === 'successful') {
        return response()->json(['status' => 'successful']);
    }
    if ($payment->status === 'failed') {
        return response()->json(['status' => 'failed']);
    }
    if (! in_array($payment->status, ['pending', 'superseded'], true)) {
        return response()->json(['status' => 'failed'], 409);
    }

    $payment = $reconcilePayment->execute($payment);

    return response()->json(['status' => $payment->status]);
})->name('webhooks.paystack');

Route::post('/webhooks/flutterwave', function (
    Request $request,
    ReconcilePayment $reconcilePayment,
    ReconcileApplicationPayment $reconcileApplicationPayment,
) {
    $provider = new FlutterwaveProvider;
    if (! $provider->verifyWebhookSignature($request->getContent(), $request->headers->all())) {
        abort(401);
    }

    $checkoutMode = (string) config('services.flutterwave.checkout_mode', 'v3');
    $legacyCheckout = in_array($checkoutMode, ['hosted', 'v3'], true);
    $reference = $legacyCheckout
        ? (string) $request->input('data.tx_ref', '')
        : (string) $request->input('data.reference', '');
    $verifyReference = $legacyCheckout
        ? (string) $request->input('data.id', $reference)
        : (string) $request->input('data.id', $reference);
    $completedEvent = $legacyCheckout
        ? $request->input('event') === 'charge.completed'
        : $request->input('type') === 'charge.completed';
    if ($reference === '' || ! $completedEvent) {
        return response()->json(['status' => 'ignored']);
    }
    $payment = Payment::query()
        ->where('provider', 'flutterwave')
        ->where(function ($query) use ($reference) {
            $query->where('provider_reference', $reference)
                ->orWhere('provider_metadata->verification_reference', $reference);
        })
        ->firstOrFail();
    if ($payment->status === 'successful') {
        return response()->json(['status' => 'successful']);
    }
    if ($payment->status === 'failed') {
        return response()->json(['status' => 'failed']);
    }
    if (! in_array($payment->status, ['pending', 'superseded'], true)) {
        return response()->json(['status' => 'failed'], 409);
    }

    $payment = $payment->application_id
        ? $reconcileApplicationPayment->execute($payment, $verifyReference)
        : $reconcilePayment->execute($payment, $verifyReference);

    return response()->json(['status' => $payment->status]);
})->name('webhooks.flutterwave');

Route::post('/webhooks/alignex/results', function (Request $request) {
    $handshake = app(AlignexHandshake::class);
    $body = $request->getContent();
    if (! $handshake->verifySignature($body, $request->header('X-KernelBridge-Signature'))) {
        abort(401);
    }

    $payload = json_decode($body, true);
    if (! is_array($payload) || empty($payload['event_id'])) {
        abort(422);
    }

    $handshake->receiveResult($payload);

    return response()->json(['status' => 'received']);
})->name('webhooks.alignex.results');

Route::view('/admissions/apply', 'public.application-start')
    ->middleware(['auth', 'active', 'verified'])
    ->name('admissions.apply');

Route::get('/admissions/invoices', function () {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    $invoices = Invoice::query()
        ->with([
            'application.programme',
            'application.family',
            'application.session',
            'applicant',
            'studentEnrolment.programme',
            'studentEnrolment.session',
            'studentEnrolment.student.user',
        ])
        ->forCandidate(auth()->user(), $managedProfileId)
        ->latest('id')
        ->paginate(15);

    return view('public.invoices', ['invoices' => $invoices]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.invoices');

Route::get('/admissions/invoices/{invoice}', function (Invoice $invoice) {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    abort_unless(
        Invoice::query()
            ->forCandidate(auth()->user(), $managedProfileId)
            ->whereKey($invoice->id)
            ->exists(),
        404,
    );

    $invoice->loadMissing([
        'items',
        'application.family',
        'application.programme',
        'application.session',
        'applicant',
        'studentEnrolment.programme',
        'studentEnrolment.session',
        'studentEnrolment.student.user',
    ]);

    return view('public.invoice', ['invoice' => $invoice]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.invoices.show');

Route::post('/admissions/invoices/{invoice}/payment', function (
    Invoice $invoice,
    StartApplicationPayment $startPayment,
) {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    abort_unless(
        Invoice::query()
            ->forCandidate(auth()->user(), $managedProfileId)
            ->whereKey($invoice->id)
            ->exists()
            && $invoice->application_id !== null
            && $invoice->status !== 'paid'
            && BigDecimal::of((string) $invoice->balance)->isPositive(),
        404,
    );

    $checkout = $startPayment->execute(
        auth()->user(),
        $invoice->application,
        [],
        ['type' => 'v3'],
    );

    if (! is_string($checkout['checkout_url']) || $checkout['checkout_url'] === '') {
        return back()->with('status', 'Flutterwave checkout could not be opened. Please try again.');
    }

    return redirect()->away($checkout['checkout_url']);
})->middleware(['auth', 'active', 'verified'])->name('admissions.invoices.payment');

Route::get('/admissions/invoices/{invoice}/download', function (
    Invoice $invoice,
    RenderInvoicePdf $renderInvoicePdf,
) {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    abort_unless(
        Invoice::query()
            ->forCandidate(auth()->user(), $managedProfileId)
            ->whereKey($invoice->id)
            ->exists(),
        404,
    );
    $pdf = $renderInvoicePdf->execute($invoice);

    return response($pdf, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="invoice-'.$invoice->invoice_number.'.pdf"',
    ]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.invoices.download');

Route::view('/guardian/children', 'guardian.children')
    ->middleware(['auth', 'active', 'verified'])
    ->name('guardian.children');

Route::get('/admissions/applications', function () {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    $applications = Application::query()
        ->with(['programme', 'family', 'session', 'payments'])
        ->where('user_id', auth()->id())
        ->when(
            $managedProfileId,
            fn ($query) => $query->where('applicant_profile_id', $managedProfileId),
            fn ($query) => $query->where(function ($context) {
                $context->whereNull('applicant_profile_id')
                    ->orWhereHas('applicant', fn ($profile) => $profile
                        ->where('is_managed', false)
                        ->where('user_id', auth()->id()));
            }),
        )
        ->latest('id')
        ->paginate(15);

    return view('public.applications', ['applications' => $applications]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.applications');

Route::get('/admissions/payments', function () {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    $payments = Payment::query()
        ->with(['application.programme', 'application.family', 'application.applicant'])
        ->whereNotNull('application_id')
        ->whereHas('application', function ($application) use ($managedProfileId) {
            $application->where('user_id', auth()->id());
            if ($managedProfileId !== null) {
                $application->where('applicant_profile_id', $managedProfileId);
            } else {
                $application->where(function ($context) {
                    $context->whereNull('applicant_profile_id')
                        ->orWhereHas('applicant', fn ($profile) => $profile
                            ->where('is_managed', false)
                            ->where('user_id', auth()->id()));
                });
            }
        })
        ->latest('id')
        ->paginate(20);

    return view('public.payment-history', ['payments' => $payments]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.payments');

Route::get('/admissions/applications/{application}/edit', function (Application $application) {
    $managedProfileId = session('managed_applicant_profile_id');
    $managedProfileId = is_numeric($managedProfileId) ? (int) $managedProfileId : null;
    abort_unless(
        $application->user_id === auth()->id()
            && $application->status === 'In Progress'
            && ($managedProfileId === null
                || $application->applicant_profile_id === $managedProfileId),
        404,
    );

    return view('public.application-edit', ['application' => $application]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.application.edit');

Route::post('/admissions/applications/{application}/checkout', function (Application $application) {
    abort_unless($application->user_id === auth()->id() && $application->status === 'Awaiting Payment', 404);

    return redirect()->route('admissions.apply', ['application' => $application->id]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.application-payments.checkout');

Route::get('/admissions/application-payments/{payment}/return', function (
    Payment $payment,
    Request $request,
    ReconcileApplicationPayment $reconcilePayment,
) {
    $payment = Payment::query()
        ->whereKey($payment->id)
        ->whereHas('application', fn ($query) => $query->where('user_id', auth()->id()))
        ->firstOrFail();
    $transactionId = $request->query('transaction_id', $request->query('id'));
    $transactionId = is_string($transactionId) && $transactionId !== ''
        ? $transactionId
        : ($payment->provider_metadata['transaction_id'] ?? null);

    if (! is_string($transactionId) || $transactionId === '') {
        return redirect()->route('admissions.applications')
            ->with('status', 'Payment is awaiting Flutterwave confirmation. Refresh your applications shortly.');
    }

    $payment = $reconcilePayment->execute($payment, $transactionId);
    if ($payment->status === 'successful') {
        return redirect()->route('admissions.application.edit', $payment->application_id)
            ->with('status', 'Your application fee has been verified. Complete your application form.');
    }

    return redirect()->route('admissions.applications')->with(
        'status',
        $payment->status === 'failed'
            ? 'The payment could not be completed. You can try again.'
            : 'Payment is awaiting Flutterwave confirmation. Refresh your applications shortly.',
    );
})->middleware(['auth', 'active', 'verified'])->name('admissions.application-payments.return');

Route::get('/admissions/applications/{application}/acknowledgement', function (
    Application $application,
    RenderAcknowledgement $renderAcknowledgement,
) {
    abort_unless(
        $application->user_id === auth()->id() && $application->submitted_at !== null,
        404,
    );
    $pdf = $renderAcknowledgement->execute($application);

    return response($pdf, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="acknowledgement-'.$application->reference.'.pdf"',
    ]);
})->middleware(['auth', 'active', 'verified'])->name('admissions.application.acknowledgement');

Route::get('/admissions/applications/{reference}', function (string $reference) {
    $application = Application::query()
        ->with(['applicant', 'family', 'programme', 'session', 'convertedStudent'])
        ->where('reference', $reference)
        ->where('user_id', auth()->id())
        ->firstOrFail();

    return view('public.application-status', [
        'application' => $application,
        'documentTypes' => AdmissionDocumentTemplate::DOCUMENTS,
    ]);
})->middleware(['auth', 'active', 'verified', 'throttle:10,1'])->name('admissions.application-status');

Route::get('/admissions/applications/{application}/documents/{document}', function (
    Application $application,
    string $document,
    RenderAdmissionDocument $renderAdmissionDocument,
) {
    abort_unless(array_key_exists($document, AdmissionDocumentTemplate::DOCUMENTS), 404);
    $user = auth()->user();
    abort_unless($user !== null, 403);
    $application->loadMissing(['applicant', 'convertedStudent']);

    $isOwner = $application->user_id === $user->id
        || $application->applicant?->user_id === $user->id
        || $application->convertedStudent?->user_id === $user->id
        || $application->convertedStudent?->guardian_user_id === $user->id;
    abort_unless($isOwner && $application->status === 'Approved', 404);

    $pdf = $renderAdmissionDocument->execute($application, $document, $user);

    return response($pdf, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="admission-'.$document.'-'.$application->reference.'.pdf"',
        'Cache-Control' => 'private, no-store',
    ]);
})->middleware(['auth', 'active', 'verified', 'throttle:10,1'])->name('admissions.application.documents.download');

Route::get('/admissions/documents/verify/{token}', function (string $token) {
    abort_unless(preg_match('/^[a-f0-9]{64}$/', $token) === 1, 404);

    $verification = AdmissionDocumentVerification::query()
        ->where('token_hash', hash('sha256', $token))
        ->whereIn('document_key', array_keys(AdmissionDocumentTemplate::DOCUMENTS))
        ->whereHas('application', fn ($query) => $query->where('status', 'Approved'))
        ->firstOrFail();

    return view('admissions.documents.verify', [
        'documentLabel' => AdmissionDocumentTemplate::DOCUMENTS[$verification->document_key],
        'academyName' => AcademyProfile::query()->oldest('id')->value('name') ?: config('academy.name'),
    ]);
})->middleware('throttle:10,1')->name('admissions.documents.verify');

Route::get('/certificates/verify/{token}', function (string $token) {
    abort_unless(preg_match('/^[a-f0-9]{64}$/', $token) === 1, 404);
    $certificate = Certificate::query()
        ->with(['studentEnrolment.student.user', 'studentEnrolment.programme'])
        ->where('verification_token_hash', hash('sha256', $token))
        ->firstOrFail();

    return view('certificates.verify', [
        'certificate' => $certificate,
        'isValid' => $certificate->status === 'issued',
    ]);
})->middleware('throttle:10,1')->name('certificates.verify');

Route::get('/certificates/{certificate}/download', function (Certificate $certificate) {
    $user = auth()->user();
    $isOwner = $certificate->studentEnrolment()
        ->whereHas('student', fn ($query) => $query->where('user_id', $user->id))
        ->exists();
    abort_unless(
        $certificate->status === 'issued'
            && ($user->hasPermissionTo('certificates.view') || $isOwner),
        403,
    );

    return Storage::disk($certificate->pdf_disk)
        ->download($certificate->pdf_path, $certificate->certificate_number.'.pdf');
})->middleware(['auth', 'active'])->name('certificates.download');

Route::view('/notifications', 'shared.notifications')
    ->middleware(['auth', 'active'])
    ->name('notifications.index');

Route::get('/communications/attachments/{attachment:uuid}', CommunicationAttachmentController::class)
    ->middleware(['auth', 'active'])
    ->name('communications.attachments.download');

Route::get('/reports/enrolments.csv', function (Request $request, EnrolmentReportExport $export) {
    return $export->response(auth()->user(), $request->query());
})->middleware(['auth', 'active'])->name('reports.enrolments.export');

Route::get('/admissions/documents/{document}', function (ApplicationDocument $document) {
    abort_unless(auth()->user()?->hasPermissionTo('admissions.documents.download'), 403);

    return Storage::disk($document->disk)->download($document->path, $document->original_name);
})->middleware(['auth', 'active', 'verified'])->name('admissions.documents.download');

Route::get('/learning/resources/{resource}', function (LearningResource $resource) {
    abort_unless(auth()->check(), 403);

    $courseEnrolment = StudentCourseEnrolment::query()
        ->with(['studentEnrolment.student', 'offering'])
        ->findOrFail((int) request()->query('enrolment'));

    app(EnrolmentLearningAccess::class)
        ->canDownloadResource(auth()->user(), $courseEnrolment, $resource);

    return Storage::disk($resource->disk)->download($resource->path, $resource->original_name);
})->middleware(['auth', 'active'])->name('learning.resources.download');

Route::middleware(['auth', 'active', 'role:Super Admin|Academy Admin|Admissions Officer|Registrar|Finance Officer'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::get('/audit', fn () => view('admin.audit'))->middleware('permission:audit.view')->name('audit');
    Route::view('/academy/profile', 'admin.academy-configuration')
        ->middleware('permission:academics.configuration.manage')
        ->name('academy.profile');
    Route::view('/academy/configuration', 'admin.academy-configuration')
        ->middleware('permission:academics.configuration.manage')
        ->name('academy.configuration');
    Route::view('/academy/academic-session', 'admin.academic-session-configuration')
        ->middleware('permission:academics.configuration.manage')
        ->name('academy.session');
    Route::view('/academy/payment-charges', 'admin.payment-charges-configuration')
        ->middleware(['permission:academics.configuration.manage', 'role:Super Admin'])
        ->name('academy.payment-charges');
    Route::view('/academy/grade-scale', 'admin.grade-scale-configuration')
        ->middleware('permission:academics.configuration.manage')
        ->name('academy.grade-scale');
    Route::view('/departments', 'admin.department-configuration')
        ->middleware('permission:academics.configuration.manage')
        ->name('departments');
    Route::view('/classrooms', 'admin.classroom-configuration')
        ->middleware('permission:academics.configuration.manage')
        ->name('classrooms');
    Route::view('/facilitators', 'admin.facilitator-configuration')
        ->middleware('permission:users.manage')
        ->name('facilitators');
    Route::view('/admissions', 'admin.admissions')
        ->middleware('permission:admissions.view')
        ->name('admissions');
    Route::view('/admissions/setup', 'admin.admissions-configuration')
        ->middleware('permission:admissions.configure')
        ->name('admissions.setup');
    Route::view('/admissions/document-templates', 'admin.admission-document-templates')
        ->middleware('permission:admissions.configure')
        ->name('admissions.document-templates');
    Route::view('/academics/programme-families', 'admin.admissions-configuration')
        ->middleware('permission:admissions.configure')
        ->name('academics.programme-families');
    Route::get('/academics/{section}', fn (string $section) => view('admin.academics', [
        'section' => $section,
    ]))
        ->where('section', 'programmes|courses|modules|skills|batches|programme-courses|offerings|schedules|assessments')
        ->middleware('permission:academics.structure.manage')
        ->name('academics.catalog');
    Route::view('/results', 'admin.results')
        ->middleware('permission:academics.results.approve')
        ->name('results');
    Route::view('/finance/payments', 'admin.finance-payments')
        ->middleware('permission:finance.payments.record')
        ->name('finance.payments');
    Route::view('/finance/invoices', 'admin.finance-invoices')
        ->middleware('permission:finance.invoices.manage')
        ->name('finance.invoices');
    Route::post('/assessments/exams/{exam}/alignex-sync', function (
        ExamDefinition $exam,
        AlignexHandshake $handshake,
    ) {
        $handshake->syncExam($exam);

        return back()->with('status', 'AlignEx exam synchronized.');
    })->middleware('permission:academics.results.approve')->name('assessments.alignex-sync');
    Route::view('/certificates', 'admin.certificates', ['page' => 'register'])
        ->middleware('permission:certificates.view')
        ->name('certificates');
    Route::view('/certificates/templates', 'admin.certificates', ['page' => 'templates'])
        ->middleware('permission:certificates.manage')
        ->name('certificates.templates');
    Route::view('/certificates/issue', 'admin.certificates', ['page' => 'issue'])
        ->middleware('permission:certificates.issue')
        ->name('certificates.issue');
    Route::view('/certificates/waiver', 'admin.certificates', ['page' => 'waiver'])
        ->middleware('permission:certificates.manage')
        ->name('certificates.waiver');
    Route::view('/certificates/revoke', 'admin.certificates', ['page' => 'revoke'])
        ->middleware('permission:certificates.manage')
        ->name('certificates.revoke');
    Route::view('/communications', 'admin.communications')
        ->middleware('permission:communication.announcements.manage')
        ->name('communications');
    Route::view('/reports', 'reports.dashboard')->name('reports');
});

Route::middleware(['auth', 'active', 'role:Instructor|Super Admin|Academy Admin'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::view('/', 'reports.dashboard')->name('dashboard');
    Route::view('/reports', 'reports.dashboard')->name('reports');
    Route::view('/attendance', 'instructor.attendance')
        ->middleware('permission:attendance.mark')
        ->name('attendance');
    Route::view('/learning', 'instructor.learning')
        ->middleware('permission:learning.manage')
        ->name('learning');
});

Route::middleware(['auth', 'active', 'role:Student|Super Admin|Academy Admin'])->prefix('student')->name('student.')->group(function () {
    Route::view('/', 'reports.dashboard')->name('dashboard');
    Route::view('/learning', 'student.learning')->name('learning');
    Route::view('/finance', 'student.finance')->name('finance');
    Route::post('/invoices/{invoice}/checkout', function (
        Invoice $invoice,
        StartInvoicePayment $startPayment,
        Request $request,
    ) {
        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
        ]);

        return redirect()->away($startPayment->execute(
            auth()->user(),
            $invoice,
            $validated['amount'] ?? null,
        ));
    })->name('invoices.checkout');
    Route::get('/payments/{payment}/return', function (
        Payment $payment,
        Request $request,
        ReconcilePayment $reconcilePayment,
    ) {
        $payment = Payment::query()
            ->whereKey($payment->id)
            ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->firstOrFail();
        $verificationReference = $payment->provider === 'flutterwave'
            ? (string) $request->query(
                'transaction_id',
                $request->query('id', $payment->provider_metadata['transaction_id'] ?? $payment->provider_reference),
            )
            : $payment->provider_reference;
        $payment = $reconcilePayment->execute($payment, $verificationReference);

        return redirect()->route('student.finance')->with(
            'status',
            match ($payment->status) {
                'successful' => 'Your payment has been confirmed.',
                'failed' => 'The payment could not be completed. You can try again.',
                default => 'Your payment is awaiting provider confirmation. Refresh this page shortly.',
            },
        );
    })->name('payments.return');
    Route::get('/payments/{payment}/receipt', function (Payment $payment) {
        $payment = Payment::query()
            ->with(['invoice.items', 'allocations'])
            ->whereKey($payment->id)
            ->where('status', 'successful')
            ->whereNotNull('invoice_id')
            ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->firstOrFail();

        return view('student.payment-receipt', ['payment' => $payment]);
    })->name('payments.receipt');
    Route::get('/certificates', function () {
        $certificates = Certificate::query()
            ->with(['template', 'studentEnrolment.programme'])
            ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->latest('id')
            ->paginate(15);

        return view('student.certificates', ['certificates' => $certificates]);
    })->name('certificates');
    Route::view('/reports', 'reports.dashboard')->name('reports');
    Route::post('/assessments/{exam}/attempt', function (
        ExamDefinition $exam,
        AlignexHandshake $handshake,
    ) {
        $studentEnrolment = StudentCourseEnrolment::query()
            ->with('studentEnrolment.student')
            ->where('course_offering_id', $exam->course_offering_id)
            ->whereHas('studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->where('status', 'active')
            ->firstOrFail();

        $package = $handshake->prepareCandidatePackage($exam, $studentEnrolment);
        $package = $handshake->confirmCandidatePackage($package);

        if (! $package->launch_url) {
            abort(502, 'AlignEx did not return an exam launch URL.');
        }

        return redirect()->away($package->launch_url);
    })->name('assessments.attempt');

    Route::get('/assessments/{exam}/return', function (
        Request $request,
        ExamDefinition $exam,
    ) {
        $payload = $request->query();
        unset($payload['t'], $payload['v1']);
        $rawPayload = http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
        $secret = (string) config('alignex.integration_secret');
        $signature = (string) $request->query('v1');
        $timestamp = (string) $request->query('t');

        if ($secret === '' || ! preg_match('/^\d+$/', $timestamp)
            || ! preg_match('/^[a-f0-9]{64}$/', $signature)
            || abs(time() - (int) $timestamp) > 300
            || ! hash_equals(hash_hmac('sha256', $timestamp.'.'.$rawPayload, $secret), $signature)) {
            abort(401);
        }

        $package = AlignexExamPackage::query()
            ->where('package_id', (string) ($payload['package_id'] ?? ''))
            ->where('exam_definition_id', $exam->id)
            ->whereHas('studentCourseEnrolment.studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->firstOrFail();

        abort_unless(
            $package->alignex_attempt_id === (string) ($payload['attempt_id'] ?? '')
                && $package->alignex_exam_id === (string) ($payload['exam_id'] ?? '')
                && $package->alignex_candidate_id === (string) ($payload['candidate_id'] ?? ''),
            401,
        );

        return redirect()->route('student.assessments.result', [
            'exam' => $exam->id,
        ])->with(
            'status',
            $package->status === 'submitted'
                ? 'Exam submitted. Your AlignEx result has been received.'
                : 'Exam submitted. Your result is being received from AlignEx.',
        );
    })->name('assessments.return');

    Route::get('/assessments/{exam}/result', function (ExamDefinition $exam) {
        $courseResult = CourseResult::query()
            ->whereHas('studentCourseEnrolment.studentEnrolment.student', fn ($query) => $query->where('user_id', auth()->id()))
            ->where('alignex_exam_id', $exam->alignex_exam_id)
            ->latest('id')
            ->first();

        return view('student.assessment-result', [
            'exam' => $exam,
            'courseResult' => $courseResult,
        ]);
    })->name('assessments.result');
});

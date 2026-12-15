<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'student_enrolment_id', 'application_id', 'applicant_profile_id', 'user_id',
        'invoice_number', 'invoice_type', 'currency', 'subtotal', 'gateway_charge',
        'gateway_vat', 'transaction_charges', 'academy_profit', 'academy_vat',
        'gateway_charge_percentage', 'gateway_vat_percentage',
        'academy_profit_percentage', 'academy_vat_percentage',
        'discount_total', 'total', 'paid_amount', 'balance', 'status', 'due_on',
        'voided_by', 'voided_at', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'gateway_charge' => 'decimal:2',
            'gateway_vat' => 'decimal:2',
            'transaction_charges' => 'decimal:2',
            'academy_profit' => 'decimal:2',
            'academy_vat' => 'decimal:2',
            'gateway_charge_percentage' => 'decimal:2',
            'gateway_vat_percentage' => 'decimal:2',
            'academy_profit_percentage' => 'decimal:2',
            'academy_vat_percentage' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'due_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function studentEnrolment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrolment::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(ApplicantProfile::class, 'applicant_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopeForCandidate(Builder $query, User $user, ?int $managedApplicantProfileId): Builder
    {
        $query->where(function (Builder $ownership) use ($user): void {
            $ownership
                ->where('user_id', $user->id)
                ->orWhereHas('studentEnrolment.student', fn (Builder $student) => $student
                    ->where('user_id', $user->id)
                    ->orWhere('guardian_user_id', $user->id));
        });

        return $query->where(function (Builder $context) use ($user, $managedApplicantProfileId): void {
            if ($managedApplicantProfileId !== null) {
                $context
                    ->whereHas('applicant', fn (Builder $applicant) => $applicant
                        ->whereKey($managedApplicantProfileId)
                        ->where('guardian_user_id', $user->id)
                        ->where('is_managed', true))
                    ->orWhereHas('studentEnrolment.student', fn (Builder $student) => $student
                        ->where('applicant_profile_id', $managedApplicantProfileId)
                        ->whereHas('managedApplicant', fn (Builder $applicant) => $applicant
                            ->where('guardian_user_id', $user->id)
                            ->where('is_managed', true)));

                return;
            }

            $context
                ->where(fn (Builder $applicationInvoice) => $applicationInvoice
                    ->whereNotNull('application_id')
                    ->whereNull('applicant_profile_id'))
                ->orWhereHas('applicant', fn (Builder $applicant) => $applicant
                    ->where('user_id', $user->id)
                    ->where('is_managed', false))
                ->orWhereHas('studentEnrolment.student', fn (Builder $student) => $student
                    ->where(function (Builder $studentContext) use ($user): void {
                        $studentContext
                            ->whereNull('applicant_profile_id')
                            ->orWhereHas('managedApplicant', fn (Builder $applicant) => $applicant
                                ->where('user_id', $user->id)
                                ->where('is_managed', false));
                    }));
        });
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

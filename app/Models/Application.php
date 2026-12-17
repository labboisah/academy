<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    protected $fillable = [
        'applicant_profile_id', 'user_id', 'student_id', 'programme_family_id',
        'admission_programme_id', 'academic_session_id', 'reference', 'status',
        'status_reason', 'application_fee', 'fee_currency', 'personal_information',
        'contact_information', 'education_background', 'experience_interest_outcome',
        'guardian_information', 'module_selection_mode', 'skill_selection_mode',
        'tuition_total', 'tuition_currency', 'training_duration_weeks',
        'student_consent', 'guardian_consent', 'consent_version', 'consented_at',
        'paid_at', 'submitted_at', 'reviewed_at', 'reviewed_by', 'approved_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'paid_at' => 'datetime',
            'consented_at' => 'datetime',
            'personal_information' => 'array',
            'contact_information' => 'array',
            'education_background' => 'array',
            'experience_interest_outcome' => 'array',
            'guardian_information' => 'array',
            'application_fee' => 'decimal:2',
            'tuition_total' => 'decimal:2',
            'training_duration_weeks' => 'integer',
            'student_consent' => 'boolean',
            'guardian_consent' => 'boolean',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(ApplicantProfile::class, 'applicant_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(ProgrammeFamily::class, 'programme_family_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(AdmissionProgramme::class, 'admission_programme_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(CourseModule::class, 'application_modules')
            ->withPivot('tuition_amount')
            ->withTimestamps();
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(ProgrammeSkill::class, 'application_skills')
            ->withPivot('fee_amount', 'duration_weeks')
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}

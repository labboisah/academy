<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionDocumentTemplate extends Model
{
    public const DOCUMENTS = [
        'biodata' => 'Biodata',
        'consent' => 'Consent form',
        'payment-evidence' => 'Payment evidence',
        'admission-letter' => 'Admission letter',
    ];

    protected $fillable = [
        'document_key',
        'title',
        'body_text',
        'updated_by',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

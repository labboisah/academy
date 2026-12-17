<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('admission_document_templates')) {
            Schema::create('admission_document_templates', function (Blueprint $table) {
                $table->id();
                $table->string('document_key', 40)->unique();
                $table->string('title', 160);
                $table->text('body_text');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        $timestamp = now();

        DB::table('admission_document_templates')->insertOrIgnore([
            [
                'document_key' => 'biodata',
                'title' => 'Candidate Biodata',
                'body_text' => 'This document records the personal, contact, education and experience information supplied by the candidate in the admission application.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'document_key' => 'consent',
                'title' => 'Student and Guardian Consent',
                'body_text' => <<<'TEXT'
The following expectations support a respectful, safe and productive learning environment:

1. Treat fellow learners, facilitators, staff and visitors with respect; discrimination, harassment, bullying and threats are not acceptable.
2. Attend scheduled learning activities, participate responsibly and communicate promptly when unable to attend.
3. Submit original work, acknowledge sources and do not cheat, plagiarise or assist another person to do so.
4. Use academy equipment, learning accounts, facilities and digital services responsibly, follow instructions and report damage or misuse.
5. Follow reasonable health and safety instructions, keep learning spaces orderly and promptly report hazards or urgent concerns to academy staff.
6. Communicate courteously, use official channels for academy matters and keep contact details current.
7. Respect the privacy and personal information of other learners and staff; do not share another person's records, images or contact details without permission.
8. Provide accurate information and ask academy staff for clarification whenever a rule or requirement is unclear.

By signing below, the student confirms that these expectations have been read and understood and agrees to follow academy policies communicated to the student. Where a guardian signs, the guardian confirms that the expectations have been discussed with the student and agrees to support the student's participation.
TEXT,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'document_key' => 'payment-evidence',
                'title' => 'Registration Payment Evidence',
                'body_text' => 'This statement summarizes the amounts billed, payments received and outstanding balance on registration/tuition invoices recorded for the candidate as of the date shown. Application fees and other invoice types are excluded.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'document_key' => 'admission-letter',
                'title' => 'Admission Letter',
                'body_text' => 'Congratulations on your admission. We are pleased to welcome you to the programme shown below. Please keep this letter with your admission records and contact the Academy if any of the details require correction.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ]);

        if (! Schema::hasTable('admission_document_verifications')) {
            Schema::create('admission_document_verifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained()->cascadeOnDelete();
                $table->string('document_key', 40);
                $table->char('token_hash', 64)->unique();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(
                    ['application_id', 'document_key'],
                    'admission_doc_verify_app_doc_idx',
                );
            });
        } elseif (! Schema::hasIndex(
            'admission_document_verifications',
            ['application_id', 'document_key'],
        )) {
            Schema::table('admission_document_verifications', function (Blueprint $table) {
                $table->index(
                    ['application_id', 'document_key'],
                    'admission_doc_verify_app_doc_idx',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_document_verifications');
        Schema::dropIfExists('admission_document_templates');
    }
};

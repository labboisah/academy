<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('student_enrolment_id')->nullable()->change();
            $table->foreignId('application_id')->nullable()->after('student_enrolment_id')->constrained()->restrictOnDelete();
            $table->foreignId('applicant_profile_id')->nullable()->after('application_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->after('applicant_profile_id')->constrained()->restrictOnDelete();
            $table->string('invoice_type', 30)->default('tuition')->after('invoice_number');
            $table->decimal('gateway_charge', 15, 2)->default(0)->after('subtotal');
            $table->decimal('gateway_vat', 15, 2)->default(0)->after('gateway_charge');
            $table->decimal('transaction_charges', 15, 2)->default(0)->after('gateway_vat');
            $table->decimal('academy_profit', 15, 2)->default(0)->after('transaction_charges');
            $table->decimal('academy_vat', 15, 2)->default(0)->after('academy_profit');
            $table->decimal('gateway_charge_percentage', 5, 2)->default(2)->after('academy_vat');
            $table->decimal('gateway_vat_percentage', 5, 2)->default(7.5)->after('gateway_charge_percentage');
            $table->decimal('academy_profit_percentage', 5, 2)->default(20)->after('gateway_vat_percentage');
            $table->decimal('academy_vat_percentage', 5, 2)->default(7.5)->after('academy_profit_percentage');

            $table->index(['user_id', 'status', 'created_at'], 'invoices_user_status_created_index');
            $table->index(['application_id', 'status'], 'invoices_application_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_user_status_created_index');
            $table->dropIndex('invoices_application_status_index');
            $table->dropConstrainedForeignId('application_id');
            $table->dropConstrainedForeignId('applicant_profile_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'invoice_type', 'gateway_charge', 'gateway_vat', 'transaction_charges',
                'academy_profit', 'academy_vat', 'gateway_charge_percentage',
                'gateway_vat_percentage', 'academy_profit_percentage', 'academy_vat_percentage',
            ]);
            $table->foreignId('student_enrolment_id')->nullable(false)->change();
        });
    }
};

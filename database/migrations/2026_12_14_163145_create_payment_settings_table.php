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
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('gateway_charge_percentage', 5, 2)->default(2);
            $table->decimal('gateway_vat_percentage', 5, 2)->default(7.5);
            $table->decimal('academy_profit_percentage', 5, 2)->default(20);
            $table->decimal('academy_vat_percentage', 5, 2)->default(7.5);
            $table->timestamps();
        });

        DB::table('payment_settings')->insert([
            'gateway_charge_percentage' => '2.00',
            'gateway_vat_percentage' => '7.50',
            'academy_profit_percentage' => '20.00',
            'academy_vat_percentage' => '7.50',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};

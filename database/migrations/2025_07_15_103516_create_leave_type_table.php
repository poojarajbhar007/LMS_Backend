<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLeaveTypeTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();

            // Leave type fields
            $table->string('name'); // e.g., "Earned Leave"
            $table->text('description')->nullable(); // e.g., "Paid leave for planned vacations"
            $table->boolean('is_paid'); // true if paid leave, false if unpaid
            $table->unsignedInteger('entitlement_amount'); // e.g., 10
            $table->enum('entitlement_unit', ['days', 'weeks']); // Unit for entitlement
            $table->enum('entitlement_frequency', ['annual', 'monthly', 'one_time']); // How often reset
            $table->string('code')->unique(); // Short code e.g. 'EL', 'CL'
            $table->integer('default_allocation')->default(0); // Default allocation for new users
            $table->boolean('carry_forward')->default(false); // Can unused days carry over?
            $table->unsignedInteger('notice_period_days')->default(0); // Minimum days notice
            $table->enum('applicable_to', ['all', 'full_time', 'part_time', 'contractor', 'intern'])->default('all'); // Who can use

            $table->boolean('is_active')->default(true); // For enabling/disabling without deleting

            $table->timestamps();
            $table->softDeletes(); // For graceful delete (optional)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
}

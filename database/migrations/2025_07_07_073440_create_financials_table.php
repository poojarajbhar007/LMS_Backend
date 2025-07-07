<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/**
 * Migration to create the financials table.
 *
 * This table stores financial information for users, including Aadhaar number,
 * PAN number, bank account details, and associated user ID.
 */

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('aadhaar_number')->unique();
            $table->string('pan_number')->unique();
            $table->string('account_holder_name');
            $table->string('bank_name');
            $table->string('account_number')->unique();
            $table->string('ifsc_code');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financials');
    }
};

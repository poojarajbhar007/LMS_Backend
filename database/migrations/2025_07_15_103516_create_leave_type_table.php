<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLeaveTypeTable extends Migration
{
    public function up(): void
    {
        Schema::create('leave_type', function (Blueprint $table) {
            $table->id();
            $table->string('leave_type_name');
            $table->integer('max_days_per_year');
            $table->enum('accrual_logic', ['monthly', 'yearly', 'manual']);
            $table->boolean('carry_forward');
            $table->integer('notice_period_days')->default(0);
            $table->enum('type', ['full-time', 'part-time', 'contractor','intern']);
            $table->string('code')->unique();
            $table->timestamps();
            $table->unsignedBigInteger('policy_id')->nullable(); // optional, in case you want some leave types without policies
            $table->foreign('policy_id')->references('id')->on('leave_policies')->onDelete('set null');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_configs');
    }
}

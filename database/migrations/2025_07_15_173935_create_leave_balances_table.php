<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLeaveBalancesTable extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // Employee
            $table->unsignedBigInteger('leave_type_id'); // From leave_type table

            $table->decimal('total_allocated', 5, 2)->default(0); // e.g., 12.00
            $table->decimal('used', 5, 2)->default(0);
            $table->decimal('remaining', 5, 2)->default(0);

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('leave_type_id')->references('id')->on('leave_types')->onDelete('cascade');
            $table->unique(['user_id', 'leave_type_id']); // No duplicate records
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
}

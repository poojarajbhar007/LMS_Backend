<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLeaveTypeFieldsToLeaveTypesTable extends Migration
{
    public function up()
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->float('accrual_amount')->nullable();
            $table->integer('accrual_period')->nullable();
            $table->integer('min_service_months')->nullable();
            $table->enum('gender_eligibility', ['all', 'male', 'female'])->default('all');
            $table->integer('carry_forward_limit')->nullable();
            $table->boolean('encashment_allowed')->default(false);
            $table->integer('encashment_leave_days')->nullable();
        });
    }

    public function down()
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn([
                'accrual_amount',
                'accrual_period',
                'min_service_months',
                'gender_eligibility',
                'carry_forward_limit',
                'encashment_allowed',
                'encashment_leave_days',
            ]);
        });
    }
}
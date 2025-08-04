<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompanyHolidaysTable extends Migration
{
    public function up()
    {
        Schema::create('company_holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('date');
            $table->enum('holiday_type', ['public', 'national_days','festival', 'restricted','company_holiday','state_holiday']); // customize types if needed
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('company_holidays');
    }
}

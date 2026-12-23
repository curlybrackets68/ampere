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
        Schema::create('service_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('amc_id')->nullable()->index();
            $table->unsignedBigInteger('service_id')->nullable()->index()->comment('latest completed service of this customer');
            $table->string('customer_name')->nullable();
            $table->string('mobile', 20)->index();
            $table->text('issues')->nullable()->comment('JSON array of selected problems');
            $table->text('problem_text')->nullable()->comment('Problem faced in service');
            $table->longText('raw_response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_feedbacks');
    }
};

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
        Schema::create('university_master', function (Blueprint $table) {
            $table->id();
            $table->string('uni_name', 200);
            $table->string('state_name', 100);
            $table->string('code', 50);
            $table->string('email', 150)->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('status', 50)->nullable();
            $table->integer('created_by')->nullable();
            $table->dateTime('created_date')->nullable();
            $table->dateTime('update_date')->nullable();
            $table->dateTime('last_modify')->nullable();
            $table->dateTime('deleted_date')->nullable();
            $table->boolean('is_active')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('university_master');
    }
};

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
        Schema::create('form_master', function (Blueprint $table) {
            $table->id();
            $table->integer('module_id')->nullable();
            $table->string('form_name', 200);
            $table->string('form_code', 200)->unique();
            $table->string('form_icon', 200)->nullable();
            $table->integer('menu_order');
            $table->string('controller_name', 100)->nullable();
            $table->string('action_name', 100)->nullable();
            $table->text('action_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('is_menu')->default(0);
            $table->boolean('is_active')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Set the primary key
            $table->primary('id');

            // Add unique constraint for 'formCode'
            $table->unique('form_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_masters');
    }
};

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
        Schema::create('action_masters', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150); // Creates the 'Name' column with varchar(150)
            $table->boolean('is_active')->nullable(); // Creates the 'isActive' column (bit type)
            $table->integer('created_by')->nullable(); // Creates the 'createdBy' column (int type)
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('action_masters');
    }
};

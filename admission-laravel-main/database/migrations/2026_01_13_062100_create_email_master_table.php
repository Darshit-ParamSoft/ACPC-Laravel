<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmailMasterTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('email_masters', function (Blueprint $table) {
            $table->id();  // Equivalent to `emailId` in SQL
            $table->string('email', 100)->nullable();
            $table->string('appPassword', 50)->nullable();
            $table->integer('smtpPort')->nullable();
            $table->string('smtpServer', 100)->nullable();
            $table->boolean('isActive')->nullable();
            $table->integer('createdBy')->nullable();
            $table->timestamp('createdDate')->nullable();
            $table->timestamp('updateDate')->nullable();
            $table->char('lastModify', 1)->nullable();
            $table->timestamp('deletedDate')->nullable();
            $table->timestamps();  // This will add `created_at` and `updated_at` automatically

            $table->primary('id'); // Primary key is automatically set for the `id` column
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('email_masters');
    }
}

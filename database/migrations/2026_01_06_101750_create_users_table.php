<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            // Primary Key (Emp_id)
            $table->id('id');

            // Employee info
            $table->string('Emp_name', 50)->nullable();
            $table->text('Address')->nullable();
            $table->integer('City_id')->nullable();
            $table->string('City', 50)->nullable();
            $table->string('State', 50)->nullable();
            $table->string('Pincode', 50)->nullable();
            $table->string('Email', 50)->nullable();
            $table->string('Password', 50)->nullable();
            $table->string('Mobile', 50)->nullable();
            $table->string('Birthdate', 50)->nullable();
            $table->string('IP_address', 50)->nullable();
            
            // Date-related fields
            $table->string('Insert_date', 50)->nullable();
            $table->string('Update_date', 50)->nullable();
            $table->string('Delete_date', 50)->nullable();

            // Deletion flag and Activity Status
            $table->string('Is_delete', 50)->nullable();
            $table->boolean('IsActive')->nullable();
            $table->text('IsActive_Remark')->nullable();

            // Foreign and other related fields
            $table->integer('U_id')->nullable();
            $table->integer('Role_id')->nullable();
            $table->integer('Fc_id')->nullable();
            $table->integer('College_id')->nullable();
            $table->integer('Desig_id')->nullable();
            $table->string('Emp_code', 50)->nullable();
            $table->string('Note', 50)->nullable();
            $table->string('FormName', 50)->nullable();
            $table->integer('Primary_Emp_Id')->nullable();
            $table->string('EmpStatus', 10)->nullable();
            $table->integer('merge_status')->nullable();
            $table->text('Disci_id')->nullable();
            
            // Timestamps
            $table->timestamps();

            // Optionally, you can add foreign keys if necessary, depending on your relationships
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}

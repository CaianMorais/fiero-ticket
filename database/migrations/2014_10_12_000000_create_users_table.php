<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     * RODE A MIGRATION ESPECIFICANDO A O BANCO CORRETO: ad_users
     * @return void
     */
    public function up()
    {
        Schema::connection('ad_users')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection('ad_users')->dropIfExists('users');
    }
}

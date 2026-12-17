<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Store customer accounts. Customers log in with their mobile number or email and a password. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->char('phone', 10)->unique();
                $table->string('email', 150)->nullable()->unique();
                $table->string('password');
                $table->boolean('is_dealer')->default(false);
                $table->string('business_name', 150)->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

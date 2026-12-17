<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dealer_applications')) {
            return;
        }

        Schema::create('dealer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('business_name', 150);
            $table->string('owner_name', 100);
            $table->string('business_type', 40);
            $table->string('gstin', 15)->nullable();
            $table->char('mobile', 10)->index();
            $table->char('whatsapp', 10)->nullable();
            $table->string('email', 150);
            $table->string('city', 80);
            $table->string('address', 500);
            // [{"key":"cctv","volume":"₹50k – ₹2L / month"}, …]
            $table->json('categories');
            // Paths on the private "local" disk (storage/app/private), never public.
            $table->string('gst_doc')->nullable();
            $table->string('shop_photo')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dealer_applications');
    }
};

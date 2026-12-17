<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who sells each product. Empty means the store itself (config site.name). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'seller')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('seller', 120)->nullable()->after('brand');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'seller')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('seller');
            });
        }
    }
};

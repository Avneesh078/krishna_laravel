<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A private note on each order, written by the shop in admin and never shown to the customer. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'admin_note')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('admin_note', 1000)->nullable()->after('note');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'admin_note')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('admin_note');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin team members with their own login and allowed admin sections, order assignment,
 * and what the dealer panel needs: dealer prices on products and dealer orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('team_members')) {
            Schema::create('team_members', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->char('phone', 10)->unique();
                $table->string('email', 150)->nullable()->unique();
                $table->string('password');
                $table->string('role', 20)->default('staff');
                $table->json('sections');
                $table->string('orders_scope', 20)->default('all');
                $table->boolean('active')->default(true);
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'assigned_to')) {
                $table->foreignId('assigned_to')->nullable()->after('status')->constrained('team_members')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'channel')) {
                $table->string('channel', 20)->default('store')->after('status')->index();
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'dealer_price')) {
                $table->unsignedInteger('dealer_price')->nullable()->after('mrp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('dealer_price'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn('channel');
        });
        Schema::dropIfExists('team_members');
    }
};

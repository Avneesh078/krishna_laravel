<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GST tax invoices made in admin, plus each product's HSN code and GST rate.
 * Money is stored in paise (₹1 = 100), because GST produces fractions of a rupee.
 */
return new class extends Migration
{
    /** Usual HSN codes for the starting categories. The shop can correct any product in admin. */
    private const CATEGORY_HSN = [
        'cameras' => '8525',
        'power' => '8504',
        'network' => '8517',
        'cables' => '8544',
        'computer' => '8471',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('products', 'hsn')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('hsn', 8)->nullable()->after('connection_type');
                $table->decimal('gst_rate', 5, 2)->default(18)->after('hsn');
            });
            foreach (self::CATEGORY_HSN as $category => $hsn) {
                DB::table('products')->where('category', $category)->whereNull('hsn')->update(['hsn' => $hsn]);
            }
        }

        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->increments('id');
                // Financial year ("2026-27") and its running counter make the number: KE/2026-27/0001.
                $table->string('fy', 7);
                $table->unsignedInteger('seq');
                $table->string('number', 20)->unique();
                $table->date('invoice_date');
                $table->unsignedInteger('order_id')->nullable()->index();
                $table->string('payment_mode', 10);
                $table->boolean('prices_include_tax')->default(true);
                // Two-digit GST state code; differs from the shop's state → IGST instead of CGST + SGST.
                $table->char('place_of_supply', 2);

                $table->string('bill_name', 120);
                $table->string('bill_address', 300)->nullable();
                $table->string('bill_phone', 15)->nullable();
                $table->string('bill_gstin', 15)->nullable();
                $table->string('ship_name', 120)->nullable();
                $table->string('ship_address', 300)->nullable();
                $table->string('ship_phone', 15)->nullable();
                $table->string('ship_gstin', 15)->nullable();

                // Paise.
                $table->unsignedBigInteger('taxable');
                $table->unsignedBigInteger('cgst');
                $table->unsignedBigInteger('sgst');
                $table->unsignedBigInteger('igst');
                $table->bigInteger('round_off');
                $table->unsignedBigInteger('total');
                $table->unsignedBigInteger('received')->default(0);
                $table->unsignedBigInteger('previous_balance')->default(0);

                $table->string('notes', 500)->nullable();
                // Issued invoices are never deleted (GST needs unbroken numbering); they are cancelled.
                $table->enum('status', ['issued', 'cancelled'])->default('issued');
                $table->timestamps();

                $table->unique(['fy', 'seq']);
                $table->index('invoice_date');
            });
        }

        if (! Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('invoice_id');
                $table->string('description', 200);
                $table->string('serial_no', 200)->nullable();
                $table->string('hsn', 8)->nullable();
                $table->decimal('qty', 10, 2);
                $table->string('unit', 10)->default('Nos');
                // Price per unit as typed (with or without GST, per the invoice setting), in paise.
                $table->unsignedBigInteger('price');
                $table->decimal('gst_rate', 5, 2);
                // Value before tax and the tax on it, in paise.
                $table->unsignedBigInteger('taxable');
                $table->unsignedBigInteger('tax');

                $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        if (Schema::hasColumn('products', 'hsn')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn(['hsn', 'gst_rate']);
            });
        }
    }
};

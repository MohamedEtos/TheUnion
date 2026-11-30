<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_invoices', function (Blueprint $table) {
            $table->string('status', 30)->default('draft')->change();
            $table->timestamp('started_at')->nullable()->after('total');
            $table->timestamp('completed_at')->nullable()->after('started_at');
        });

        Schema::table('print_invoice_items', function (Blueprint $table) {
            $table->boolean('is_confirmed')->default(false)->after('grand_total');
        });
    }

    public function down(): void
    {
        Schema::table('print_invoice_items', function (Blueprint $table) {
            $table->dropColumn('is_confirmed');
        });

        Schema::table('print_invoices', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'completed_at']);
            $table->enum('status', ['draft', 'saved'])->default('draft')->change();
        });
    }
};

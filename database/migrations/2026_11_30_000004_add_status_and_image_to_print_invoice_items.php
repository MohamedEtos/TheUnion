<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_invoice_items', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->after('is_confirmed');
            $table->string('image_path')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('print_invoice_items', function (Blueprint $table) {
            $table->dropColumn(['status', 'image_path']);
        });
    }
};

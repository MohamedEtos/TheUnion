<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_materials', function (Blueprint $table) {
            $table->decimal('paper_width', 8, 2)->default(60)->after('meter_price');
        });
    }

    public function down(): void
    {
        Schema::table('print_materials', function (Blueprint $table) {
            $table->dropColumn('paper_width');
        });
    }
};

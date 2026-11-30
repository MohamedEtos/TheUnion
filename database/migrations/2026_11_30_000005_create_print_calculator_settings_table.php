<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_calculator_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_material_id')
                ->unique()
                ->constrained('print_materials')
                ->cascadeOnDelete();
            $table->decimal('meter_price', 10, 2)->default(200);
            $table->decimal('paper_width', 8, 2)->default(60);
            $table->decimal('waste_percent', 5, 2)->default(10);
            $table->boolean('enable_press')->default(true);
            $table->string('press_condition_type', 20)->default('area');
            $table->decimal('press_threshold', 10, 2)->default(250);
            $table->decimal('press_price_above', 10, 2)->default(15);
            $table->decimal('press_price_below', 10, 2)->default(1);
            $table->timestamps();
        });

        $materials = DB::table('print_materials')->get();
        $now = now();
        foreach ($materials as $material) {
            DB::table('print_calculator_settings')->insert([
                'print_material_id' => $material->id,
                'meter_price' => $material->meter_price ?? 200,
                'paper_width' => $material->paper_width ?? 60,
                'waste_percent' => 10,
                'enable_press' => true,
                'press_condition_type' => 'area',
                'press_threshold' => 250,
                'press_price_above' => 15,
                'press_price_below' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('print_calculator_settings');
    }
};

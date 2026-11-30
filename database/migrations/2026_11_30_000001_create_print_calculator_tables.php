<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('print_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('meter_price', 10, 2)->default(200);
            $table->decimal('width', 10, 2)->default(60);
            $table->timestamps();
        });

        Schema::create('print_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('operation_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('model_code')->nullable();
            $table->enum('status', ['draft', 'saved'])->default('draft');
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('print_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_invoice_id')->constrained('print_invoices')->cascadeOnDelete();
            $table->string('print_type');
            $table->decimal('meter_price', 10, 2)->default(0);
            $table->decimal('paper_width', 8, 2)->default(60);
            $table->decimal('waste_percent', 5, 2)->default(10);
            $table->decimal('length', 8, 2);
            $table->decimal('width', 8, 2);
            $table->decimal('piece_area', 12, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('print_with_waste', 12, 2);
            $table->decimal('press_cost', 12, 2)->default(0);
            $table->decimal('unit_total', 12, 2);
            $table->decimal('grand_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_invoice_items');
        Schema::dropIfExists('print_invoices');
        Schema::dropIfExists('print_materials');
        Schema::dropIfExists('customers');
    }
};

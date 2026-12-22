<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            // OrderLineType enum: standard (combo and custom pizza in later phases).
            $table->string('type', 20);
            // Only for reports. Everything that is shown is a copy from the moment of ordering.
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 150);
            $table->string('variant_label', 60);
            $table->string('kitchen_station', 100);
            // [{"group": "Crust", "name": "Thin", "price": 5000}], the price in poisha.
            $table->json('options');
            $table->string('note', 200)->nullable();
            // Poisha.
            $table->unsignedInteger('unit_price');
            $table->unsignedTinyInteger('quantity');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};

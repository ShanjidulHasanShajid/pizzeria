<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('combo_choices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('combo_slot_id')->constrained()->cascadeOnDelete();
            // An item of a combo cannot be deleted forever: the combo would silently lose a choice.
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            // Money in poisha (৳1 = 100).
            $table->unsignedInteger('upcharge')->default(0);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['combo_slot_id', 'variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_choices');
    }
};

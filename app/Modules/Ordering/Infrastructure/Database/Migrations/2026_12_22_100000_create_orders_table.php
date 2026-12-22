<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No softDeletes: orders are never deleted.
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 20)->unique();
            // Two requests with the same key are the same order; the database lets only one row in.
            $table->string('idempotency_key', 64)->unique();
            // An order outlives everything it points to, so these ids become null and the names are copies.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 11)->index();
            $table->string('customer_email')->nullable();
            // OrderType enum: delivery, pickup.
            $table->string('type', 20);
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('location_name', 100);
            $table->foreignId('delivery_zone_id')->nullable()->constrained('delivery_zones')->nullOnDelete();
            $table->string('zone_name', 100)->nullable();
            $table->string('delivery_address', 500)->nullable();
            // Null means as soon as possible.
            $table->dateTime('scheduled_at')->nullable();
            $table->string('notes', 500)->nullable();
            // Gift boxes (Phase 15).
            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 11)->nullable();
            $table->string('gift_message', 300)->nullable();
            // Poisha.
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('vat')->default(0);
            $table->unsignedInteger('total');
            // OrderStatus, PaymentMethod and PaymentStatus enums.
            $table->string('status', 20)->index();
            $table->string('payment_method', 30);
            $table->string('payment_status', 20);
            $table->string('cancelled_reason', 500)->nullable();
            // created_at is the moment of ordering.
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * For limited-time combos. Null means no start or no end.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dateTime('available_from')->nullable()->after('is_available');
            $table->dateTime('available_until')->nullable()->after('available_from');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['available_from', 'available_until']);
        });
    }
};

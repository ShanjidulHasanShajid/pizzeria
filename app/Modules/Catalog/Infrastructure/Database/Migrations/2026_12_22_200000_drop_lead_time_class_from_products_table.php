<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What had to be ordered in advance is now sold from stock: 0 minutes.
        DB::table('products')->whereIn('lead_time_class', ['same_day', 'next_day'])->update(['lead_time_minutes' => 0]);
        // LeadTime::MAX_MINUTES at the time of this migration.
        DB::table('products')->where('lead_time_minutes', '>', 240)->update(['lead_time_minutes' => 240]);

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('lead_time_class');
        });
    }

    /** The old classes cannot be known again, so every product becomes made to order. */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('lead_time_class', 20)->default('made_to_order')->after('description');
        });
    }
};

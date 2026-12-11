<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_counters', function (Blueprint $table) {
            if (! Schema::hasColumn('document_counters', 'year')) {
                $table->unsignedSmallInteger('year')->default(now()->year + 543)->after('id');
            }
            if (! Schema::hasColumn('document_counters', 'type')) {
                $table->string('type', 30)->default('internal')->after('year');
            }
        });

        // อัปเดตแถวเดิมให้เป็นปี พ.ศ. ปัจจุบัน
        DB::table('document_counters')
            ->whereNull('year')
            ->orWhere('year', 0)
            ->update([
                'year' => now()->year + 543,
                'type' => 'internal',
            ]);

        Schema::table('document_counters', function (Blueprint $table) {
            $table->unique(['year', 'type'], 'document_counters_year_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('document_counters', function (Blueprint $table) {
            $table->dropUnique('document_counters_year_type_unique');
            $table->dropColumn(['year', 'type']);
        });
    }
};

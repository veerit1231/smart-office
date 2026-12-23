<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::dropIfExists('document_counters');
            Schema::create('document_counters', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();
            });
            return;
        }

        Schema::table('document_counters', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropUnique(['department_id']);
            $table->dropColumn('department_id');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('document_counters', function (Blueprint $table) {
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->unique('department_id');
        });
    }
};

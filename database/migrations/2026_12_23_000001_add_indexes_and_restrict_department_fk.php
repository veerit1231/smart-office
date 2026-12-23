<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index('status', 'documents_status_index');
            $table->index('type', 'documents_type_index');
            $table->index('doc_year', 'documents_doc_year_index');
            $table->index('document_date', 'documents_document_date_index');
            $table->index('doc_no', 'documents_doc_no_index');
        });

        // ป้องกันการแจกจ่ายเอกสารซ้ำให้ผู้รับคนเดียวกัน
        Schema::table('document_distributions', function (Blueprint $table) {
            $table->unique(['document_id', 'user_id'], 'document_distributions_doc_user_unique');
        });

        // เปลี่ยน FK ของ documents.department_id จาก CASCADE เป็น RESTRICT เพื่อป้องกันลบหน่วยงานแล้วเอกสารหาย
        if (DB::getDriverName() === 'mysql') {
            Schema::table('documents', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->foreign('department_id')
                    ->references('id')
                    ->on('departments')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            Schema::table('documents', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->foreign('department_id')
                    ->references('id')
                    ->on('departments')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('document_distributions', function (Blueprint $table) {
            $table->dropUnique('document_distributions_doc_user_unique');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_status_index');
            $table->dropIndex('documents_type_index');
            $table->dropIndex('documents_doc_year_index');
            $table->dropIndex('documents_document_date_index');
            $table->dropIndex('documents_doc_no_index');
        });
    }
};

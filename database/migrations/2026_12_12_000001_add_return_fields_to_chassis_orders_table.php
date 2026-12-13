<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chassis_orders')) {
            Schema::table('chassis_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('chassis_orders', 'return_type')) {
                    $table->string('return_type', 30)->nullable()->after('status');
                }
                if (!Schema::hasColumn('chassis_orders', 'credit_note_number')) {
                    $table->string('credit_note_number', 60)->nullable()->after('return_type');
                }
                if (!Schema::hasColumn('chassis_orders', 'return_justification')) {
                    $table->text('return_justification')->nullable()->after('credit_note_number');
                }
                if (!Schema::hasColumn('chassis_orders', 'returned_at')) {
                    $table->timestamp('returned_at')->nullable()->after('return_justification');
                }
                if (!Schema::hasColumn('chassis_orders', 'returned_by')) {
                    $table->unsignedBigInteger('returned_by')->nullable()->after('returned_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chassis_orders')) {
            Schema::table('chassis_orders', function (Blueprint $table) {
                foreach (['return_type', 'credit_note_number', 'return_justification', 'returned_at', 'returned_by'] as $col) {
                    if (Schema::hasColumn('chassis_orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

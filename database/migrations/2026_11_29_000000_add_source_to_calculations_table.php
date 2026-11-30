<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('calculations', function (Blueprint $table) {
            $table->string('source')->default('auto')->after('module');
            $table->index(['user_id', 'source', 'created_at']);
        });

        // Los cálculos existentes ya fueron guardados explícitamente.
        DB::table('calculations')->update(['source' => 'manual']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('calculations', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'source', 'created_at']);
            $table->dropColumn('source');
        });
    }
};

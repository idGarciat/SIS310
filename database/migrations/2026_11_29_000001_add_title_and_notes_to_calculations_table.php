<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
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
            $table->string('title')->nullable()->after('source');
            $table->text('notes')->nullable()->after('title');
        });

        // Solo los cálculos guardados manualmente llevan título.
        $labels = [
            'pronosticos' => 'Pronósticos',
            'indicadores' => 'Indicadores',
            'pareto' => 'Pareto',
            'pap' => 'PAP',
        ];

        DB::table('calculations')
            ->where('source', 'manual')
            ->whereNull('title')
            ->orderBy('id')
            ->each(function (object $calculation) use ($labels): void {
                $module = $labels[$calculation->module] ?? ucfirst((string) $calculation->module);
                $date = $calculation->created_at
                    ? Carbon::parse($calculation->created_at)->format('d/m/Y H:i')
                    : '';

                DB::table('calculations')
                    ->where('id', $calculation->id)
                    ->update(['title' => trim($module . ' · ' . $date)]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('calculations', function (Blueprint $table) {
            $table->dropColumn(['title', 'notes']);
        });
    }
};

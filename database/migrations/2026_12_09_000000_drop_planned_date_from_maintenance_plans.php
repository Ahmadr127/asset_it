<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
       
        foreach ($this->indexesCoveringPlannedDate() as $name) {
            Schema::table('maintenance_plans', function (Blueprint $table) use ($name) {
                $table->dropIndex($name);
            });
        }

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->dropColumn('planned_date');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->date('planned_date')->nullable()->after('asset_id');
        });

        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->index(['planned_date', 'status']);
        });
    }

    /**
     * @return array<int, string>
     */
    private function indexesCoveringPlannedDate(): array
    {
        return collect(Schema::getIndexes('maintenance_plans'))
            ->filter(fn (array $index) => in_array('planned_date', $index['columns'] ?? [], true))
            ->pluck('name')
            ->all();
    }
};

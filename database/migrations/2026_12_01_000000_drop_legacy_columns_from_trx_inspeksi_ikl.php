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
        $tableName = 'trx_inspeksi_ikl';

        if (! Schema::hasTable($tableName)) {
            return;
        }

        foreach ([
            'p1_dinding_sumur_retak' => 'p1',
            'p2_penutup_tidak_rapat' => 'p2',
            'p3_lantai_becek_retak' => 'p3',
            'p4_spal_tersumbat' => 'p4',
            'p5_air_keruh_berbau' => 'p5',
        ] as $legacyColumn => $standardColumn) {
            if (Schema::hasColumn($tableName, $legacyColumn) && Schema::hasColumn($tableName, $standardColumn)) {
                DB::table($tableName)
                    ->where($standardColumn, 0)
                    ->where($legacyColumn, 1)
                    ->update([$standardColumn => 1]);
            }
        }

        if (Schema::hasColumn($tableName, 'foto_inspeksi') && Schema::hasColumn($tableName, 'foto_bukti')) {
            DB::table($tableName)
                ->whereNull('foto_bukti')
                ->whereNotNull('foto_inspeksi')
                ->where('foto_inspeksi', '!=', '')
                ->update(['foto_bukti' => DB::raw('foto_inspeksi')]);
        }

        $columnsToDrop = array_values(array_filter(
            [
                'p1_dinding_sumur_retak',
                'p2_penutup_tidak_rapat',
                'p3_lantai_becek_retak',
                'p4_spal_tersumbat',
                'p5_air_keruh_berbau',
                'foto_inspeksi',
            ],
            static fn (string $column): bool => Schema::hasColumn($tableName, $column),
        ));

        if ($columnsToDrop !== []) {
            Schema::table($tableName, function (Blueprint $table) use ($columnsToDrop): void {
                $table->dropColumn($columnsToDrop);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableName = 'trx_inspeksi_ikl';

        if (! Schema::hasTable($tableName)) {
            return;
        }

        $legacyIndicators = [
            'p1_dinding_sumur_retak' => 'p1',
            'p2_penutup_tidak_rapat' => 'p2',
            'p3_lantai_becek_retak' => 'p3',
            'p4_spal_tersumbat' => 'p4',
            'p5_air_keruh_berbau' => 'p5',
        ];
        $columnsToAdd = array_values(array_filter(
            array_keys($legacyIndicators),
            static fn (string $column): bool => ! Schema::hasColumn($tableName, $column),
        ));
        $restorePhotoColumn = ! Schema::hasColumn($tableName, 'foto_inspeksi');

        if ($columnsToAdd !== [] || $restorePhotoColumn) {
            Schema::table($tableName, function (Blueprint $table) use ($columnsToAdd, $restorePhotoColumn): void {
                foreach ($columnsToAdd as $column) {
                    $table->boolean($column)->nullable()->default(false);
                }

                if ($restorePhotoColumn) {
                    $table->string('foto_inspeksi', 255)->nullable();
                }
            });
        }

        foreach ($legacyIndicators as $legacyColumn => $standardColumn) {
            if (Schema::hasColumn($tableName, $legacyColumn) && Schema::hasColumn($tableName, $standardColumn)) {
                DB::table($tableName)->update([$legacyColumn => DB::raw($standardColumn)]);
            }
        }

        if (Schema::hasColumn($tableName, 'foto_inspeksi') && Schema::hasColumn($tableName, 'foto_bukti')) {
            DB::table($tableName)->update(['foto_inspeksi' => DB::raw('foto_bukti')]);
        }
    }
};

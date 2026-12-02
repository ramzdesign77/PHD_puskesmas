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

        $indicators = [
            'p1_dinding_sumur_retak' => 'p1',
            'p2_penutup_tidak_rapat' => 'p2',
            'p3_lantai_becek_retak' => 'p3',
            'p4_spal_tersumbat' => 'p4',
            'p5_air_keruh_berbau' => 'p5',
        ];
        $columnsToAdd = array_values(array_filter(
            array_keys($indicators),
            static fn (string $column): bool => ! Schema::hasColumn($tableName, $column),
        ));

        if ($columnsToAdd !== []) {
            Schema::table($tableName, function (Blueprint $table) use ($columnsToAdd): void {
                foreach ($columnsToAdd as $column) {
                    $table->boolean($column)->default(false);
                }
            });
        }

        foreach ($indicators as $indicatorColumn => $duplicateColumn) {
            if (Schema::hasColumn($tableName, $indicatorColumn) && Schema::hasColumn($tableName, $duplicateColumn)) {
                DB::table($tableName)
                    ->where(function ($query) use ($indicatorColumn): void {
                        $query->where($indicatorColumn, 0)->orWhereNull($indicatorColumn);
                    })
                    ->where($duplicateColumn, 1)
                    ->update([$indicatorColumn => 1]);
            }
        }

        if (Schema::hasColumn($tableName, 'foto_inspeksi') && Schema::hasColumn($tableName, 'foto_bukti')) {
            DB::table($tableName)
                ->whereNull('foto_bukti')
                ->whereNotNull('foto_inspeksi')
                ->where('foto_inspeksi', '!=', '')
                ->update(['foto_bukti' => DB::raw('foto_inspeksi')]);
        }

        foreach (array_keys($indicators) as $column) {
            if (Schema::hasColumn($tableName, $column)) {
                DB::table($tableName)->whereNull($column)->update([$column => 0]);
            }
        }

        Schema::table($tableName, function (Blueprint $table) use ($indicators): void {
            foreach (array_keys($indicators) as $column) {
                $table->boolean($column)->default(false)->change();
            }
        });

        $columnsToDrop = array_values(array_filter(
            ['p1', 'p2', 'p3', 'p4', 'p5', 'foto_inspeksi'],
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

        $indicators = [
            'p1_dinding_sumur_retak' => 'p1',
            'p2_penutup_tidak_rapat' => 'p2',
            'p3_lantai_becek_retak' => 'p3',
            'p4_spal_tersumbat' => 'p4',
            'p5_air_keruh_berbau' => 'p5',
        ];
        $columnsToAdd = array_values(array_filter(
            array_values($indicators),
            static fn (string $column): bool => ! Schema::hasColumn($tableName, $column),
        ));
        $restorePhotoColumn = ! Schema::hasColumn($tableName, 'foto_inspeksi');

        if ($columnsToAdd !== [] || $restorePhotoColumn) {
            Schema::table($tableName, function (Blueprint $table) use ($columnsToAdd, $restorePhotoColumn): void {
                foreach ($columnsToAdd as $column) {
                    $table->boolean($column)->default(false);
                }

                if ($restorePhotoColumn) {
                    $table->string('foto_inspeksi', 255)->nullable();
                }
            });
        }

        foreach ($indicators as $indicatorColumn => $duplicateColumn) {
            if (Schema::hasColumn($tableName, $indicatorColumn) && Schema::hasColumn($tableName, $duplicateColumn)) {
                DB::table($tableName)
                    ->where(function ($query) use ($duplicateColumn): void {
                        $query->where($duplicateColumn, 0)->orWhereNull($duplicateColumn);
                    })
                    ->where($indicatorColumn, 1)
                    ->update([$duplicateColumn => 1]);
            }
        }

        if (Schema::hasColumn($tableName, 'foto_inspeksi') && Schema::hasColumn($tableName, 'foto_bukti')) {
            DB::table($tableName)
                ->whereNull('foto_inspeksi')
                ->whereNotNull('foto_bukti')
                ->where('foto_bukti', '!=', '')
                ->update(['foto_inspeksi' => DB::raw('foto_bukti')]);
        }
    }
};

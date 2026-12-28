<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporans') || ! Schema::hasColumn('laporans', 'pelapor_id')) {
            return;
        }

        if ($this->indexExists('laporans', 'laporans_pelapor_created_at_index')) {
            return;
        }

        Schema::table('laporans', function (Blueprint $table): void {
            $table->index(['pelapor_id', 'created_at'], 'laporans_pelapor_created_at_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('laporans') || ! $this->indexExists('laporans', 'laporans_pelapor_created_at_index')) {
            return;
        }

        Schema::table('laporans', function (Blueprint $table): void {
            $table->dropIndex('laporans_pelapor_created_at_index');
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        return match ($driver) {
            'sqlite' => collect($connection->select("PRAGMA index_list('".$table."')"))
                ->contains(fn ($row) => ($row->name ?? null) === $index),
            'mysql', 'mariadb' => ! empty($connection->select(
                'SHOW INDEX FROM `'.$table.'` WHERE Key_name = ?',
                [$index]
            )),
            'pgsql' => ! empty($connection->select(
                'SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?',
                [$table, $index]
            )),
            'sqlsrv' => ! empty($connection->select(
                'SELECT name FROM sys.indexes WHERE object_id = OBJECT_ID(?) AND name = ?',
                [$table, $index]
            )),
            default => false,
        };
    }
};

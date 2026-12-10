<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CatalogosCaviSeeder extends Seeder
{
    private const CATALOGS = [
        'puestos' => ['table' => 'puestos', 'file' => 'puestos.txt', 'import' => true],
        'obras' => ['table' => 'obras', 'file' => 'obras.txt', 'import' => true],
        'departamentos' => ['table' => 'departamentos', 'file' => 'departamentos.txt', 'import' => true],
        'gerencia_trabajadores' => [
            'table' => 'gerencia_trabajadores',
            'file' => 'gerencias.txt',
            'import' => true,
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('cavi_catalog_imports')) {
            throw new RuntimeException(
                'Ejecuta primero la migración de longitud de catálogos y control de importación.'
            );
        }

        if (
            ! Schema::hasTable('migrations')
            || ! DB::table('migrations')
                ->where('migration', '2026_12_10_120000_widen_cavi_catalog_names_and_create_import_ledger')
                ->exists()
            || ! DB::table('migrations')
                ->where('migration', '2026_12_10_130000_create_gerencia_trabajadores_and_link_history')
                ->exists()
        ) {
            throw new RuntimeException(
                'Las migraciones de catálogos y gerencias organizacionales deben estar registradas antes de importar.'
            );
        }

        $catalogEntries = [];
        $prepared = [];

        foreach (self::CATALOGS as $catalog => $definition) {
            $path = database_path('data/cavi/'.$definition['file']);
            $entries = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES) : false;

            if ($entries === false || $entries === []) {
                throw new RuntimeException("No se pudo leer el catálogo CAVI: {$path}");
            }

            $this->assertCatalogCanImport($definition['table'], $entries, $definition['import']);
            $catalogEntries[$catalog] = $entries;
            $prepared[$catalog] = count($entries);
        }

        $inserted = array_fill_keys(array_keys(self::CATALOGS), 0);

        DB::transaction(function () use ($catalogEntries, &$inserted): void {
            foreach (self::CATALOGS as $catalog => $definition) {
                if (! $definition['import']) {
                    continue;
                }

                $entries = $catalogEntries[$catalog];
                foreach ($entries as $offset => $entry) {
                    $position = $offset + 1;
                    $hash = hash('sha256', $entry);
                    $key = [
                        'catalog' => $catalog,
                        'source_file' => $definition['file'],
                        'position' => $position,
                    ];
                    $existingImport = DB::table('cavi_catalog_imports')
                        ->where($key)
                        ->first();

                    if ($existingImport !== null) {
                        if (
                            $existingImport->entry_hash !== $hash
                            || $existingImport->entry_name !== $entry
                            || $existingImport->target_id === null
                        ) {
                            throw new RuntimeException(
                                "La entrada {$definition['file']}:{$position} cambió desde su importación."
                            );
                        }

                        continue;
                    }

                    $now = now();
                    $wasRegistered = DB::table('cavi_catalog_imports')->insertOrIgnore([
                        ...$key,
                        'target_id' => null,
                        'entry_hash' => $hash,
                        'entry_name' => $entry,
                        'created_at' => $now,
                    ]);

                    if ($wasRegistered === 0) {
                        $racedImport = DB::table('cavi_catalog_imports')
                            ->where($key)
                            ->first();

                        if (
                            $racedImport === null
                            || $racedImport->entry_hash !== $hash
                            || $racedImport->entry_name !== $entry
                            || $racedImport->target_id === null
                        ) {
                            throw new RuntimeException(
                                "Conflicto concurrente al importar {$definition['file']}:{$position}."
                            );
                        }

                        continue;
                    }

                    $targetId = DB::table($definition['table'])->insertGetId([
                        'nombre' => $entry,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('cavi_catalog_imports')
                        ->where($key)
                        ->update(['target_id' => $targetId]);
                    $inserted[$catalog]++;
                }
            }
        });

        if ($this->command !== null) {
            foreach (self::CATALOGS as $catalog => $definition) {
                $message = "{$catalog}: {$prepared[$catalog]} entradas preparadas";
                $message .= $definition['import']
                    ? ", {$inserted[$catalog]} nuevas."
                    : '; importación omitida para proteger gerencias de acceso.';
                $this->command->info($message);
            }
        }
    }

    /**
     * @param  list<string>  $entries
     */
    private function assertCatalogCanImport(string $table, array $entries, bool $import): void
    {
        $columns = Schema::getColumns($table);
        $nameColumn = collect($columns)->firstWhere('name', 'nombre');

        if ($nameColumn === null) {
            throw new RuntimeException("La tabla {$table} no contiene la columna nombre.");
        }

        $driver = DB::connection()->getDriverName();
        $has255CharacterCapacity = $driver === 'sqlite'
            || (
                preg_match(
                    '/(?:(?:n?varchar|n?char)|character varying|character)\s*\((\d+)\)/i',
                    $nameColumn['type'],
                    $matches,
                ) === 1
                && (int) $matches[1] >= 255
            );

        if (! $has255CharacterCapacity) {
            throw new RuntimeException(
                "La columna {$table}.nombre debe ser VARCHAR(255) antes de importar."
            );
        }

        $uniqueNameIndex = collect(Schema::getIndexes($table))
            ->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['nombre']);

        if ($import && $uniqueNameIndex) {
            throw new RuntimeException(
                "La tabla {$table} tiene un índice UNIQUE sobre nombre; no se pueden conservar los registros originales."
            );
        }

        foreach ($entries as $offset => $entry) {
            if ($entry === '' || mb_strlen($entry) > 255) {
                throw new RuntimeException(
                    "Entrada vacía o mayor de 255 caracteres en {$table}, posición ".($offset + 1).'.'
                );
            }
        }
    }
}

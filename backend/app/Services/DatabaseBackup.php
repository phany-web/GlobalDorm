<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;

/**
 * Every table, every row, as one .sql file.
 *
 * The super admin console has a single button behind this: "Save all data". It
 * is a copy of the database rather than a curated export, so it takes tables
 * nobody wrote a model for as well - `migrations`, `sessions`, the sanctum
 * tokens - because a restore has to put back what was there, not what a report
 * thought was interesting.
 *
 * The file is plain SQL for the engine it was taken from: `DELETE` each table,
 * then `INSERT` its rows back. Foreign keys are switched off around that, in the
 * vendor's own words, because the tables are written in name order and a child
 * row would otherwise arrive before its parent. The statements and the two
 * switches are therefore engine-specific - `SET FOREIGN_KEY_CHECKS` for MySQL,
 * `PRAGMA foreign_keys` for SQLite, `session_replication_role` for Postgres -
 * and the header says which one it is.
 *
 * Values are quoted through the connection's own PDO, so a name with an
 * apostrophe, a Khmer address or a NULL comes out the way the server stores it;
 * anything that is not valid UTF-8 (a photo column, a PDF in the documents
 * table) is written as a hex literal instead, which is how each engine spells
 * "these are bytes, not text".
 */
class DatabaseBackup
{
    /**
     * Rows per INSERT statement.
     *
     * One statement per row is a file with as many lines as the database has
     * rows - thousands of them for a dorm - while everything in one statement
     * makes a single unreadable line and a packet the size of the table. Two
     * hundred keeps a line short enough to read and a statement small enough to
     * send.
     */
    private const CHUNK = 200;

    /**
     * The dump, ready to be handed to the browser.
     *
     * @return array{sql: string, tables: int, rows: int}
     */
    public static function dump(?Connection $connection = null): array
    {
        $connection ??= DB::connection();
        $pdo = $connection->getPdo();
        $grammar = $connection->getQueryGrammar();
        $driver = $connection->getDriverName();

        $sql = [self::header($connection, $driver)];
        $prologue = self::foreignKeys($driver, false);

        if ($prologue !== '') {
            $sql[] = $prologue;
        }

        $tables = 0;
        $rows = 0;

        foreach (self::tables() as $table) {
            $records = $connection->table($table)->get();
            $tables++;
            $rows += $records->count();

            $sql[] = '--';
            $sql[] = '-- '.$table.' ('.$records->count().' '.($records->count() === 1 ? 'row' : 'rows').')';
            $sql[] = '--';
            $sql[] = 'DELETE FROM '.$grammar->wrapTable($table).';';

            foreach ($records->chunk(self::CHUNK) as $chunk) {
                $columns = array_keys((array) $chunk->first());

                $values = $chunk->map(function ($record) use ($pdo, $driver, $columns) {
                    $record = (array) $record;

                    return '('.implode(', ', array_map(
                        fn ($column) => self::value($pdo, $driver, $record[$column] ?? null),
                        $columns,
                    )).')';
                });

                $sql[] = 'INSERT INTO '.$grammar->wrapTable($table)
                    .' ('.implode(', ', array_map(fn ($column) => $grammar->wrap($column), $columns)).')'
                    .' VALUES '.$values->implode(', ').';';
            }
        }

        $epilogue = self::foreignKeys($driver, true);

        if ($epilogue !== '') {
            $sql[] = $epilogue;
        }

        return [
            'sql' => implode("\n", $sql)."\n",
            'tables' => $tables,
            'rows' => $rows,
        ];
    }

    /**
     * The name the browser saves the file under.
     */
    public static function filename(): string
    {
        return 'dormpay-backup-'.now()->format('Y-m-d-His').'.sql';
    }

    /**
     * Every table in the schema, in the order they are written.
     *
     * Sorted, so the same database always produces the same file; SQLite's own
     * bookkeeping tables are left out, since they belong to the engine and not
     * to GSCDorm.
     *
     * @return list<string>
     */
    private static function tables(): array
    {
        return collect(Schema::getTables())
            ->map(fn (array $table) => $table['name'])
            ->reject(fn (string $table) => str_starts_with($table, 'sqlite_'))
            ->sort()
            ->values()
            ->all();
    }

    /**
     * What the file is, and how to put it back.
     */
    private static function header(Connection $connection, string $driver): string
    {
        $database = $connection->getDatabaseName();

        $restore = match ($driver) {
            'mysql', 'mariadb' => 'mysql -h HOST -u USER -p '.$database.' < '.self::filename(),
            'sqlite' => 'sqlite3 '.$database.' < '.self::filename(),
            'pgsql' => 'psql -h HOST -U USER -d '.$database.' -f '.self::filename(),
            default => 'run it with the client for '.$driver,
        };

        return implode("\n", [
            '-- GSCDorm database backup',
            '-- Generated: '.now()->toIso8601String(),
            '-- Application: '.config('app.name').' ('.app()->environment().')',
            '-- Driver: '.$driver.', database: '.$database,
            '--',
            '-- Restore into an empty database of the same engine:',
            '--   '.$restore,
            '--',
            '-- The file deletes every row in every table before inserting, and it',
            '-- switches foreign key checks off while it runs, so it is not a patch',
            '-- to apply to a live database - it is a replacement for one.',
        ]);
    }

    /**
     * The statement that turns foreign key checks off (or back on) for this
     * engine, in the engine's own dialect.
     */
    private static function foreignKeys(string $driver, bool $on): string
    {
        return match ($driver) {
            'mysql', 'mariadb' => 'SET FOREIGN_KEY_CHECKS='.($on ? 1 : 0).';',
            'sqlite' => 'PRAGMA foreign_keys='.($on ? 'ON' : 'OFF').';',
            'pgsql' => 'SET session_replication_role = '.($on ? 'origin' : 'replica').';',
            default => '',
        };
    }

    /**
     * One value as SQL: NULL bare, numbers bare, everything else quoted by the
     * server's own PDO - and bytes as hex rather than as text that is about to
     * be mangled by the file's encoding.
     */
    private static function value(PDO $pdo, string $driver, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return var_export($value, true);
        }

        if ($value instanceof DateTimeInterface) {
            return $pdo->quote($value->format('Y-m-d H:i:s'));
        }

        $value = (string) $value;

        if (! mb_check_encoding($value, 'UTF-8')) {
            return self::bytes($driver, $value);
        }

        return $pdo->quote($value);
    }

    /**
     * A binary value as a literal each engine understands.
     */
    private static function bytes(string $driver, string $value): string
    {
        $hex = bin2hex($value);

        return match ($driver) {
            'mysql', 'mariadb' => '0x'.$hex,
            'sqlite' => "X'".$hex."'",
            'pgsql' => "decode('".$hex."', 'hex')",
            default => "X'".$hex."'",
        };
    }
}

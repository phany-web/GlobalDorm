<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Dorm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * "Save all data" is one button and one file, and for many offices it will be
 * the only copy of the database that exists anywhere. So what is checked here
 * is not the status code on its own: it is that nothing is left out of the
 * file, that the file is SQL the engine could read back, and that only a super
 * admin can pull it.
 *
 * The suite runs on SQLite, which is where the engine-specific lines below
 * (`PRAGMA foreign_keys`) come from; the MySQL build of the same file uses
 * `SET FOREIGN_KEY_CHECKS`.
 */
class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_nobody_but_a_super_admin_may_take_the_database_out(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_LEADER, User::ROLE_STUDENT] as $role) {
            $user = $this->makeUser($role.'@example.com', $role);

            $this->withToken($user->createToken('test')->plainTextToken)
                ->get('/api/super-admin/database/backup')
                ->assertForbidden();
        }
    }

    public function test_a_super_admin_gets_every_table_and_every_row(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN);
        Dorm::create(['name' => 'Dorm A', 'code' => 'DORM-A']);

        $response = $this->backup($superAdmin);

        $response->assertOk();
        $this->assertStringContainsString('application/sql', $response->headers->get('content-type'));
        $this->assertStringContainsString('dormpay-backup-', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.sql', $response->headers->get('content-disposition'));

        $sql = $response->getContent();
        $grammar = DB::connection()->getQueryGrammar();

        // Every table in the schema has a section of its own - the ones with a
        // model, and the ones with only a migration behind them (`migrations`,
        // `sessions`, the sanctum tokens).
        foreach ($this->tables() as $table) {
            $this->assertStringContainsString(
                '-- '.$table.' (',
                $sql,
                $table.' is missing from the backup',
            );
            $this->assertStringContainsString(
                'DELETE FROM '.$grammar->wrapTable($table).';',
                $sql,
                $table.' is never emptied, so a restore would double its rows',
            );
        }

        // And the rows themselves, not just the tables they sit in.
        $this->assertStringContainsString('Dorm A', $sql);
        $this->assertStringContainsString('super@example.com', $sql);
        $this->assertStringContainsString(
            'INSERT INTO '.$grammar->wrapTable('users'),
            $sql,
            'the accounts are written as INSERT statements',
        );
    }

    public function test_a_name_with_an_apostrophe_survives_the_round_trip(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN);
        $this->makeUser('sok@example.com', User::ROLE_STUDENT, "Sok O'Brien");

        $sql = $this->backup($superAdmin)->getContent();

        $this->assertStringContainsString(
            "'Sok O''Brien'",
            $sql,
            'the quote is doubled, so the INSERT still parses on restore',
        );
    }

    public function test_the_file_says_what_it_is_and_how_to_restore_it(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN);

        $sql = $this->backup($superAdmin)->getContent();

        $this->assertStringContainsString('-- DormPay database backup', $sql);
        $this->assertStringContainsString('-- Generated: ', $sql);
        $this->assertStringContainsString('-- Restore into an empty database of the same engine:', $sql);

        // Foreign keys are off between the DELETE and the last INSERT, and back
        // on at the end: the tables are written in name order, so a child row
        // arrives before its parent.
        $this->assertStringContainsString('PRAGMA foreign_keys=OFF;', $sql);
        $this->assertStringEndsWith("PRAGMA foreign_keys=ON;\n", $sql, 'checks are switched back on at the end');
    }

    public function test_taking_the_backup_is_recorded_in_the_audit_trail(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN);

        $this->backup($superAdmin);

        $log = AuditLog::where('action', 'database_backup')->sole();

        $this->assertSame($superAdmin->id, $log->user_id);
        $this->assertSame('system', $log->category);
        $this->assertSame('warning', $log->severity, 'a full copy of the database is worth noticing');
        $this->assertSame(count($this->tables()), $log->metadata['tables']);
        $this->assertGreaterThan(0, $log->metadata['rows']);
        $this->assertGreaterThan(0, $log->metadata['bytes']);
    }

    public function test_the_file_reads_back_into_an_empty_database(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN, "Sok O'Brien");
        $this->makeUser('student@example.com', User::ROLE_STUDENT);
        Dorm::create(['name' => 'Dorm A', 'code' => 'DORM-A']);

        $sql = $this->backup($superAdmin)->getContent();

        // A database with the same schema and nothing in it: the state an office
        // would be restoring into after losing the real one.
        $path = tempnam(sys_get_temp_dir(), 'dormpay-restore-');

        config(['database.connections.restore' => [
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $this->artisan('migrate', ['--database' => 'restore', '--force' => true])
                ->assertExitCode(0);

            $restore = DB::connection('restore');
            $restore->getPdo()->exec($sql);

            $this->assertSame(2, $restore->table('users')->count(), 'the accounts come back');
            $this->assertSame(
                "Sok O'Brien",
                $restore->table('users')->where('email', 'super@example.com')->value('name'),
                'with the apostrophe intact',
            );
            $this->assertSame('Dorm A', $restore->table('dorms')->value('name'), 'and the dorm');
        } finally {
            DB::purge('restore');
            @unlink($path);
        }
    }

    /* ---------------------------------------------------------------------
     | Fixtures and helpers
     |--------------------------------------------------------------------- */

    private function backup(User $superAdmin)
    {
        return $this->withToken($superAdmin->createToken('test')->plainTextToken)
            ->get('/api/super-admin/database/backup');
    }

    /**
     * The tables the backup is expected to cover: everything the engine reports
     * except SQLite's own bookkeeping.
     *
     * @return list<string>
     */
    private function tables(): array
    {
        return collect(Schema::getTables())
            ->map(fn (array $table) => $table['name'])
            ->reject(fn (string $table) => str_starts_with($table, 'sqlite_'))
            ->values()
            ->all();
    }

    private function makeUser(string $email, string $role, string $name = 'Test Person'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'secret123',
            'role' => $role,
            'approval_status' => 'approved',
        ]);
    }
}

<?php

namespace App\Console\Commands;

use App\Services\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Copies every file that is still on the local public disk up to Cloudinary
 * and rewrites the column it lives in, so nothing keeps pointing at /storage.
 *
 *   php artisan media:to-cloudinary --dry-run
 *   php artisan media:to-cloudinary
 */
class MediaToCloudinary extends Command
{
    protected $signature = 'media:to-cloudinary
                            {--dry-run : Show what would move without changing anything}
                            {--delete-local : Also remove the local copy after a successful upload}';

    protected $description = 'Move locally stored photos, documents and voice notes to Cloudinary';

    /** table => [columns that hold a file] */
    private const TARGETS = [
        'users' => ['photo'],
        'students' => ['vehicle_photo_1', 'vehicle_photo_2'],
        'documents' => ['file_path'],
        'maintenance_requests' => ['photo'],
        'messages' => ['attachment_path'],
    ];

    /** Which Cloudinary folder each column belongs in. */
    private const FOLDERS = [
        'photo' => 'avatars',
        'vehicle_photo_1' => 'vehicles',
        'vehicle_photo_2' => 'vehicles',
        'file_path' => 'documents',
        'attachment_path' => 'chat',
    ];

    public function handle(): int
    {
        if (! MediaStorage::configured()) {
            $this->error('Cloudinary is not configured - set CLOUDINARY_* in .env first.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $this->info('Cloudinary cloud: '.MediaStorage::cloudName().($dry ? '  (DRY RUN)' : ''));

        $moved = 0;
        $skipped = 0;
        $failed = 0;

        foreach (self::TARGETS as $table => $columns) {
            foreach ($columns as $column) {
                $rows = DB::table($table)->whereNotNull($column)->where($column, '!=', '')->get(['id', $column]);

                foreach ($rows as $row) {
                    $value = $row->{$column};

                    // Already on Cloudinary (or an external Google avatar).
                    if (str_starts_with($value, 'http')) {
                        $skipped++;
                        continue;
                    }

                    $relative = MediaStorage::localPath($value);
                    if (! $relative || ! Storage::disk('public')->exists($relative)) {
                        $this->warn("  {$table}#{$row->id}.{$column} -> file missing on disk ({$value})");
                        $failed++;
                        continue;
                    }

                    $this->line("  {$table}#{$row->id}.{$column}: {$relative}");

                    if ($dry) {
                        $moved++;
                        continue;
                    }

                    try {
                        $url = MediaStorage::putLocalPath($relative, self::FOLDERS[$column] ?? 'misc');
                        DB::table($table)->where('id', $row->id)->update([$column => $url]);
                        $this->line('      -> '.$url);

                        if ($this->option('delete-local')) {
                            Storage::disk('public')->delete($relative);
                        }

                        $moved++;
                    } catch (\Throwable $e) {
                        $this->error('      FAILED: '.$e->getMessage());
                        $failed++;
                    }
                }
            }
        }

        $this->newLine();
        $this->info($dry
            ? "Would move {$moved} file(s); {$skipped} already remote; {$failed} missing."
            : "Moved {$moved} file(s) to Cloudinary; {$skipped} already remote; {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}

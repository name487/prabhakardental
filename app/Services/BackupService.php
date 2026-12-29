<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Setting;
use App\Models\User;
use Generator;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Database-independent, encrypted backups.
 *
 * File layout: magic, secretstream header, then length-prefixed encrypted chunks of a gzip stream of JSON lines.
 * The key is derived from APP_KEY, which is also needed to read encrypted columns, so APP_KEY must be kept safe separately.
 */
class BackupService
{
    private const MAGIC = "DCMSBK01\n";

    private const CHUNK = 1 << 20;

    /** Runtime tables, and the backup catalogue itself, are not part of a backup. */
    private const EXCLUDED = ['cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'password_reset_tokens', 'migrations', 'backups', 'sqlite_sequence'];

    public function disk(): Filesystem
    {
        return Storage::disk(config('clinic.backup.disk'));
    }

    public function path(Backup $backup): string
    {
        return trim((string) config('clinic.backup.path'), '/').'/'.$backup->filename;
    }

    public function create(string $trigger, ?User $user = null): Backup
    {
        $temporary = tempnam(sys_get_temp_dir(), 'dcms');

        try {
            $rows = $this->write($temporary);
            $filename = 'dcms-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.dcmsbak';
            $backup = new Backup([
                'filename' => $filename,
                'disk' => config('clinic.backup.disk'),
                'trigger' => $trigger,
                'size' => filesize($temporary),
                'row_count' => $rows,
                'checksum' => hash_file('sha256', $temporary),
                'created_by' => $user?->id,
            ]);

            $stream = fopen($temporary, 'rb');
            $stored = $this->disk()->writeStream($this->path($backup), $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            if ($stored === false || $this->disk()->size($this->path($backup)) !== $backup->size) {
                throw new RuntimeException('The backup could not be written to storage.');
            }
            $backup->save();
            AuditLog::record('backup', "Backup {$filename} created ({$trigger})", $backup);

            return $backup;
        } finally {
            @unlink($temporary);
        }
    }

    public function prune(): int
    {
        $days = max(1, Setting::int('backup_retention_days'));
        $old = Backup::query()->where('created_at', '<', now()->subDays($days))
            ->whereKeyNot(Backup::query()->latest('id')->value('id') ?? 0)->get();
        foreach ($old as $backup) {
            Storage::disk($backup->disk)->delete($this->path($backup));
            $backup->delete();
        }

        return $old->count();
    }

    /** Copies a stored backup to a local temporary file, checking it is unchanged. The caller removes the file. */
    public function fetch(Backup $backup): string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'dcms');
        $source = Storage::disk($backup->disk)->readStream($this->path($backup));
        if (! $source) {
            @unlink($temporary);
            throw new RuntimeException('The backup file is missing from storage.');
        }
        file_put_contents($temporary, $source);
        fclose($source);

        if (! hash_equals($backup->checksum, hash_file('sha256', $temporary))) {
            @unlink($temporary);
            throw new RuntimeException('The backup file does not match its checksum and may be damaged.');
        }

        return $temporary;
    }

    /**
     * Replaces all clinic data with the contents of a backup file. The file is fully verified first,
     * a safety backup is taken, and any failure rolls the database back.
     */
    public function restore(string $file, ?User $user = null): int
    {
        $expected = $this->verify($file);
        $safety = $this->create('pre-restore', $user);

        $tables = $this->tables();
        $actor = $user?->email ?? 'command line';

        $rows = DB::transaction(function () use ($file, $tables, $expected): int {
            DB::table('sessions')->delete();
            foreach (array_reverse($tables) as $table) {
                DB::table($table)->delete();
            }

            $rows = 0;
            $buffer = [];
            $current = null;
            $flush = function () use (&$buffer, &$current): void {
                if ($buffer !== []) {
                    DB::table($current)->insert($buffer);
                    $buffer = [];
                }
            };
            foreach ($this->read($file) as $line) {
                if (! isset($line['t'])) {
                    continue;
                }
                if ($line['t'] !== $current || count($buffer) >= 25) {
                    $flush();
                    $current = $line['t'];
                }
                $buffer[] = $line['r'];
                $rows++;
            }
            $flush();
            if ($rows !== $expected) {
                throw new RuntimeException("Only {$rows} of {$expected} rows could be restored, so nothing was changed.");
            }
            $this->resetSequences($tables);

            return $rows;
        });

        Setting::flush();
        // The person restoring may not exist in the restored data, so they are named in the description.
        AuditLog::create([
            'user_id' => $user && User::query()->whereKey($user->id)->where('email', $user->email)->exists() ? $user->id : null,
            'action' => 'restore',
            'description' => "Database restored by {$actor}; previous data kept in {$safety->filename}",
        ]);

        return $rows;
    }

    /** Reads the whole file, proving it is complete, authentic and from the same schema version. Returns the row count. */
    public function verify(string $file): int
    {
        $rows = 0;
        $footer = null;
        $tables = $this->tables();

        foreach ($this->read($file) as $index => $line) {
            if ($index === 0) {
                if (($line['migrations'] ?? null) !== $this->migrations()) {
                    throw new RuntimeException('This backup was made by a different version of the application. Deploy that version, restore, then upgrade.');
                }
            } elseif (isset($line['t'])) {
                if (! in_array($line['t'], $tables, true)) {
                    throw new RuntimeException('The backup contains an unknown table.');
                }
                $rows++;
            } else {
                $footer = $line['rows'] ?? null;
            }
        }
        if ($footer !== $rows) {
            throw new RuntimeException('The backup file is incomplete.');
        }

        return $rows;
    }

    private function write(string $target): int
    {
        $out = fopen($target, 'wb');
        chmod($target, 0600);
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
        fwrite($out, self::MAGIC.$header);
        $gzip = deflate_init(ZLIB_ENCODING_GZIP);
        $pending = '';

        $push = function (string $data, bool $final = false) use (&$state, &$pending, $out): void {
            $pending .= $data;
            while (strlen($pending) >= self::CHUNK || $final) {
                $chunk = substr($pending, 0, self::CHUNK);
                $pending = substr($pending, self::CHUNK);
                $last = $final && $pending === '';
                $sealed = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $last
                    ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL
                    : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
                if (fwrite($out, pack('N', strlen($sealed)).$sealed) !== strlen($sealed) + 4) {
                    throw new RuntimeException('The disk is full; the backup was not completed.');
                }
                if ($last) {
                    break;
                }
            }
        };
        $line = fn (array $data) => $push(deflate_add($gzip, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n", ZLIB_NO_FLUSH));

        $rows = 0;
        $line(['app' => 'dcms', 'created_at' => now()->toIso8601String(), 'migrations' => $this->migrations()]);

        // One repeatable-read transaction gives every table the same point in time.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && DB::transactionLevel() === 0) {
            DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        }
        DB::transaction(function () use ($line, &$rows): void {
            if (DB::getDriverName() === 'pgsql' && DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            foreach ($this->tables() as $table) {
                $query = DB::table($table);
                $records = Schema::hasColumn($table, 'id') ? $query->lazyById(500) : $query->cursor();
                foreach ($records as $record) {
                    $line(['t' => $table, 'r' => (array) $record]);
                    $rows++;
                }
            }
        });
        $line(['rows' => $rows]);
        $push(deflate_add($gzip, '', ZLIB_FINISH), true);
        fclose($out);

        return $rows;
    }

    /** @return Generator<int, array<string, mixed>> */
    private function read(string $file): Generator
    {
        $in = fopen($file, 'rb');

        try {
            if (fread($in, strlen(self::MAGIC)) !== self::MAGIC) {
                throw new RuntimeException('This is not a DCMS backup file.');
            }
            $header = fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (strlen((string) $header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
                throw new RuntimeException('The backup file is incomplete.');
            }
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());
            $gzip = inflate_init(ZLIB_ENCODING_GZIP);
            $text = '';
            $final = false;

            while (! $final) {
                $length = fread($in, 4);
                if (strlen((string) $length) !== 4) {
                    throw new RuntimeException('The backup file is incomplete.');
                }
                $size = unpack('N', $length)[1];
                if ($size < 1 || $size > self::CHUNK + 64) {
                    throw new RuntimeException('The backup file is damaged.');
                }
                $opened = sodium_crypto_secretstream_xchacha20poly1305_pull($state, (string) stream_get_contents($in, $size));
                if ($opened === false) {
                    throw new RuntimeException('The backup file is damaged, or was made with a different APP_KEY.');
                }
                [$chunk, $tag] = $opened;
                $final = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
                $text .= inflate_add($gzip, $chunk);
                $lines = explode("\n", $text);
                $text = array_pop($lines);
                foreach ($lines as $line) {
                    yield json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                }
            }
        } finally {
            fclose($in);
        }
    }

    private function key(): string
    {
        $appKey = (string) config('app.key');
        $raw = str_starts_with($appKey, 'base64:') ? base64_decode(substr($appKey, 7)) : $appKey;

        return hash_hkdf('sha256', $raw, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES, 'dcms-backup-v1');
    }

    /** @return list<string> */
    private function migrations(): array
    {
        return DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
    }

    /** @return list<string> Tables with parents before children, so rows can be inserted without disabling constraints. */
    private function tables(): array
    {
        $names = array_diff(array_column(Schema::getTables(DB::getDriverName() === 'sqlite' ? null : Schema::getCurrentSchemaName()), 'name'), self::EXCLUDED);
        sort($names);
        $parents = [];
        foreach ($names as $name) {
            $parents[$name] = array_diff(array_column(Schema::getForeignKeys($name), 'foreign_table'), [$name]);
        }

        $ordered = [];
        while ($parents !== []) {
            $ready = array_keys(array_filter($parents, fn (array $needs) => array_diff($needs, $ordered) === []));
            if ($ready === []) {
                throw new RuntimeException('Circular foreign keys prevent a backup.');
            }
            array_push($ordered, ...$ready);
            $parents = array_diff_key($parents, array_flip($ready));
        }

        return $ordered;
    }

    /** @param list<string> $tables */
    private function resetSequences(array $tables): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'id')) {
                DB::statement("select setval(pg_get_serial_sequence('{$table}', 'id'), coalesce((select max(id) from {$table}), 0) + 1, false)");
            }
        }
    }

    public function describe(Throwable $error): string
    {
        return $error instanceof RuntimeException && ! $error instanceof \PDOException
            ? $error->getMessage()
            : 'The operation failed and no data was changed. Details are in the server log.';
    }
}

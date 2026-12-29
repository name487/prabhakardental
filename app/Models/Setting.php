<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    public static function get(string $key): ?string
    {
        self::$cache ??= self::query()->pluck('value', 'key')->all();
        $value = self::$cache[$key] ?? null;

        if ($value !== null && in_array($key, config('clinic.secret_settings'), true)) {
            return Crypt::decryptString($value);
        }

        return $value ?? config("clinic.defaults.{$key}");
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function put(string $key, ?string $value): void
    {
        $secret = in_array($key, config('clinic.secret_settings'), true);
        $old = self::get($key);
        if ($old === $value) {
            return;
        }

        self::query()->updateOrCreate(['key' => $key], [
            'value' => $secret && $value !== null ? Crypt::encryptString($value) : $value,
        ]);
        self::flush();

        AuditLog::record('settings', "Setting {$key} changed", null, null, [
            $key => $secret ? ['old' => '[hidden]', 'new' => '[changed]'] : ['old' => $old, 'new' => $value],
        ]);
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /** The notice shown to patients, and the exact text stored with each consent. */
    public static function consentNotice(): string
    {
        $contact = (string) self::get('privacy_contact');

        return self::get('consent_notice').($contact === '' ? '' : " Contact for privacy requests and grievances: {$contact}");
    }
}

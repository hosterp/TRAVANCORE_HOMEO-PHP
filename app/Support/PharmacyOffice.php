<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class PharmacyOffice
{
    /**
     * @return Collection<int, array{key: string, name: string, connection: string, is_main: bool, enabled: bool}>
     */
    public static function all(): Collection
    {
        return collect(config('pharmacy_offices.offices', []))
            ->map(fn (array $office): array => [
                'key' => (string) ($office['key'] ?? ''),
                'name' => (string) ($office['name'] ?? ''),
                'connection' => (string) ($office['connection'] ?? config('database.default')),
                'is_main' => (bool) ($office['is_main'] ?? false),
                'enabled' => (bool) ($office['enabled'] ?? false),
            ])
            ->filter(fn (array $office): bool => $office['key'] !== '' && $office['enabled'])
            ->values();
    }

    /**
     * @return array{key: string, name: string, connection: string, is_main: bool, enabled: bool}|null
     */
    public static function find(string $key): ?array
    {
        return self::all()->firstWhere('key', $key);
    }

    public static function defaultKey(): string
    {
        return (string) config('pharmacy_offices.default', 'main');
    }

    public static function mainKey(): string
    {
        $main = self::all()->firstWhere('is_main', true);

        return $main['key'] ?? self::defaultKey();
    }

    public static function connectionFor(string $officeKey): string
    {
        $office = self::find($officeKey);

        return $office['connection'] ?? (string) config('database.default');
    }

    public static function label(string $officeKey): string
    {
        $office = self::find($officeKey);
        if ($office !== null) {
            return $office['name'];
        }

        $configured = config('pharmacy_offices.offices.'.$officeKey.'.name');

        return is_string($configured) && $configured !== ''
            ? $configured
            : strtoupper($officeKey);
    }

    public static function userOfficeKey(?User $user): string
    {
        $key = strtolower(trim((string) ($user?->office_key ?: self::defaultKey())));

        return self::find($key)['key'] ?? self::defaultKey();
    }

    public static function userIsMain(?User $user): bool
    {
        $office = self::find(self::userOfficeKey($user));

        return (bool) ($office['is_main'] ?? false);
    }

    /**
     * Offices whose stock a user may view.
     *
     * @return Collection<int, array{key: string, name: string, connection: string, is_main: bool, enabled: bool}>
     */
    public static function accessibleFor(?User $user): Collection
    {
        if (self::userIsMain($user)) {
            return self::all();
        }

        $key = self::userOfficeKey($user);

        return self::all()->where('key', $key)->values();
    }

    /**
     * Offices that may appear as From / To on Medicine Location Transfer.
     * Any enabled office DB can participate (MAIN ↔ BRANCH), including when the
     * UI is running against the branch database on another port.
     *
     * @return Collection<int, array{key: string, name: string, connection: string, is_main: bool, enabled: bool}>
     */
    public static function transferOfficesFor(?User $user = null): Collection
    {
        return self::all();
    }

    /**
     * Target databases available for Medicine Location Transfer.
     *
     * @return Collection<int, array{key: string, name: string, connection: string, is_main: bool, enabled: bool}>
     */
    public static function transferTargetsFor(?User $user, ?string $fromOfficeKey = null): Collection
    {
        $from = $fromOfficeKey ?: self::userOfficeKey($user);

        return self::transferOfficesFor($user)
            ->reject(fn (array $office): bool => $office['key'] === $from)
            ->values();
    }
}

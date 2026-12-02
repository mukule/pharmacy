<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Holds the tenant (pharmacy) and branch the current request or CLI job is working for.
 *
 * Set once per request by the TenantFilter (web/API) or per tenant inside CLI loops.
 * Everything tenant-aware (TenantModel, services, raw queries) reads from here,
 * never from the browser.
 */
final class TenantContext
{
    private static ?int $tenantId = null;
    private static ?int $branchId = null;
    private static ?int $userId   = null;
    private static ?string $role  = null;

    /** Managers and cashiers are locked to their own branch. Owners can switch. */
    private static bool $restrictBranch = true;

    public static function set(int $tenantId, ?int $branchId, ?int $userId = null, ?string $role = null): void
    {
        self::$tenantId       = $tenantId;
        self::$branchId       = $branchId;
        self::$userId         = $userId;
        self::$role           = $role;
        self::$restrictBranch = $role !== 'owner';
    }

    /** Display data for the current request (tenant row, staff profile, active branch row, branch list). */
    private static array $meta = [];

    public static function setMeta(array $meta): void
    {
        self::$meta = $meta + self::$meta;
    }

    public static function meta(string $key, mixed $default = null): mixed
    {
        return self::$meta[$key] ?? $default;
    }

    public static function clear(): void
    {
        self::$meta           = [];
        self::$tenantId       = null;
        self::$branchId       = null;
        self::$userId         = null;
        self::$role           = null;
        self::$restrictBranch = true;
    }

    public static function hasTenant(): bool
    {
        return self::$tenantId !== null;
    }

    /** Fails closed: any tenant-scoped query without a tenant is a bug. */
    public static function tenantId(): int
    {
        if (self::$tenantId === null) {
            throw new RuntimeException('No tenant context set. Tenant-scoped data cannot be accessed.');
        }

        return self::$tenantId;
    }

    /** The branch the user is currently operating in (selling, receiving stock). */
    public static function branchId(): ?int
    {
        return self::$branchId;
    }

    public static function requireBranchId(): int
    {
        if (self::$branchId === null) {
            throw new RuntimeException('No active branch selected.');
        }

        return self::$branchId;
    }

    public static function setBranchId(?int $branchId): void
    {
        self::$branchId = $branchId;
    }

    public static function userId(): ?int
    {
        return self::$userId;
    }

    public static function role(): ?string
    {
        return self::$role;
    }

    public static function restrictsBranch(): bool
    {
        return self::$restrictBranch;
    }
}

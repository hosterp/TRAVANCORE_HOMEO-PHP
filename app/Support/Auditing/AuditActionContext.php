<?php

namespace App\Support\Auditing;

class AuditActionContext
{
    private static ?int $actionId = null;

    private static ?string $actorName = null;

    private static ?string $actorEmail = null;

    private static ?int $actorId = null;

    private static ?string $actorType = null;

    public static function start(
        int $actionId,
        ?string $actorName = null,
        ?string $actorEmail = null,
        ?int $actorId = null,
        ?string $actorType = null,
    ): void {
        self::$actionId = $actionId;
        self::$actorName = $actorName;
        self::$actorEmail = $actorEmail;
        self::$actorId = $actorId;
        self::$actorType = $actorType;
    }

    public static function currentId(): ?int
    {
        return self::$actionId;
    }

    public static function actorName(): ?string
    {
        return self::$actorName;
    }

    public static function actorEmail(): ?string
    {
        return self::$actorEmail;
    }

    public static function actorId(): ?int
    {
        return self::$actorId;
    }

    public static function actorType(): ?string
    {
        return self::$actorType;
    }

    public static function clear(): void
    {
        self::$actionId = null;
        self::$actorName = null;
        self::$actorEmail = null;
        self::$actorId = null;
        self::$actorType = null;
    }
}

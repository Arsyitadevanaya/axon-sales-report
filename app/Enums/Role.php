<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Analyst = 'analyst';
    case Viewer = 'viewer';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function canExport(): bool
    {
        return $this === self::Admin || $this === self::Analyst;
    }

    public function canManageUsers(): bool
    {
        return $this === self::Admin;
    }
}

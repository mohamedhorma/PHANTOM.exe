<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case User = 'user';

    /**
     * Gate abilities granted by the role (see AppServiceProvider).
     * Editors manage content; only administrators change settings and accounts.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Admin => ['manage-content', 'manage-settings', 'manage-users'],
            self::Editor => ['manage-content'],
            self::User => [],
        };
    }
}

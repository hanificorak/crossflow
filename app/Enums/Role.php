<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'yonetici';
    case Staff = 'personel';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::Staff => __('Staff'),
        };
    }
}

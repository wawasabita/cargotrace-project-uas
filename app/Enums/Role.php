<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Operator = 'operator';
    case Customer = 'customer';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }
}

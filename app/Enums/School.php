<?php

namespace App\Enums;

enum School: string
{
    case Senior = 'senior';
    case Prep = 'prep';

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        return self::cases();
    }

    public function label(): string
    {
        return match ($this) {
            self::Senior => 'Senior School',
            self::Prep => 'Prep School',
        };
    }

    /**
     * The permission that lets an admin manage this school's links.
     */
    public function permission(): string
    {
        return 'manage '.$this->value.' school';
    }

    /**
     * @return list<Audience>
     */
    public function audiences(): array
    {
        return array_values(array_filter(
            Audience::cases(),
            fn (Audience $audience): bool => $audience->school() === $this,
        ));
    }
}

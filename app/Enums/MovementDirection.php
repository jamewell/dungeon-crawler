<?php

namespace App\Enums;

enum MovementDirection: string
{
    case NORTH = 'north';
    case SOUTH = 'south';
    case EAST = 'east';
    case WEST = 'west';

    public function opposite(): self
    {
        return match ($this) {
            self::NORTH => self::SOUTH,
            self::SOUTH => self::NORTH,
            self::EAST => self::WEST,
            self::WEST => self::EAST,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function getDirections(): array
    {
        return array_map(fn ($case) => $case->value, self::cases());
    }
}

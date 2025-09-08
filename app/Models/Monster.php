<?php

namespace App\Models;

class Monster extends Character
{
    public function __construct(
        private string $name,
        protected int $health,
        protected int $attack,
        protected int $defence,
        private int $xpValue,
    ) {

    }

    public function getStats(): array
    {
        return [
            'name' => $this->name,
            'health' => $this->health,
            'attack' => $this->attack,
            'defense' => $this->defence,
            'xpValue' => $this->xpValue
        ];
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAttack(): int
    {
        return $this->attack;
    }

    public function getXpValue(): int
    {
        return $this->xpValue;
    }
}

<?php
namespace App\Models;

abstract class Character {
    protected function __construct(
        protected int $health,
        protected int $attack,
        protected int $defence,
    )
    {
        
    }

    public function takeDamage(int $damage): void
    {
        $this->health -= max(0, $damage - $this->defence);
    }

    public function isAlive(): bool
    {
        return $this->health > 0;
    }

    /** @return array<string,mixed> */
    abstract public function getStats(): array;
    abstract public function getAttack(): int;
}
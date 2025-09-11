<?php

namespace App\Models;

use App\Enums\ItemType;

class Player extends Character
{
    /**
     * @param array<Item> $inventory
     */
    public function __construct(
        protected int $health = 100,
        private int $maxHealth = 100,
        protected int $attack = 10,
        protected int $defence = 5,
        private array $inventory = [],
        private int $score = 0,
        private int $currentRoomId = 0,
    ) {
    }

    public function heal(int $amount): void
    {
        $this->health = min($this->maxHealth, $this->health + $amount);
    }

    public function addToInventory(Item $item): void
    {
        $this->inventory[] = $item;
        $this->score += $item->getValue();
    }

    public function getStats(): array
    {
        return [
            'health' => $this->health,
            'maxHealth' => $this->maxHealth,
            'attack' => $this->attack,
            'defence' => $this->defence,
            'score' => $this->score,
            'inventory' => array_map(fn (Item $item) => $item->getName(), $this->inventory),
        ];
    }

    public function getCurrentRoomId(): int
    {
        return $this->currentRoomId;
    }

    public function setCurrentRoomId(int $roomId): void
    {
        $this->currentRoomId = $roomId;
    }

    public function getAttack(): int
    {
        return $this->attack;
    }

    public function increaseAttack(int $amount): void
    {
        $this->attack += $amount;
    }

    public function increaseDefence(int $amount): void
    {
        $this->defence += $amount;
    }

    public function addToScore(int $amount): void
    {
        $this->score += $amount;
    }
}

<?php
namespace App\Models;


class Player {
    /**
     * @param array<Item> $inventory
     */
    public function __construct(
        private int $health = 100,
        private int $maxHealth = 100,
        private int $attack = 10,
        private int $defence = 5,
        private array $inventory = [],
        private int $score = 0,
        private int $currentRoomId = 0,
    )
    {
        
    }

    public function takeDamage(int $damage): void
    {
        $this->health -= max(0, $damage - $this->defence);
    }

    public function heal(int $amount): void
    {
        $this->health = min($this->maxHealth, $this->health + $amount);
    }

    public function isAlive(): bool
    {
        return $this->health > 0;
    }

    public function addToInventory(Item $item): void
    {
        $this->inventory[] = $item;
        $this->score += $item->getValue();
    }

    /**
     * @return array<string,mixed>
     */
    public function getStats(): array
    {
        return [
            'health' => $this->health,
            'maxHealth' => $this->maxHealth,
            'attack' => $this->attack,
            'defence' => $this->defence,
            'score' => $this->score,
            'inventory' => array_map(fn(Item $item) => $item->getName(), $this->inventory),
        ];
    }

    public function getCurrentRoomId(): int {
        return $this->currentRoomId;
    }

    public function setCurrentRoomId(int $roomId): void {
        $this->currentRoomId = $roomId;
    }

    public function getAttack(): int {
        return $this->attack;
    }
}
<?php

namespace App\Models;

class Room
{
    /**
     * @param array<string, int> $exits
     */
    public function __construct(
        private int $id,
        private string $description,
        private ?Monster $monster,
        private ?Item $item,
        private bool $isExit = false,
        private array $exits = [],
        private bool $visited = false,
    ) {

    }

    public function addMonster(Monster $monster): void
    {
        $this->monster = $monster;
    }

    public function addItem(Item $item): void
    {
        $this->item = $item;
    }

    public function setAsExit(): void
    {
        $this->isExit = true;
    }

    public function markVisited(): void
    {
        $this->visited = true;
    }

    /** @return array<string,mixed> */
    public function getState(): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'hasMonster' => $this->monster !== null,
            'monster' => $this->monster?->getStats(),
            'hasItem' => $this->item !== null,
            'item' => $this->item?->getStats(),
            'isExit' => $this->isExit,
            'exits' => $this->exits,
            'visited' => $this->visited
        ];
    }

    public function getItem(): ?Item
    {
        return $this->item;
    }

    public function removeItem(): void
    {
        $this->item = null;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getMonster(): ?Monster
    {
        return $this->monster;
    }

    public function removeMonster(): void
    {
        $this->monster = null;
    }

    public function isExit(): bool
    {
        return $this->isExit;
    }

    /** @return array<mixed> */
    public function getExits(): array
    {
        return $this->exits;
    }

    public function addExit(string $direction, int $roomId): void
    {
        $this->exits[$direction] = $roomId;
    }
}

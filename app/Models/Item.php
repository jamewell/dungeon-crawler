<?php

namespace App\Models;

use App\Enums\ItemType;

class Item
{
    public function __construct(
        private string $name,
        private ItemType $type,
        private int $value,
        private int $effect = 0,
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function getStats(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type->value,
            'value' => $this->value,
            'effect' => $this->effect,
        ];
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function getEffect(): int
    {
        return $this->effect;
    }

    public function getType(): string
    {
        return $this->type->value;
    }
}

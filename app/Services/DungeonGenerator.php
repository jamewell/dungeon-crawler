<?php

namespace App\Services;

use App\Enums\ItemType;
use App\Enums\MovementDirection;
use App\Models\Item;
use App\Models\Monster;
use App\Models\Room;

class DungeonGenerator
{
    /**
     * @param array<int, Room> $rooms
     */
    public function __construct(
        private array $rooms = [],
        private int $size = 10,
    ) {

    }

    /**
     * @return array<int, Room>
     */
    public function generate(): array
    {
        $this->createRooms();
        $this->connectRooms();
        $this->populateRooms();

        return $this->rooms;
    }

    private function createRooms(): void
    {
        $descriptions = [
            "A damp, musty room with moss-covered walls.",
            "A large chamber with a high ceiling and echoing drips.",
            "A narrow passage that seems to twist and turn.",
            "A room filled with ancient cobwebs and dust.",
            "A circular chamber with strange markings on the floor.",
            "A room that smells of sulfur and decay.",
            "A brightly lit room with glowing crystals.",
            "A room filled with broken furniture and debris.",
            "A cold room with frost on the walls.",
            "A warm room with steam rising from cracks in the floor."
        ];

        for ($i = 0; $i < $this->size; $i++) {
            $description = $descriptions[array_rand($descriptions)];
            $this->rooms[$i] = new Room(
                id: $i,
                description: $description,
                monster: null,
                item: null
            );
        }
    }

    private function connectRooms(): void
    {
        $directions = MovementDirection::getDirections();

        for ($i = 0; $i < $this->size - 1; $i++) {
            $direction = MovementDirection::from($directions[array_rand($directions)]);

            $this->rooms[$i]->addExit($direction->value, $i + 1);
            $this->rooms[$i + 1]->addExit($direction->opposite()->value, $i);
        }

        $this->addRandomConnections();

    }

    private function addRandomConnections(): void
    {
        $maxExtraConnections = (int) ($this->size / 3);
        $directions = MovementDirection::getDirections();

        for ($i = 0; $i < $maxExtraConnections; $i++) {
            $room1 = rand(0, $this->size - 1);
            $room2 = rand(0, $this->size - 1);

            if ($room1 !== $room2 && abs($room1 - $room2) > 1) {
                $direction = MovementDirection::from($directions[array_rand($directions)]);

                $this->rooms[$room1]->addExit($direction->value, $room2);
                $this->rooms[$room2]->addExit($direction->opposite()->value, $room1);
            }
        }
    }

    private function populateRooms(): void
    {
        $monsters = [
            new Monster("Goblin", 30, 8, 2, 25),
            new Monster("Orc", 50, 12, 4, 40),
            new Monster("Skeleton", 25, 10, 3, 30),
            new Monster("Spider", 20, 6, 1, 20),
            new Monster("Dragon", 80, 18, 8, 100)
        ];

        $items = [
            new Item("Health Potion", ItemType::POTION, 15, 20),
            new Item("Gold Coin", ItemType::TREASURE, 10),
            new Item("Rusty Sword", ItemType::WEAPON, 25, 3),
            new Item("Steel Sword", ItemType::WEAPON, 40, 5),
            new Item("Leather Armor", ItemType::ARMOR, 30, 2),
            new Item("Chain Mail", ItemType::ARMOR, 50, 4),
            new Item("Magic Ring", ItemType::TREASURE, 75),
            new Item("Dragon Scale", ItemType::TREASURE, 100)
        ];

        $monsterRooms = array_rand(array_flip(range(1, $this->size - 1)), (int) ($this->size / 3));
        $itemRooms = array_rand(array_flip(range(1, $this->size - 1)), (int) ($this->size / 4));

        if (!is_array($monsterRooms)) {
            $monsterRooms = [$monsterRooms];
        }
        if (!is_array($itemRooms)) {
            $itemRooms = [$itemRooms];
        }

        foreach ($monsterRooms as $roomId) {
            if (isset($this->rooms[$roomId]) && rand(0, 1) && null === $this->rooms[$roomId]->getMonster()) {
                $this->rooms[$roomId]->addMonster($monsters[array_rand($monsters)]);
            }
        }

        foreach ($itemRooms as $roomId) {
            if (isset($this->rooms[$roomId]) && rand(0, 1) && null === $this->rooms[$roomId]->getItem()) {
                $this->rooms[$roomId]->addItem($items[array_rand($items)]);
            }
        }

        do {
            $exitRoom = rand((int)($this->size * 0.7), $this->size - 1);
        } while (
            in_array($exitRoom, $monsterRooms) ||
            in_array($exitRoom, $itemRooms)
        );
        $this->rooms[$exitRoom]->setAsExit();
    }
}

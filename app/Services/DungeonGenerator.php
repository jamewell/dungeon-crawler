<?php

namespace App\Services;

use App\Enums\ItemType;
use App\Enums\MovementDirection;
use App\Models\Item;
use App\Models\Monster;
use App\Models\Room;
use InvalidArgumentException;

class DungeonGenerator
{
    /**
     * @param array<int, Room> $rooms
     */
    public function __construct(
        private array $rooms = [],
        private int $size = 10,
        private float $exitRoomThreshold = 0.7,
        private float $monsterRoomFraction = 0.33,
        private float $itemRoomFraction = 0.25,
    ) {
        if ($this->size < 2) {
            throw new InvalidArgumentException("Dungeon size must be at least 2.");
        }
    }

    /**
     * @return array<int, Room>
     */
    public function generate(): array
    {
        $this->createRooms();

        $this->connectMaze();
        $this->placeMonsters();
        $this->placeItems();
        $this->placeExit();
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

    /**
    * Generate maze-like connectivity using randomized DFS.
    * Ensures all rooms are reachable and creates a spanning tree (no cycles).
    *
    */
    private function connectMaze(): void
    {
        $visited = array_fill(0, $this->size, false);
        $stack = [0];
        $visited[0] = true;

        $direction = MovementDirection::getDirections();

        while (!empty($stack)) {
            $current = end($stack);
            $neighbours = array_values(
                array_filter(
                    range(0, $this->size - 1),
                    fn ($id) => !$visited[$id] && $id !== $current && abs($id - $current) > 1
                )
            );

            if (empty($neighbours)) {
                array_pop($stack);
                continue;
            }

            $next = $neighbours[random_int(0, count($neighbours) - 1)];
            $visited[$next] = true;
            $stack[] = $next;

            if (count($direction) > 0) {
                $dir = MovementDirection::from($direction[random_int(0, count($direction) - 1)]);

                $this->rooms[$current]->addExit($dir->value, $next);
                $this->rooms[$next]->addExit($dir->opposite()->value, $current);
            }
        }
        
    }

    private function placeMonsters(): void
    {
        $monsterCount = max(1, (int) floor($this->size * $this->monsterRoomFraction));

        $candidateRooms = array_values(
            array_filter(
                $this->rooms,
                fn (Room $room) => $room->getMonster() === null && !$room->isExit()
            )
        );
        shuffle($candidateRooms);
        $selectedRooms = array_slice(
            $candidateRooms,
            0,
            min($monsterCount, count($candidateRooms))
        );

        $monsterNames = ["Goblin", "Orc", "Troll", "Skeleton", "Zombie", "Spider", "Bat", "Rat"];

        foreach ($selectedRooms as $room) {
            $name = $monsterNames[array_rand($monsterNames)];
            $health = random_int(20, 50);
            $attack = random_int(5, 15);
            $defence = random_int(1, 5);
            $value = random_int(10, 50);

            $room->addMonster(new Monster($name, $health, $attack, $defence, $value));
        }
    }

    private function placeItems(): void
    {
        $itemCount = max(1, (int) floor($this->size * $this->itemRoomFraction));

        $candidateRooms = array_values(
            array_filter(
                $this->rooms,
                fn (Room $room) => $room->getItem() === null && !$room->isExit()
            )
        );
        shuffle($candidateRooms);
        $selectedRooms = array_slice(
            $candidateRooms,
            0,
            min($itemCount, count($candidateRooms))
        );

        $items = [
            new Item("Health Potion", ItemType::POTION, 15, 20),
            new Item("Gold Coin", ItemType::TREASURE, 10),
            new Item("Rusty Sword", ItemType::WEAPON, 25, 4),
            new Item("Steel Sword", ItemType::WEAPON, 40, 8),
            new Item("Leather Armor", ItemType::ARMOR, 30, 2),
            new Item("Chain Mail", ItemType::ARMOR, 50, 4),
            new Item("Magic Ring", ItemType::TREASURE, 75),
            new Item("Dragon Scale", ItemType::TREASURE, 100)
        ];

        foreach ($selectedRooms as $room) {
            $item = $items[array_rand($items)];
            $room->addItem($item);
        }
    }

    private function placeExit(): void
    {
        $start = (int) floor($this->size * $this->exitRoomThreshold);
        $end = $this->size - 1;

        $candidateRooms = [];

        for ($i = $start; $i <= $end; $i++) {
            if (isset($this->rooms[$i]) && !$this->rooms[$i]->isExit()) {
                $candidateRooms[] = $this->rooms[$i];
            }
        }

        $freeRooms = array_filter(
            $candidateRooms,
            fn (Room $room) => $room->getMonster() === null && $room->getItem() === null
        );

        if (!empty($freeRooms)) {
            $exitRoom = $freeRooms[array_rand($freeRooms)];
        } elseif (!empty($candidateRooms)) {
            $exitRoom = $candidateRooms[array_rand($candidateRooms)];
        } else {
            $exitRoom = $this->rooms[array_rand($this->rooms)];
        }

        $exitRoom->setAsExit();
    }
}

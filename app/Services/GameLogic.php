<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Enums\ItemType;
use App\Enums\MovementDirection;
use App\Models\Monster;
use App\Models\Player;
use App\Models\Room;

class GameLogic
{
    /**
     * @param array<int, Room> $dungeon
     */
    public function __construct(
        private Player $player,
        private int $dungeonSize = 15,
        private array $dungeon = [],
        private bool $inCombat = false,
        private ?Monster $currentMonster = null,
        private GameStatus $status = GameStatus::EXPLORING,
    ) {
        $generator = new DungeonGenerator(size: $this->dungeonSize);
        $this->dungeon = $generator->generate();

        $this->getCurrentRoom()->markVisited();
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function movePlayer(string $direction): array
    {
        if ($this->inCombat) {
            return ['success' => false, 'message' => 'You cannot move while in combat!'];
        }

        $directionEnum = MovementDirection::tryFrom($direction);
        if (!$directionEnum) {
            return ['success' => false, 'message' => 'Invalid direction!'];
        }

        $currentRoom = $this->getCurrentRoom();
        $exits = $currentRoom->getExits();

        if (!array_key_exists($directionEnum->value, $exits)) {
            return ['success' => false, 'message' => 'You cannot move in that direction!'];
        }

        $newRoomId = $exits[$directionEnum->value];
        $newRoom = $this->dungeon[$newRoomId];
        $this->player->setCurrentRoomId($newRoomId);
        $newRoom->markVisited();

        $message = "You moved {$directionEnum->value} to: " . $newRoom->getDescription();

        if ($newRoom->getMonster()) {
            $this->inCombat = true;
            $this->currentMonster = $newRoom->getMonster();
            $this->status = GameStatus::COMBAT;
            $message .= " You encountered a " . $this->currentMonster->getName() . "!";
        }

        if ($newRoom->isExit()) {
            $this->status = GameStatus::WON;
            $message .= " You've found the exit and won the game!";
        }

        return ['success' => true, 'message' => $message];
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function attack(): array
    {
        if (!$this->inCombat || !$this->currentMonster) {
            return ['success' => false, 'message' => 'You are not in combat!'];
        }

        // Player attacks monster
        $damageToMonster = $this->player->getAttack();
        $this->currentMonster->takeDamage($damageToMonster);
        $message = "You dealt {$damageToMonster} damage to the " . $this->currentMonster->getName() . ".";

        if (!$this->currentMonster->isAlive()) {
            $xpGained = $this->currentMonster->getXpValue();
            $this->player->addToScore($xpGained);
            $this->getCurrentRoom()->removeMonster();
            $this->inCombat = false;
            $this->currentMonster = null;
            $this->status = GameStatus::EXPLORING;
            $message .= " You defeated the monster and gained {$xpGained} XP!";
            return ['success' => true, 'message' => $message];
        }

        // Monster attacks player
        $damageToPlayer = $this->currentMonster->getAttack();
        $this->player->takeDamage($damageToPlayer);
        $message .= " The " . $this->currentMonster->getName() . " dealt {$damageToPlayer} damage to you.";

        if (!$this->player->isAlive()) {
            $this->status = GameStatus::DEAD;
            return ['success' => true, 'message' => $message . " You have died! Game over."];
        }

        return ['success' => true, 'message' => $message];
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function pickupItem(): array
    {
        if ($this->inCombat) {
            return ['success' => false, 'message' => 'You cannot pick up items while in combat!'];
        }

        $currentRoom = $this->getCurrentRoom();
        $item = $currentRoom->getItem();

        if (!$item) {
            return ['success' => false, 'message' => 'There is no item to pick up in this room!'];
        }

        $this->player->addToInventory($item);

        if ($item->getType() === ItemType::POTION) {
            $this->player->heal($item->getEffect());
            $message = "You used a " . $item->getName() . " and healed " . $item->getEffect() . " HP!";
        } else {
            $message = "You picked up a " . $item->getName() . ".";

            if ($item->getType() === ItemType::WEAPON) {
                $this->player->increaseAttack($item->getEffect());
                $message .= " Your attack increased by " . $item->getEffect() . "!";
            } elseif ($item->getType() === ItemType::ARMOR) {
                $this->player->increaseDefence($item->getEffect());
                $message .= " Your defence increased by " . $item->getEffect() . "!";
            }
        }

        $currentRoom->removeItem();

        return ['success' => true, 'message' => $message];
    }

    /** @return array<string,mixed> */
    public function getGameState(): array
    {
        $currentRoom = $this->getCurrentRoom();

        return [
            'player' => $this->player->getStats(),
            'room' => $currentRoom->getState(),
            'currentRoomId' => $this->player->getCurrentRoomId(),
            'inCombat' => $this->inCombat,
            'currentMonster' => $this->currentMonster?->getStats(),
            'status' => $this->status->value,
            'map' => $this->generateMap()
        ];
    }

    /** @return array<int, array<string,mixed>> */
    private function generateMap(): array
    {
        $map = [];
        foreach ($this->dungeon as $roomId => $room) {
            $state = $room->getState();
            $map[$roomId] = [
                'description' => $state['description'],
                'visited' => $state['visited'],
                'isExit' => $state['isExit'],
                'hasMonster' => $state['hasMonster'],
                'hasItem' => $state['hasItem'],
                'exits' => $state['exits'],
            ];
        }
        return $map;
    }

    private function getCurrentRoom(): Room
    {
        return $this->dungeon[$this->player->getCurrentRoomId()];
    }
}

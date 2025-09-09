<?php

namespace App\Controllers;

use App\Core\SessionManager;
use App\Models\Player;
use App\Services\GameLogic;

class GameController
{
    public function __construct(
        private GameLogic $game,
        private SessionManager $session
    ) {
        $this->initializeGame();
    }

    private function initializeGame(): void
    {
        if (!$this->session->has('game')) {
            $this->game = new GameLogic(new Player());
            $this->session->set('game', $this->game);
        } else {
            $this->game = $this->session->get('game');
        }
    }

    /**
     * @param string $action
     * @param string|null $direction
     * @return array<string, mixed>
     */
    public function handleAction(string $action, ?string $direction = null): array
    {
        $result = ['success' => false, 'message' => 'Invalid action.'];

        switch ($action) {
            case 'move':
                if ($direction) {
                    $this->game->movePlayer($direction);
                }
                break;
            case 'attack':
                $this->game->attack();
                break;
            case 'pickup':
                $this->game->pickupItem();
                break;
            case 'restart':
                $this->session->clear('game');
                $this->game = new GameLogic(new Player());
                $this->session->set('game', $this->game);
                $result = ['success' => true, 'message' => 'Game has been reset.'];
                break;
        }

        $this->session->set('game', $this->game);

        return array_merge($result, $this->getGameState());
    }

    /** @return array<string, mixed> */
    public function getGameState(): array
    {
        return $this->game->getGameState();
    }
}

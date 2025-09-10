<?php
require_once __DIR__ . '/../vendor/autoload.php';

session_start();

use App\Controllers\GameController;
use App\Core\SessionManager;
use App\Models\Player;
use App\Services\GameLogic;

$gameController = new GameController(new GameLogic(new Player()), new SessionManager());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $direction = $_POST['direction'] ?? null;

    if ($action) {
        $result = $gameController->handleAction($action, $direction);
        echo json_encode($result);
        exit;
    }
}

// Initial page load
$gameState = $gameController->getGameState();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dungeon Crawler</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <div id="game-container">
        <h1>Dungeon Crawler</h1>

        <div class="game-status">
            <div id="status-message">Welcome to the dungeon!</div>
            <div id="player-stats"></div>
        </div>

        <div class="game-content">
            <div class="room-info">
                <h3>Current Room</h3>
                <div id="room-description"></div>
                <div id="room-content"></div>
            </div>

            <div class="map-container">
                <h3>Map</h3>
                <div id="dungeon-map"></div>
            </div>
        </div>

        <div class="actions">
            <div class="movement">
                <button onclick="move('north')">North</button>
                <button onclick="move('south')">South</button>
                <button onclick="move('east')">East</button>
                <button onclick="move('west')">West</button>
            </div>
            
            <div class="combat-actions" id="combat-actions">
                <button onclick="attack()">Attack</button>
            </div>

            <div class="item-actions">
                <button onclick="pickup()">Pick Up Item</button>
            </div>
            <div class="restart">
                <button id="restart-btn" onclick="restart()">Restart Game</button>
            </div>
        </div>
    </div>

    <script src="js/game.js"></script>
    <script src="js/map.js"></script>
    <script>
        const initialGameState = <?php echo json_encode($gameState); ?>;
        updateGameState(initialGameState);
    </script>
</body>
</html>

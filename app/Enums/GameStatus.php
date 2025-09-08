<?php

namespace App\Enums;

enum GameStatus: string
{
    case EXPLORING = 'exploring';
    case COMBAT = 'combat';
    case WON = 'won';
    case DEAD = 'dead';
}

<?php

namespace App\Enums;

enum ItemType: string
{
    case POTION = 'potion';
    case TREASURE = 'treasure';
    case WEAPON = 'weapon';
    case ARMOR = 'armor';
}

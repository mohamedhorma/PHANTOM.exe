<?php

namespace App\Enums;

enum MissionType: string
{
    case Quiz = 'quiz';
    case Reading = 'reading';
    case Puzzle = 'puzzle';
    case Exploration = 'exploration';
    case Interactive = 'interactive';
    case Upload = 'upload';
    case External = 'external';
    case Custom = 'custom';
}

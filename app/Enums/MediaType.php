<?php

namespace App\Enums;

enum MediaType: string
{
    case Image = 'image';
    case Svg = 'svg';
    case Video = 'video';
    case Audio = 'audio';
    case Document = 'document';
    case Model = 'model';
}

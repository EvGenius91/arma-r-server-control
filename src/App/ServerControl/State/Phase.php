<?php

declare(strict_types=1);

namespace App\ServerControl\State;

enum Phase: string
{
    case Waiting   = 'waiting';
    case Launching = 'launching';
    case Reporting = 'reporting';
}

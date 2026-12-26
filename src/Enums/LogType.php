<?php

declare(strict_types=1);

namespace RubikaWS\Enums;

enum LogType: string
{
    case All = 'all';
    case Monitor = 'monitor';
    case Container = 'container';
}

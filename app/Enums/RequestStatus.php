<?php

namespace App\Enums;

enum RequestStatus: string
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case ACCEPTED = 'ACCEPTED';
    case REJECTED = 'REJECTED';
}

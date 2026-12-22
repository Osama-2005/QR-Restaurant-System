<?php

declare(strict_types=1);

namespace DineFlow\Domain;

enum OrderStatus: string
{
    case NEW = 'new';
    case PREPARING = 'preparing';
    case READY = 'ready';
    case COMPLETED = 'completed';
}

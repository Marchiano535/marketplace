<?php

namespace App\Domain\Orders;

use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use LogicException;

/** Skeleton — implementasi penuh di M2. */
class OrderStateMachine
{
    public function transition(Order $order, OrderStatus $to, User|Admin|null $actor, string $note = ''): Order
    {
        throw new LogicException('OrderStateMachine::transition belum diimplementasikan (M2).');
    }
}

<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->isAdministrator() || $user->isOperator()) {
            return true;
        }

        return $shipment->customer_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator() || $user->isOperator();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->isAdministrator() || $user->isOperator();
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdministrator() || $user->isOperator();
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $user->isAdministrator() || $user->isOperator();
    }

    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $user->isAdministrator() || $user->isOperator();
    }
}

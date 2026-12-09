<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

/**
 * Admin: monitors all shipments and can correct or delete them, but cannot create shipments.
 * Operator: view all, create, and manage shipments assigned to / created by them.
 * Customer: only view their own shipments.
 */
class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->isStaff() || $shipment->customer_id === $user->id;
    }

    /** Shipments can only be created by logistics operators; administrators monitor, correct or delete shipments. */
    public function create(User $user): bool
    {
        return $user->is_active && $user->isOperator();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator()
            && ($shipment->operator_id === $user->id || $shipment->created_by === $user->id);
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $this->update($user, $shipment);
    }

    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $this->update($user, $shipment);
    }
}

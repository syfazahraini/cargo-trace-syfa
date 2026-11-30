<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /** Notify the customer, the assigned operator and all admins (without duplicates). */
    public function notifyStakeholders(Shipment $shipment, string $type, string $title, string $message, ?User $except = null): void
    {
        $ids = User::where('role', 'admin')->where('is_active', true)->pluck('id')
            ->push($shipment->customer_id)
            ->push($shipment->operator_id)
            ->filter()
            ->unique();

        if ($except) {
            $ids = $ids->reject(fn ($id) => (int) $id === (int) $except->id);
        }

        foreach ($ids as $userId) {
            $this->deliver((int) $userId, $shipment, $type, $title, $message);
        }
    }

    /** Notify only the customer of a shipment. */
    public function notifyCustomer(Shipment $shipment, string $type, string $title, string $message): void
    {
        $this->deliver((int) $shipment->customer_id, $shipment, $type, $title, $message);
    }

    private function deliver(int $userId, Shipment $shipment, string $type, string $title, string $message): void
    {
        UserNotification::create([
            'user_id' => $userId,
            'shipment_id' => $shipment->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);

        $this->email($userId, $title, $message);
    }

    /** Advanced feature (NOTIFY_BY_EMAIL=true): e-mail copy of the in-app notification. Never breaks the main flow. */
    private function email(int $userId, string $title, string $message): void
    {
        if (! config('cargotrace.email_notifications')) {
            return;
        }

        $user = User::find($userId);

        if (! $user || ! $user->is_active || ! $user->email) {
            return;
        }

        try {
            Mail::raw($message."\n\n-- CargoTrace", function ($mail) use ($user, $title) {
                $mail->to($user->email)->subject('[CargoTrace] '.$title);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

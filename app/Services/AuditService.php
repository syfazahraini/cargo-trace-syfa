<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function log(?User $actor, string $action, Model|string $entity, ?int $entityId = null, array $old = [], array $new = []): AuditLog
    {
        if ($entity instanceof Model) {
            $entityId ??= $entity->getKey();
            $entity = class_basename($entity);
        }

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entity,
            'entity_id' => $entityId,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => app()->bound('request') ? request()->ip() : null,
        ]);
    }
}

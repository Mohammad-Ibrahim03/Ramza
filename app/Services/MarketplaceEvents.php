<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MarketplaceNotification;

class MarketplaceEvents
{
    public function record(?string $actor, string $action, string $entity, string $id, array $details = []): void
    {
        AuditLog::create(['actor_id' => $actor, 'action' => $action, 'entity' => $entity, 'entity_id' => $id, 'details' => $details]);
    }

    public function notifySupport(string $type, array $payload): void
    {
        foreach (\App\Models\User::where('role', 'support')->where('is_active', true)->pluck('id') as $id) {
            $this->notify($id, $type, $payload);
        }
    }

    public function notify(string $user, string $type, array $payload): void
    {
        MarketplaceNotification::create(['user_id' => $user, 'type' => $type, 'payload' => $payload]);
    }
}

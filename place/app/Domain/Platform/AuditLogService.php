<?php

namespace App\Domain\Platform;

use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(Admin $admin, string $action, Model $auditable, array $meta = [], ?string $ipAddress = null): AuditLog
    {
        return AuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'meta' => $meta ?: null,
            'ip_address' => $ipAddress ?? request()?->ip(),
            'created_at' => now(),
        ]);
    }
}

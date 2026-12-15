<?php

namespace App\Repositories\Eloquent;

use App\Models\AccessLog;
use App\Models\User;
use App\Repositories\Contracts\AccessLogRepositoryInterface;

class AccessLogRepository implements AccessLogRepositoryInterface
{
    public function recordSuccessfulLogin(User $user, ?string $ipAddress, ?string $userAgent): AccessLog
    {
        return AccessLog::query()->create([
            'user_id' => $user->getKey(),
            'accessed_at' => now(),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}

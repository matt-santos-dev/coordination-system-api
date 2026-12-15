<?php

namespace App\Repositories\Contracts;

use App\Models\AccessLog;
use App\Models\User;

interface AccessLogRepositoryInterface
{
    public function recordSuccessfulLogin(User $user, ?string $ipAddress, ?string $userAgent): AccessLog;
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\LoginService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(private LoginService $loginService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->loginService->authenticate(
                $request->string('login')->toString(),
                $request->string('password')->toString(),
                $request->header((string) config('auth.mac_address.header')),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (AuthenticationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }

        return response()->json($result);
    }
}

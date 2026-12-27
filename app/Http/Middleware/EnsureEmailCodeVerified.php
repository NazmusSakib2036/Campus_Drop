<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailCodeVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && !$user->hasVerifiedEmailCode()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please verify your email address before accessing this feature.',
                    'redirect' => route('verification.code.notice'),
                ], 403);
            }

            return redirect()->route('verification.code.notice')
                ->with('warning', 'Please verify your email address using the 6-digit code to continue.');
        }

        return $next($request);
    }
}

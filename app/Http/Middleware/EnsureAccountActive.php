<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && in_array($user->status, ['suspended', 'inactive'], true)) {
            $status = $user->status;
            $email = $user->email;
            $userId = $user->id;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            ActivityLogger::log(
                'auth',
                'auth.session_terminated',
                "Active session terminated because {$email} is {$status}.",
                'warning',
                $userId,
                ['status' => $status]
            );

            $message = $status === 'suspended'
                ? 'Your account has been suspended by an administrator. Please contact support.'
                : 'Your account is currently inactive. Please contact an administrator to reactivate it.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}

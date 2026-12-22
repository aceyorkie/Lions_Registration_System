<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('portal.login');
        }

        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            $message = $roles === ['council']
                ? 'Access restricted to Council accounts.'
                : 'Access restricted to Administrators.';

            return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
        }

        return response()->view('portal.forbidden', [
            'module' => $this->resolveModuleLabel($request),
        ], Response::HTTP_FORBIDDEN);
    }

    private function resolveModuleLabel(Request $request): string
    {
        $routeName = $request->route()?->getName();

        return match ($routeName) {
            'portal.participants' => 'Participants Management',
            'portal.scanner' => 'QR Code Scanner',
            'portal.activities' => 'Activities Management',
            'portal.activities.attendance' => 'Attendance Monitoring',
            'portal.reports' => 'Reports & Analytics',
            'portal.settings' => 'Portal Settings',
            default => 'this module',
        };
    }
}

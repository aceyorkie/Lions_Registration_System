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
            $message = match (true) {
                $roles === ['council'] => 'Access restricted to Council accounts.',
                $roles === ['admin'] => 'Access restricted to Administrators.',
                in_array('scanner', $roles, true) => 'Access restricted to Administrators and Scanner accounts.',
                default => 'You do not have permission to access this resource.',
            };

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
            'portal.participants.verification' => 'Payment Verification',
            'portal.scanner' => 'QR Code Scanner',
            'portal.scanner.main-venue' => 'Main Venue Attendance',
            'portal.activities' => 'Activities Management',
            'portal.activities.attendance' => 'Attendance Monitoring',
            'portal.clubs' => 'Club Management',
            'portal.tickets' => 'Tickets Management',
            'portal.reports' => 'Reports & Analytics',
            'portal.settings' => 'Portal Settings',
            default => 'this module',
        };
    }
}

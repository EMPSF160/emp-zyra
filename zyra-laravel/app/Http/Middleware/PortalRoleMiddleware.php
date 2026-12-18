<?php

namespace App\Http\Middleware;

use App\Models\PortalUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortalRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $userId = $request->session()->get('portal_user_id');
        if (!$userId) {
            return redirect()->route('login.employee')->with('error', 'Please sign in to continue.');
        }

        $user = PortalUser::find($userId);
        if (!$user) {
            $request->session()->forget('portal_user_id');
            return redirect()->route('login.employee')->with('error', 'Session expired. Please sign in again.');
        }

        if ($roles !== [] && !in_array($user->role, $roles, true)) {
            abort(403, 'Forbidden: insufficient role permissions.');
        }

        $request->attributes->set('portal_user', $user);

        return $next($request);
    }
}

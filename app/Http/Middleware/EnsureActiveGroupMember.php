<?php

namespace App\Http\Middleware;

use App\Models\Group;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveGroupMember
{
    /**
     * Abort with 404 when the authenticated user is not an active member of the route group.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $group = $request->route('group');

        if ($group instanceof Group && ($user === null || ! $user->can('view', $group))) {
            abort(404);
        }

        return $next($request);
    }
}

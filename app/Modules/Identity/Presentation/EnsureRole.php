<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation;

use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Shared\Domain\DomainException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every backoffice route. Usage: ->middleware('role:agent'), higher roles are accepted.
 * Also enforces two factor authentication and the inactivity timeout (spec section 9).
 */
final class EnsureRole
{
    public function __construct(private readonly CurrentActor $actor) {}

    public function handle(Request $request, Closure $next, string $role): Response
    {
        $actor = $this->actor->get();

        if (! $actor->role->atLeast(Role::from($role))) {
            throw DomainException::forbidden();
        }

        if (config('security.require_two_factor') && ! $actor->twoFactorEnabled) {
            throw new DomainException('two_factor_setup_required', 403);
        }

        // Alerts refresh in the background: they keep the session alive for the screen, not the person.
        if ($request->hasSession()) {
            $seenAt = $request->session()->get('backoffice_seen_at');
            $limit = (int) config('security.backoffice_idle_minutes') * 60;

            if ($seenAt !== null && now()->getTimestamp() - (int) $seenAt > $limit) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();

                throw new DomainException('session_expired', 401);
            }

            if (! $request->headers->has('X-Background')) {
                $request->session()->put('backoffice_seen_at', now()->getTimestamp());
            }
        }

        return $next($request);
    }
}

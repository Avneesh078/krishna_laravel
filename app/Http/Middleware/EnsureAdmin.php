<?php

namespace App\Http\Middleware;

use App\Models\TeamMember;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin pages: signed-out visitors go to the login page. With a section ("admin:orders"), team
 * members without that section are sent to a page they may open. Checked on every request, so
 * the owner's changes (sections, switching someone off) apply at once.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $section = null): Response
    {
        $member = TeamMember::current($request);
        if (! $member) {
            $wasSignedIn = $request->session()->has('admin_member');
            $request->session()->forget(['admin', 'admin_member']);

            return redirect()->route('admin.login')
                ->with('notice', $wasSignedIn ? 'Your admin access was switched off. Ask the owner if this is a mistake.' : null);
        }

        if ($section && ! $member->allows($section)) {
            $label = TeamMember::SECTIONS[$section][0] ?? ucfirst($section);
            $home = $member->homeUrl();
            if ($request->isMethod('GET') && '/'.$request->path() === $home) {
                abort(403);
            }

            return redirect($home)->with('notice', "You don't have access to {$label}. Ask the owner if you need it.");
        }

        View::share('teamMember', $member);
        $response = $next($request);
        // Admin pages show live data; never let the browser serve an old copy.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}

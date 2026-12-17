<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The dealer panel is for customers whose dealer application (same mobile number) is approved.
 * Everyone else goes to their account page, which explains how to become a dealer.
 */
class EnsureDealer
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user('customer');
        if (! $customer?->dealerApplication()?->isApproved()) {
            return redirect()->route('account')->with('status', match ($customer?->dealerApplication()?->status) {
                'new' => 'Your dealer application is being reviewed. The dealer panel opens once it is approved.',
                'rejected' => 'Your dealer application was not approved. Message us on WhatsApp to talk about it.',
                default => 'The dealer panel is for approved dealers. Apply from the Dealer registration page with this mobile number.',
            });
        }

        $response = $next($request);
        // Dealer prices and orders: never let the browser keep a copy.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}

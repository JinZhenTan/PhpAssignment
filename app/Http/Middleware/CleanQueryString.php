<?php

/*
 * Shared security middleware (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Drops list values from text fields in the address, so a hand-typed ?q[]=x cannot crash a page.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages read search boxes, tabs and codes from the address as plain text.
 * A hand-made address such as ?q[]=x would turn them into lists and crash the page,
 * so list values are dropped, except for the few filters that really are lists.
 */
class CleanQueryString
{
    private const LIST_KEYS = ['show'];

    public function handle(Request $request, Closure $next): Response
    {
        $clean = array_filter($request->query->all(), fn ($v, $k) => ! is_array($v) || in_array($k, self::LIST_KEYS, true), ARRAY_FILTER_USE_BOTH);
        if (count($clean) !== count($request->query->all())) {
            $request->query->replace($clean);
        }

        return $next($request);
    }
}

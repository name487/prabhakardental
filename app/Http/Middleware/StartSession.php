<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;

/**
 * Look-ups that run beside the page (live lists, search, duplicate check) read the session but never write it back.
 * Otherwise one that finishes late would overwrite what a form submission has just stored, such as its confirmation.
 */
class StartSession extends BaseStartSession
{
    /**
     * @param  Request  $request
     */
    protected function saveSession($request): void
    {
        if ($request->isMethod('GET') && ($request->hasHeader('X-Background') || $request->expectsJson())) {
            return;
        }

        parent::saveSession($request);
    }
}

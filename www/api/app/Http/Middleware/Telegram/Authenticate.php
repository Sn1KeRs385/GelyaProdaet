<?php

namespace App\Http\Middleware\Telegram;

use App\Exceptions\Bots\Telegram\AuthenticateFailedException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Authenticate
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $relayToken = $request->header(config('telegram.relay_auth_header', 'X-Relay-Auth'));
        $relaySecret = config('telegram.relay_auth_secret');

        if ($relaySecret) {
            if (!$relayToken || !hash_equals((string) $relaySecret, (string) $relayToken)) {
                throw new AuthenticateFailedException;
            }

            return $next($request);
        }

        $token = $request->header('X-Telegram-Bot-Api-Secret-Token');
        if (!$token || !hash_equals((string) config('telegram.webhook_token'), (string) $token)) {
            throw new AuthenticateFailedException;
        }

        return $next($request);
    }
}

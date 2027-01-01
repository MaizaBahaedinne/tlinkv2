<?php

namespace App\Http\Middleware;

use App\Support\LaunchGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tant que le lancement n'a pas eu lieu, affiche le compte à rebours du site ou de T.Link (503) à tout le monde sauf aux administrateurs globaux.
 */
class LaunchCountdown
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = LaunchGate::settings();

        if (! LaunchGate::isClosed($settings) || ! LaunchGate::covers($request, $settings) || LaunchGate::isOpenPath($request) || LaunchGate::bypasses($request)) {
            return $next($request);
        }

        $appOnly = LaunchGate::target($settings) === 'app';
        $title = $settings['title'] ?: ($appOnly ? LaunchGate::DEFAULT_APP_TITLE : LaunchGate::DEFAULT_TITLE);
        $launchAt = LaunchGate::launchAt($settings);
        $retryAfter = $launchAt ? max(60, (int) now()->diffInSeconds($launchAt, false)) : 3600;

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => $title,
                'launch_at' => $launchAt?->toIso8601String(),
            ], 503, ['Retry-After' => $retryAfter]);
        }

        return response()->view('launch.countdown', [
            'title' => $title,
            'message' => $settings['message'] ?: ($appOnly ? LaunchGate::DEFAULT_APP_MESSAGE : LaunchGate::DEFAULT_MESSAGE),
            'appOnly' => $appOnly,
            'launchAt' => $launchAt,
            'serverNow' => now()->getTimestampMs(),
        ], 503, ['Retry-After' => $retryAfter]);
    }
}

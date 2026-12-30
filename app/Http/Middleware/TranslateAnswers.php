<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The game rules explain problems in English. This puts those answers in the language of the player.
 */
class TranslateAnswers
{
    /** Where the endpoints put a text for the player. */
    private const array TEXTS = ['message', 'error', 'error_message', 'errorbox', 'errors', 'response', 'text'];

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof JsonResponse && !app()->isLocale('en')) {
            $answer = $response->getData(true);
            if (is_array($answer) && array_intersect(self::TEXTS, array_keys($answer)) !== []) {
                $response->setData($this->translate($answer));
            }
        }

        return $response;
    }

    /**
     * @param array<int|string, mixed> $answer
     * @return array<int|string, mixed>
     */
    private function translate(array $answer): array
    {
        foreach ($answer as $key => $value) {
            if (!is_int($key) && !in_array($key, self::TEXTS, true)) {
                continue;
            }
            $answer[$key] = match (true) {
                is_array($value) => $this->translate($value),
                is_string($value) => trans()->hasForLocale($value) ? __($value) : $value,
                default => $value,
            };
        }

        return $answer;
    }
}

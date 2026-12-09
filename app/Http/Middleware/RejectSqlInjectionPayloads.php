<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extra layer on top of Eloquent's bound parameters (which already make SQL injection impossible):
 * refuses text fields that carry typical SQL-injection payloads, and logs the attempt.
 *
 * The patterns are narrow on purpose so ordinary text ("select a course", "drop me a line") still passes.
 * Passwords are never inspected, so any character stays allowed there.
 */
class RejectSqlInjectionPayloads
{
    /** @var list<string> */
    public const PATTERNS = [
        '/\bunion\b[\s\/\*\(]+(all\s+)?select\b/i',
        '/[\'"`]\s*\)*\s*(or|and|\|\||&&)\s*\(*\s*[\'"`]?\w+[\'"`]?\s*(=|<>|!=|like)\s*[\'"`]?\w+/i',
        '/[\'"`]\s*\)*\s*(--|#)\s*$/',
        '/[\'"`]\s*\)*\s*\/\*/',
        '/;\s*(drop\s+\w+|truncate\s+\w+|alter\s+\w+|delete\s+from|insert\s+into|update\s+\w+\s+set|exec\s*\(|shutdown\b)/i',
        '/\b(drop|truncate|alter)\s+(table|database|schema|user)\b/i',
        '/\b(sleep|benchmark|pg_sleep)\s*\(\s*\d/i',
        '/\bwaitfor\s+delay\b/i',
        '/\b(information_schema|sqlite_master|pg_catalog|mysql\.user|xp_cmdshell)\b/i',
        '/\bload_file\s*\(|\binto\s+(out|dump)file\b/i',
        '/\b(extractvalue|updatexml)\s*\(/i',
        '/\bor\s+\d+\s*=\s*\d+\s*(--|#|\/\*|$)/i',
    ];

    /** Fields that may hold any characters. */
    public const SKIPPED_FIELDS = ['password', 'password_confirmation', 'current_password', '_token'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $inputs = Arr::dot(Arr::except($request->query->all() + $request->request->all(), self::SKIPPED_FIELDS));

        foreach ($inputs as $field => $value) {
            if (is_string($value) && self::looksLikeInjection($value)) {
                Log::warning('Blocked SQL injection payload', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                    'field' => $field,
                    'user_id' => $request->user()?->id,
                ]);

                throw ValidationException::withMessages([
                    (string) $field => __('security.sql_blocked'),
                ]);
            }
        }

        return $next($request);
    }

    public static function looksLikeInjection(string $value): bool
    {
        if (strlen($value) < 4) {
            return false;
        }

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

class Impersonation
{
    public const SESSION_KEY = 'impersonator_id';

    public static function active(Request $request): bool
    {
        return $request->session()->has(self::SESSION_KEY);
    }

    public static function impersonatorId(Request $request): ?int
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return $id !== null ? (int) $id : null;
    }

    public static function impersonator(Request $request): ?User
    {
        $id = self::impersonatorId($request);

        return $id ? User::query()->find($id) : null;
    }

    public static function start(Request $request, User $admin, User $target): void
    {
        if (! self::active($request)) {
            $request->session()->put(self::SESSION_KEY, $admin->id);
        }

        auth()->login($target);
        $request->session()->regenerate();
    }

    public static function stop(Request $request): ?User
    {
        $admin = self::impersonator($request);

        $request->session()->forget(self::SESSION_KEY);

        if ($admin) {
            auth()->login($admin);
            $request->session()->regenerate();
        }

        return $admin;
    }
}

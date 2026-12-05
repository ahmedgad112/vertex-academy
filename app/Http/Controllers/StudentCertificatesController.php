<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class StudentCertificatesController extends Controller
{
    /**
     * Legacy QR target. Redirects to the public graduate profile.
     */
    public function __invoke(string $token): RedirectResponse
    {
        return redirect()->route('graduates.show', $token);
    }
}

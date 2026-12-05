<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Certificate;
use App\Models\CertificateDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CertificateDesignFileController extends Controller
{
    /**
     * Stream a design PDF to the people who need it: the admins who manage certificates and
     * the students whose own certificate is printed on that design.
     */
    public function __invoke(Request $request, CertificateDesign $design): BinaryFileResponse
    {
        $user = $request->user();

        $mayView = $user->hasPermission(Permission::ManageCertificates)
            || Certificate::query()
                ->where('user_id', $user->id)
                ->where('certificate_design_id', $design->id)
                ->exists();

        abort_unless($mayView, 403);

        $disk = Storage::disk(CertificateDesign::DISK);

        abort_unless($disk->exists($design->path), 404);

        return response()->file($disk->path($design->path), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

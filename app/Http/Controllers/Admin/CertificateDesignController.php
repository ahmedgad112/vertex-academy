<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCertificateDesignRequest;
use App\Http\Requests\Admin\UpdateCertificateDesignLayoutRequest;
use App\Models\CertificateDesign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CertificateDesignController extends Controller
{
    /**
     * Keep an uploaded PDF as a certificate design (Creatifex).
     */
    public function store(StoreCertificateDesignRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        $path = Storage::disk(CertificateDesign::DISK)->putFileAs(
            CertificateDesign::DIRECTORY,
            $file,
            Str::uuid().'.pdf',
        );

        CertificateDesign::query()->create([
            'name' => $request->filled('name')
                ? $request->string('name')->trim()->toString()
                : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', __('certificates.creatifex.flash.uploaded'));
    }

    /**
     * The editor where the admin drags the QR code, the student name and the course title to their
     * place on the design (and switches any of them off).
     */
    public function edit(CertificateDesign $design): Response
    {
        $textElements = collect(CertificateDesign::TEXT_ELEMENTS);

        return Inertia::render('Admin/Certificates/DesignEditor', [
            'design' => [
                'id' => $design->id,
                'name' => $design->name,
                'url' => $design->url(),
                'qr' => $design->qrPosition(),
                'is_custom' => $design->hasCustomQrPosition(),
                'student_name' => $design->textPosition('student_name'),
                'course_title' => $design->textPosition('course_title'),
                'serial' => $design->textPosition('serial'),
                'serial_text' => $design->serial_text,
                'elements' => $design->visibleElements(),
            ],
            'defaults' => [
                'qr' => CertificateDesign::DEFAULT_QR,
                ...$textElements->map(fn (array $element) => Arr::only($element, ['x', 'y', 'size']))->all(),
            ],
            'limits' => [
                'qr' => [
                    'min' => CertificateDesign::QR_MIN_SIZE,
                    'max' => CertificateDesign::QR_MAX_SIZE,
                    'heightRatio' => CertificateDesign::PAGE_ASPECT,
                ],
                ...$textElements->map(fn (array $element) => [
                    'min' => $element['min'],
                    'max' => $element['max'],
                    'heightRatio' => $element['height'] / $element['size'],
                ])->all(),
            ],
            'sampleVerifyUrl' => route('home'),
        ]);
    }

    /**
     * Save the layout of every certificate printed on this design: where the QR code, the student
     * name and the course title go, and which of them are shown.
     */
    public function updateLayout(UpdateCertificateDesignLayoutRequest $request, CertificateDesign $design): RedirectResponse
    {
        $design->update($request->validated());

        return back()->with('success', __('certificates.creatifex.flash.layout_saved'));
    }

    /**
     * Remove a design and its file. Certificates that used it fall back to the default template.
     */
    public function destroy(CertificateDesign $design): RedirectResponse
    {
        $design->deleteFile();
        $design->delete();

        return back()->with('success', __('certificates.creatifex.flash.deleted'));
    }
}

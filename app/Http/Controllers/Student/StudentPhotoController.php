<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\ProfilePhotoController;
use App\Http\Requests\StoreProfilePhotoRequest;
use App\Support\ProfilePhotoProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Student-prefixed photo routes delegate to the shared profile photo controller.
 */
class StudentPhotoController extends ProfilePhotoController
{
    public function store(StoreProfilePhotoRequest $request, ProfilePhotoProcessor $processor): RedirectResponse
    {
        return parent::store($request, $processor);
    }

    public function destroy(Request $request, ProfilePhotoProcessor $processor): RedirectResponse
    {
        return parent::destroy($request, $processor);
    }
}

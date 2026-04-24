<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Services\ApiResponse;

class EmailVerificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum')->only(['verify', 'resend']);
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return ApiResponse::success('Email verified successfully.');
    }

    public function resend(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return ApiResponse::success('Verification link sent.');
    }

    public function notice()
    {
        return ApiResponse::error('Email not verified. Please verify your email address.', null, 403);
    }
}
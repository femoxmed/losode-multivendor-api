<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Models\RefreshToken;
use App\Mail\VendorWelcomeMail;
use App\Mail\UserWelcomeMail;
use App\Services\ApiResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $role = $request->input('role', User::ROLE_USER);
        
        // Only allow user or vendor roles
        if (!in_array($role, [User::ROLE_USER, User::ROLE_VENDOR])) {
            $role = User::ROLE_USER;
        }
        
        $user = User::query()->create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'role' => $role,
        ]);

        $token = $user->createToken($user->role.'-api-token')->plainTextToken;
        
        if ($user->isVendor()) {
            Mail::to($user->email)->send(new VendorWelcomeMail($user));
        }
        
        if ($user->isUser()) {
            Mail::to($user->email)->send(new UserWelcomeMail($user));
        }

        return ApiResponse::success(ucfirst($role).' registered successfully.', [
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => 900
        ], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request)
    {
        if (! Auth::guard('web')->attempt($request->validated())) {
            return ApiResponse::error('Invalid credentials.', null, Response::HTTP_UNAUTHORIZED);
        }

        /** @var User $user */
        $user = Auth::user();
        
        // Short lived access token (15 minutes)
        $accessToken = $user->createToken($user->role.'-api-token', ['*'], now()->addMinutes(15))->plainTextToken;
        
        // Long lived refresh token (7 days)
        $refreshToken = RefreshToken::generateForUser($user);

        return ApiResponse::success('Login successful.', [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken->token,
            'expires_in' => 900 // 15 minutes in seconds
        ]);
    }

    public function logout()
    {
        /** @var User $user */
        $user = auth()->user();
        
        // Revoke current access token
        $user->currentAccessToken()?->delete();
        
        // Revoke all refresh tokens for this user
        RefreshToken::revokeAllForUser($user);

        return ApiResponse::success('Logout successful.');
    }
    
    public function refresh()
    {
        // Fallback to refresh token flow first
        $token = request()->input('refresh_token');

        // Check if request has valid access token (even if expired)
        if (!$token && auth()->check()) {
            /** @var User $user */
            $user = auth()->user();
            
            // Revoke current access token
            $user->currentAccessToken()?->delete();
            
            // Generate new access token
            $accessToken = $user->createToken($user->role.'-api-token', ['*'], now()->addMinutes(15))->plainTextToken;
            
            return ApiResponse::success('Token refreshed successfully.', [
                'access_token' => $accessToken,
                'expires_in' => 900
            ]);
        }
        
        if (!$token) {
            return ApiResponse::error('Refresh token is required.', null, Response::HTTP_UNAUTHORIZED);
        }
        
        $refreshToken = RefreshToken::findValidToken($token);
        
        if (!$refreshToken) {
            return ApiResponse::error('Invalid or expired refresh token.', null, Response::HTTP_UNAUTHORIZED);
        }
        
        // Mark old token as used and revoke it (refresh token rotation)
        $refreshToken->revoke();
        $refreshToken->markAsUsed();
        
        // Generate new tokens
        $user = $refreshToken->user;
        $accessToken = $user->createToken($user->role.'-api-token', ['*'], now()->addMinutes(15))->plainTextToken;
        $newRefreshToken = RefreshToken::generateForUser($user);
        
        return ApiResponse::success('Token refreshed successfully.', [
            'access_token' => $accessToken,
            'refresh_token' => $newRefreshToken->token,
            'expires_in' => 900
        ]);
    }

    public function profile()
    {
        return ApiResponse::success('Authenticated user fetched successfully.', auth()->user());
    }
}

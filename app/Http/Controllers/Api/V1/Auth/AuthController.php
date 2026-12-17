<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\VerifyEmailRequest;
use App\Http\Resources\Api\V1\Auth\AuthUserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data' => [
                'token' => $result['token'],
                'user' => AuthUserResource::make($result['user']),
            ],
        ]);
    }

  
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->authService->logout($user);

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح.',
        ]);
    }

 
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => AuthUserResource::make($user),
        ]);
    }




    public function register(RegisterRequest $request): JsonResponse
    {
        $pendingRegistration = $this->authService->register($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني. أدخل الرمز لإكمال التسجيل.',
            'data' => [
                'email' => $pendingRegistration->email,
                'expires_at' => $pendingRegistration->expires_at,
                'email_verified' => false,
            ],
        ], 201);
    }


    /**
     * تأكيد البريد الإلكتروني وإنشاء الحساب النهائي.
     */
    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $this->authService->verifyEmail(
            $data['email'],
            $data['code']
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تأكيد بريدك الإلكتروني وإنشاء حسابك بنجاح. يمكنك الآن تسجيل الدخول.',
            'data' => [
                'email_verified' => true,
                'user' => AuthUserResource::make($user),
            ],
        ]);
    }
}

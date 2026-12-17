<?php

namespace App\Services\Auth;

use App\Models\PendingRegistration;
use App\Models\User;
use App\Notifications\VerifyEmailCodeNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthService
{
    /**

 
     * إنشاء طلب تسجيل مؤقت وإرسال رمز التحقق.
     * لا يتم إنشاء حساب في users في هذه المرحلة.
     */
    public function register(array $data): PendingRegistration
    {
        $email = strtolower(trim($data['email']));
        $phone = trim($data['phone']);

        // التحقق من عدم وجود حساب مسجل مسبقًا.
        $existingUser = User::query()
            ->where('email', $email)
            ->orWhere('phone', $phone)
            ->exists();

        if ($existingUser) {
            throw ValidationException::withMessages([
                'email' => [
                    'البريد الإلكتروني أو رقم الهاتف مستخدم بالفعل.',
                ],
            ]);
        }

        // إنشاء رمز تحقق جديد.
        $code = (string) random_int(100000, 999999);

        // حفظ بيانات التسجيل مؤقتًا.
        $pendingRegistration = DB::transaction(function () use (
            $data,
            $email,
            $phone,
            $code
        ) {
            // البحث عن طلب تسجيل سابق بالبريد أو الهاتف.
            $pending = PendingRegistration::query()
                ->where(function ($query) use ($email, $phone) {
                    $query->where('email', $email)
                        ->orWhere('phone', $phone);
                })
                ->lockForUpdate()
                ->first();

            if ($pending) {
                // منع استخدام بريد أو هاتف تابع لطلب آخر.
                if (
                    $pending->email !== $email ||
                    $pending->phone !== $phone
                ) {
                    throw ValidationException::withMessages([
                        'email' => [
                            'البريد الإلكتروني أو الهاتف مرتبط بطلب تسجيل آخر.',
                        ],
                    ]);
                }

                // تحديث الطلب السابق وإصدار رمز جديد.
                $pending->fill([
                    'name' => $data['name'],
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $data['password'],
                    'code_hash' => Hash::make($code),
                    'expires_at' => now()->addMinutes(5),
                    'attempts' => 0,
                    'last_sent_at' => now(),
                ]);

                $pending->save();

                return $pending;
            }

            return PendingRegistration::create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $phone,
                'password' => $data['password'],
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(5),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]);
        });

        // إرسال البريد بعد حفظ الطلب المؤقت.
        // في حالة فشل الإرسال لن يُنشأ حساب في users.
        try {
            Notification::route('mail', $email)
                ->notify(new VerifyEmailCodeNotification($code));
        } catch (\Throwable $exception) {

            report($exception);

            throw new HttpException(
                503,
                'تعذر إرسال رمز التحقق حاليًا. يرجى المحاولة مرة أخرى.',
                $exception
            );
        }

        return $pendingRegistration;
    }





    public function verifyEmail(string $email, string $code): User
    {
        $email = strtolower(trim($email));

        $result = DB::transaction(function () use ($email, $code) {

            // 1. البحث عن طلب التسجيل المؤقت مع قفل السجل
            $pending = PendingRegistration::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if (! $pending) {
                return ['status' => 'invalid'];
            }

            // 2. التحقق من انتهاء صلاحية الرمز
            if ($pending->expires_at->isPast()) {
                $pending->delete();

                return ['status' => 'expired'];
            }

            // 3. منع تجاوز عدد المحاولات المسموح بها
            if ($pending->attempts >= 5) {
                return ['status' => 'too_many_attempts'];
            }

            // 4. التحقق من صحة رمز OTP
            if (! Hash::check($code, $pending->code_hash)) {

                $pending->increment('attempts');

                return [
                    'status' => 'incorrect',
                    'remaining_attempts' => 4 - $pending->attempts,
                ];
            }

            // 5. التأكد من عدم وجود مستخدم بنفس البريد أو الهاتف
            $existingUser = User::query()
                ->where('email', $pending->email)
                ->orWhere('phone', $pending->phone)
                ->first();

            if ($existingUser) {
                $pending->delete();

                return ['status' => 'account_conflict'];
            }

            // 6. إنشاء المستخدم بعد نجاح التحقق
            $user = User::create([
                'name' => $pending->name,
                'email' => $pending->email,
                'phone' => $pending->phone,
                'password' => $pending->password,
                'is_active' => true,
            ]);

            // تأكيد البريد الإلكتروني من داخل النظام
            $user->email_verified_at = now();
            $user->save();

            // تعيين دور العميل
            $user->assignRole('Customer');

            // حذف التسجيل المؤقت
            $pending->delete();

            return [
                'status' => 'verified',
                'user' => $user,
            ];
        });

        // 9. معالجة نتائج التحقق خارج Transaction
        switch ($result['status']) {

            case 'verified':
                return $result['user'];

            case 'invalid':
                throw ValidationException::withMessages([
                    'email' => ['لا يوجد طلب تسجيل بهذا البريد الإلكتروني.'],
                ]);

            case 'expired':
                throw ValidationException::withMessages([
                    'code' => ['انتهت صلاحية رمز التحقق. يرجى إعادة طلب رمز جديد.'],
                ]);

            case 'too_many_attempts':
                throw ValidationException::withMessages([
                    'code' => ['لقد تجاوزت عدد المحاولات المسموح بها.'],
                ]);

            case 'incorrect':
                throw ValidationException::withMessages([
                    'code' => [
                        'رمز التحقق غير صحيح. المحاولات المتبقية: '
                            . $result['remaining_attempts'],
                    ],
                ]);

            case 'account_conflict':
                throw ValidationException::withMessages([
                    'email' => ['البريد الإلكتروني أو رقم الهاتف مستخدم بالفعل.'],
                ]);

            default:
                throw new \RuntimeException(
                    'Unexpected email verification status.'
                );
        }
    }






    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (
            ! $user ||
            ! Hash::check($credentials['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => ['البريد الإلكتروني أو كلمة المرور غير صحيحة.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['حسابك غير نشط، يرجى التواصل مع إدارة المطعم.'],
            ]);
        }

        if (! $user->email_verified_at) {
            throw ValidationException::withMessages([
                'email' => ['يرجى تأكيد بريدك الإلكتروني قبل تسجيل الدخول.'],
            ]);
        }
        $token = $user->createToken('flutter-app')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }


    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}

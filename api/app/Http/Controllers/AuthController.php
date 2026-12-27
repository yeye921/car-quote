<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** 이메일·비밀번호가 맞으면 Sanctum 토큰을 발급한다 */
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => '이메일 또는 비밀번호가 올바르지 않습니다.',
            ]);
        }

        return [
            'token' => $user->createToken('web')->plainTextToken,
            'user' => $user,
        ];
    }

    public function me(Request $request)
    {
        return $request->user();
    }

    /** 지금 쓰고 있는 토큰만 폐기한다 */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}

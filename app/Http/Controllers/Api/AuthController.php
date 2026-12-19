<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    // Bước 1 của đăng ký: Gửi mã OTP 6 số xác thực hộp thư thật (bắt buộc email, phone tùy chọn)
    public function sendRegisterOtp(Request $request)
    {
        if ($request->filled('phone')) {
            $request->merge(['phone' => preg_replace('/\s+/', '', (string) $request->input('phone'))]);
        }

        $validated = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => [
                'required',
                'string',
                'email:rfc,dns',
                'max:100',
                'unique:users,email',
                function ($attribute, $value, $fail) {
                    $domain = substr(strrchr($value, '@'), 1);
                    if (!$domain || (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A'))) {
                        $fail('Tên miền email không tồn tại hoặc không thể nhận thư.');
                    }
                },
            ],
            'phone'    => 'nullable|string|max:15|unique:users,phone',
            'password' => 'required|string|min:6',
            'address'  => 'nullable|string|max:500',
        ], [
            'name.required'     => 'Tên không được để trống.',
            'name.max'          => 'Tên không được vượt quá 50 ký tự.',
            'email.required'    => 'Vui lòng nhập Email.',
            'email.email'       => 'Email không đúng định dạng hoặc tên miền không tồn tại.',
            'email.max'         => 'Email không được vượt quá 100 ký tự.',
            'email.unique'      => 'Email này đã được tài khoản khác sử dụng.',
            'phone.max'         => 'Số điện thoại không được vượt quá 15 ký tự.',
            'phone.unique'      => 'Số điện thoại này đã được đăng ký.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min'      => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'address.max'       => 'Địa chỉ không được vượt quá 500 ký tự.',
        ]);

        $otp = random_int(100000, 999999);
        $cacheKey = 'register_otp_' . strtolower(trim($validated['email']));

        Cache::put($cacheKey, [
            'data' => $validated,
            'otp'  => (string) $otp,
        ], now()->addMinutes(5));

        Mail::raw(
            "Mã xác thực đăng ký tài khoản BAFlorist của bạn là: {$otp}\nMã có hiệu lực trong 5 phút. Vui lòng không chia sẻ mã này cho người khác.",
            function ($message) use ($validated) {
                $message->to($validated['email'])
                        ->subject('Xác thực email đăng ký BAFlorist');
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Mã OTP đã được gửi đến email của bạn. Vui lòng kiểm tra hộp thư (kể cả thư rác/Spam).'
        ], 200);
    }

    // Bước 2 của đăng ký: Xác thực OTP và tạo tài khoản chính thức
    public function verifyRegisterOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:100',
            'otp'   => 'required|digits:6',
        ], [
            'email.required' => 'Vui lòng nhập Email.',
            'email.email'    => 'Email không đúng định dạng.',
            'otp.required'   => 'Vui lòng nhập mã OTP.',
            'otp.digits'     => 'Mã OTP phải gồm 6 chữ số.',
        ]);

        $cacheKey = 'register_otp_' . strtolower(trim($validated['email']));
        $cached = Cache::get($cacheKey);

        if (!$cached || !hash_equals($cached['otp'], $validated['otp'])) {
            return response()->json([
                'success' => false,
                'message' => 'Mã OTP không chính xác hoặc đã hết hạn!'
            ], 422);
        }

        $data = $cached['data'];

        if (User::where('email', $data['email'])->exists()) {
            Cache::forget($cacheKey);
            return response()->json([
                'success' => false,
                'message' => 'Email này đã được tài khoản khác sử dụng.'
            ], 422);
        }

        if (!empty($data['phone']) && User::where('phone', $data['phone'])->exists()) {
            Cache::forget($cacheKey);
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại này đã được đăng ký.'
            ], 422);
        }

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'password'  => Hash::make($data['password']),
            'address'   => $data['address'] ?? null,
            'user_type' => 'customer',
        ]);

        Cache::forget($cacheKey);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success'      => true,
            'message'      => 'Xác thực email và đăng ký tài khoản thành công!',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => $user
        ], 201);
    }

    // Đăng ký (bắt buộc email có xác thực OTP, phone tùy chọn)
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => 'required|string|email|max:100|unique:users,email',
            'phone'    => 'nullable|string|max:15|unique:users,phone',
            'password' => 'required|string|min:6',
            'address'  => 'nullable|string|max:500',
        ], [
            'name.required'     => 'Tên không được để trống.',
            'name.max'          => 'Tên không được vượt quá 50 ký tự.',
            'email.required'    => 'Vui lòng nhập Email.',
            'email.email'       => 'Email không đúng định dạng.',
            'email.max'         => 'Email không được vượt quá 100 ký tự.',
            'email.unique'      => 'Email này đã được tài khoản khác sử dụng.',
            'phone.max'         => 'Số điện thoại không được vượt quá 15 ký tự.',
            'phone.unique'      => 'Số điện thoại này đã được đăng ký.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min'      => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'address.max'       => 'Địa chỉ không được vượt quá 500 ký tự.',
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Đăng ký tài khoản cần xác thực email qua OTP. Vui lòng gửi OTP trước khi xác nhận.'
        ], 422);
    }

    // Đăng nhập linh hoạt bằng Email hoặc Số điện thoại
    public function login(Request $request)
    {
        // Hỗ trợ cả key 'login' (từ form mới) lẫn 'email' (nếu gọi API cũ)
        if (!$request->filled('login') && $request->filled('email')) {
            $request->merge(['login' => $request->input('email')]);
        }

        $validated = $request->validate([
            'login'    => 'required|string|max:100',
            'password' => 'required|string|min:6|max:255',
        ], [
            'login.required'    => 'Vui lòng nhập Email hoặc Số điện thoại.',
            'login.max'         => 'Thông tin đăng nhập không được vượt quá 100 ký tự.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min'      => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        $loginInput = trim($validated['login']);
        $isEmail = filter_var($loginInput, FILTER_VALIDATE_EMAIL);

        if ($isEmail) {
            $user = User::where('email', strtolower($loginInput))->first();
        } else {
            // Chuẩn hóa bỏ khoảng trắng nếu khách nhập số điện thoại có dấu cách
            $cleanPhone = preg_replace('/\s+/', '', $loginInput);
            $user = User::where('phone', $cleanPhone)->first();
        }

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email/Số điện thoại hoặc mật khẩu không chính xác!'
            ], 401);
        }

        // Xóa token cũ và cấp token mới
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success'      => true,
            'message'      => 'Đăng nhập thành công!',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => [
                'id'        => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'address'   => $user->address,
                'user_type' => $user->user_type,
            ]
        ], 200);
    }

    // Bước 1 Quên mật khẩu: Gửi mã OTP 6 số về Email đã đăng ký
    public function sendForgotPasswordOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:100',
        ], [
            'email.required' => 'Vui lòng nhập Email đã đăng ký.',
            'email.email'    => 'Email không đúng định dạng.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email này chưa được đăng ký trong hệ thống!'
            ], 404);
        }

        $otp = random_int(100000, 999999);
        $cacheKey = 'forgot_otp_' . $email;

        Cache::put($cacheKey, (string) $otp, now()->addMinutes(5));

        Mail::raw(
            "Mã xác thực đặt lại mật khẩu BAFlorist của bạn là: {$otp}\nMã có hiệu lực trong 5 phút. Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này.",
            function ($message) use ($email) {
                $message->to($email)
                        ->subject('Mã OTP đặt lại mật khẩu - BAFlorist');
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Mã OTP đặt lại mật khẩu đã được gửi về email của bạn!'
        ], 200);
    }

    // Bước 2 Quên mật khẩu: Xác thực OTP và đặt lại mật khẩu mới
    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email'    => 'required|string|email|max:100',
            'otp'      => 'required|digits:6',
            'password' => 'required|string|min:6|max:255',
        ], [
            'email.required'    => 'Vui lòng nhập Email.',
            'email.email'       => 'Email không đúng định dạng.',
            'email.max'         => 'Email không được vượt quá 100 ký tự.',
            'otp.required'      => 'Vui lòng nhập mã OTP gồm 6 chữ số.',
            'otp.digits'        => 'Mã OTP phải gồm 6 chữ số.',
            'password.required' => 'Mật khẩu mới không được để trống.',
            'password.min'      => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
        ]);

        $email = strtolower(trim($validated['email']));
        $cacheKey = 'forgot_otp_' . $email;
        $cachedOtp = Cache::get($cacheKey);

        if (!$cachedOtp || !hash_equals($cachedOtp, $validated['otp'])) {
            return response()->json([
                'success' => false,
                'message' => 'Mã OTP không chính xác hoặc đã hết hạn!'
            ], 422);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email này chưa được đăng ký trong hệ thống!'
            ], 404);
        }

        // Cập nhật mật khẩu mới (Mã hóa Hash)
        $user->password = Hash::make($validated['password']);
        $user->save();

        // Xóa OTP sau khi dùng xong và thu hồi toàn bộ token cũ
        Cache::forget($cacheKey);
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập lại.'
        ], 200);
    }

    // Đăng xuất
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Đăng xuất thành công!'
        ], 200);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user()
        ], 200);
    }

    // Cập nhật thông tin cá nhân (Tên & SĐT tùy chọn)
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        if ($request->has('phone') && $request->input('phone') !== null) {
            $cleanPhone = preg_replace('/\s+/', '', (string) $request->input('phone'));
            $request->merge(['phone' => $cleanPhone !== '' ? $cleanPhone : null]);
        }

        $validated = $request->validate([
            'name'    => 'required|string|max:50',
            'phone'   => 'nullable|string|max:15|unique:users,phone,' . $user->id,
            'address' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Tên không được để trống.',
            'name.max'      => 'Tên không được vượt quá 50 ký tự.',
            'phone.max'     => 'Số điện thoại không được vượt quá 15 ký tự.',
            'phone.unique'  => 'Số điện thoại này đã được tài khoản khác sử dụng.',
            'address.max'   => 'Địa chỉ không được vượt quá 500 ký tự.',
        ]);

        $user->name = $validated['name'];
        if (array_key_exists('phone', $validated)) {
            $user->phone = $validated['phone'] ? preg_replace('/\s+/', '', $validated['phone']) : null;
        }
        if (array_key_exists('address', $validated)) {
            $user->address = $validated['address'];
        }
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thông tin thành công!',
            'user' => [
                'id'        => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'address'   => $user->address,
                'user_type' => $user->user_type,
            ]
        ], 200);
    }

    // Đổi mật khẩu người dùng
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required',
            'password'         => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required'         => 'Vui lòng nhập mật khẩu mới.',
            'password.min'              => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed'        => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Mật khẩu hiện tại không chính xác!'
            ], 422);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        $currentToken = $user->currentAccessToken();
        if ($currentToken && isset($currentToken->id)) {
            $user->tokens()->where('id', '!=', $currentToken->id)->delete();
        } else {
            $user->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Đổi mật khẩu thành công!'
        ], 200);
    }

    // Đăng nhập trang quản trị bắt buộc bằng email
    public function adminLogin(Request $request)
    {
        $validated = $request->validate([
            'email'    => 'required|string|email|max:100',
            'password' => 'required|string|min:6|max:255',
        ], [
            'email.required'    => 'Email không được để trống.',
            'email.email'       => 'Email không đúng định dạng.',
            'email.max'         => 'Email không được vượt quá 100 ký tự.',
            'password.required' => 'Mật khẩu không được để trống.',
            'password.min'      => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email hoặc mật khẩu không chính xác!'
            ], 401);
        }

        if ($user->user_type !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản này không có quyền truy cập trang quản trị!'
            ], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('admin_auth_token')->plainTextToken;

        return response()->json([
            'success'      => true,
            'message'      => 'Đăng nhập trang quản trị thành công!',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => [
                'id'        => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'address'   => $user->address,
                'user_type' => $user->user_type,
            ]
        ], 200);
    }
}
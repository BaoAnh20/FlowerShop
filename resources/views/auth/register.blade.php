@extends('layouts.app') 

@section('title', 'Đăng Ký Tài Khoản - BAFlorist') 

@section('content') 
<div class="container py-5 d-flex justify-content-center align-items-center" style="min-height: 80vh;"> 
    <div class="glass-blur-card p-4 p-md-5 w-100 shadow-sm" style="max-width: 480px; background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(123, 17, 19, 0.12); border-radius: 24px;"> 
        <div class="text-center mb-4"> 
            <h3 class="fw-bold mb-1" style="font-family: var(--font-heading); color: var(--burgundy-dark, #5c0d0f);">Tạo Tài Khoản</h3> 
            <p class="text-muted small">Đăng ký thành viên để tích điểm và nhận ưu đãi độc quyền từ BAFlorist.</p> 
        </div> 

        <!-- Thông báo lỗi / thành công --> 
        <div id="registerErrorAlert" class="alert alert-danger py-2 small mb-3 rounded-3 d-none" style="font-size: 0.85rem;"></div> 
        <div id="registerSuccessAlert" class="alert alert-success py-2 small mb-3 rounded-3 d-none" style="font-size: 0.85rem;"></div> 

        <!-- Form Đăng Ký (Bước 1) --> 
        <form id="registerForm"> 
            <div class="mb-3"> 
                <label class="form-label fw-semibold small text-secondary">Họ và tên đầy đủ <span class="text-danger">*</span></label> 
                <div class="input-group"> 
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-regular fa-user"></i></span> 
                    <input type="text" id="nameInput" class="form-control rounded-end-pill px-3 py-2 bg-light border-0 shadow-none" placeholder="Nhập họ và tên của bạn" required> 
                </div> 
            </div> 

            <div class="mb-3"> 
                <label class="form-label fw-semibold small text-secondary">Địa chỉ Email <span class="text-danger">*</span></label> 
                <div class="input-group"> 
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-solid fa-envelope"></i></span> 
                    <input type="email" id="emailInput" class="form-control rounded-end-pill px-3 py-2 bg-light border-0 shadow-none" placeholder="Nhập địa chỉ email" required> 
                </div> 
            </div> 

            <div class="mb-3"> 
                <label class="form-label fw-semibold small text-secondary">Số điện thoại (không bắt buộc)</label> 
                <div class="input-group"> 
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-solid fa-phone"></i></span> 
                    <input type="text" id="phoneInput" class="form-control rounded-end-pill px-3 py-2 bg-light border-0 shadow-none" placeholder="Nhập số điện thoại"> 
                </div> 
            </div> 

            <div class="mb-3"> 
                <label class="form-label fw-semibold small text-secondary">Mật khẩu <span class="text-danger">*</span></label> 
                <div class="input-group"> 
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-solid fa-lock"></i></span> 
                    <input type="password" id="passwordInput" class="form-control px-3 py-2 bg-light border-0 shadow-none" placeholder="Ít nhất 6 ký tự" required> 
                    <button type="button" class="input-group-text bg-light border-0 rounded-end-pill pe-3 text-muted" id="togglePasswordBtn" style="cursor: pointer;"> 
                        <i class="fa-regular fa-eye" id="togglePasswordIcon"></i> 
                    </button> 
                </div> 
            </div> 

            <button type="submit" id="submitBtn" class="btn btn-primary-custom w-100 rounded-pill py-3 fw-bold text-white shadow-sm mb-3" style="background-color: var(--burgundy-primary, #7b1113); border: none;"> 
                Nhận Mã Xác Thực <i class="fa-solid fa-arrow-right-long ms-2"></i> 
            </button> 
        </form> 

        <!-- Form Nhập Mã OTP (Bước 2 - Ẩn ban đầu) -->
        <form id="otpForm" class="d-none">
            <div class="mb-3 text-center">
                <p class="small text-secondary mb-2">Mã xác thực 6 chữ số đã được gửi tới <strong id="sentEmailDisplay"></strong></p>
                <input type="text" id="otpInput" maxlength="6" pattern="[0-9]{6}" inputmode="numeric"
                       class="form-control text-center fw-bold fs-4 rounded-pill py-2 bg-light border-0 shadow-none"
                       placeholder="------" style="letter-spacing: 8px;" required>
            </div>

            <button type="submit" id="verifyOtpBtn" class="btn btn-primary-custom w-100 rounded-pill py-3 fw-bold text-white shadow-sm mb-2" style="background-color: var(--burgundy-primary, #7b1113); border: none;">
                Xác Nhận & Hoàn Tất Đăng Ký <i class="fa-solid fa-check ms-2"></i>
            </button>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <button type="button" id="backToRegisterBtn" class="btn btn-link btn-sm text-muted text-decoration-none p-0">
                    <i class="fa-solid fa-arrow-left me-1"></i> Sửa thông tin đăng ký
                </button>
                <button type="button" id="resendOtpBtn" class="btn btn-link btn-sm fw-semibold text-decoration-none p-0" style="color: var(--burgundy-primary, #7b1113);">
                    Gửi lại mã
                </button>
            </div>
        </form>

        <!-- Điều hướng sang đăng nhập --> 
        <div class="text-center mt-3 pt-3 border-top border-light"> 
            <small class="text-muted">Đã có tài khoản?</small> 
            <a href="{{ route('login') }}" class="text-decoration-none fw-bold ms-1" style="color: var(--burgundy-primary, #7b1113);">Đăng nhập ngay</a> 
        </div> 
    </div> 
</div> 
@endsection 

@push('scripts') 
<script> 
    const toggleBtn = document.getElementById('togglePasswordBtn'); 
    const passwordInput = document.getElementById('passwordInput'); 
    const toggleIcon = document.getElementById('togglePasswordIcon'); 

    if (toggleBtn && passwordInput) { 
        toggleBtn.addEventListener('click', function () { 
            const isPassword = passwordInput.type === 'password'; 
            passwordInput.type = isPassword ? 'text' : 'password'; 
            toggleIcon.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'; 
        }); 
    } 

    const registerForm = document.getElementById('registerForm');
    const otpForm = document.getElementById('otpForm');
    const errorAlert = document.getElementById('registerErrorAlert'); 
    const successAlert = document.getElementById('registerSuccessAlert'); 
    const submitBtn = document.getElementById('submitBtn'); 
    const verifyOtpBtn = document.getElementById('verifyOtpBtn');

    let pendingUserData = null;

    function showError(msg) {
        successAlert.classList.add('d-none');
        errorAlert.innerText = msg;
        errorAlert.classList.remove('d-none');
    }

    function showSuccess(msg) {
        errorAlert.classList.add('d-none');
        successAlert.innerText = msg;
        successAlert.classList.remove('d-none');
    }

    function extractApiError(data, fallback) {
        if (data?.errors) {
            const firstKey = Object.keys(data.errors)[0];
            return data.errors[firstKey][0];
        }
        return data?.message || fallback;
    }

    // Bước 1: Gửi OTP về email
    registerForm.addEventListener('submit', async function(e) { 
        e.preventDefault(); 
        errorAlert.classList.add('d-none'); 
        successAlert.classList.add('d-none');

        const phoneVal = document.getElementById('phoneInput').value.trim();
        pendingUserData = {
            name: document.getElementById('nameInput').value.trim(),
            email: document.getElementById('emailInput').value.trim(),
            phone: phoneVal === '' ? null : phoneVal,
            password: passwordInput.value
        };

        submitBtn.disabled = true; 
        submitBtn.innerText = 'Đang gửi mã xác thực...'; 

        const result = await window.apiService.sendRegisterOtp(pendingUserData); 

        submitBtn.disabled = false; 
        submitBtn.innerHTML = 'Nhận Mã Xác Thực <i class="fa-solid fa-arrow-right-long ms-2"></i>'; 

        if (result.ok) { 
            document.getElementById('sentEmailDisplay').innerText = pendingUserData.email;
            registerForm.classList.add('d-none');
            otpForm.classList.remove('d-none');
            showSuccess(result.data.message || 'Đã gửi mã OTP về email!');
        } else { 
            showError(extractApiError(result.data, 'Không thể gửi mã xác thực!'));
        } 
    }); 

    // Bước 2: Xác nhận OTP & tạo tài khoản
    otpForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        errorAlert.classList.add('d-none');
        successAlert.classList.add('d-none');

        const otpVal = document.getElementById('otpInput').value.trim();
        verifyOtpBtn.disabled = true;
        verifyOtpBtn.innerText = 'Đang xác thực...';

        const result = await window.apiService.verifyRegisterOtp({
            email: pendingUserData.email,
            otp: otpVal
        });

        if (result.ok) {
            localStorage.setItem('auth_token', result.data.access_token);
            localStorage.setItem('user_info', JSON.stringify(result.data.user));
            if (window.axios) {
                window.axios.defaults.headers.common['Authorization'] = 'Bearer ' + result.data.access_token;
            }
            try {
                await fetch('/session-login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        token: result.data.access_token,
                        user_id: result.data.user.id,
                    }),
                });
            } catch (error) {
                console.error('Không thể đồng bộ phiên đăng nhập:', error);
            }
            alert('Đăng ký tài khoản thành công!');
            window.location.href = '/';
        } else {
            showError(extractApiError(result.data, 'Mã OTP không chính xác!'));
            verifyOtpBtn.disabled = false;
            verifyOtpBtn.innerHTML = 'Xác Nhận & Hoàn Tất <i class="fa-solid fa-check ms-2"></i>';
        }
    });

    // Quay lại sửa thông tin
    document.getElementById('backToRegisterBtn').addEventListener('click', function() {
        otpForm.classList.add('d-none');
        registerForm.classList.remove('d-none');
        errorAlert.classList.add('d-none');
        successAlert.classList.add('d-none');
    });

    // Gửi lại mã OTP
    document.getElementById('resendOtpBtn').addEventListener('click', async function() {
        if (!pendingUserData) return;
        this.disabled = true;
        const result = await window.apiService.sendRegisterOtp(pendingUserData);
        this.disabled = false;
        if (result.ok) {
            showSuccess('Đã gửi lại mã OTP mới đến email của bạn.');
        } else {
            showError(extractApiError(result.data, 'Không thể gửi lại mã!'));
        }
    });
</script> 
@endpush
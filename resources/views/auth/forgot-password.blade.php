@extends('layouts.app')

@section('title', 'Khôi Phục Mật Khẩu - BAFlorist')

@section('content')
<div class="container py-5 d-flex justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="glass-blur-card p-4 p-md-5 w-100 shadow-sm" style="max-width: 460px; background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(123, 17, 19, 0.12); border-radius: 24px;">

        <!-- Tiêu đề / Brand -->
        <div class="text-center mb-4">
            <h3 class="fw-bold mb-1" style="font-family: var(--font-heading); color: var(--burgundy-dark, #5c0d0f);">Quên Mật Khẩu</h3>
            <p class="text-muted small">Xác thực mã OTP qua email để thiết lập mật khẩu mới tại BAFlorist.</p>
        </div>

        <!-- Thông báo lỗi / thành công -->
        <div id="forgotErrorAlert" class="alert alert-danger py-2 small mb-3 rounded-3 d-none" style="font-size: 0.85rem;"></div>
        <div id="forgotSuccessAlert" class="alert alert-success py-2 small mb-3 rounded-3 d-none" style="font-size: 0.85rem;"></div>

        <!-- Form Quên Mật Khẩu -->
        <form id="forgotPasswordForm" autocomplete="off">
            <!-- Email + Nút gửi OTP -->
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">Email đã đăng ký <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" name="email" id="emailInput" class="form-control px-3 py-2 bg-light border-0 shadow-none" placeholder="Nhập email đã đăng ký..." autocomplete="off" required>
                    <button type="button" id="sendOtpBtn" class="btn btn-outline-secondary rounded-end-pill px-3 small fw-semibold border-0 bg-light" style="color: var(--burgundy-primary, #7b1113);">
                        Gửi OTP
                    </button>
                </div>
            </div>

            <!-- 6 ô nhập mã OTP + Đếm ngược 5 phút -->
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">Mã OTP (6 chữ số) <span class="text-danger">*</span></label>
                <div class="d-flex justify-content-between gap-2 otp-boxes-wrapper">
                    <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-box text-center fw-bold fs-5 bg-light border-0 shadow-none" autocomplete="one-time-code">
                    <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-box text-center fw-bold fs-5 bg-light border-0 shadow-none" autocomplete="off">
                    <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-box text-center fw-bold fs-5 bg-light border-0 shadow-none" autocomplete="off">
                    <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-box text-center fw-bold fs-5 bg-light border-0 shadow-none" autocomplete="off">
                    <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-box text-center fw-bold fs-5 bg-light border-0 shadow-none" autocomplete="off">
                    <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]" class="form-control otp-box text-center fw-bold fs-5 bg-light border-0 shadow-none" autocomplete="off">
                </div>
                <input type="hidden" name="otp" id="otpInput">
                <div id="otpCountdownText" class="text-muted small mt-1 d-none">
                    Mã OTP có hiệu lực trong: <strong id="otpTimer" style="color: var(--burgundy-primary, #7b1113);">05:00</strong>
                </div>
            </div>

            <!-- Mật khẩu mới -->
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">Mật khẩu mới <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" id="newPasswordInput" class="form-control px-3 py-2 bg-light border-0 shadow-none" placeholder="Ít nhất 6 ký tự..." autocomplete="new-password" required>
                    <button type="button" class="input-group-text bg-light border-0 rounded-end-pill pe-3 text-muted" id="togglePasswordBtn1" style="cursor: pointer;">
                        <i class="fa-regular fa-eye" id="togglePasswordIcon1"></i>
                    </button>
                </div>
            </div>

            <!-- Xác nhận mật khẩu mới -->
            <div class="mb-4">
                <label class="form-label fw-semibold small text-secondary">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 rounded-start-pill ps-3 text-muted"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="confirmPasswordInput" class="form-control px-3 py-2 bg-light border-0 shadow-none" placeholder="Nhập lại mật khẩu mới..." autocomplete="new-password" required>
                    <button type="button" class="input-group-text bg-light border-0 rounded-end-pill pe-3 text-muted" id="togglePasswordBtn2" style="cursor: pointer;">
                        <i class="fa-regular fa-eye" id="togglePasswordIcon2"></i>
                    </button>
                </div>
            </div>

            <!-- Nút Submit -->
            <button type="submit" id="submitBtn" class="btn w-100 rounded-pill py-3 fw-bold text-white shadow-sm mb-3" style="background-color: var(--burgundy-primary, #7b1113); border: none;">
                <i class="fa-solid fa-rotate-right me-1"></i> Đặt Lại Mật Khẩu
            </button>
        </form>

        <!-- Quay lại trang đăng nhập -->
        <div class="text-center mt-3 pt-3 border-top border-light">
            <a href="{{ route('login') }}" class="text-decoration-none small fw-semibold" style="color: var(--burgundy-primary, #7b1113);">
                <i class="fa-solid fa-arrow-left me-1"></i> Quay lại trang đăng nhập
            </a>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
    .otp-box {
        width: 48px;
        height: 52px;
        border-radius: 14px !important;
        padding: 0;
        color: var(--burgundy-dark, #5c0d0f);
        transition: all 0.15s ease;
    }
    .otp-box:focus {
        background-color: #fff !important;
        box-shadow: 0 0 0 2px rgba(123, 17, 19, 0.25) !important;
    }
</style>
@endpush

@push('scripts')
<script>
    const OTP_DURATION_SECONDS = 300; // 5 phút
    let otpCountdownInterval = null;

    // Xử lý 6 ô nhập OTP
    const otpBoxes = Array.from(document.querySelectorAll('.otp-box'));
    const hiddenOtpInput = document.getElementById('otpInput');

    function syncHiddenOtp() {
        hiddenOtpInput.value = otpBoxes.map(box => box.value.trim()).join('');
    }

    otpBoxes.forEach((box, idx) => {
        box.addEventListener('input', function () {
            const digitsOnly = this.value.replace(/\D/g, '');
            if (digitsOnly.length > 1) {
                const chars = digitsOnly.slice(0, 6 - idx).split('');
                chars.forEach((ch, offset) => {
                    if (otpBoxes[idx + offset]) {
                        otpBoxes[idx + offset].value = ch;
                    }
                });
                const nextFocusIdx = Math.min(idx + chars.length, otpBoxes.length - 1);
                otpBoxes[nextFocusIdx].focus();
            } else {
                this.value = digitsOnly;
                if (digitsOnly && idx < otpBoxes.length - 1) {
                    otpBoxes[idx + 1].focus();
                }
            }
            syncHiddenOtp();
        });

        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !this.value && idx > 0) {
                otpBoxes[idx - 1].value = '';
                otpBoxes[idx - 1].focus();
                syncHiddenOtp();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                otpBoxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < otpBoxes.length - 1) {
                otpBoxes[idx + 1].focus();
            }
        });

        box.addEventListener('paste', function (e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            pasted.split('').forEach((ch, i) => {
                if (otpBoxes[i]) otpBoxes[i].value = ch;
            });
            const focusIdx = Math.min(pasted.length, otpBoxes.length) - 1;
            if (focusIdx >= 0) otpBoxes[focusIdx].focus();
            syncHiddenOtp();
        });
    });

    const toggleBtn1 = document.getElementById('togglePasswordBtn1');
    const newPassInput = document.getElementById('newPasswordInput');
    const toggleIcon1 = document.getElementById('togglePasswordIcon1');
    if (toggleBtn1 && newPassInput) {
        toggleBtn1.addEventListener('click', function () {
            const isPassword = newPassInput.type === 'password';
            newPassInput.type = isPassword ? 'text' : 'password';
            toggleIcon1.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        });
    }

    const toggleBtn2 = document.getElementById('togglePasswordBtn2');
    const confirmPassInput = document.getElementById('confirmPasswordInput');
    const toggleIcon2 = document.getElementById('togglePasswordIcon2');
    if (toggleBtn2 && confirmPassInput) {
        toggleBtn2.addEventListener('click', function () {
            const isPassword = confirmPassInput.type === 'password';
            confirmPassInput.type = isPassword ? 'text' : 'password';
            toggleIcon2.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        });
    }

    const errorAlert = document.getElementById('forgotErrorAlert');
    const successAlert = document.getElementById('forgotSuccessAlert');
    const sendOtpBtn = document.getElementById('sendOtpBtn');
    const otpCountdownText = document.getElementById('otpCountdownText');
    const otpTimerEl = document.getElementById('otpTimer');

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

    function formatTime(totalSeconds) {
        const mins = Math.floor(totalSeconds / 60);
        const secs = totalSeconds % 60;
        return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    }

    function startOtpCountdown(seconds = OTP_DURATION_SECONDS) {
        if (otpCountdownInterval) {
            clearInterval(otpCountdownInterval);
        }

        let remaining = seconds;
        otpCountdownText.classList.remove('d-none');
        otpTimerEl.innerText = formatTime(remaining);
        sendOtpBtn.disabled = true;
        sendOtpBtn.innerText = 'Gửi OTP';

        otpCountdownInterval = setInterval(() => {
            remaining--;
            if (remaining > 0) {
                otpTimerEl.innerText = formatTime(remaining);
            } else {
                clearInterval(otpCountdownInterval);
                otpCountdownInterval = null;
                otpTimerEl.innerText = '00:00';
                sendOtpBtn.disabled = false;
                sendOtpBtn.innerText = 'Gửi lại OTP';
                showError('Mã OTP đã hết hạn sau 5 phút. Vui lòng bấm "Gửi lại OTP".');
            }
        }, 1000);
    }

    // Bước 1: Gửi mã OTP qua email
    sendOtpBtn.addEventListener('click', async function () {
        const emailVal = document.getElementById('emailInput').value.trim();
        if (!emailVal) {
            showError('Vui lòng nhập email đã đăng ký trước khi gửi OTP.');
            return;
        }

        sendOtpBtn.disabled = true;
        sendOtpBtn.innerText = 'Đang gửi...';

        try {
            const response = await fetch('/api/forgot-password/send-otp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email: emailVal })
            });

            const result = await response.json();
            if (response.ok && result.success) {
                showSuccess(result.message || 'Mã OTP đã được gửi về email của bạn.');
                otpBoxes.forEach(b => b.value = '');
                syncHiddenOtp();
                otpBoxes[0]?.focus();
                startOtpCountdown(OTP_DURATION_SECONDS);
            } else {
                sendOtpBtn.disabled = false;
                sendOtpBtn.innerText = 'Gửi OTP';
                showError(result.message || 'Không thể gửi mã OTP.');
            }
        } catch (err) {
            console.error(err);
            sendOtpBtn.disabled = false;
            sendOtpBtn.innerText = 'Gửi OTP';
            showError('Lỗi kết nối đến máy chủ khi gửi OTP.');
        }
    });

    // Bước 2: Xác thực OTP và đặt lại mật khẩu mới
    document.getElementById('forgotPasswordForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        syncHiddenOtp();

        const emailVal = document.getElementById('emailInput').value.trim();
        const otpVal = hiddenOtpInput.value.trim();
        const passwordVal = newPassInput.value;
        const confirmVal = confirmPassInput.value;
        const submitBtn = document.getElementById('submitBtn');

        errorAlert.classList.add('d-none');
        successAlert.classList.add('d-none');

        if (!/^\d{6}$/.test(otpVal)) {
            showError('Vui lòng nhập đủ 6 chữ số mã OTP.');
            otpBoxes[0]?.focus();
            return;
        }

        if (passwordVal !== confirmVal) {
            showError('Mật khẩu xác nhận không khớp. Vui lòng kiểm tra lại!');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerText = 'Đang xử lý...';

        try {
            const response = await fetch('/api/forgot-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    email: emailVal,
                    otp: otpVal,
                    password: passwordVal
                })
            });

            const result = await response.json();

            if (response.ok && result.success) {
                if (otpCountdownInterval) {
                    clearInterval(otpCountdownInterval);
                }
                showSuccess(result.message || 'Đặt lại mật khẩu thành công! Đang chuyển về trang đăng nhập...');
                setTimeout(() => {
                    window.location.href = '/login';
                }, 1200);
            } else {
                showError(result.message || 'Không thể đặt lại mật khẩu. Vui lòng kiểm tra lại thông tin.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i> Đặt Lại Mật Khẩu';
            }
        } catch (err) {
            console.error(err);
            showError('Lỗi kết nối đến máy chủ.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa-solid fa-rotate-right me-1"></i> Đặt Lại Mật Khẩu';
        }
    });
</script>
@endpush
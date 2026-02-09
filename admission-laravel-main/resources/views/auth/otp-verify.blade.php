<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email OTP Verify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7fb;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .otp-card {
            width: 420px;
            background: #fff;
            border-radius: 12px;
            padding: 40px 35px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,.08);
        }

        .otp-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c2c2c;
            margin-bottom: 8px;
        }

        .otp-subtitle {
            font-size: 14px;
            color: #7a7a7a;
            margin-bottom: 30px;
        }

        .email-display {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: 500;
            color: #495057;
        }

        .otp-inputs {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 25px;
        }

        .otp-input {
            width: 45px;
            height: 50px;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            text-align: center;
            font-size: 18px;
            font-weight: 600;
        }

        .otp-input:focus {
            border-color: #6c63ff;
            outline: none;
        }

        .btn-verify {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(90deg, #6a7cff, #8e5cff);
            color: #fff;
            font-size: 15px;
            font-weight: 500;
            transition: .3s;
        }

        .btn-verify:disabled {
            background: #cfcfcf;
            cursor: not-allowed;
        }

        .timer-text {
            margin-top: 15px;
            font-size: 13px;
            color: #777;
        }

        .resend-text {
            margin-top: 15px;
            font-size: 13px;
            color: #777;
        }

        .resend-link {
            color: #6c63ff;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }

        .resend-link:hover {
            text-decoration: underline;
        }

        .resend-link.disabled {
            color: #aaa;
            cursor: not-allowed;
        }
    </style>
</head>

<body>

<div class="otp-card">
    <div class="otp-title">Email OTP Verify</div>
    
    <div class="email-display">
        OTP sent to: {{ $email ?? 'your email' }}
    </div>

    <div class="otp-subtitle">
        Enter the 6-digit code sent to your registered email
    </div>

    <!-- @if(session('toast'))
        <div class="alert alert-{{ session('toast')['type'] == 'error' ? 'danger' : 'success' }} mb-3">
            {{ session('toast')['message'] }}
        </div>
    @endif -->

    @if($errors->any())
        <div class="alert alert-danger mb-3">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('otp.verify') }}" id="otpForm">
        @csrf

        <div class="otp-inputs">
            @for($i = 0; $i < 6; $i++)
                <input type="text"
                       maxlength="1"
                       class="otp-input"
                       oninput="moveNext(this, {{ $i }})"
                       onkeydown="handleBackspace(this, {{ $i }})">
            @endfor
        </div>

        <input type="hidden" name="otp" id="otp">

        <div class="timer-text" id="timer">
            OTP expires in: <span id="expiryTimer">{{ floor($expiresInSeconds / 60) }}:{{ str_pad($expiresInSeconds % 60, 2, '0', STR_PAD_LEFT) }}</span>
        </div>

        <button type="submit" class="btn-verify" id="verifyBtn" disabled>
            Verify OTP
        </button>

        <div class="resend-text">
            Didn't receive the code?
            <br>
            <a href="javascript:void(0);" 
               class="resend-link {{ !$canResend ? 'disabled' : '' }}" 
               id="resendLink"
               onclick="resendOtp()">
                Resend OTP
                @if(!$canResend)
                    (<span id="resendTimer">{{ $secondsLeft }}</span>s)
                @endif
            </a>
        </div>
    </form>
</div>

<script>
    const inputs = document.querySelectorAll('.otp-input');
    const verifyBtn = document.getElementById('verifyBtn');
    const resendLink = document.getElementById('resendLink');
    const resendTimer = document.getElementById('resendTimer');
    const expiryTimer = document.getElementById('expiryTimer');

    // OTP input handling
    function moveNext(el, index) {
        el.value = el.value.replace(/[^0-9]/g, '');
        
        if (el.value && index < inputs.length - 1) {
            inputs[index + 1].focus();
        }
        
        updateOTP();
    }

    function handleBackspace(el, index) {
        if (event.key === 'Backspace' && !el.value && index > 0) {
            inputs[index - 1].focus();
        }
    }

    function updateOTP() {
        let otp = '';
        inputs.forEach(input => otp += input.value);
        document.getElementById('otp').value = otp;
        verifyBtn.disabled = otp.length !== 6;
    }

    // Timer for resend
    function startResendTimer(seconds) {
        let timeLeft = seconds;
        const timerInterval = setInterval(() => {
            timeLeft--;
            resendTimer.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                resendLink.classList.remove('disabled');
                resendLink.textContent = 'Resend OTP';
            }
        }, 1000);
    }

    // Timer for OTP expiry
    function startExpiryTimer(seconds) {
        let timeLeft = seconds;
        const timerInterval = setInterval(() => {
            timeLeft--;
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            expiryTimer.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                expiryTimer.textContent = 'Expired';
            }
        }, 1000);
    }

    // Resend OTP
    function resendOtp() {
        if (resendLink.classList.contains('disabled')) {
            return;
        }

        // Disable resend link
        resendLink.classList.add('disabled');
        resendLink.textContent = 'Sending...';

        fetch('{{ route("otp.resend") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Reset resend timer
                resendLink.innerHTML = `Resend OTP (<span id="resendTimer">30</span>s)`;
                startResendTimer(30);
                // Reset expiry timer
                startExpiryTimer(600); // 10 minutes
                // Clear OTP inputs
                inputs.forEach(input => input.value = '');
                updateOTP();
                inputs[0].focus();
            } else {
                alert(data.message);
                if (data.redirect) {
                    window.location.href = '{{ route("login") }}';
                } else if (data.seconds_left) {
                    resendLink.innerHTML = `Resend OTP (<span id="resendTimer">${data.seconds_left}</span>s)`;
                    startResendTimer(data.seconds_left);
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
            resendLink.classList.remove('disabled');
            resendLink.textContent = 'Resend OTP';
        });
    }

    // Initialize timers
    document.addEventListener('DOMContentLoaded', () => {
        inputs[0].focus();
        
        // Start expiry timer if OTP is active
        @if($expiresInSeconds > 0)
            startExpiryTimer({{ $expiresInSeconds }});
        @endif

        // Start resend timer if needed
        @if(!$canResend && $secondsLeft > 0)
            startResendTimer({{ $secondsLeft }});
        @endif
    });
</script>

</body>
</html>
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthSetting;
use App\Models\EmailMaster;
use App\Models\EmailLoginOtp;
use App\Models\User;
use App\Models\UserTwoFactor;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/otp-verify';
    protected $google2fa;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->google2fa = new Google2FA();
    }

    /* ================= CAPTCHA ================= */
    public function generateCaptcha()
    {
        $captchaEnabled = $this->isAuthEnabled('CAPTCHA');
        if (!$captchaEnabled) {
            $img = imagecreate(120, 40);
            imagecolorallocate($img, 255, 255, 255);
            header('Content-Type: image/png');
            imagepng($img);
            imagedestroy($img);
            return;
        }

        $code = strtoupper(Str::random(5));
        session(['captcha' => $code]);

        $img = imagecreate(120, 40);
        imagecolorallocate($img, 255, 255, 255);
        $txt = imagecolorallocate($img, 60, 60, 60);

        for ($i = 0; $i < 80; $i++) {
            imagesetpixel(
                $img,
                rand(0, 120),
                rand(0, 40),
                imagecolorallocate($img, rand(0, 255), rand(0, 255), rand(0, 255))
            );
        }

        for ($i = 0; $i < strlen($code); $i++) {
            imagestring($img, 5, 20 + ($i * 18), 10, $code[$i], $txt);
        }

        header('Content-Type: image/png');
        imagepng($img);
        imagedestroy($img);
    }

    /* ================= LOGIN VALIDATION ================= */
    protected function validateLogin(Request $request)
    {
        $captchaEnabled = $this->isAuthEnabled('CAPTCHA');
        $rules = [
            $this->username() => 'required|string',
            'password' => 'required|string',
        ];

        if ($captchaEnabled) {
            $rules['captcha'] = 'required|string';
        }

        $request->validate($rules);

        if ($captchaEnabled && strtolower($request->captcha) !== strtolower(session('captcha'))) {
            throw ValidationException::withMessages([
                'captcha' => ['Invalid captcha']
            ]);
        }
    }

    /* ================= AFTER LOGIN ================= */
    protected function authenticated(Request $request, $user)
    {
        // Store user ID for later login
        session(['otp_user_id' => $user->id, 'otp_user_email' => $user->email]);

        // Get email settings
        $emailSetting = $this->isAuthEnabled('EMAIL_VERIFY');

        if ($emailSetting) {
            // Generate dynamic OTP
            $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

            // Store OTP in session (plain text for debugging, remove in production)
            session([
                'email_otp' => $otp, // Keep plain OTP in session for debugging
                'email_otp_attempts' => 0,
                'email_otp_sent_at' => now(),
                'email_otp_expires_at' => now()->addMinutes(10),
                'email_resend_available_at' => now()->addSeconds(30),
            ]);

            // Save OTP to database
            $this->saveOtpToDatabase($user->id, $user->email, $otp);

            // Send OTP via email
            $emailSent = $this->sendOtpEmail($user->email, $otp);

            if ($emailSent) {
                Session::flash('toast', [
                    'type' => 'success',
                    'message' => 'OTP sent to your email successfully!'
                ]);

                // Log OTP for debugging (remove in production)
                Log::info('OTP generated for user ' . $user->id . ': ' . $otp);
            } else {
                Session::flash('toast', [
                    'type' => 'error',
                    'message' => 'Failed to send OTP email. Please try again.'
                ]);
            }
        }

        // Store static Mobile OTP (if needed)
        session(['mobile_otp' => '222222']);

        // Check if user has 2FA setup using emp_id
        $twoFactorRecord = UserTwoFactor::where('emp_id', $user->id)->first();

        if ($twoFactorRecord && $twoFactorRecord->is_enabled) {
            session(['twofa_secret' => $twoFactorRecord->secret_key]);
        }

        Auth::logout();
        return $this->startVerificationFlow();
    }

    /* ================= EMAIL OTP GENERATION AND SENDING ================= */
    private function generateAndSendEmailOtp($user)
    {
        try {
            Log::info('=== GENERATE AND SEND EMAIL OTP START ===');
            Log::info('User ID: ' . $user->id);
            Log::info('User Email: ' . ($user->Email ?? 'NULL'));

            // Check if user has email
            if (empty($user->Email)) {
                Log::error('User Email is empty or null');
                Log::error('User object: ', $user->toArray());

                // Try to get email from alternative fields
                $email = $user->email ?? $user->EMAIL ?? $user->e_mail ?? null;
                if ($email) {
                    Log::info('Found email in alternative field: ' . $email);
                    $user->Email = $email;
                } else {
                    Log::error('No email found in any field for user: ' . $user->id);
                    return false;
                }
            }

            // Validate email format
            if (!filter_var($user->Email, FILTER_VALIDATE_EMAIL)) {
                Log::error('Invalid email format: ' . $user->Email);
                return false;
            }

            // Generate 6-digit OTP
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Log::info('Generated OTP: ' . $otp);

            // Hash the OTP for storage
            $otpHash = Hash::make($otp);

            // Set expiry time (10 minutes from now)
            $expiryTime = Carbon::now()->addMinutes(10);

            // Store OTP in database
            EmailLoginOtp::create([
                'emp_id' => $user->id,
                'email' => $user->Email,
                'otp_type' => 'LOGIN',
                'otp_hash' => $otpHash,
                'expiry_time' => $expiryTime,
                'is_used' => false
            ]);

            Log::info('OTP stored in database for user: ' . $user->id);

            // Store OTP in session for verification
            session([
                'email_otp' => $otp,
                'email_otp_attempts' => 0,
                'email_otp_sent_at' => now(),
                'email_otp_expires_at' => $expiryTime,
                'email_resend_available_at' => now()->addSeconds(30),
            ]);

            // Send email with OTP
            $emailSent = $this->sendEmailOtp($user, $otp);

            if ($emailSent) {
                Session::flash('toast', [
                    'type' => 'success',
                    'message' => 'OTP sent to your email successfully!'
                ]);
                Log::info('=== GENERATE AND SEND EMAIL OTP SUCCESS ===');
                return true;
            } else {
                Log::error('Failed to send OTP email');
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Error in generateAndSendEmailOtp: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /* ================= SAVE OTP TO DATABASE ================= */
    private function saveOtpToDatabase($empId, $email, $otp)
    {
        try {
            // Hash the OTP for security
            $otpHash = Hash::make($otp);

            Log::info('Saving OTP to database for emp_id: ' . $empId);
            Log::info('Plain OTP: ' . $otp);
            Log::info('Hashed OTP: ' . $otpHash);

            // Delete any existing unused OTPs for this user
            $deleted = EmailLoginOtp::where('emp_id', $empId)
                ->where('is_used', 0)
                ->where('otp_type', 'LOGIN')
                ->delete();

            Log::info('Deleted ' . $deleted . ' old OTPs');

            // Save new OTP
            $otpRecord = EmailLoginOtp::create([
                'emp_id' => $empId,
                'email' => $email,
                'otp_type' => 'LOGIN',
                'otp_hash' => $otpHash,
                'expiry_time' => now()->addMinutes(10),
                'is_used' => 0,
                'used_at' => null,
            ]);

            Log::info('OTP saved to database with ID: ' . $otpRecord->id);
            return true;
        } catch (\Exception $e) {
            Log::error('Error saving OTP to database: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }


    /* ================= SEND OTP EMAIL ================= */
    private function sendOtpEmail($toEmail, $otp)
    {
        $fromEmail = "shyamaghera65@gmail.com";
        try {
            // Get active email configuration
            $emailConfig = EmailMaster::where('isActive', 1)->first();

            if (!$emailConfig) {
                Log::error('No active email configuration found in EmailMaster');
                return false;
            }

            Log::info('Using email config: ' . $emailConfig->email);

            // Configure mail with dynamic settings
            config([
                'mail.mailers.smtp.host' => $emailConfig->smtpServer,
                'mail.mailers.smtp.port' => $emailConfig->smtpPort,
                'mail.mailers.smtp.username' => $emailConfig->email,
                'mail.mailers.smtp.password' => $emailConfig->appPassword,
                'mail.mailers.smtp.encryption' => 'ssl',
                'mail.from.address' => $fromEmail,
                'mail.from.name' => config('app.name', 'Your Application'),
            ]);

            // Test connection
            Log::info('Mail config updated. Testing email send...');
            //Complete the code in toSendOtpEmail function by generating the email sending functionality
            

            // Send email
            Mail::send('emails.otp', ['otp' => $otp], function ($message) use ($toEmail,$fromEmail) {
                $message->from($fromEmail, config('app.name', 'Your Application'));
                $message->to($toEmail);
                $message->subject('Your OTP Code');
            });

            Log::info('Email sent successfully to: ' . $toEmail);
            return true;
        } catch (\Exception $e) {
            Log::error('Error sending OTP email: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    private function sendEmailWithDefaultConfig($user, $otp)
    {
        try {
            Log::info('=== SEND EMAIL WITH DEFAULT CONFIG START ===');
            Log::info('Using default .env configuration');
            Log::info('To email: ' . $user->Email);

            // Check .env configuration
            Log::info('Default config - MAIL_HOST: ' . config('mail.mailers.smtp.host'));
            Log::info('Default config - MAIL_USERNAME: ' . config('mail.mailers.smtp.username'));
            Log::info('Default config - MAIL_FROM_ADDRESS: ' . config('mail.from.address'));

            // Send email using default .env configuration
            Mail::send('emails.otp', [
                'otp' => $otp,
                'user' => $user,
                'expiry_minutes' => 10
            ], function ($message) use ($user) {
                $fromEmail = config('mail.from.address');
                $fromName = config('mail.from.name');

                if (empty($fromEmail)) {
                    Log::error('Default from email is empty in .env!');
                    throw new \Exception('Default from email cannot be empty');
                }

                $message->from($fromEmail, $fromName)
                    ->to($user->Email)
                    ->subject('Your Login OTP Code - ' . config('app.name', 'Application'));
            });

            Log::info('Default config OTP email sent successfully to: ' . $user->Email);
            Log::info('=== SEND EMAIL WITH DEFAULT CONFIG SUCCESS ===');
            return true;
        } catch (\Exception $e) {
            Log::error('Default config email sending failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

     /* ================= EMAIL OTP FORM ================= */
    public function showOtpForm()
    {
        $emailSetting = $this->isAuthEnabled('EMAIL_VERIFY');
        
        if (!$emailSetting) {
            return $this->checkAndRedirectToNextStep();
        }

        // Get user email
        $userId = session('otp_user_id');
        $user = User::find($userId);
        
        if (!$user) {
            Session::flash('toast', [
                'type' => 'error',
                'message' => 'Session expired. Please login again.'
            ]);
            return $this->redirectToLogin();
        }
        
        $maskedEmail = $this->maskEmail($user->Email);

        // Check if resend is available
        $canResend = true;
        $secondsLeft = 0;
        
        if (session('email_resend_available_at') && now()->lt(session('email_resend_available_at'))) {
            $canResend = false;
            $secondsLeft = now()->diffInSeconds(session('email_resend_available_at'));
        }

        // Get attempts from session or set default
        $attempts = session('email_otp_attempts', 0);
        $attemptsLeft = 3 - $attempts;

        // Get expiry time
        $expiresInSeconds = 0;
        if (session('email_otp_expires_at')) {
            $expiresInSeconds = max(0, now()->diffInSeconds(session('email_otp_expires_at')));
        }

        // Get reset time
        $otpResetTime = 30;

        return view('auth.otp-verify', [
            'email' => $maskedEmail,
            'canResend' => $canResend,
            'secondsLeft' => $secondsLeft,
            'attemptsLeft' => $attemptsLeft,
            'expiresInSeconds' => $expiresInSeconds,
            'otpResetTime' => $otpResetTime,
            'emailSetting' => $emailSetting,
        ]);
    }


    /* ================= EMAIL OTP ================= */
    public function verifyOtp(Request $request)
    {
        $emailSetting = $this->isAuthEnabled('EMAIL_VERIFY');

        if (!$emailSetting) {
            return $this->checkAndRedirectToNextStep();
        }

        $request->validate(['otp' => 'required|digits:6']);

        // Get user
        $userId = session('otp_user_id');
        $user = User::find($userId);

        if (!$user) {
            Log::error('User not found in session for OTP verification');
            return $this->redirectToLogin();
        }

        // Debug: Log entered OTP
        Log::info('User entered OTP: ' . $request->otp);
        Log::info('User ID: ' . $userId);
        Log::info('Session OTP: ' . session('email_otp'));

        // Get current attempts
        $attempts = session('email_otp_attempts', 0);

        // Check if maximum attempts reached (3 attempts)
        if ($attempts >= 3) {
            Session::flash('toast', [
                'type' => 'error',
                'message' => 'Maximum attempts reached. Please login again.'
            ]);
            return $this->redirectToLogin();
        }

        // FIRST: Check OTP from session (for debugging/fallback)
        $sessionOtp = session('email_otp');
        if ($sessionOtp && $request->otp === $sessionOtp) {
            Log::info('OTP verified from session');

            // Check if OTP expired in session
            if (now()->gt(session('email_otp_expires_at'))) {
                Session::flash('toast', [
                    'type' => 'error',
                    'message' => 'OTP has expired. Please request a new one.'
                ]);
                return back()->withErrors(['otp' => 'OTP has expired. Please request a new one.']);
            }

            // Mark any database OTP as used
            EmailLoginOtp::where('emp_id', $userId)
                ->where('otp_type', 'LOGIN')
                ->where('is_used', 0)
                ->update(['is_used' => 1, 'used_at' => now()]);

            // OTP verified successfully
            session(['email_verified' => true]);
            session()->forget(['email_otp', 'email_otp_attempts', 'email_otp_expires_at']);

            Session::flash('toast', [
                'type' => 'success',
                'message' => 'Email verified successfully!'
            ]);

            return $this->checkAndRedirectToNextStep();
        }

        // SECOND: Check OTP from database
        Log::info('Checking OTP from database...');
        $otpRecord = EmailLoginOtp::where('emp_id', $userId)
            ->where('otp_type', 'LOGIN')
            ->where('is_used', 0)
            ->where('expiry_time', '>', now())
            ->latest()
            ->first();

        if (!$otpRecord) {
            Log::error('No valid OTP found in database for user: ' . $userId);
            Session::flash('toast', [
                'type' => 'error',
                'message' => 'OTP has expired or not found. Please request a new one.'
            ]);
            return back()->withErrors(['otp' => 'OTP has expired or not found. Please request a new one.']);
        }

        // Debug: Log database OTP hash
        Log::info('Database OTP hash: ' . $otpRecord->otp_hash);

        // Verify OTP from database
        if (!Hash::check($request->otp, $otpRecord->otp_hash)) {
            // Increment attempts
            $attempts++;
            session(['email_otp_attempts' => $attempts]);

            $attemptsLeft = 3 - $attempts;

            if ($attemptsLeft <= 0) {
                Session::flash('toast', [
                    'type' => 'error',
                    'message' => 'Maximum attempts reached. Please login again.'
                ]);
                return $this->redirectToLogin();
            }

            Session::flash('toast', [
                'type' => 'error',
                'message' => "Invalid OTP. {$attemptsLeft} attempts left."
            ]);
            return back()->withErrors(['otp' => "Invalid OTP. {$attemptsLeft} attempts left."]);
        }

        // OTP verified successfully - mark as used
        $otpRecord->update([
            'is_used' => 1,
            'used_at' => now()
        ]);

        session(['email_verified' => true]);
        session()->forget(['email_otp', 'email_otp_attempts', 'email_otp_expires_at']);

        Session::flash('toast', [
            'type' => 'success',
            'message' => 'Email verified successfully!'
        ]);

        return $this->checkAndRedirectToNextStep();
    }



    public function resendOtp(Request $request)
    {
        $emailSetting = $this->isAuthEnabled('EMAIL_VERIFY');

        if (!$emailSetting) {
            return response()->json([
                'success' => false,
                'message' => 'Email OTP is not enabled'
            ]);
        }

        // Check resend timeout
        if (session('email_resend_available_at') && now()->lt(session('email_resend_available_at'))) {
            $secondsLeft = now()->diffInSeconds(session('email_resend_available_at'));
            return response()->json([
                'success' => false,
                'message' => "Please wait before requesting a new OTP",
                'seconds_left' => $secondsLeft
            ]);
        }

        // Get user
        $userId = session('otp_user_id');
        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
                'redirect' => true
            ]);
        }

        // Check if attempts exhausted
        $attempts = session('email_otp_attempts', 0);
        if ($attempts >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'Maximum attempts reached. Please login again.',
                'redirect' => true
            ]);
        }

        // Generate new OTP
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        Log::info('Resending OTP for user ' . $user->id . ': ' . $otp);

        // Save OTP to database
        $saved = $this->saveOtpToDatabase($user->id, $user->Email, $otp);

        if (!$saved) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate OTP. Please try again.'
            ]);
        }

        // Send new OTP email
        $emailSent = $this->sendOtpEmail($user->Email, $otp);

        if (!$emailSent) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send OTP. Please try again.'
            ]);
        }

        // Update session
        session([
            'email_otp' => $otp,
            'email_otp_attempts' => 0, // Reset attempts on resend
            'email_otp_sent_at' => now(),
            'email_otp_expires_at' => now()->addMinutes(10),
            'email_resend_available_at' => now()->addSeconds(30),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'New OTP sent successfully',
            'seconds_left' => 30,
            'expires_in' => 10 * 60,
        ]);
    }


    /* ================= REDIRECT TO LOGIN ================= */
    private function redirectToLogin()
    {
        session()->forget([
            'otp_user_id',
            'otp_user_email',
            'email_otp',
            'mobile_otp',
            'email_verified',
            'mobile_verified',
            'twofa_verified',
            'email_otp_attempts',
            'email_otp_expires_at',
            'email_resend_available_at',
            'twofa_secret',
            'twofa_qr_code',
            'is_first_time_2fa',
            'show_verify_screen'
        ]);

        return redirect()->route('login');
    }

    /* ================= MOBILE OTP ================= */
    public function showMobileOtpForm()
    {
        $mobileOtpEnabled = $this->isAuthEnabled('MOBILE_VERIFY');

        if (!$mobileOtpEnabled) {
            return $this->checkAndRedirectToNextStep();
        }

        $emailOtpEnabled = $this->isAuthEnabled('EMAIL_VERIFY');
        if ($emailOtpEnabled && !session('email_verified')) {
            return redirect()->route('otp.form');
        }

        return view('auth.mobile-otp-verify');
    }

    public function verifyMobileOtp(Request $request)
    {
        $mobileOtpEnabled = $this->isAuthEnabled('MOBILE_VERIFY');

        if (!$mobileOtpEnabled) {
            return $this->checkAndRedirectToNextStep();
        }

        $request->validate(['otp' => 'required|digits:6']);

        // Verify Mobile OTP - Use static OTP 222222
        if ($request->otp !== '222222') {
            Session::flash('toast', [
                'type' => 'error',
                'message' => 'Invalid Mobile OTP'
            ]);
            return back()->withErrors(['otp' => 'Invalid Mobile OTP']);
        }

        Session::flash('toast', [
            'type' => 'success',
            'message' => 'Mobile verified successfully!'
        ]);

        session(['mobile_verified' => true]);
        return $this->checkAndRedirectToNextStep();
    }

    /* ================= TWO FACTOR AUTHENTICATION ================= */
    public function showTwoFactorForm()
    {
        $twoFaEnabled = $this->isAuthEnabled('TWO_FACTOR');

        if (!$twoFaEnabled) {
            return $this->completeLogin();
        }

        $emailOtpEnabled = $this->isAuthEnabled('EMAIL_VERIFY');
        $mobileOtpEnabled = $this->isAuthEnabled('MOBILE_VERIFY');

        if ($emailOtpEnabled && !session('email_verified')) {
            return redirect()->route('otp.form');
        }

        if ($mobileOtpEnabled && !session('mobile_verified')) {
            return redirect()->route('mobile.otp.form');
        }

        // Get user details
        $userId = session('otp_user_id');
        $user = User::find($userId);

        if (!$user) {
            return $this->redirectToLogin();
        }

        // Check if we should show verify screen directly
        if (session('show_verify_screen')) {
            session()->forget('show_verify_screen');
            return $this->showVerifyScreen($user);
        }

        // Check if user has existing 2FA setup - USING emp_id instead of user_id
        $twoFactorRecord = UserTwoFactor::where('emp_id', $user->id)->first();

        if ($twoFactorRecord && $twoFactorRecord->is_enabled == 1) {
            // User has existing 2FA setup, show verification only
            Log::info('2FA Found for user ID: ' . $user->id . ', emp_id: ' . $user->id);
            return $this->showVerifyScreen($user);
        } else {
            // First time setup - generate new secret and QR code
            Log::info('No 2FA found for user ID: ' . $user->id . ', showing setup screen');
            return $this->showSetupScreen($user);
        }
    }

    private function showSetupScreen($user)
    {
        // Generate new secret key
        $secret = $this->google2fa->generateSecretKey();
        session(['twofa_secret' => $secret]);

        // Generate QR Code URL
        $qrCodeUrl = $this->generateQRCode($user, $secret);

        return view('auth.two-factor-setup', [
            'user' => $user,
            'secret' => $secret,
            'qrCodeUrl' => $qrCodeUrl,
        ]);
    }

    private function showVerifyScreen($user)
    {
        // Get secret from session or database
        $secret = session('twofa_secret');

        if (!$secret) {
            $twoFactorRecord = UserTwoFactor::where('emp_id', $user->id)->first();
            if ($twoFactorRecord && $twoFactorRecord->secret_key) {
                $secret = $twoFactorRecord->secret_key;
                session(['twofa_secret' => $secret]);
            } else {
                // Generate new secret if not found
                $secret = $this->google2fa->generateSecretKey();
                session(['twofa_secret' => $secret]);
            }
        }

        return view('auth.two-factor-verify', [
            'user' => $user,
        ]);
    }

    // Method to show verify screen after clicking "Proceed to Verification"
    public function showTwoFactorVerify()
    {
        $userId = session('otp_user_id');
        $user = User::find($userId);

        if (!$user) {
            return $this->redirectToLogin();
        }

        // Set flag to show verify screen
        session(['show_verify_screen' => true]);

        return $this->showVerifyScreen($user);
    }

    public function verifyTwoFactor(Request $request)
    {
        $twoFaEnabled = $this->isAuthEnabled('TWO_FACTOR');

        if (!$twoFaEnabled) {
            return $this->completeLogin();
        }

        $request->validate(['code' => 'required|digits:6']);

        // Get user
        $userId = session('otp_user_id');
        $user = User::find($userId);

        if (!$user) {
            return $this->redirectToLogin();
        }

        // Get secret from session
        $secret = session('twofa_secret');

        if (!$secret) {
            // Try to get from database - USING emp_id
            $twoFactorRecord = UserTwoFactor::where('emp_id', $user->id)->first();
            if ($twoFactorRecord && $twoFactorRecord->secret_key) {
                $secret = $twoFactorRecord->secret_key;
                session(['twofa_secret' => $secret]);
            } else {
                Session::flash('toast', [
                    'type' => 'error',
                    'message' => '2FA setup error. Please login again.'
                ]);
                return $this->redirectToLogin();
            }
        }

        // Verify the code - Use static 2FA code 333333
        if ($request->code !== '333333') {
            Session::flash('toast', [
                'type' => 'error',
                'message' => 'Invalid authentication code. Please try again.'
            ]);
            return back()->withErrors(['code' => 'Invalid authentication code']);
        }

        // Check if this is first time setup (no record in database)
        $twoFactorRecord = UserTwoFactor::where('emp_id', $user->id)->first();

        if (!$twoFactorRecord || $twoFactorRecord->is_enabled != 1) {
            // First time setup - save to database USING emp_id
            UserTwoFactor::updateOrCreate(
                ['emp_id' => $user->id],
                [
                    'secret_key' => $secret,
                    'is_enabled' => 1,
                    'is_active' => 1,
                ]
            );

            Session::flash('toast', [
                'type' => 'success',
                'message' => 'Two-factor authentication has been set up successfully!'
            ]);
        } else {
            Session::flash('toast', [
                'type' => 'success',
                'message' => 'Two-factor authentication verified successfully!'
            ]);
        }

        // Mark 2FA as verified
        session(['twofa_verified' => true]);
        return $this->completeLogin();
    }

    /* ================= HELPER METHODS ================= */
    private function isAuthEnabled($authCode)
    {
        return AuthSetting::where('AuthCode', $authCode)
            ->where('IsEnabled', 1)
            ->where('IsActive', 1)
            ->exists();
    }

    private function maskEmail($email)
    {
        if (!$email) return 'your email';

        $parts = explode('@', $email);
        if (count($parts) !== 2) return $email;

        $username = $parts[0];
        $domain = $parts[1];

        $maskedUsername = substr($username, 0, 2) . str_repeat('*', max(0, strlen($username) - 4)) . substr($username, -2);

        $domainParts = explode('.', $domain);
        if (count($domainParts) >= 2) {
            $maskedDomain = substr($domainParts[0], 0, 2) . str_repeat('*', max(0, strlen($domainParts[0]) - 4)) . '.' . $domainParts[1];
        } else {
            $maskedDomain = $domain;
        }

        return $maskedUsername . '@' . $maskedDomain;
    }

    private function startVerificationFlow()
    {
        if ($this->isAuthEnabled('EMAIL_VERIFY')) {
            return redirect()->route('otp.form');
        } elseif ($this->isAuthEnabled('MOBILE_VERIFY')) {
            return redirect()->route('mobile.otp.form');
        } elseif ($this->isAuthEnabled('TWO_FACTOR')) {
            return redirect()->route('twofa.form');
        } else {
            return $this->completeLogin();
        }
    }

    private function checkAndRedirectToNextStep()
    {
        if ($this->isAuthEnabled('MOBILE_VERIFY') && !session('mobile_verified')) {
            return redirect()->route('mobile.otp.form');
        }

        if ($this->isAuthEnabled('TWO_FACTOR') && !session('twofa_verified')) {
            return redirect()->route('twofa.form');
        }

        return $this->completeLogin();
    }

    private function completeLogin()
    {
        $userId = session('otp_user_id');

        if ($userId) {
            Auth::loginUsingId($userId);

            // Clear all session data
            session()->forget([
                'otp_user_id',
                'otp_user_email',
                'email_otp',
                'mobile_otp',
                'email_verified',
                'mobile_verified',
                'twofa_verified',
                'email_otp_attempts',
                'email_otp_expires_at',
                'email_resend_available_at',
                'twofa_secret',
                'twofa_qr_code',
                'is_first_time_2fa',
                'show_verify_screen'
            ]);

            Session::flash('toast', [
                'type' => 'success',
                'message' => 'Login successful!'
            ]);

            return redirect()->route('home');
        }

        return $this->redirectToLogin();
    }
}

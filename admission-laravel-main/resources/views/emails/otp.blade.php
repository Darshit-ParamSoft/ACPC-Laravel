<!DOCTYPE html>
<html>
<head>
    <title>Your OTP Code</title>
</head>
<body>
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
        <h2 style="color: #333;">Your OTP Code</h2>
        <p style="font-size: 16px;">Hello,</p>
        <p style="font-size: 16px;">Use the following OTP to complete your login:</p>
        
        <div style="background: #f5f5f5; padding: 20px; margin: 20px 0; text-align: center;">
            <h1 style="color: #6c63ff; margin: 0; font-size: 36px; letter-spacing: 5px;">{{ $otp }}</h1>
        </div>
        
        <p style="font-size: 16px;">This OTP is valid for 10 minutes.</p>
        <p style="font-size: 16px;">If you didn't request this OTP, please ignore this email.</p>
        
        <hr style="border: 1px solid #eee; margin: 20px 0;">
        <p style="font-size: 12px; color: #777;">This is an automated message, please do not reply.</p>
    </div>
</body>
</html>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Password Reset Code</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            background-color: #f6f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .email-container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .email-header {
            background-color: #4a90e2;
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }

        .email-header h1 {
            margin: 0;
            font-size: 24px;
        }

        .email-body {
            padding: 40px 30px;
            color: #245477;
        }

        .email-body h2 {
            font-size: 20px;
            margin-top: 0;
        }

        .reset-code {
            font-size: 32px;
            font-weight: bold;
            color: #e7491d;
            text-align: center;
            margin: 30px 0;
            letter-spacing: 4px;
        }

        .email-footer {
            padding: 20px 30px;
            font-size: 14px;
            text-align: center;
            color: #888888;
            background-color: #f1f3f6;
        }

        .email-footer a {
            color: #4a90e2;
            text-decoration: none;
        }

        @media (max-width: 600px) {

            .email-body,
            .email-header,
            .email-footer {
                padding: 20px;
            }

            .reset-code {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>
    <div class="email-container">

        <div class="email-header">
            <h1>Password Reset Request</h1>
        </div>

        <!-- <div style="text-align: center; margin: 20px 0;">
            <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo.png'))) }}"
                class="logo" alt="logo" width="280px">
        </div> -->
        <div style="text-align: center; margin: 20px 0;">
            <img src="{{ $logo }}" alt="logo" width="280px">
        </div>

        <div class="email-body">
            <p>Hello,</p>

            <p>You recently requested to reset your password. Use the code below to complete the process:</p>

            <div class="reset-code">{{ $code }}</div>

            <p>This code is valid for <strong>30 minutes</strong>. Please do not share it with anyone.</p>

            <p>If you did not request this password reset, you can safely ignore this email.</p>
        </div>

        <div class="email-footer">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.<br>
        </div>
    </div>
</body>

</html>

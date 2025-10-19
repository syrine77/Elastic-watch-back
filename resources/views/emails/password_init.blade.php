<!-- resources/views/emails/initialize-password.blade.php -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Initialize Your Password</title>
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

        .reset-button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #4a90e2;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            transition: background-color 0.3s ease;
        }

        .reset-button:hover {
            background-color: #357abd;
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

            .reset-button {
                padding: 10px 20px;
                font-size: 14px;
            }
        }
    </style>
</head>

<body>
    <div class="email-container">

        <div class="email-header">
            <h1>Password Initialization</h1>
        </div>

        <div style="text-align: center; margin: 20px 0;">
            <img src="{{ $logo }}" alt="logo" width="280px">

        </div>

        <div class="email-body">
            <p>Hello {{ $name }},</p>
            <p>Your account has been created. Please click the button below to initialize your password:</p>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $link }}" class="reset-button">Set Your Password</a>
            </div>

            <p>This link will expire in 60 minutes. If you didn’t request this, you can ignore this email.</p>
        </div>

        <div class="email-footer">
            &copy; {{ date('Y') }} Elastic-Watch By <a href="https://elastic-solutions.com/">Elastic-Solutions</a>. All rights reserved.
        </div>
    </div>
</body>

</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktiviti Kokurikulum Login</title>
    <style>
        @keyframes neonPulse {
            0%, 100% {
                box-shadow: 0 0 20px rgba(0, 102, 204, 0.5),
                            0 0 40px rgba(0, 102, 204, 0.3),
                            0 0 60px rgba(0, 102, 204, 0.1);
            }
            50% {
                box-shadow: 0 0 30px rgba(0, 102, 204, 0.8),
                            0 0 60px rgba(0, 102, 204, 0.5),
                            0 0 90px rgba(0, 102, 204, 0.3);
            }
        }

        @keyframes neonGradient {
            0% {
                background-position: 0% 50%;
            }
            50% {
                background-position: 100% 50%;
            }
            100% {
                background-position: 0% 50%;
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-20px);
            }
        }

        @keyframes meteor {
            0% {
                transform: rotate(215deg) translateX(0);
                opacity: 1;
            }
            70% {
                opacity: 1;
            }
            100% {
                transform: rotate(215deg) translateX(-500px);
                opacity: 0;
            }
        }

        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            position: relative;
            overflow: hidden;
            background: url('123.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            animation: neonGradient 15s ease infinite;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(0, 150, 255, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 100, 255, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(0, 200, 255, 0.1) 0%, transparent 50%);
            z-index: 0;
        }

        .neon-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .particle {
            position: absolute;
            width: 2px;
            height: 2px;
            background: #0066cc;
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .particle:nth-child(1) { left: 10%; animation-delay: 0s; }
        .particle:nth-child(2) { left: 20%; animation-delay: 1s; }
        .particle:nth-child(3) { left: 30%; animation-delay: 2s; }
        .particle:nth-child(4) { left: 40%; animation-delay: 3s; }
        .particle:nth-child(5) { left: 50%; animation-delay: 4s; }
        .particle:nth-child(6) { left: 60%; animation-delay: 5s; }
        .particle:nth-child(7) { left: 70%; animation-delay: 6s; }
        .particle:nth-child(8) { left: 80%; animation-delay: 7s; }
        .particle:nth-child(9) { left: 90%; animation-delay: 8s; }

        .meteor {
            position: absolute;
            width: 4px;
            height: 4px;
            background: linear-gradient(45deg, #0066cc, #ffffff);
            border-radius: 50%;
            box-shadow: 0 0 0 2px rgba(0, 102, 204, 0.2),
                        0 0 8px rgba(0, 102, 204, 0.2),
                        0 0 25px rgba(0, 102, 204, 0.2);
            animation: meteor 5s linear infinite;
        }

        .meteor::before {
            content: '';
            position: absolute;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            box-shadow: 0 0 0 2px rgba(0, 102, 204, 0.2),
                        0 0 8px rgba(0, 102, 204, 0.2),
                        0 0 25px rgba(0, 102, 204, 0.2);
            transform: translate(-50%, -50%);
        }

        .meteor:nth-child(1) {
            top: 0;
            left: 80%;
            animation-delay: 0s;
            animation-duration: 1s;
        }

        .meteor:nth-child(2) {
            top: 0;
            left: 10%;
            animation-delay: 1s;
            animation-duration: 0.6s;
        }

        .meteor:nth-child(3) {
            top: 0;
            left: 70%;
            animation-delay: 2s;
            animation-duration: 0.8s;
        }

        .meteor:nth-child(4) {
            top: 0;
            left: 40%;
            animation-delay: 3s;
            animation-duration: 1.2s;
        }

        .meteor:nth-child(5) {
            top: 0;
            left: 85%;
            animation-delay: 4s;
            animation-duration: 0.9s;
        }

        .login-container {
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            padding: 0;
            border-radius: 20px;
            box-shadow: 0 0 30px rgba(0, 102, 204, 0.5),
                        0 0 60px rgba(0, 102, 204, 0.3),
                        0 0 90px rgba(0, 102, 204, 0.1);
            width: 100%;
            max-width: 400px;
            position: relative;
            z-index: 2;
            border: 2px solid rgba(0, 102, 204, 0.3);
            animation: neonPulse 3s ease-in-out infinite;
        }

        .login-title {
            text-align: center;
            color: #0066cc;
            background: linear-gradient(45deg, #0066cc, #ffffff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            padding: 1.5rem;
            margin: 0;
            border-radius: 18px 18px 0 0;
            font-size: 28px;
            font-weight: bold;
            text-shadow: 0 0 10px rgba(0, 102, 204, 0.5);
            border-bottom: 2px solid rgba(0, 102, 204, 0.3);
        }

        .login-content {
            padding: 2rem;
            background: rgba(0, 0, 0, 0.9);
            border-radius: 0 0 18px 18px;
        }

        .logo-container {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo-container img {
            max-width: 120px;
            height: auto;
            filter: drop-shadow(0 0 10px rgba(0, 102, 204, 0.5));
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #0066cc;
            font-size: 0.95rem;
            text-shadow: 0 0 5px rgba(0, 102, 204, 0.5);
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid rgba(0, 102, 204, 0.3);
            border-radius: 10px;
            box-sizing: border-box;
            font-size: 1rem;
            background: rgba(0, 0, 0, 0.7);
            color: #ffffff;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0066cc;
            box-shadow: 0 0 15px rgba(0, 102, 204, 0.5);
            background: rgba(0, 0, 0, 0.9);
        }

        .form-group input::placeholder {
            color: rgba(0, 102, 204, 0.5);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 2.8rem;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 0.75rem;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: rgba(0, 102, 204, 0.9);
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0.2rem;
        }

        .toggle-password:focus {
            outline: none;
            text-shadow: 0 0 8px rgba(0, 102, 204, 0.8);
        }

        .login-btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(45deg, #0066cc, #ffffff);
            color: #000000;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: bold;
            margin-top: 1rem;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .login-btn:hover {
            background: linear-gradient(45deg, #ffffff, #0066cc);
            box-shadow: 0 0 20px rgba(0, 102, 204, 0.8);
            transform: translateY(-2px);
        }

        .help-text {
            text-align: center;
            margin-top: 1.5rem;
            color: rgba(0, 102, 204, 0.7);
            font-size: 0.9rem;
        }

        .recovery-links {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 1rem;
            font-size: 0.88rem;
        }

        .recovery-links a {
            color: rgba(0, 160, 255, 0.95);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .recovery-links a:hover {
            color: #ffffff;
            text-decoration: underline;
        }

        .default-accounts {
            text-align: center;
            margin-top: 1rem;
            color: rgba(0, 102, 204, 0.7);
            font-size: 0.9rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(0, 102, 204, 0.3);
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .default-accounts:hover {
            color: #ffffff;
        }

        .error-message {
            background: rgba(255, 0, 0, 0.2);
            color: #ff6666;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 1rem;
            text-align: center;
            display: none;
            border: 1px solid rgba(255, 0, 0, 0.3);
            box-shadow: 0 0 10px rgba(255, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <div class="neon-particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>
    
    <div class="meteor"></div>
    <div class="meteor"></div>
    <div class="meteor"></div>
    <div class="meteor"></div>
    <div class="meteor"></div>
    
    <div class="login-container">
        <h1 class="login-title">Pharmacy Warehousing System</h1>
        <div class="login-content">
            <div class="logo-container">
                <img src="1234.png" alt="School Logo">
            </div>
            <?php if (isset($_GET['timeout'])): ?>
            <div class="error-message" style="display: block;">
                You have been logged out due to 5 minutes of inactivity. Please log in again.
            </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
            <div class="error-message" style="display: block;">
                Invalid username or password. Please try again.
            </div>
            <?php endif; ?>
            <?php if (isset($_GET['password_reset'])): ?>
            <div class="error-message" style="display: block; background: rgba(0, 180, 0, 0.2); color: #b6ffb6; border-color: rgba(0, 180, 0, 0.5); box-shadow: 0 0 10px rgba(0, 180, 0, 0.3);">
                Password reset successful. Please log in with your new password.
            </div>
            <?php endif; ?>
            <form action="login_process.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter your username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password" aria-pressed="false">&#128065;</button>
                    </div>
                </div>
                <button type="submit" class="login-btn">Login</button>
            </form>
            <div class="recovery-links">
                <a href="forgot_account.php">Recover Account (Authenticator App)</a>
            </div>
            <p class="help-text">First time user? Please contact system administrator to create an account</p>
            <p class="default-accounts" id="defaultAccounts" title="Click to fill login fields">Demo login: Username = admin &nbsp;|&nbsp; Password = admin123</p>
        </div>
    </div>
    <script>
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const togglePasswordButton = document.getElementById('togglePassword');
        const defaultAccounts = document.getElementById('defaultAccounts');

        function fillDemoCredentials() {
            usernameInput.value = 'admin';
            passwordInput.value = 'admin123';
        }

        usernameInput.addEventListener('click', fillDemoCredentials);
        passwordInput.addEventListener('click', fillDemoCredentials);
        defaultAccounts.addEventListener('click', fillDemoCredentials);

        togglePasswordButton.addEventListener('click', function () {
            const isPasswordHidden = passwordInput.type === 'password';
            passwordInput.type = isPasswordHidden ? 'text' : 'password';
            togglePasswordButton.setAttribute('aria-label', isPasswordHidden ? 'Hide password' : 'Show password');
            togglePasswordButton.setAttribute('aria-pressed', isPasswordHidden ? 'true' : 'false');
            togglePasswordButton.innerHTML = isPasswordHidden ? '&#128584;' : '&#128065;';
        });
    </script>
</body>
</html> 
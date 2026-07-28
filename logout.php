<?php
session_start();
// Check if user wants to logout
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    // Destroy all session data
    session_destroy();
    // Redirect to login page with success message
    header("Location: index.php?logout=success");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Aktiviti Kokurikulum</title>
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
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(-45deg, #000428, #004e92, #000428, #001f3f, #003366, #004080, #0066cc);
            background-size: 400% 400%;
            animation: neonGradient 15s ease infinite;
            position: relative;
            overflow: hidden;
        }
        .neon-particles {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            pointer-events: none;
            z-index: 1;
        }
        .particle {
            position: absolute;
            width: 2px; height: 2px;
            background: #0066cc;
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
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
        .logout-container {
            background: rgba(0, 0, 0, 0.85);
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
            padding: 2.5rem 2rem 2rem 2rem;
            text-align: center;
        }
        .logout-icon {
            font-size: 3rem;
            color: #0066cc;
            margin-bottom: 1rem;
            text-shadow: 0 0 10px rgba(0, 102, 204, 0.5);
        }
        .logout-title {
            color: #0066cc;
            background: linear-gradient(45deg, #0066cc, #ffffff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.7rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .logout-desc {
            color: #b3d1ff;
            margin-bottom: 2rem;
        }
        .logout-btn, .cancel-btn {
            width: 48%;
            padding: 0.75rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: bold;
            margin: 0.5rem 1%;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }
        .logout-btn {
            background: linear-gradient(45deg, #0066cc, #ffffff);
            color: #000;
            box-shadow: 0 0 10px rgba(0, 102, 204, 0.3);
        }
        .logout-btn:hover {
            background: linear-gradient(45deg, #ffffff, #0066cc);
            box-shadow: 0 0 20px rgba(0, 102, 204, 0.8);
            transform: translateY(-2px);
        }
        .cancel-btn {
            background: transparent;
            color: #b3d1ff;
            border: 2px solid #0066cc;
        }
        .cancel-btn:hover {
            background: #0066cc;
            color: #fff;
            border-color: #0066cc;
            transform: translateY(-2px);
        }
        @media (max-width: 500px) {
            .logout-container { padding: 1.5rem 0.5rem; }
            .logout-btn, .cancel-btn { width: 100%; margin: 0.5rem 0; }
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
    <div class="logout-container">
        <div class="logout-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <div class="logout-title">Confirm Logout</div>
        <div class="logout-desc">Are you sure you want to logout from the system?</div>
        <div style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
            <a href="logout.php?confirm=yes" class="logout-btn"><i class="fas fa-sign-out-alt me-2"></i>Yes, Logout</a>
            <a href="javascript:history.back()" class="cancel-btn"><i class="fas fa-arrow-left me-2"></i>Cancel</a>
        </div>
    </div>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</body>
</html> 
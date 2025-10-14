<?php
session_start();
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && isset($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = $user;
            if (isset($user['role']) && $user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: user_home.php');
            }
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(-45deg, #330666ff, #610427ff, #055810ff, #0b2d6bff);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
        }
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    animation: {
                        'fade-in': 'fadeIn 1s ease-in-out',
                        'slide-up': 'slideUp 0.8s ease-out',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                    },
                },
            },
        }
    </script>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="container backdrop-blur-md bg-white/10 border border-white/20 rounded-2xl p-8 shadow-2xl max-w-md w-full animate-slide-up">
        <h1 class="text-4xl font-bold text-white mb-8 text-center animate-fade-in">Login</h1>
        <?php if (!empty($error)): ?>
            <div class="error bg-red-500/20 border border-red-500/50 text-red-100 p-3 rounded-lg mb-6 text-center animate-fade-in"><?=htmlspecialchars($error)?></div>
        <?php endif; ?>
        <form method="post" action="login.php" class="space-y-6">
            <div>
                <input type="text" name="username" placeholder="Username" required value="<?=htmlspecialchars($username ?? '')?>" class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-white/50 focus:border-white/50 transition-all duration-300">
            </div>
            <div>
                <input type="password" name="password" placeholder="Password" required class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-white/50 focus:border-white/50 transition-all duration-300">
            </div>
            <button type="submit" class="w-full bg-gradient-to-r from-teal-500 to-green-500 hover:from-teal-600 hover:to-green-600 text-white font-semibold py-3 px-6 rounded-lg transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">Login</button>
        </form>
        <div class="mt-6 text-center">
            <a href="index.php" class="text-white/70 hover:text-white transition-colors duration-300">Back to Home</a>
        </div>
    </div>
</body>
</html>

<?php
$token = trim((string)($_GET['token'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-red-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 min-h-screen flex items-center justify-center">
    <div class="w-full px-4">
        <div class="max-w-md mx-auto bg-white dark:bg-gray-800 rounded-lg shadow-2xl p-8">
            <h1 class="text-2xl font-bold text-black dark:text-white text-center mb-2">Reset Password</h1>
            <p class="text-gray-600 dark:text-gray-400 text-sm text-center mb-6">Set your new password below.</p>

            <form id="resetForm" class="space-y-4">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div>
                    <label class="block text-gray-700 dark:text-gray-300 font-bold mb-2">New Password</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-600"
                           placeholder="At least 8 characters">
                </div>

                <div>
                    <label class="block text-gray-700 dark:text-gray-300 font-bold mb-2">Confirm Password</label>
                    <input type="password" name="confirm_password" required minlength="8"
                           class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-600"
                           placeholder="Re-enter password">
                </div>

                <div id="formMessage"></div>

                <button type="submit" class="w-full bg-red-600 text-white font-bold py-2 rounded-lg hover:bg-red-700 transition">
                    Reset Password
                </button>
            </form>

            <p class="text-center mt-6 text-sm text-gray-600 dark:text-gray-400">
                <a href="login.php" class="text-red-600 hover:text-red-700 font-bold">← Back to Login</a>
            </p>
        </div>
    </div>

    <script>
        const form = document.getElementById('resetForm');
        const msg = document.getElementById('formMessage');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            msg.innerHTML = '';

            const token = form.querySelector('input[name="token"]').value;
            const password = form.querySelector('input[name="password"]').value;
            const confirmPassword = form.querySelector('input[name="confirm_password"]').value;

            if (!token) {
                msg.innerHTML = '<div class="alert alert-danger">Invalid reset token.</div>';
                return;
            }

            try {
                const res = await fetch('../../api/auth.php?action=reset-password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token, password, confirm_password: confirmPassword })
                });
                const data = await res.json();

                if (data.success) {
                    msg.innerHTML = '<div class="alert alert-success">' + (data.message || 'Password reset successful') + '</div>';
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 1500);
                } else {
                    msg.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Failed to reset password') + '</div>';
                }
            } catch (err) {
                msg.innerHTML = '<div class="alert alert-danger">Failed to reset password. Please try again.</div>';
            }
        });
    </script>
</body>
</html>

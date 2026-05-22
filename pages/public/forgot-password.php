<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-red-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 min-h-screen flex items-center justify-center">
    <div class="w-full px-4">
        <div class="max-w-md mx-auto bg-white dark:bg-gray-800 rounded-lg shadow-2xl p-8">
            <h1 class="text-2xl font-bold text-black dark:text-white text-center mb-2">Forgot Password</h1>
            <p class="text-gray-600 dark:text-gray-400 text-sm text-center mb-6">Enter your customer email to generate a reset link.</p>

            <form id="forgotForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 dark:text-gray-300 font-bold mb-2">Email Address</label>
                    <input type="email" name="email" required
                           class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-600"
                           placeholder="your@email.com">
                </div>

                <div id="formMessage"></div>
                <div id="resetLinkWrap" class="hidden bg-gray-50 dark:bg-gray-700 rounded-lg p-3 break-all text-sm"></div>

                <button type="submit" class="w-full bg-red-600 text-white font-bold py-2 rounded-lg hover:bg-red-700 transition">
                    Generate Reset Link
                </button>
            </form>

            <p class="text-center mt-6 text-sm text-gray-600 dark:text-gray-400">
                <a href="login.php" class="text-red-600 hover:text-red-700 font-bold">← Back to Login</a>
            </p>
        </div>
    </div>

    <script>
        const form = document.getElementById('forgotForm');
        const msg = document.getElementById('formMessage');
        const linkWrap = document.getElementById('resetLinkWrap');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            msg.innerHTML = '';
            linkWrap.classList.add('hidden');
            linkWrap.innerHTML = '';

            const email = form.querySelector('input[name="email"]').value.trim();
            try {
                const res = await fetch('../../api/auth.php?action=forgot-password-request', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email })
                });
                const data = await res.json();

                if (data.success) {
                    msg.innerHTML = '<div class="alert alert-success">' + (data.message || 'Request processed') + '</div>';
                    if (data.reset_link) {
                        linkWrap.classList.remove('hidden');
                        linkWrap.innerHTML = '<p class="font-semibold text-gray-700 dark:text-gray-200 mb-1">Reset Link (local dev):</p><a class="text-red-600 hover:underline" href="' + data.reset_link + '">' + data.reset_link + '</a>';
                    }
                } else {
                    msg.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Failed to process request') + '</div>';
                }
            } catch (err) {
                msg.innerHTML = '<div class="alert alert-danger">Failed to process request. Please try again.</div>';
            }
        });
    </script>
</body>
</html>

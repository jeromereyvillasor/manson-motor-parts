<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
    <style>
        /* Floating icon animation */
        .field-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .email-field.focused .field-icon,
        .email-field.has-value .field-icon,
        .password-field.focused .field-icon,
        .password-field.has-value .field-icon {
            top: -0.6rem;
            left: 0.5rem;
            transform: translateY(0) scale(0.85);
            background: white;
            padding: 0 0.25rem;
            color: #dc2626;
            font-size: 0.75rem;
        }
        .dark .email-field.focused .field-icon,
        .dark .email-field.has-value .field-icon,
        .dark .password-field.focused .field-icon,
        .dark .password-field.has-value .field-icon {
            background: #374151;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-red-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 min-h-screen flex items-center justify-center">
    <div class="w-full px-4">
        <div class="max-w-md mx-auto">
            <!-- Logo -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center gap-2 mb-4">
                    <div class="bg-red-600 text-white p-2 rounded-lg font-bold text-lg">
                        <i class="fas fa-motorcycle"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-white">Manson Chua</h1>
                </div>
                <p class="text-gray-400">Motor Parts Management System</p>
            </div>

            <!-- Login Card -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl p-8">
                <h2 class="text-2xl font-bold text-white mb-6 text-center">Login</h2>

                <form id="loginForm" class="space-y-4">
                    <!-- Email Input -->
                    <div class="form-group">
                        <label class="block text-gray-300 font-bold mb-2">Email Address</label>
                        <div class="relative email-field">
                            <i class="fas fa-envelope field-icon text-gray-400 transition-all duration-300"></i>
                            <input type="email" name="email" required 
                                   class="w-full pl-10 pr-4 py-2.5 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-600 transition"
                                   placeholder="your@email.com"
                                   onfocus="this.parentElement.classList.add('focused')" 
                                   onblur="if(!this.value)this.parentElement.classList.remove('focused')"
                                   oninput="if(this.value)this.parentElement.classList.add('has-value');else this.parentElement.classList.remove('has-value')">
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div class="form-group">
                        <label class="block text-gray-300 font-bold mb-2">Password</label>
                        <div class="relative password-field">
                            <i class="fas fa-lock field-icon text-gray-400 transition-all duration-300"></i>
                            <input type="password" name="password" id="password" required 
                                   class="w-full pl-10 pr-10 py-2.5 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-600 transition"
                                   placeholder="••••••••"
                                   onfocus="this.parentElement.classList.add('focused')" 
                                   onblur="if(!this.value)this.parentElement.classList.remove('focused')"
                                   oninput="if(this.value)this.parentElement.classList.add('has-value');else this.parentElement.classList.remove('has-value')">
                            <button type="button" class="togglePassword absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-500 transition-all duration-200 active:scale-90">
                                <i class="fas fa-eye transition-transform duration-200"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center text-sm">
                        <label class="flex items-center gap-2 text-gray-300">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded">
                            Remember me
                        </label>
                    </div>

                    <!-- Error Messages -->
                    <div class="form-errors"></div>

                    <!-- Lockout Timer -->
                    <div id="lockoutTimer" class="hidden bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-4 mb-4">
                        <div class="flex items-center gap-2 text-red-600 dark:text-red-400 font-bold mb-2">
                            <i class="fas fa-lock"></i>
                            <span>Too many failed attempts</span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Please wait <span id="lockoutCountdown" class="font-bold text-red-600 dark:text-red-400">30</span> seconds before trying again.</p>
                        <div class="mt-2 h-2 bg-red-200 dark:bg-red-800 rounded-full overflow-hidden">
                            <div id="lockoutProgress" class="h-full bg-red-600 transition-all duration-1000" style="width: 100%"></div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-red-600 text-white font-bold py-2 rounded-lg hover:bg-red-700 transition mt-6 flex items-center justify-center gap-2">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <!-- Register Link -->
                <p class="text-center text-gray-400 mt-6">
                    Don't have an account?
                    <a href="register.php" class="text-red-600 hover:text-red-700 font-bold transition">Register here</a>
                </p>
            </div>

        </div>
    </div>

    <!-- Scripts -->
    <script src="../../js/main.js"></script>
    <script>
        // Password visibility toggle
        document.querySelectorAll('.togglePassword').forEach(btn => {
            btn.addEventListener('click', function() {
                const passwordInput = this.parentElement.querySelector('input[type="password"], input[type="text"]');
                const icon = this.querySelector('i');
                
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.replace('fa-eye-slash', 'fa-eye');
                }
            });
        });

        // Form submission
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const validation = FormValidator.validate(e.target);
            if (!validation.isValid) {
                FormValidator.displayErrors(e.target, validation.errors);
                return;
            }

            const errorContainer = document.querySelector('.form-errors');
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const lockoutTimer = document.getElementById('lockoutTimer');
            const originalText = submitBtn.innerHTML;

            try {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Logging in...';
                errorContainer.innerHTML = '';

                const email = e.target.querySelector('input[name="email"]').value;
                const password = e.target.querySelector('input[name="password"]').value;
                const remember = e.target.querySelector('input[name="remember"]').checked;

                const response = await fetch('../../api/auth.php?action=unified-login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ email, password, remember })
                });

                const data = await response.json();

                if (data.success) {
                    Toast.success('Login successful! Redirecting...');
                    let dest = '../customer/dashboard.php';
                    if (data.user_type === 'admin') dest = '../admin/dashboard.php';
                    else if (data.user_type === 'manager') dest = '../manager/dashboard.php';
                    else if (data.user_type === 'worker') dest = '../worker/pos.php';
                    setTimeout(() => {
                        window.location.href = dest;
                    }, 1500);
                } else {
                    // Check if locked out
                    if (data.lockout && data.remaining_seconds > 0) {
                        startLockoutTimer(data.remaining_seconds);
                    } else {
                        errorContainer.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-2"></i>${data.message || 'Login failed'}</div>`;
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }
                }
            } catch (error) {
                errorContainer.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-2"></i>Login failed. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                console.error('Login error:', error);
            }
        });

        // Check lockout status on page load
        window.addEventListener('DOMContentLoaded', async () => {
            try {
                const response = await fetch('../../api/auth.php?action=check-lockout');
                const data = await response.json();
                if (data.locked && data.remaining_seconds > 0) {
                    startLockoutTimer(data.remaining_seconds);
                }
            } catch (e) {
                console.error('Failed to check lockout status:', e);
            }
        });

        // Lockout countdown timer
        let lockoutInterval = null;
        function startLockoutTimer(seconds) {
            const lockoutTimer = document.getElementById('lockoutTimer');
            const countdownSpan = document.getElementById('lockoutCountdown');
            const progressBar = document.getElementById('lockoutProgress');
            const submitBtn = document.querySelector('#loginForm button[type="submit"]');
            const originalText = '<i class="fas fa-sign-in-alt"></i> Login';

            lockoutTimer.classList.remove('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-lock mr-2"></i> Locked out';

            let remaining = seconds;
            const total = seconds;

            lockoutInterval = setInterval(() => {
                remaining--;
                countdownSpan.textContent = remaining;
                progressBar.style.width = ((remaining / total) * 100) + '%';

                if (remaining <= 0) {
                    clearInterval(lockoutInterval);
                    lockoutTimer.classList.add('hidden');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                    document.querySelector('.form-errors').innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle mr-2"></i>You can now try logging in again.</div>';
                }
            }, 1000);
        }
    </script>
</body>
</html>

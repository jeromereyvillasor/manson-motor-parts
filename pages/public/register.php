<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-red-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 min-h-screen py-8">
    <div class="w-full px-4">
        <div class="max-w-2xl mx-auto">
            <!-- Logo -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center gap-3 mb-4">
                    <div class="bg-red-600 text-white p-3 rounded-lg font-bold text-2xl">
                        <i class="fas fa-motorcycle"></i>
                    </div>
                    <h1 class="text-3xl font-bold text-white">Manson Chua</h1>
                </div>
                <p class="text-gray-400">Create Your Account</p>
            </div>

            <!-- Registration Card -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl p-8">
                <form id="registerForm" class="space-y-6">
                    <!-- Personal Information Section -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg">
                        <h3 class="text-lg font-bold text-white mb-4">
                            <i class="fas fa-user text-red-600 mr-2"></i> Personal Information
                        </h3>

                        <div class="grid md:grid-cols-2 gap-4">
                            <!-- First Name -->
                            <div class="form-group">
                                <label class="block text-gray-300 font-bold mb-2">First Name</label>
                                <input type="text" name="firstName" required 
                                       class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white rounded-lg focus:outline-none focus:border-red-600">
                            </div>

                            <!-- Last Name -->
                            <div class="form-group">
                                <label class="block text-gray-300 font-bold mb-2">Last Name</label>
                                <input type="text" name="lastName" required 
                                       class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white rounded-lg focus:outline-none focus:border-red-600">
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="form-group mt-4">
                            <label class="block text-gray-300 font-bold mb-2">Email Address</label>
                            <input type="email" name="email" required 
                                   class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white rounded-lg focus:outline-none focus:border-red-600">
                        </div>

                    </div>

                    <!-- Account Section -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg">
                        <h3 class="text-lg font-bold text-white mb-4">
                            <i class="fas fa-lock text-red-600 mr-2"></i> Account Details
                        </h3>

                        <!-- Username -->
                        <!-- Removed - Using firstName and lastName instead -->

                        <!-- Password -->
                        <div class="form-group mt-4">
                            <label class="block text-gray-300 font-bold mb-2">Password</label>
                            <div class="relative">
                                <input type="password" name="password" id="password" required 
                                       class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white rounded-lg focus:outline-none focus:border-red-600"
                                       placeholder="Minimum 8 characters">
                                <button type="button" class="togglePassword absolute right-3 top-2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="text-sm text-gray-400 mt-2">
                                <p>Password must contain:</p>
                                <ul class="list-disc list-inside">
                                    <li>At least 8 characters</li>
                                    <li>One uppercase letter</li>
                                    <li>One number</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="form-group mt-4">
                            <label class="block text-gray-300 font-bold mb-2">Confirm Password</label>
                            <div class="relative">
                                <input type="password" name="confirmPassword" id="confirmPassword" required 
                                       class="w-full px-4 py-2 border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white rounded-lg focus:outline-none focus:border-red-600"
                                       placeholder="Re-enter your password">
                                <button type="button" class="togglePassword absolute right-3 top-2 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Terms & Conditions -->
                    <div class="form-group">
                        <label class="flex items-start gap-3">
                            <input type="checkbox" name="terms" required class="mt-1">
                            <span class="text-gray-300">
                                I agree to the <a href="#" class="text-red-600 hover:text-red-700 font-bold">Terms of Service</a> and 
                                <a href="#" class="text-red-600 hover:text-red-700 font-bold">Privacy Policy</a>
                            </span>
                        </label>
                    </div>

                    <!-- Error Messages -->
                    <div class="form-errors"></div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 transition flex items-center justify-center gap-2 text-lg">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>

                <!-- Login Link -->
                <p class="text-center text-gray-400 mt-6">
                    Already have an account?
                    <a href="login.php" class="text-red-600 hover:text-red-700 font-bold transition">Login here</a>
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
        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            const errorContainer = document.querySelector('.form-errors');
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            // Validate passwords match
            if (data.password !== data.confirmPassword) {
                errorContainer.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-2"></i>Passwords do not match</div>';
                return;
            }

            // Validate password strength
            const passwordRegex = /^(?=.*[A-Z])(?=.*\d).{8,}$/;
            if (!passwordRegex.test(data.password)) {
                errorContainer.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-2"></i>Password must contain at least 8 characters, 1 uppercase letter, and 1 number</div>';
                return;
            }

            const validation = FormValidator.validate(e.target);
            if (!validation.isValid) {
                FormValidator.displayErrors(e.target, validation.errors);
                return;
            }

            try {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Creating Account...';

                const response = await fetch('../../api/auth.php?action=register', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        firstName: data.firstName,
                        lastName: data.lastName,
                        email: data.email,
                        password: data.password
                    })
                });

                const response_data = await response.json();

                if (response_data.success) {
                    Toast.success('Account created successfully! Redirecting...');
                    setTimeout(() => {
                        window.location.href = '../customer/dashboard.php';
                    }, 1500);
                } else {
                    errorContainer.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-2"></i>${response_data.message || 'Registration failed'}</div>`;
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            } catch (error) {
                errorContainer.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-2"></i>Registration failed. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                console.error('Registration error:', error);
            }
        });
    </script>
</body>
</html>

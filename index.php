<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manson Chua Motor Parts - Online Motorcycle Parts & Sales Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/main.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-white dark:bg-gray-900 transition-colors duration-300">
    <!-- Navigation Bar -->
    <nav class="sticky top-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center gap-2">
                    <div class="bg-red-600 text-white p-2 rounded-lg font-bold">
                        <i class="fas fa-motorcycle"></i> MCM
                    </div>
                    <div class="hidden sm:block">
                        <h1 class="text-xl font-bold text-black dark:text-white">Manson Chua</h1>
                        <p class="text-xs text-gray-600 dark:text-gray-400">Motor Parts</p>
                    </div>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex gap-8 items-center">
                    <a href="#home" class="text-gray-700 dark:text-gray-300 hover:text-red-600 font-medium transition">Home</a>
                    <a href="#about" class="text-gray-700 dark:text-gray-300 hover:text-red-600 font-medium transition">About</a>
                    <a href="#products" class="text-gray-700 dark:text-gray-300 hover:text-red-600 font-medium transition">Products</a>
                    <a href="#contact" class="text-gray-700 dark:text-gray-300 hover:text-red-600 font-medium transition">Contact</a>
                </div>

                <!-- Right Side Controls -->
                <div class="flex items-center gap-4">

                    <!-- Auth Buttons -->
                    <a href="pages/public/login.php" class="px-4 py-2 text-gray-700 dark:text-white border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-red-600 transition font-medium text-sm">
                        <i class="fas fa-user mr-1"></i> Login
                    </a>
                    <!-- Staff now uses unified login -->
                    <a href="pages/public/register.php" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium text-sm">
                        <i class="fas fa-user-plus mr-1"></i> Register
                    </a>

                    <!-- Mobile Menu Toggle -->
                    <button id="mobileMenuToggle" class="md:hidden p-2 text-gray-700 dark:text-white">
                        <i class="fas fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobileMenu" class="hidden md:hidden pb-4 border-t border-gray-200 dark:border-gray-700">
                <a href="#home" class="block py-2 px-4 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Home</a>
                <a href="#about" class="block py-2 px-4 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">About</a>
                <a href="#products" class="block py-2 px-4 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Products</a>
                <a href="#contact" class="block py-2 px-4 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Contact</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="relative h-screen md:h-96 text-white overflow-hidden">
        <div class="absolute inset-0 bg-no-repeat bg-center" style="background-image: url('assets/images/download (1).jpg'); background-size: cover;"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-red-800/80 to-red-600/70"></div>
        <div class="relative h-full flex items-center justify-center">
            <div class="text-center px-4 max-w-4xl">
                <h1 class="text-5xl md:text-7xl font-bold mb-4 drop-shadow-lg">Premium Motorcycle Parts</h1>
                <p class="text-xl md:text-2xl mb-8 text-red-100">Quality Components for Every Rider</p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="pages/public/products.php" class="px-8 py-3 bg-white text-red-600 font-bold rounded-lg hover:bg-gray-100 transition shadow-lg">
                        <i class="fas fa-shopping-bag mr-2"></i>Shop Now
                    </a>
                    <a href="#about" class="px-8 py-3 bg-red-700 text-white font-bold rounded-lg hover:bg-red-900 transition border-2 border-white">
                        <i class="fas fa-info-circle mr-2"></i>Learn More
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products Section -->
    <section id="products" class="py-16 px-4 bg-gray-50 dark:bg-gray-800">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-black dark:text-white mb-4">Featured Products</h2>
                <div class="w-20 h-1 bg-red-600 mx-auto mb-4"></div>
                <p class="text-gray-600 dark:text-gray-400 text-lg">Handpicked Selection of Premium Motorcycle Parts</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Product Card 1 -->
                <div class="bg-white dark:bg-gray-700 rounded-lg shadow-lg hover:shadow-xl transition transform hover:scale-105 overflow-hidden">
                    <div class="bg-gradient-to-br from-red-400 to-red-600 h-48 flex items-center justify-center overflow-hidden relative">
                        <img src="assets/images/Air Filter (High Flow) — K&N.jpg" alt="Air Filter High Flow" class="w-full h-full object-cover" onerror="this.remove(); this.parentElement.querySelector('.fallback-icon')?.classList.remove('hidden');">
                        <i class="fallback-icon fas fa-wind text-white text-6xl opacity-50 hidden"></i>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-lg text-black dark:text-white mb-2">Air Filter (High Flow)</h3>
                        <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">K&N washable high-flow filter</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-red-600">₱650</span>
                            <button class="bg-red-600 text-white p-2 rounded-lg hover:bg-red-700 transition">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Product Card 2 -->
                <div class="bg-white dark:bg-gray-700 rounded-lg shadow-lg hover:shadow-xl transition transform hover:scale-105 overflow-hidden">
                    <div class="bg-gradient-to-br from-red-400 to-red-600 h-48 flex items-center justify-center overflow-hidden relative">
                        <img src="assets/images/Alternator Stator — Generic (1).jpg" alt="Alternator Stator" class="w-full h-full object-cover" onerror="this.remove(); this.parentElement.querySelector('.fallback-icon')?.classList.remove('hidden');">
                        <i class="fallback-icon fas fa-cog text-white text-6xl opacity-50 hidden"></i>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-lg text-black dark:text-white mb-2">Alternator Stator</h3>
                        <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">Replacement alternator stator coil</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-red-600">₱1,500</span>
                            <button class="bg-red-600 text-white p-2 rounded-lg hover:bg-red-700 transition">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Product Card 3 -->
                <div class="bg-white dark:bg-gray-700 rounded-lg shadow-lg hover:shadow-xl transition transform hover:scale-105 overflow-hidden">
                    <div class="bg-gradient-to-br from-red-400 to-red-600 h-48 flex items-center justify-center overflow-hidden relative">
                        <img src="assets/images/Battery 12V 9Ah — Yuasa.jpg" alt="Yuasa Battery" class="w-full h-full object-cover" onerror="this.remove(); this.parentElement.querySelector('.fallback-icon')?.classList.remove('hidden');">
                        <i class="fallback-icon fas fa-battery-three-quarters text-white text-6xl opacity-50 hidden"></i>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-lg text-black dark:text-white mb-2">Battery 12V 5Ah</h3>
                        <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">Yuasa maintenance-free battery</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-red-600">₱1,200</span>
                            <button class="bg-red-600 text-white p-2 rounded-lg hover:bg-red-700 transition">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Product Card 4 -->
                <div class="bg-white dark:bg-gray-700 rounded-lg shadow-lg hover:shadow-xl transition transform hover:scale-105 overflow-hidden">
                    <div class="bg-gradient-to-br from-red-400 to-red-600 h-48 flex items-center justify-center overflow-hidden relative">
                        <img src="assets/images/Starter Motor — Generic.jpg" alt="Stator Coil Assembly" class="w-full h-full object-cover" onerror="this.remove(); this.parentElement.querySelector('.fallback-icon')?.classList.remove('hidden');">
                        <i class="fallback-icon fas fa-bolt text-white text-6xl opacity-50 hidden"></i>
                    </div>
                    <div class="p-4">
                        <h3 class="font-bold text-lg text-black dark:text-white mb-2">Stator Coil Assembly</h3>
                        <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">High-output charging stator</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-red-600">₱1,500</span>
                            <button class="bg-red-600 text-white p-2 rounded-lg hover:bg-red-700 transition">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <a href="pages/public/products.php" class="inline-block px-8 py-3 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition">
                    View All Products <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Product Categories Section -->
    <section class="py-16 px-4 bg-white dark:bg-gray-900">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-black dark:text-white mb-4">Product Categories</h2>
                <div class="w-20 h-1 bg-red-600 mx-auto"></div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="bg-gradient-to-br from-red-500 to-red-700 p-6 rounded-lg text-white text-center hover:shadow-lg transition cursor-pointer">
                    <i class="fas fa-engine text-4xl mb-3 block"></i>
                    <h3 class="font-bold">Engines</h3>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-700 p-6 rounded-lg text-white text-center hover:shadow-lg transition cursor-pointer">
                    <i class="fas fa-fan text-4xl mb-3 block"></i>
                    <h3 class="font-bold">Cooling</h3>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-700 p-6 rounded-lg text-white text-center hover:shadow-lg transition cursor-pointer">
                    <i class="fas fa-link text-4xl mb-3 block"></i>
                    <h3 class="font-bold">Chains</h3>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-700 p-6 rounded-lg text-white text-center hover:shadow-lg transition cursor-pointer">
                    <i class="fas fa-circle text-4xl mb-3 block"></i>
                    <h3 class="font-bold">Tires</h3>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-700 p-6 rounded-lg text-white text-center hover:shadow-lg transition cursor-pointer">
                    <i class="fas fa-shield-alt text-4xl mb-3 block"></i>
                    <h3 class="font-bold">Brakes</h3>
                </div>
                <div class="bg-gradient-to-br from-red-500 to-red-700 p-6 rounded-lg text-white text-center hover:shadow-lg transition cursor-pointer">
                    <i class="fas fa-tools text-4xl mb-3 block"></i>
                    <h3 class="font-bold">Accessories</h3>
                </div>
            </div>
        </div>
    </section>

    <!-- About Us Section -->
    <section id="about" class="py-16 px-4 bg-gray-50 dark:bg-gray-800">
        <div class="max-w-7xl mx-auto">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div>
                    <h2 class="text-4xl font-bold text-black dark:text-white mb-6">About Manson Chua Motor Parts</h2>
                    <p class="text-gray-600 dark:text-gray-400 mb-4 text-lg leading-relaxed">
                        With over 5 years of expertise in motorcycle parts distribution, Manson Chua has become the trusted name in quality and reliability.
                    </p>
                    <p class="text-gray-600 dark:text-gray-400 mb-6 text-lg leading-relaxed">
                        We offer a comprehensive selection of OEM and aftermarket motorcycle parts, serving both professionals and enthusiasts with exceptional service and competitive pricing.
                    </p>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white dark:bg-gray-700 p-4 rounded-lg shadow">
                            <p class="text-3xl font-bold text-red-600">50+</p>
                            <p class="text-gray-600 dark:text-gray-400">Products</p>
                        </div>
                        <div class="bg-white dark:bg-gray-700 p-4 rounded-lg shadow">
                            <p class="text-3xl font-bold text-red-600">50K+</p>
                            <p class="text-gray-600 dark:text-gray-400">Happy Customers</p>
                        </div>
                        <div class="bg-white dark:bg-gray-700 p-4 rounded-lg shadow">
                            <p class="text-3xl font-bold text-red-600">9/7</p>
                            <p class="text-gray-600 dark:text-gray-400">Customer Support</p>
                        </div>
                        <div class="bg-white dark:bg-gray-700 p-4 rounded-lg shadow">
                            <p class="text-3xl font-bold text-red-600">100%</p>
                            <p class="text-gray-600 dark:text-gray-400">Authentic</p>
                        </div>
                    </div>
                </div>
                <div class="relative">
                    <div class="bg-gradient-to-br from-red-500 to-red-700 h-96 rounded-lg shadow-2xl flex items-center justify-center">
                        <div class="text-center text-white">
                            <i class="fas fa-motorcycle text-8xl mb-4 opacity-50"></i>
                            <p class="text-2xl font-bold">Premium Quality</p>
                            <p class="text-red-100">Since 2019</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Store Location Section -->
    <section id="store" class="py-16 px-4 bg-white dark:bg-gray-900">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-black dark:text-white mb-4">Store Location</h2>
                <div class="w-20 h-1 bg-red-600 mx-auto"></div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-center">
                <div class="bg-white dark:bg-gray-800 p-8 rounded-lg shadow-lg">
                    <h3 class="text-2xl font-bold text-black dark:text-white mb-6">Manson Chua Motor Parts</h3>
                    <div class="space-y-4">
                        <div class="flex items-start gap-4">
                            <i class="fas fa-map-marker-alt text-red-600 text-2xl mt-1"></i>
                            <div>
                                <p class="font-bold text-black dark:text-white">Address</p>
                                <p class="text-gray-600 dark:text-gray-400">Maligaya, Gloria, Oriental Mindoro</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <i class="fas fa-phone text-red-600 text-2xl mt-1"></i>
                            <div>
                                <p class="font-bold text-black dark:text-white">Phone</p>
                                <p class="text-gray-600 dark:text-gray-400">(+63) **********-CHUA</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <i class="fas fa-envelope text-red-600 text-2xl mt-1"></i>
                            <div>
                                <p class="font-bold text-black dark:text-white">Email</p>
                                <p class="text-gray-600 dark:text-gray-400">info@mansonchaumotor.ph</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <i class="fas fa-clock text-red-600 text-2xl mt-1"></i>
                            <div>
                                <p class="font-bold text-black dark:text-white">Hours</p>
                                <p class="text-gray-600 dark:text-gray-400">Monday - Friday: 8AM - 5PM</p>
                                <p class="text-gray-600 dark:text-gray-400">Saturday: 8AM - 5PM</p>
                                <p class="text-gray-600 dark:text-gray-400">Sunday: Open (9AM - 5PM)</p>
                            </div>
                        </div>
                    </div>
                </div>

                
            </div>
        </div>
    </section>


    <!-- Footer -->
    <footer class="bg-black text-white py-12 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="grid md:grid-cols-4 gap-8 mb-8">
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <div class="bg-red-600 p-2 rounded-lg">
                            <i class="fas fa-motorcycle"></i>
                        </div>
                        <h3 class="font-bold text-lg">MCM</h3>
                    </div>
                    <p class="text-gray-400 text-sm">Premium motorcycle parts and accessories for every rider.</p>
                </div>
                <div>
                    <h4 class="font-bold mb-4 text-red-600">Quick Links</h4>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="#products" class="hover:text-red-600 transition">Products</a></li>
                        <li><a href="#about" class="hover:text-red-600 transition">About Us</a></li>
                        <li><a href="#contact" class="hover:text-red-600 transition">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-4 text-red-600">Categories</h4>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li><a href="#" class="hover:text-red-600 transition">Engines</a></li>
                        <li><a href="#" class="hover:text-red-600 transition">Brakes</a></li>
                        <li><a href="#" class="hover:text-red-600 transition">Accessories</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold mb-4 text-red-600">Follow Us</h4>
                    <div class="flex gap-4">
                        <a href="#" class="text-gray-400 hover:text-red-600 transition text-xl"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-gray-400 hover:text-red-600 transition text-xl"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-gray-400 hover:text-red-600 transition text-xl"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 pt-8 text-center text-gray-400 text-sm">
                <p>&copy; 2024 Manson Chua Motor Parts. All rights reserved. | Privacy Policy | Terms of Service</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="js/main.js"></script>
</body>
</html>

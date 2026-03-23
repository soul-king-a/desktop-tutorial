<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduConnect - Online Live Tutoring Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .hero-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }
        .glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="fixed top-0 w-full z-50 bg-white/90 backdrop-blur-sm shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-xl flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect</span>
                </div>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#features" class="text-gray-600 hover:text-purple-600 transition">Features</a>
                    <a href="#how-it-works" class="text-gray-600 hover:text-purple-600 transition">How It Works</a>
                    <a href="#testimonials" class="text-gray-600 hover:text-purple-600 transition">Testimonials</a>
                    <a href="#pricing" class="text-gray-600 hover:text-purple-600 transition">Pricing</a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-purple-600 font-medium hover:text-purple-700">Login</a>
                    <a href="index.php" class="px-5 py-2 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-lg font-medium hover:opacity-90 transition">
                        Get Started
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-gradient min-h-screen flex items-center pt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="text-white">
                    <div class="inline-block px-4 py-1 bg-white/20 rounded-full text-sm mb-6">
                        <i class="fas fa-rocket mr-2"></i>Next-Gen Online Tutoring
                    </div>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6 leading-tight">
                        Live Tutoring That
                        <span class="text-yellow-300">Transforms</span>
                        Learning
                    </h1>
                    <p class="text-xl mb-8 text-white/90">
                        Connect with expert tutors in real-time interactive sessions. 
                        Access recordings, track attendance, and learn at your own pace with our comprehensive platform.
                    </p>
                    <div class="flex flex-wrap gap-4">
                        <a href="index.php" class="px-8 py-4 bg-white text-purple-600 rounded-xl font-semibold hover:shadow-lg transition transform hover:scale-105">
                            Start Free Trial
                        </a>
                        <a href="#features" class="px-8 py-4 bg-white/20 text-white rounded-xl font-semibold hover:bg-white/30 transition">
                            <i class="fas fa-play mr-2"></i>Watch Demo
                        </a>
                    </div>
                    <div class="mt-10 flex items-center space-x-6">
                        <div class="flex -space-x-3">
                            <img src="https://ui-avatars.com/api/?name=John+Doe&background=fff" class="w-10 h-10 rounded-full border-2 border-white">
                            <img src="https://ui-avatars.com/api/?name=Jane+Smith&background=fff" class="w-10 h-10 rounded-full border-2 border-white">
                            <img src="https://ui-avatars.com/api/?name=Bob+Wilson&background=fff" class="w-10 h-10 rounded-full border-2 border-white">
                            <img src="https://ui-avatars.com/api/?name=Alice+Brown&background=fff" class="w-10 h-10 rounded-full border-2 border-white">
                        </div>
                        <div>
                            <div class="font-semibold">10,000+ Students</div>
                            <div class="text-sm text-white/70">Trust our platform</div>
                        </div>
                    </div>
                </div>
                <div class="float-animation hidden lg:block">
                    <div class="glass rounded-3xl p-8 shadow-2xl">
                        <div class="bg-gradient-to-br from-purple-500 to-indigo-600 rounded-2xl p-6 mb-6">
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                                        <i class="fas fa-video text-white text-xl"></i>
                                    </div>
                                    <div>
                                        <div class="text-white font-semibold">Live Session</div>
                                        <div class="text-white/70 text-sm">Advanced Calculus</div>
                                    </div>
                                </div>
                                <span class="px-3 py-1 bg-green-500 text-white text-xs rounded-full">LIVE</span>
                            </div>
                            <div class="grid grid-cols-3 gap-4 text-center">
                                <div class="bg-white/10 rounded-lg p-3">
                                    <div class="text-white font-bold text-xl">25</div>
                                    <div class="text-white/70 text-xs">Students</div>
                                </div>
                                <div class="bg-white/10 rounded-lg p-3">
                                    <div class="text-white font-bold text-xl">60</div>
                                    <div class="text-white/70 text-xs">Minutes</div>
                                </div>
                                <div class="bg-white/10 rounded-lg p-3">
                                    <div class="text-white font-bold text-xl">4.9</div>
                                    <div class="text-white/70 text-xs">Rating</div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <img src="https://ui-avatars.com/api/?name=Dr+Michael+Chen&background=059669" class="w-10 h-10 rounded-full">
                                <div>
                                    <div class="font-semibold">Dr. Michael Chen</div>
                                    <div class="text-gray-500 text-sm">Mathematics Expert</div>
                                </div>
                            </div>
                            <button class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition">
                                <i class="fas fa-microphone mr-2"></i>Join
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    Everything You Need for Online Learning
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Our platform provides all the tools for effective online tutoring
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="p-8 bg-gray-50 rounded-2xl hover:shadow-lg transition">
                    <div class="w-14 h-14 bg-purple-100 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-video text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3">Live Sessions</h3>
                    <p class="text-gray-600">Real-time video sessions with screen sharing, whiteboard, and interactive tools.</p>
                </div>
                <div class="p-8 bg-gray-50 rounded-2xl hover:shadow-lg transition">
                    <div class="w-14 h-14 bg-blue-100 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-play-circle text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3">Session Recordings</h3>
                    <p class="text-gray-600">All sessions are recorded and available for later viewing. Never miss a class.</p>
                </div>
                <div class="p-8 bg-gray-50 rounded-2xl hover:shadow-lg transition">
                    <div class="w-14 h-14 bg-green-100 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-calendar-check text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3">Attendance Tracking</h3>
                    <p class="text-gray-600">Automatic attendance tracking with detailed reports and analytics.</p>
                </div>
                <div class="p-8 bg-gray-50 rounded-2xl hover:shadow-lg transition">
                    <div class="w-14 h-14 bg-orange-100 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-users text-orange-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3">Role-Based Access</h3>
                    <p class="text-gray-600">Separate dashboards for students, tutors, and administrators.</p>
                </div>
                <div class="p-8 bg-gray-50 rounded-2xl hover:shadow-lg transition">
                    <div class="w-14 h-14 bg-pink-100 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-bell text-pink-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3">Smart Notifications</h3>
                    <p class="text-gray-600">Email reminders for upcoming sessions and live session alerts.</p>
                </div>
                <div class="p-8 bg-gray-50 rounded-2xl hover:shadow-lg transition">
                    <div class="w-14 h-14 bg-indigo-100 rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-chart-line text-indigo-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3">Analytics</h3>
                    <p class="text-gray-600">Comprehensive analytics for tracking progress and performance.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">How It Works</h2>
                <p class="text-xl text-gray-600">Get started in three simple steps</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-user-plus text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">1. Create Account</h3>
                    <p class="text-gray-600">Sign up as a student, tutor, or administrator</p>
                </div>
                <div class="text-center">
                    <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-calendar-plus text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">2. Browse & Enroll</h3>
                    <p class="text-gray-600">Find sessions and enroll in courses</p>
                </div>
                <div class="text-center">
                    <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-graduation-cap text-white text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">3. Start Learning</h3>
                    <p class="text-gray-600">Join live sessions and track progress</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-16 bg-gradient-to-r from-purple-600 to-indigo-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                <div>
                    <div class="text-4xl font-bold text-white mb-2">10,000+</div>
                    <div class="text-white/80">Active Students</div>
                </div>
                <div>
                    <div class="text-4xl font-bold text-white mb-2">500+</div>
                    <div class="text-white/80">Expert Tutors</div>
                </div>
                <div>
                    <div class="text-4xl font-bold text-white mb-2">50,000+</div>
                    <div class="text-white/80">Sessions Completed</div>
                </div>
                <div>
                    <div class="text-4xl font-bold text-white mb-2">4.9</div>
                    <div class="text-white/80">Average Rating</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Ready to Transform Your Learning?</h2>
            <p class="text-xl text-gray-600 mb-8">Join thousands of students already learning with EduConnect</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="index.php" class="px-8 py-4 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-xl font-semibold hover:opacity-90 transition">
                    Get Started Free
                </a>
                <a href="#" class="px-8 py-4 border-2 border-purple-600 text-purple-600 rounded-xl font-semibold hover:bg-purple-50 transition">
                    Contact Sales
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-xl flex items-center justify-center">
                            <i class="fas fa-graduation-cap text-white"></i>
                        </div>
                        <span class="font-bold text-xl">EduConnect</span>
                    </div>
                    <p class="text-gray-400">Transforming education through technology and innovation.</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Platform</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="#" class="hover:text-white transition">Features</a></li>
                        <li><a href="#" class="hover:text-white transition">Pricing</a></li>
                        <li><a href="#" class="hover:text-white transition">For Schools</a></li>
                        <li><a href="#" class="hover:text-white transition">Enterprise</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Company</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="#" class="hover:text-white transition">About Us</a></li>
                        <li><a href="#" class="hover:text-white transition">Careers</a></li>
                        <li><a href="#" class="hover:text-white transition">Blog</a></li>
                        <li><a href="#" class="hover:text-white transition">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Connect</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                &copy; 2024 EduConnect. All rights reserved.
            </div>
        </div>
    </footer>
</body>
</html>


<?php
session_start();
require 'db_connect.php';

// Check if user is already logged in
if (isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in'])) {
    // Redirect to dashboard if already logged in
    header('Location: admin_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOOK - Lost Object Observation Kit</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        @keyframes float-r {
            0%, 100% { transform: translateY(0) translateX(0); }
            33% { transform: translateY(-15px) translateX(10px); }
            66% { transform: translateY(10px) translateX(-10px); }
        }
        
        @keyframes float-s {
            0%, 100% { transform: translateY(0) translateX(0); }
            33% { transform: translateY(-15px) translateX(10px); }
            66% { transform: translateY(10px) translateX(-10px); }
        }
        
        @keyframes pulse-s {
            0%, 100% { transform: scale(1); opacity: .1; }
            50% { transform: scale(1.1); opacity: .2; }
        }
        
        @keyframes pulse-sr {
            0%, 100% { transform: scale(1); opacity: .1; }
            50% { transform: scale(.9); opacity: .15; }
        }
        
        @keyframes rot-s {
            from { transform: rotate(45deg); }
            to { transform: rotate(405deg); }
        }
        
        @keyframes rot-sr {
            from { transform: rotate(45deg); }
            to { transform: rotate(-315deg); }
        }
        
        @keyframes ping-s {
            0% { transform: scale(1); opacity: .3; }
            75%, 100% { transform: scale(1.5); opacity: 0; }
        }
        
        @keyframes rot-ring {
            from { transform: rotate(0); }
            to { transform: rotate(360deg); }
        }
        
        @keyframes ray-move {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        @keyframes star-twinkle {
            0%, 100% { opacity: .3; transform: scale(1); }
            50% { opacity: .8; transform: scale(1.2); }
        }
        
        @keyframes conn-pulse {
            0%, 100% { opacity: .1; }
            50% { opacity: .3; }
        }
        
        @keyframes pulse-ring {
            0% { transform: scale(.8); opacity: .3; }
            100% { transform: scale(1.5); opacity: 0; }
        }
        
        @keyframes particle-float {
            0% { transform: translate(0, 0) scale(1); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translate(100px, -100px) scale(.5); opacity: 0; }
        }
        
        @keyframes modalIn {
            from { opacity: 0; transform: scale(.93) translateY(28px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        
        @keyframes overlayIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes gradient-shift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        @keyframes morph-shape {
            0%, 100% { border-radius: 60% 40% 30% 70%/60% 30% 70% 40%; }
            50% { border-radius: 30% 60% 70% 40%/50% 60% 30% 60%; }
        }
        
        @keyframes glow-pulse {
            0%, 100% { box-shadow: 0 0 20px rgba(16, 185, 129, .3); }
            50% { box-shadow: 0 0 40px rgba(16, 185, 129, .6); }
        }
        
        @keyframes data-stream {
            0% { transform: translateY(-100%); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(100vh); opacity: 0; }
        }
        
        @keyframes border-flow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .fade-in {
            animation: fadeIn .6s ease-out both;
        }
        
        .animate-float {
            animation: float 8s ease-in-out infinite;
        }
        
        .animate-float-r {
            animation: float-r 8s ease-in-out infinite;
        }
        
        .animate-pulse-s {
            animation: pulse-s 2s ease-in-out infinite;
        }
        
        .animate-pulse-sr {
            animation: pulse-sr 2s ease-in-out infinite;
        }
        
        .animate-rot-s {
            animation: rot-s 3s linear infinite;
        }
        
        .animate-rot-ring {
            animation: rot-ring 2s linear infinite;
        }
        
        .animate-ping-s {
            animation: ping-s 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
        
        .bg-grid {
            background-image: 
                linear-gradient(rgba(59, 130, 246, 0.1) 1px, transparent 1px),
                linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            background-position: 0 0, 50px 50px;
        }
        
        .gradient-border {
            border-image: linear-gradient(45deg, #3b82f6, #1e40af, #60a5fa, #3b82f6);
            border-image-slice: 1;
        }
        
        .animate-rot-ring {
            animation: rot-ring 2s linear infinite;
        }
        
        .animate-ping-s {
            animation: ping-s 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
        
        .morph-orb {
            animation: morph-shape 8s ease-in-out infinite;
        }
        
        .glow-effect {
            animation: glow-pulse 3s ease-in-out infinite;
        }
        
        .data-particle {
            position: absolute;
            width: 3px;
            height: 3px;
            background: radial-gradient(circle, rgba(16, 185, 129, .8) 0%, transparent 70%);
            border-radius: 50%;
            animation: data-stream 8s linear infinite;
        }
        
        .energy-beam {
            position: absolute;
            width: 2px;
            height: 100px;
            background: linear-gradient(to bottom, transparent, rgba(16, 185, 129, .6), transparent);
            transform-origin: center;
            animation: data-stream 4s linear infinite;
        }
        
        .scan-line {
            position: absolute;
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(16, 185, 129, .4), transparent);
            animation: data-stream 3s linear infinite;
        }
        
        .border-flow {
            background: linear-gradient(90deg, transparent, rgba(16, 185, 129, .3), transparent);
            background-size: 200% 200%;
            animation: border-flow 3s linear infinite;
        }
        
        .hero-gradient {
            background: linear-gradient(135deg, 
                rgba(59, 130, 246, 0.1) 0%, 
                rgba(147, 51, 234, 0.1) 25%, 
                rgba(236, 72, 153, 0.1) 50%, 
                rgba(16, 185, 129, 0.1) 75%, 
                rgba(59, 130, 246, 0.1) 100%);
            background-size: 400% 400%;
            animation: gradient-shift 15s ease infinite;
        }
        
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .card-hover:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        
        .button-glow {
            position: relative;
            overflow: hidden;
        }
        
        .button-glow::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .button-glow:hover::before {
            left: 100%;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen">
    <div class="min-h-screen flex items-center justify-center relative overflow-hidden">
        <!-- Animated Background Elements -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="absolute w-96 h-96 top-10 left-10 bg-blue-500/10 rounded-full filter blur-3xl opacity-20 animate-pulse-s"></div>
            <div class="absolute top-1/4 right-1/4 w-32 h-32 bg-teal-500/15 rounded-full filter blur-2xl opacity-10 animate-float-s"></div>
            <div class="absolute bottom-1/4 left-1/4 w-48 h-48 bg-green-500/20 rounded-full filter blur-2xl opacity-15 animate-float-r morph-orb"></div>
            <div class="energy-beam" style="top:10%;left:20%;transform:rotate(15deg);animation-delay:0s;"></div>
            <div class="energy-beam" style="top:30%;right:25%;transform:rotate(-25deg);animation-delay:1s;"></div>
            <div class="data-particle" style="top:15%;left:10%;animation-delay:0s;"></div>
            <style>
            @keyframes particle-float {
                0% { transform: translate(0, 0) scale(1); opacity: 0; }
                10% { opacity: 1; }
                90% { opacity: 1; }
                100% { transform: translate(100px, -100px) scale(.5); opacity: 0; }
            }
            
            @keyframes modalIn {
                from { opacity: 0; transform: scale(.93) translateY(28px); }
                to { opacity: 1; transform: scale(1) translateY(0); }
            }
            
            @keyframes overlayIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            
            @keyframes gradient-shift {
                0% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
                100% { background-position: 0% 50%; }
            }
            
            @keyframes morph-shape {
                0%, 100% { border-radius: 60% 40% 30% 70%/60% 30% 70% 40%; }
                50% { border-radius: 30% 60% 70% 40%/50% 60% 30% 60%; }
            }
            
            @keyframes glow-pulse {
                0%, 100% { box-shadow: 0 0 20px rgba(16, 185, 129, .3); }
                50% { box-shadow: 0 0 40px rgba(16, 185, 129, .6); }
            }
            
            @keyframes data-stream {
                0% { transform: translateY(-100%); opacity: 0; }
                10% { opacity: 1; }
                90% { opacity: 1; }
                100% { transform: translateY(100vh); opacity: 0; }
            }
            
            @keyframes border-flow {
                0% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
                100% { background-position: 0% 50%; }
            }
            
            .fade-in {
                animation: fadeIn .6s ease-out both;
            }
            
            .animate-float {
                animation: float 8s ease-in-out infinite;
            }
            
            .animate-float-r {
                animation: float-r 8s ease-in-out infinite;
            }
            
            .animate-pulse-s {
                animation: pulse-s 2s ease-in-out infinite;
            }
            
            .animate-pulse-sr {
                animation: pulse-sr 2s ease-in-out infinite;
            }
            
            .animate-rot-s {
                animation: rot-s 3s linear infinite;
            }
            
            .animate-rot-ring {
                animation: rot-ring 2s linear infinite;
            }
            
            .animate-ping-s {
                animation: ping-s 2s cubic-bezier(0, 0, 0.2, 1) infinite;
            }
            
            .bg-grid {
                background-image: 
                    linear-gradient(rgba(59, 130, 246, 0.1) 1px, transparent 1px),
                    linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1) 1px, transparent 1px);
                background-size: 50px 50px;
                background-position: 0 0, 50px 50px;
            }
            
            .gradient-border {
                border-image: linear-gradient(45deg, #3b82f6, #1e40af, #60a5fa, #3b82f6);
                border-image-slice: 1;
            }
            
            .animate-rot-ring {
                animation: rot-ring 2s linear infinite;
            }
            
            .animate-ping-s {
                animation: ping-s 2s cubic-bezier(0, 0, 0.2, 1) infinite;
            }
            
            .morph-orb {
                animation: morph-shape 8s ease-in-out infinite;
            }
            
            .glow-effect {
                animation: glow-pulse 3s ease-in-out infinite;
            }
            
            .data-particle {
                position: absolute;
                width: 3px;
                height: 3px;
                background: radial-gradient(circle, rgba(16, 185, 129, .8) 0%, transparent 70%);
                border-radius: 50%;
                animation: data-stream 8s linear infinite;
            }
            
            .energy-beam {
                position: absolute;
                width: 2px;
                height: 100px;
                background: linear-gradient(to bottom, transparent, rgba(16, 185, 129, .6), transparent);
                transform-origin: center;
                animation: data-stream 4s linear infinite;
            }
            
            .scan-line {
                position: absolute;
                width: 100%;
                height: 1px;
                background: linear-gradient(90deg, transparent, rgba(16, 185, 129, .4), transparent);
                animation: data-stream 3s linear infinite;
            }
            
            .border-flow {
                background: linear-gradient(90deg, transparent, rgba(16, 185, 129, .3), transparent);
                background-size: 200% 200%;
                animation: border-flow 3s linear infinite;
            }
            
            .hero-gradient {
                background: linear-gradient(135deg, 
                    rgba(59, 130, 246, 0.1) 0%, 
                    rgba(147, 51, 234, 0.1) 25%, 
                    rgba(236, 72, 153, 0.1) 50%, 
                    rgba(16, 185, 129, 0.1) 75%, 
                    rgba(59, 130, 246, 0.1) 100%);
                background-size: 400% 400%;
                animation: gradient-shift 15s ease infinite;
            }
            
            .card-hover {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .card-hover:hover {
                transform: translateY(-8px) scale(1.02);
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            }
            
            .button-glow {
                position: relative;
                overflow: hidden;
            }
            
            .button-glow::before {
                content: '';
                position: absolute;
                top: 0;
                left: -100%;
                width: 100%;
                height: 100%;
                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
                transition: left 0.5s;
            }
            
            .button-glow:hover::before {
                left: 100%;
            }
        </style>
    </head>
    <body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen">
        <div class="min-h-screen flex items-center justify-center relative overflow-hidden">
            <!-- Animated Background Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute w-96 h-96 top-10 left-10 bg-blue-500/10 rounded-full filter blur-3xl opacity-20 animate-pulse-s"></div>
                <div class="absolute top-1/4 right-1/4 w-32 h-32 bg-teal-500/15 rounded-full filter blur-2xl opacity-10 animate-float-s"></div>
                <div class="absolute bottom-1/4 left-1/4 w-48 h-48 bg-green-500/20 rounded-full filter blur-2xl opacity-15 animate-float-r morph-orb"></div>
                <div class="energy-beam" style="top:10%;left:20%;transform:rotate(15deg);animation-delay:0s;"></div>
                <div class="energy-beam" style="top:30%;right:25%;transform:rotate(-25deg);animation-delay:1s;"></div>
                <div class="data-particle" style="top:15%;left:10%;animation-delay:0s;"></div>
                </div>
                
                <!-- Main Content -->
                <div class="relative z-10 text-center fade-in">
                    <div class="hero-gradient backdrop-blur-lg rounded-3xl p-8 max-w-3xl mx-auto shadow-2xl border border-white/20 glow-effect">
                        <!-- Logo Section -->
                        <div class="flex flex-col items-center mb-6">
                            <img src="logo.avif" alt="LOOK Logo" class="w-32 h-32 object-contain mb-4">
                            <div class="text-center">
                                <h1 class="text-6xl font-bold text-white mb-3">LOOK</h1>
                                <p class="text-2xl text-white font-medium">Lost Object Observation Kit</p>
                                <p class="text-base text-white mt-3 italic">Helping reunite lost items with their owners</p>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <a href="login.php" class="group button-glow bg-gradient-to-r from-blue-600 via-blue-700 to-blue-800 text-white font-bold py-5 px-10 rounded-2xl hover:shadow-2xl hover:shadow-blue-500/40 transition-all duration-500 hover:scale-105 text-center card-hover">
                                <i class="fas fa-sign-in-alt mr-4 group-hover:translate-x-2 transition-transform"></i>
                                <span class="group-hover:translate-x-2 transition-transform text-lg">Admin Login</span>
                            </a>
                            <button onclick="openReportModal()" class="group button-glow bg-gradient-to-r from-green-600 via-green-700 to-green-800 text-white font-bold py-5 px-10 rounded-2xl hover:shadow-2xl hover:shadow-green-500/40 transition-all duration-500 hover:scale-105 text-center card-hover">
                                <i class="fas fa-hand-holding-heart mr-4 group-hover:translate-x-2 transition-transform"></i>
                                <span class="group-hover:translate-x-2 transition-transform text-lg">Report Item</span>
                            </button>
                        </div>
                        
                        <!-- Features Section -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
                            <div class="bg-white/60 backdrop-blur rounded-2xl p-8 border border-white/30 card-hover">
                                <div class="w-20 h-20 bg-gradient-to-br from-blue-500 via-blue-600 to-blue-700 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg animate-pulse-s">
                                    <i class="fas fa-qrcode text-white text-3xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-3">Scan QR Codes</h3>
                                <p class="text-base text-gray-700 leading-relaxed">Quickly identify students and report found items with advanced QR technology</p>
                            </div>
                            
                            <div class="bg-white/60 backdrop-blur rounded-2xl p-8 border border-white/30 card-hover">
                                <div class="w-20 h-20 bg-gradient-to-br from-purple-500 via-pink-600 to-purple-700 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg animate-pulse-sr">
                                    <i class="fas fa-users text-white text-3xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-3">Track Students</h3>
                                <p class="text-base text-gray-700 leading-relaxed">Register and manage comprehensive student information securely</p>
                            </div>
                            
                            <div class="bg-white/60 backdrop-blur rounded-2xl p-8 border border-white/30 card-hover">
                                <div class="w-20 h-20 bg-gradient-to-br from-green-500 via-teal-600 to-green-700 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg animate-pulse-s">
                                    <i class="fas fa-chart-line text-white text-3xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-3">View Reports</h3>
                                <p class="text-base text-gray-700 leading-relaxed">Advanced analytics and comprehensive system insights</p>
                            </div>
                        </div>
                        
                        <!-- Footer Info -->
                        <div class="text-center text-gray-600 text-sm mt-8">
                            <p class="mb-3 font-medium"> 2026 LOOK System. All rights reserved.</p>
                            <p class="text-xs">Secure lost and found item management platform with advanced tracking technology</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Report Modal -->
            <div id="reportModal" class="fixed inset-0 bg-black/70 backdrop-blur-md hidden items-center justify-center z-50" style="animation: overlayIn 0.4s ease-out;">
                <div class="bg-gradient-to-br from-white/98 to-gray-50/98 backdrop-blur-2xl rounded-3xl p-10 max-w-2xl w-full mx-4 transform transition-all shadow-2xl border border-white/30 relative overflow-hidden" style="animation: modalIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);">
                    
                    <!-- Background Decorative Elements -->
                    <div class="absolute top-0 left-0 w-full h-full pointer-events-none">
                        <div class="absolute top-10 left-10 w-32 h-32 bg-gradient-to-br from-blue-400/20 to-purple-500/20 rounded-full blur-3xl animate-float"></div>
                        <div class="absolute bottom-10 right-10 w-40 h-40 bg-gradient-to-br from-green-400/20 to-teal-500/20 rounded-full blur-3xl animate-float-r" style="animation-delay: 1s;"></div>
                        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-gradient-to-br from-orange-400/10 to-pink-500/10 rounded-full blur-3xl animate-pulse-s"></div>
                    </div>
                    
                    <!-- Modal Header -->
                    <div class="text-center mb-10 relative z-10">
                        <img src="logo.avif" alt="LOOK Logo" class="w-32 h-32 object-contain mx-auto mb-8">
                        <h2 class="text-4xl font-bold text-white mb-4">Report an Item</h2>
                        <p class="text-white text-xl font-medium">Choose how you'd like to help reunite items</p>
                    </div>
                    
                    <!-- Report Options -->
                    <div class="space-y-6 mb-10 relative z-10">
                        <a href="report_missing.php" class="group relative overflow-hidden bg-gradient-to-r from-amber-500 via-orange-600 to-red-600 text-white font-bold py-6 px-8 rounded-2xl hover:shadow-2xl hover:shadow-orange-500/40 transition-all duration-500 hover:scale-[1.02] text-center card-hover flex items-center justify-between">
                            <!-- Hover Overlay -->
                            <div class="absolute inset-0 bg-gradient-to-r from-amber-400 via-orange-500 to-red-500 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                            <!-- Shimmer Effect -->
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -skew-x-12 group-hover:translate-x-full transition-transform duration-1000"></div>
                            
                            <div class="relative flex items-center">
                                <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center mr-6 group-hover:scale-110 transition-transform duration-300 backdrop-blur-sm">
                                    <i class="fas fa-search text-white text-2xl"></i>
                                </div>
                                <div class="text-left">
                                    <span class="text-2xl block font-semibold">Report Missing Item</span>
                                    <span class="text-base opacity-90 font-normal">Help find lost belongings</span>
                                </div>
                            </div>
                            <div class="relative">
                                <i class="fas fa-arrow-right text-white text-xl group-hover:translate-x-2 transition-transform duration-300"></i>
                            </div>
                        </a>
                        
                        <a href="report_found.php" class="group relative overflow-hidden bg-gradient-to-r from-emerald-600 via-teal-700 to-green-700 text-white font-bold py-6 px-8 rounded-2xl hover:shadow-2xl hover:shadow-green-500/40 transition-all duration-500 hover:scale-[1.02] text-center card-hover flex items-center justify-between">
                            <!-- Hover Overlay -->
                            <div class="absolute inset-0 bg-gradient-to-r from-emerald-500 via-teal-600 to-green-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                            <!-- Shimmer Effect -->
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -skew-x-12 group-hover:translate-x-full transition-transform duration-1000"></div>
                            
                            <div class="relative flex items-center">
                                <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center mr-6 group-hover:scale-110 transition-transform duration-300 backdrop-blur-sm">
                                    <i class="fas fa-hand-holding-heart text-white text-2xl"></i>
                                </div>
                                <div class="text-left">
                                    <span class="text-2xl block font-semibold">Report Found Item</span>
                                    <span class="text-base opacity-90 font-normal">Return items to owners</span>
                                </div>
                            </div>
                            <div class="relative">
                                <i class="fas fa-arrow-right text-white text-xl group-hover:translate-x-2 transition-transform duration-300"></i>
                            </div>
                        </a>
                    </div>
                    
                    <!-- Features Section -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10 relative z-10">
                        <div class="bg-white/80 backdrop-blur-md rounded-2xl p-6 border border-white/40 card-hover group">
                            <div class="w-16 h-16 bg-gradient-to-br from-blue-500 via-blue-600 to-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg group-hover:scale-110 transition-transform duration-300">
                                <i class="fas fa-qrcode text-white text-2xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-800 mb-2">Scan QR Codes</h3>
                            <p class="text-sm text-gray-600 leading-relaxed">Quick identification with advanced QR technology</p>
                        </div>
                        
                        <div class="bg-white/80 backdrop-blur-md rounded-2xl p-6 border border-white/40 card-hover group">
                            <div class="w-16 h-16 bg-gradient-to-br from-purple-500 via-pink-600 to-purple-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg group-hover:scale-110 transition-transform duration-300">
                                <i class="fas fa-users text-white text-2xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-800 mb-2">Track Students</h3>
                            <p class="text-sm text-gray-600 leading-relaxed">Secure student information management</p>
                        </div>
                        
                        <div class="bg-white/80 backdrop-blur-md rounded-2xl p-6 border border-white/40 card-hover group">
                            <div class="w-16 h-16 bg-gradient-to-br from-emerald-500 via-teal-600 to-green-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg group-hover:scale-110 transition-transform duration-300">
                                <i class="fas fa-chart-line text-white text-2xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-800 mb-2">View Reports</h3>
                            <p class="text-sm text-gray-600 leading-relaxed">Advanced analytics and insights</p>
                        </div>
                    </div>
                    
                    <!-- Cancel Button -->
                    <div class="text-center relative z-10">
                        <button onclick="closeReportModal()" class="group text-gray-500 hover:text-gray-700 font-semibold transition-all duration-300 hover:scale-105 px-6 py-2 rounded-full hover:bg-gray-100/50">
                            <i class="fas fa-times-circle mr-2 group-hover:rotate-90 transition-transform duration-300"></i>
                            <span class="text-lg">Cancel</span>
                        </button>
                    </div>
                    
                    <!-- Decorative Corner Elements -->
                    <div class="absolute top-4 right-4 w-3 h-3 bg-gradient-to-r from-emerald-400 to-teal-500 rounded-full animate-pulse-s"></div>
                    <div class="absolute bottom-4 left-4 w-3 h-3 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full animate-pulse-sr"></div>
                    <div class="absolute top-4 left-4 w-2 h-2 bg-gradient-to-r from-orange-400 to-pink-500 rounded-full animate-pulse-s" style="animation-delay: 0.5s;"></div>
                    <div class="absolute bottom-4 right-4 w-2 h-2 bg-gradient-to-r from-indigo-400 to-blue-500 rounded-full animate-pulse-sr" style="animation-delay: 1s;"></div>
                </div>
            </div>
        </div>
        
        <script>
            function openReportModal() {
                const modal = document.getElementById('reportModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }
            
            function closeReportModal() {
                const modal = document.getElementById('reportModal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = 'auto';
            }
            
            // Close modal when clicking outside
            document.getElementById('reportModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeReportModal();
                }
            });
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeReportModal();
                }
            });
        </script>
    </body>
</html>
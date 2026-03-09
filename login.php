<?php
session_start();
require 'db_connect.php';
require 'otp_helper_gmail.php';
// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin_dashboard.php');
            exit;
        case 'guidance':
            header('Location: guidance_dashboard.php');
            exit;
        case 'student':
            header('Location: student_dashboard.php');
            exit;
    }
}
$error = '';
$otp_error = '';
$show_otp_modal = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle OTP verification
    if (isset($_POST['verify_otp'])) {
        $otp_input = trim($_POST['otp_digit_1'] ?? '') . 
                     trim($_POST['otp_digit_2'] ?? '') . 
                     trim($_POST['otp_digit_3'] ?? '') . 
                     trim($_POST['otp_digit_4'] ?? '') . 
                     trim($_POST['otp_digit_5'] ?? '') . 
                     trim($_POST['otp_digit_6'] ?? '');
        
        if (strlen($otp_input) !== 6 || !ctype_digit($otp_input)) {
            $otp_error = 'Please enter a valid 6-digit code.';
            $show_otp_modal = true;
        } else {
            if (verifyOTP($otp_input)) {
                // OTP verified - complete login
                $user_id = $_SESSION['otp_user_id'];
                
                // Fetch user data and set session
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                if ($user) {
                    $_SESSION['user_id']    = $user['id'];
                    $_SESSION['username']   = $user['username'];
                    $_SESSION['full_name']  = $user['full_name'];
                    $_SESSION['email']      = $user['email'];
                    $_SESSION['role']       = $user['role'];
                    $_SESSION['student_id'] = $user['student_id'];
                    
                    // Update last login
                    $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->execute([$user['id']]);
                    
                    // Clear OTP session data
                    clearOTPSession();
                    
                    // Redirect based on role
                    switch ($user['role']) {
                        case 'admin':
                            header('Location: admin_dashboard.php');
                            exit;
                        case 'student':
                            header('Location: student_dashboard.php');
                            exit;
                        default:
                            header('Location: login.php?logged_in=1');
                            exit;
                    }
                }
            } else {
                $otp_error = 'Invalid or expired code. Please try again.';
                $show_otp_modal = true;
            }
        }
    } 
    // Handle initial login
    elseif (isset($_POST['login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    // Check if user has 2FA enabled
                    if (hasTwoFactorEnabled($user)) {
                        // Generate and send OTP
                        $otp_code = generateOTP($user['id']);
                        
                        // Send OTP via email
                        $email_sent = sendOTPEmail($user['email'], $otp_code, $user['full_name']);
                        
                        if ($email_sent) {
                            // Show OTP modal
                            $show_otp_modal = true;
                            $otp_sent_to = htmlspecialchars($user['email']);
                        } else {
                            $error = 'Failed to send verification code. Please try again.';
                        }
                    } else {
                        // No 2FA - complete login directly
                        $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        $update_stmt->execute([$user['id']]);
                        
                        $_SESSION['user_id']    = $user['id'];
                        $_SESSION['username']   = $user['username'];
                        $_SESSION['full_name']  = $user['full_name'];
                        $_SESSION['email']      = $user['email'];
                        $_SESSION['role']       = $user['role'];
                        $_SESSION['student_id'] = $user['student_id'];
                        
                        switch ($user['role']) {
                            case 'admin':
                                header('Location: admin_dashboard.php');
                                exit;
                            case 'student':
                                header('Location: student_dashboard.php');
                                exit;
                        }
                    }
                } else {
                    $error = 'Invalid username or password';
                }
            } catch (PDOException $e) {
                $error = 'Login failed. Please try again.';
            }
        }
    }
    
    // Handle resend OTP
    if (isset($_POST['resend_otp']) && isset($_SESSION['otp_user_id'])) {
        // Get user info
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['otp_user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate new OTP
            $otp_code = generateOTP($user['id']);
            
            // Send OTP via email
            $email_sent = sendOTPEmail($user['email'], $otp_code, $user['full_name']);
            
            if ($email_sent) {
                $otp_error = 'New verification code sent! Please check your email.';
                $show_otp_modal = true;
            } else {
                $otp_error = 'Failed to resend verification code. Please try again.';
                $show_otp_modal = true;
            }
        } else {
            $otp_error = 'Session expired. Please login again.';
            $show_otp_modal = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LOOK - Login</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* ── Animations ── */
@keyframes fadeIn   { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
@keyframes float    { 0%,100%{transform:translateY(0) rotate(0deg)} 50%{transform:translateY(-20px) rotate(180deg)} }
@keyframes float-r  { 0%,100%{transform:translateY(0) rotate(0deg)} 50%{transform:translateY(20px) rotate(-180deg)} }
@keyframes float-s  { 0%,100%{transform:translateY(0) translateX(0)} 33%{transform:translateY(-15px) translateX(10px)} 66%{transform:translateY(10px) translateX(-10px)} }
@keyframes float-sr { 0%,100%{transform:translateY(0) translateX(0)} 33%{transform:translateY(15px) translateX(-10px)} 66%{transform:translateY(-10px) translateX(10px)} }
@keyframes pulse-s  { 0%,100%{transform:scale(1);opacity:.1} 50%{transform:scale(1.1);opacity:.2} }
@keyframes pulse-sr { 0%,100%{transform:scale(1);opacity:.1} 50%{transform:scale(.9);opacity:.15} }
@keyframes rot-s    { from{transform:rotate(45deg)} to{transform:rotate(405deg)} }
@keyframes rot-sr   { from{transform:rotate(45deg)} to{transform:rotate(-315deg)} }
@keyframes ping-s   { 0%{transform:scale(1);opacity:.3} 75%,100%{transform:scale(1.5);opacity:0} }
@keyframes rot-ring { from{transform:rotate(0)} to{transform:rotate(360deg)} }
@keyframes ray-move { 0%{transform:translateX(-100%) translateY(-100%) rotate(45deg)} 100%{transform:translateX(100%) translateY(100%) rotate(45deg)} }
@keyframes star-twinkle { 0%,100%{opacity:.3;transform:scale(1)} 50%{opacity:.8;transform:scale(1.2)} }
@keyframes conn-pulse { 0%,100%{opacity:.1} 50%{opacity:.3} }
@keyframes pulse-ring { 0%{transform:scale(.8);opacity:.3} 100%{transform:scale(1.5);opacity:0} }
@keyframes particle-float { 0%{transform:translate(0,0) scale(1);opacity:0} 10%{opacity:1} 90%{opacity:1} 100%{transform:translate(100px,-100px) scale(.5);opacity:0} }
@keyframes modalIn  { from{opacity:0;transform:scale(.95) translateY(10px)} to{opacity:1;transform:scale(1) translateY(0)} }
@keyframes overlayIn{ from{opacity:0} to{opacity:1} }
@keyframes otpPop   { 0%{transform:scale(0.8);opacity:0} 50%{transform:scale(1.1)} 100%{transform:scale(1);opacity:1} }

/* ── Additional advanced animations ── */

.fade-in { animation: fadeIn .6s ease-out; }
.animate-float        { animation: float   8s ease-in-out infinite; }
.animate-float-r      { animation: float-r 10s ease-in-out infinite; }
.animate-float-s      { animation: float-s 12s ease-in-out infinite; }
.animate-float-sr     { animation: float-sr 14s ease-in-out infinite; }
.animate-pulse-s      { animation: pulse-s  4s ease-in-out infinite; }
.animate-pulse-sr     { animation: pulse-sr 5s ease-in-out infinite; }
.animate-rot-s        { animation: rot-s   20s linear infinite; }
.animate-rot-sr       { animation: rot-sr  25s linear infinite reverse; }
.animate-ping-s       { animation: ping-s   3s cubic-bezier(0,0,.2,1) infinite; }
.animate-rot-ring     { animation: rot-ring 8s linear infinite; }
.pulse-animation      { animation: pulse-s  2s infinite; }

.bg-grid-pattern {
    background-image:
        linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),
        linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
    background-size: 50px 50px;
}

/* ── Login card ── */
.login-card {
    background: linear-gradient(135deg,rgba(255,255,255,.1) 0%,rgba(255,255,255,.05) 100%);
    backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 1.5rem;
    position: relative;
    transition: all .3s cubic-bezier(.4,0,.2,1);
}
.login-card::after {
    content:''; position:absolute; top:0; left:0; right:0; height:1px;
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);
    border-radius:1.5rem 1.5rem 0 0;
}
.login-card:hover {
    transform: translateY(-6px) scale(1.01);
    box-shadow: 0 25px 50px rgba(0,0,0,.35), 0 0 0 1px rgba(255,255,255,.1);
}

/* ── Inputs ── */
.input-field {
    transition: all .3s cubic-bezier(.4,0,.2,1);
    backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
}
.input-field:focus {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(59,130,246,.25);
    background: rgba(255,255,255,.15);
}

/* ── Login button ── */
.login-btn {
    background: linear-gradient(135deg,#3B82F6 0%,#2563EB 100%);
    transition: all .3s cubic-bezier(.4,0,.2,1);
    position: relative; overflow: hidden;
}
.login-btn::before {
    content:''; position:absolute; top:0; left:-100%; width:100%; height:100%;
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);
    transition: left .5s;
}
.login-btn:hover::before { left:100%; }
.login-btn:hover { transform:translateY(-2px) scale(1.05); box-shadow:0 15px 30px rgba(59,130,246,.4); }

/* ── OTP Modal ── */
#otpOverlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 2000;
    background: rgba(0,0,0,.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    align-items: center;
    justify-content: center;
    animation: overlayIn .25s ease-out;
}
#otpOverlay.active { display: flex; }
#otpModal {
    animation: modalIn .35s cubic-bezier(.34,1.56,.64,1);
    background: linear-gradient(135deg,rgba(255,255,255,.1) 0%,rgba(255,255,255,.05) 100%);
    backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 1.5rem;
    padding: 2rem;
    max-width: 420px;
    width: 90%;
    text-align: center;
    box-shadow: 0 25px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(255,255,255,.1);
    position: relative;
    transition: all .3s cubic-bezier(.4,0,.2,1);
}
#otpModal::after {
    content:''; position:absolute; top:0; left:0; right:0; height:1px;
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);
    border-radius:1.5rem 1.5rem 0 0;
}
#otpModal:hover {
    transform: translateY(-6px) scale(1.01);
    box-shadow: 0 25px 50px rgba(0,0,0,.35), 0 0 0 1px rgba(255,255,255,.1);
}
.otp-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.15);
    color: #9ca3af;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all .2s;
    font-size: 0.875rem;
}
.otp-close:hover { 
    background: rgba(239,68,68,.22);
    border-color: rgba(239,68,68,.4);
    color: #f87171;
    transform: rotate(90deg);
}
.otp-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 0.5rem;
}
.otp-subtitle {
    color: #9ca3af;
    font-size: 0.875rem;
    margin-bottom: 1.5rem;
}
.otp-inputs {
    display: flex;
    gap: 0.5rem;
    justify-content: center;
    margin-bottom: 1.5rem;
}
.otp-digit {
    width: 3rem;
    height: 3.5rem;
    font-size: 1.5rem;
    font-weight: 600;
    text-align: center;
    background: rgba(255,255,255,.08);
    backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
    border: 2px solid rgba(255,255,255,.2);
    border-radius: 0.75rem;
    color: #fff;
    outline: none;
    transition: all .3s cubic-bezier(.4,0,.2,1);
}
.otp-digit:focus {
    border-color: #3B82F6;
    box-shadow: 0 10px 25px rgba(59,130,246,.25);
    background: rgba(255,255,255,.15);
    transform: translateY(-2px);
}
.otp-digit::placeholder { color: rgba(255,255,255,.3); }
.otp-actions {
    display: flex;
    gap: 0.75rem;
    justify-content: center;
}
.otp-btn {
    padding: 0.625rem 1.5rem;
    border-radius: 0.75rem;
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all .3s cubic-bezier(.4,0,.2,1);
    border: none;
    position: relative; overflow: hidden;
}
.otp-btn::before {
    content:''; position:absolute; top:0; left:-100%; width:100%; height:100%;
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);
    transition: left .5s;
}
.otp-btn:hover::before { left:100%; }
.otp-btn-primary {
    background: linear-gradient(135deg,#3B82F6 0%,#2563EB 100%);
    color: white;
}
.otp-btn-primary:hover {
    transform:translateY(-2px) scale(1.05); 
    box-shadow:0 15px 30px rgba(59,130,246,.4); 
}
.otp-btn-secondary {
    background: rgba(255,255,255,.08);
    backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
    color: #9ca3af;
    border: 1px solid rgba(255,255,255,.15);
}
.otp-btn-secondary:hover {
    background: rgba(255,255,255,.12);
    color: #fff;
    transform: translateY(-2px);
}
.otp-timer {
    color: #6b7280;
    font-size: 0.75rem;
    margin-top: 1rem;
}
.otp-timer span {
    color: #3B82F6;
    font-weight: 600;
}
.otp-error {
    background: rgba(239,68,68,.15);
    border: 1px solid rgba(239,68,68,.3);
    color: #f87171;
    padding: 0.75rem;
    border-radius: 0.75rem;
    font-size: 0.875rem;
    margin-bottom: 1rem;
    display: none;
}
.otp-error.show { display: block; animation: otpPop .3s ease-out; }

/* ── Additional advanced animations ── */
@keyframes morph-shape { 0%,100%{border-radius:60% 40% 30% 70% / 60% 30% 70% 40%} 50%{border-radius:30% 60% 70% 40% / 50% 60% 30% 60%} }
@keyframes wave-path { 0%{d:path("M0,50 Q25,30 50,50 T100,50")} 50%{d:path("M0,50 Q25,70 50,50 T100,50")} 100%{d:path("M0,50 Q25,30 50,50 T100,50")} }
@keyframes glow-pulse { 0%,100%{box-shadow:0 0 20px rgba(59,130,246,.3)} 50%{box-shadow:0 0 40px rgba(59,130,246,.6)} }
@keyframes text-flicker { 0%,100%{opacity:1} 50%{opacity:.7} 51%{opacity:1} 52%{opacity:.3} 53%{opacity:1} }
@keyframes border-flow { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }
@keyframes hologram { 0%,100%{transform:translateY(0) scale(1);opacity:.8} 50%{transform:translateY(-10px) scale(1.05);opacity:.4} }
@keyframes radar-sweep { 0%{transform:rotate(0deg)} 100%{transform:rotate(360deg)} }
@keyframes data-stream { 0%{transform:translateY(-100%);opacity:0} 10%{opacity:1} 90%{opacity:1} 100%{transform:translateY(100vh);opacity:0} }
@keyframes energy-core { 0%,100%{transform:scale(1) rotate(0deg);filter:brightness(1)} 50%{transform:scale(1.2) rotate(180deg);filter:brightness(1.5)} }
@keyframes quantum-float { 0%,100%{transform:translateY(0) translateX(0) rotateZ(0deg)} 25%{transform:translateY(-15px) translateX(10px) rotateZ(90deg)} 50%{transform:translateY(10px) translateX(-15px) rotateZ(180deg)} 75%{transform:translateY(-8px) translateX(8px) rotateZ(270deg)} }
@keyframes nebula-pulse { 0%,100%{opacity:.1;transform:scale(1)} 50%{opacity:.3;transform:scale(1.3)} }
@keyframes portal-spin { 0%{transform:rotate(0deg) scale(1)} 50%{transform:rotate(180deg) scale(0.8)} 100%{transform:rotate(360deg) scale(1)} }
@keyframes matrix-rain { 0%{transform:translateY(-100%)} 100%{transform:translateY(100vh)} }

/* ── Complex decorative elements ── */
.morph-orb { animation:morph-shape 8s ease-in-out infinite; }
.glow-effect { animation:glow-pulse 3s ease-in-out infinite; }
.hologram-effect { animation:hologram 4s ease-in-out infinite; }
.radar-sweep { animation:radar-sweep 10s linear infinite; }
.data-stream { animation:data-stream 6s linear infinite; }
.energy-core { animation:energy-core 5s ease-in-out infinite; }
.text-flicker { animation:text-flicker 3s infinite; }
.border-flow {
    background:linear-gradient(90deg,transparent,rgba(59,130,246,.3),transparent);
    background-size:200% 200%;
    animation:border-flow 3s linear infinite;
}
.quantum-float { animation:quantum-float 15s ease-in-out infinite; }
.nebula-pulse { animation:nebula-pulse 7s ease-in-out infinite; }
.portal-spin { animation:portal-spin 12s linear infinite; }
.matrix-rain { animation:matrix-rain 8s linear infinite; }

/* Advanced geometric patterns */
.triangle-shape {
    width:0; height:0;
    border-left:8px solid transparent;
    border-right:8px solid transparent;
    border-bottom:16px solid rgba(255,255,255,.1);
}
.diamond-shape {
    width:12px; height:12px;
    background:rgba(255,255,255,.08);
    transform:rotate(45deg);
}
.octagon-shape {
    width:16px; height:16px;
    background:rgba(255,255,255,.06);
    clip-path:polygon(30% 0%, 70% 0%, 100% 30%, 100% 70%, 70% 100%, 30% 100%, 0% 70%, 0% 30%);
}
.circle-grid {
    display:grid; grid-template-columns:repeat(3,1fr); gap:4px;
    width:40px; height:40px;
}
.circle-dot {
    width:8px; height:8px; border-radius:50%;
    background:rgba(59,130,246,.2);
    animation:pulse-s 2s ease-in-out infinite;
}
.circle-dot:nth-child(2) { animation-delay:.2s; }
.circle-dot:nth-child(3) { animation-delay:.4s; }
.circle-dot:nth-child(4) { animation-delay:.6s; }
.circle-dot:nth-child(5) { animation-delay:.8s; }
.circle-dot:nth-child(6) { animation-delay:1s; }
.circle-dot:nth-child(7) { animation-delay:1.2s; }
.circle-dot:nth-child(8) { animation-delay:1.4s; }
.circle-dot:nth-child(9) { animation-delay:1.6s; }

/* Holographic grid overlay */
.holo-grid {
    position:absolute; inset:0;
    background-image:
        linear-gradient(rgba(59,130,246,.03) 1px,transparent 1px),
        linear-gradient(90deg,rgba(59,130,246,.03) 1px,transparent 1px),
        linear-gradient(45deg,transparent 40%,rgba(59,130,246,.02) 50%,transparent 60%),
        linear-gradient(-45deg,transparent 40%,rgba(147,51,234,.02) 50%,transparent 60%);
    background-size:60px 60px, 60px 60px, 120px 120px, 120px 120px;
    pointer-events:none;
    opacity:.6;
}

/* Energy beams */
.energy-beam {
    position:absolute; width:2px; height:100px;
    background:linear-gradient(to bottom,transparent,rgba(59,130,246,.6),transparent);
    transform-origin:center;
    animation:data-stream 4s linear infinite;
}

/* Floating data particles */
.data-particle {
    position:absolute; width:3px; height:3px;
    background:radial-gradient(circle,rgba(59,130,246,.8) 0%,transparent 70%);
    border-radius:50%;
    animation:data-stream 8s linear infinite;
}

/* Scanning lines */
.scan-line {
    position:absolute; width:100%; height:1px;
    background:linear-gradient(90deg,transparent,rgba(59,130,246,.4),transparent);
    animation:data-stream 3s linear infinite;
}

/* Matrix rain effect */
.matrix-char {
    position:absolute; color:rgba(59,130,246,.6); font-family:monospace; font-size:10px;
    animation:matrix-rain 10s linear infinite;
}

/* Quantum portal */
.quantum-portal {
    position:absolute; width:60px; height:60px;
    border:2px solid rgba(59,130,246,.3); border-radius:50%;
    background:radial-gradient(circle,rgba(59,130,246,.1) 0%,transparent 70%);
    animation:portal-spin 8s linear infinite;
}

/* Nebula clouds */
.nebula-cloud {
    position:absolute; border-radius:50%;
    background:radial-gradient(circle,rgba(147,51,234,.1) 0%,transparent 70%);
    animation:nebula-pulse 12s ease-in-out infinite;
}

/* ── Geometric / deco ── */
.hexagon-shape       { width:16px;height:16px; clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%); background:rgba(255,255,255,.1); }
.hexagon-shape-small { width:12px;height:12px; clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%); background:rgba(255,255,255,.08); }
.star { position:absolute;color:rgba(255,255,255,.6);font-size:8px;animation:star-twinkle 3s ease-in-out infinite; }
.star-1{top:10%;left:15%;animation-delay:0s} .star-2{top:20%;right:25%;animation-delay:.5s}
.star-3{top:60%;left:20%;animation-delay:1s} .star-4{top:80%;right:15%;animation-delay:1.5s}
.star-5{top:40%;left:80%;animation-delay:2s} .star-6{top:30%;right:60%;animation-delay:2.5s}
.star-7{top:70%;right:40%;animation-delay:.3s} .star-8{top:50%;left:50%;animation-delay:.8s}
.connection-line { stroke:rgba(255,255,255,.1);stroke-width:1;stroke-dasharray:5,10;animation:conn-pulse 4s ease-in-out infinite; }
.pulse-ring { position:absolute;border:1px solid rgba(255,255,255,.2);border-radius:50%;animation:pulse-ring 3s ease-out infinite; }
.pulse-ring-1{width:40px;height:40px;animation-delay:0s}
.pulse-ring-2{width:30px;height:30px;animation-delay:1s}
.pulse-ring-3{width:50px;height:50px;animation-delay:2s}
.particle { position:absolute;background:radial-gradient(circle,rgba(255,255,255,.8) 0%,transparent 70%);border-radius:50%; }
.p1{width:4px;height:4px;top:20%;left:10%;animation:particle-float 12s linear infinite}
.p2{width:3px;height:3px;top:60%;left:80%;animation:particle-float 15s linear infinite reverse}
.p3{width:5px;height:5px;top:30%;right:20%;animation:particle-float 10s linear infinite}
.p4{width:2px;height:2px;bottom:20%;left:30%;animation:particle-float 8s linear infinite reverse}
.p5{width:6px;height:6px;top:70%;right:10%;animation:particle-float 14s linear infinite}
.light-ray { position:absolute;width:200%;height:2px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.1),transparent);opacity:.5; }
.lr1{top:20%;left:-100%;animation:ray-move 8s linear infinite}
.lr2{top:50%;left:-100%;animation:ray-move 12s linear infinite 2s}
.lr3{top:80%;left:-100%;animation:ray-move 10s linear infinite 4s}

/* form group glow */
.form-group { position: relative; }
.form-group::before {
    content:''; position:absolute; top:-2px; left:-2px; right:-2px; bottom:-2px;
    background:linear-gradient(45deg,transparent,rgba(59,130,246,.1),transparent);
    border-radius:1rem; opacity:0; transition:opacity .3s; z-index:-1;
}
.form-group:hover::before { opacity:1; }

/* ── Geometric / deco ── */
.hexagon-shape       { width:16px;height:16px; clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%); background:rgba(255,255,255,.1); }
.hexagon-shape-small { width:12px;height:12px; clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%); background:rgba(255,255,255,.08); }
.star { position:absolute;color:rgba(255,255,255,.6);font-size:8px;animation:star-twinkle 3s ease-in-out infinite; }
.star-1{top:10%;left:15%;animation-delay:0s} .star-2{top:20%;right:25%;animation-delay:.5s}
.star-3{top:60%;left:20%;animation-delay:1s} .star-4{top:80%;right:15%;animation-delay:1.5s}
.star-5{top:40%;left:80%;animation-delay:2s} .star-6{top:30%;right:60%;animation-delay:2.5s}
.star-7{top:70%;right:40%;animation-delay:.3s} .star-8{top:50%;left:50%;animation-delay:.8s}
.connection-line { stroke:rgba(255,255,255,.1);stroke-width:1;stroke-dasharray:5,10;animation:conn-pulse 4s ease-in-out infinite; }
.pulse-ring { position:absolute;border:1px solid rgba(255,255,255,.2);border-radius:50%;animation:pulse-ring 3s ease-out infinite; }
.pulse-ring-1{width:40px;height:40px;animation-delay:0s}
.pulse-ring-2{width:30px;height:30px;animation-delay:1s}
.pulse-ring-3{width:50px;height:50px;animation-delay:2s}
.particle { position:absolute;background:radial-gradient(circle,rgba(255,255,255,.8) 0%,transparent 70%);border-radius:50%; }
.p1{width:4px;height:4px;top:20%;left:10%;animation:particle-float 12s linear infinite}
.p2{width:3px;height:3px;top:60%;left:80%;animation:particle-float 15s linear infinite reverse}
.p3{width:5px;height:5px;top:30%;right:20%;animation:particle-float 10s linear infinite}
.p4{width:2px;height:2px;bottom:20%;left:30%;animation:particle-float 8s linear infinite reverse}
.p5{width:6px;height:6px;top:70%;right:10%;animation:particle-float 14s linear infinite}
.light-ray { position:absolute;width:200%;height:2px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.1),transparent);opacity:.5; }
.lr1{top:20%;left:-100%;animation:ray-move 8s linear infinite}
.lr2{top:50%;left:-100%;animation:ray-move 12s linear infinite 2s}
.lr3{top:80%;left:-100%;animation:ray-move 10s linear infinite 4s}
</style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen flex items-center justify-center relative overflow-hidden">

<!-- ── Animated background ───────────────────────────────────────────── -->
<div class="absolute inset-0 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-grid-pattern opacity-20"></div>
    <div class="holo-grid"></div>
    <div class="absolute top-0 left-0 w-96 h-96 bg-blue-600 rounded-full filter blur-3xl opacity-20 animate-float morph-orb"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-purple-600 rounded-full filter blur-3xl opacity-20 animate-float-r glow-effect"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-indigo-600 rounded-full filter blur-3xl opacity-10 animate-pulse-s energy-core"></div>
    <div class="absolute top-1/4 right-1/4 w-32 h-32 bg-cyan-500 rounded-full filter blur-2xl opacity-15 animate-float-s hologram-effect"></div>
    <div class="absolute bottom-1/4 left-1/4 w-48 h-48 bg-pink-500 rounded-full filter blur-2xl opacity-10 animate-float-sr morph-orb"></div>
    <div class="energy-beam" style="top:10%;left:20%;transform:rotate(15deg);animation-delay:0s;"></div>
    <div class="energy-beam" style="top:30%;right:25%;transform:rotate(-25deg);animation-delay:1s;"></div>
    <div class="energy-beam" style="bottom:20%;left:40%;transform:rotate(45deg);animation-delay:2s;"></div>
    <div class="energy-beam" style="top:60%;right:15%;transform:rotate(-15deg);animation-delay:3s;"></div>
    <div class="data-particle" style="top:15%;left:10%;animation-delay:0s;"></div>
    <div class="data-particle" style="top:25%;right:20%;animation-delay:0.5s;"></div>
    <div class="data-particle" style="bottom:35%;left:30%;animation-delay:1s;"></div>
    <div class="data-particle" style="top:45%;right:40%;animation-delay:1.5s;"></div>
    <div class="data-particle" style="bottom:55%;left:50%;animation-delay:2s;"></div>
    <div class="data-particle" style="top:65%;right:60%;animation-delay:2.5s;"></div>
    <div class="scan-line" style="top:20%;animation-delay:0s;"></div>
    <div class="scan-line" style="top:40%;animation-delay:1s;"></div>
    <div class="scan-line" style="top:60%;animation-delay:2s;"></div>
    <div class="scan-line" style="top:80%;animation-delay:3s;"></div>
    <div class="matrix-char" style="left:10%;animation-delay:0s;">01</div>
    <div class="matrix-char" style="left:25%;animation-delay:1s;">10</div>
    <div class="matrix-char" style="left:40%;animation-delay:2s;">11</div>
    <div class="matrix-char" style="left:55%;animation-delay:3s;">00</div>
    <div class="matrix-char" style="left:70%;animation-delay:4s;">01</div>
    <div class="matrix-char" style="left:85%;animation-delay:5s;">10</div>
    <div class="quantum-portal" style="top:15%;left:15%;animation-delay:0s;"></div>
    <div class="quantum-portal" style="bottom:20%;right:20%;animation-delay:2s;"></div>
    <div class="quantum-portal" style="top:60%;left:70%;animation-delay:4s;"></div>
    <div class="nebula-cloud" style="top:10%;right:30%;width:120px;height:120px;animation-delay:0s;"></div>
    <div class="nebula-cloud" style="bottom:15%;left:25%;width:80px;height:80px;animation-delay:3s;"></div>
    <div class="nebula-cloud" style="top:50%;right:10%;width:100px;height:100px;animation-delay:6s;"></div>
    <div class="particle p1"></div><div class="particle p2"></div>
    <div class="particle p3"></div><div class="particle p4"></div>
    <div class="particle p5"></div>
    <div class="absolute top-20 right-20 w-16 h-16 border-2 border-white/10 rotate-45 animate-rot-s"></div>
    <div class="absolute bottom-32 left-16 w-12 h-12 border-2 border-white/5 animate-rot-sr"></div>
    <div class="absolute top-3/4 right-1/6 hexagon-shape animate-rot-s"></div>
    <div class="absolute bottom-1/4 left-1/5 hexagon-shape-small animate-rot-sr"></div>
    <div class="absolute top-1/3 left-1/4 triangle-shape animate-float-s"></div>
    <div class="absolute bottom-1/3 right-1/4 triangle-shape animate-float-sr"></div>
    <div class="absolute top-1/6 right-1/3 diamond-shape animate-rot-s"></div>
    <div class="absolute bottom-1/6 left-1/3 diamond-shape animate-rot-sr"></div>
    <div class="absolute top-2/3 left-2/3 octagon-shape animate-quantum-float"></div>
    <div class="absolute bottom-2/3 right-2/3 octagon-shape animate-quantum-float" style="animation-delay:2s;"></div>
    <div class="absolute top-1/2 left-1/6 -translate-y-1/2">
        <div class="circle-grid">
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
        </div>
    </div>
    <div class="absolute bottom-1/4 right-1/5">
        <div class="circle-grid" style="transform:scale(0.8);">
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
        </div>
    </div>
    <div class="absolute inset-0 overflow-hidden">
        <div class="light-ray lr1"></div>
        <div class="light-ray lr2"></div>
        <div class="light-ray lr3"></div>
    </div>
    <div class="absolute inset-0">
        <div class="star star-1 text-flicker">✦</div><div class="star star-2">✧</div>
        <div class="star star-3 text-flicker" style="animation-delay:1s;">✦</div>
        <div class="star star-4">✧</div>
        <div class="star star-5 text-flicker" style="animation-delay:2s;">✦</div>
        <div class="star star-6">✧</div>
        <div class="star star-7">✦</div>
        <div class="star star-8 text-flicker" style="animation-delay:1.5s;">✧</div>
    </div>
    <svg class="absolute inset-0 w-full h-full" style="pointer-events:none">
        <defs>
            <radialGradient id="radarGradient">
                <stop offset="0%" stop-color="rgba(59,130,246,0.3)"/>
                <stop offset="100%" stop-color="rgba(59,130,246,0)"/>
            </radialGradient>
        </defs>
        <circle cx="50%" cy="30%" r="80" fill="none" stroke="rgba(59,130,246,0.1)" stroke-width="1" opacity="0.5"/>
        <line x1="50%" y1="30%" x2="50%" y2="30%" stroke="url(#radarGradient)" stroke-width="2" class="radar-sweep" transform-origin="50% 30%"/>
        <line class="connection-line" x1="10%" y1="20%" x2="30%" y2="40%" style="animation-delay:0s"/>
        <line class="connection-line" x1="70%" y1="30%" x2="90%" y2="50%" style="animation-delay:1s"/>
        <line class="connection-line" x1="20%" y1="70%" x2="40%" y2="90%" style="animation-delay:2s"/>
        <line class="connection-line" x1="60%" y1="10%" x2="80%" y2="30%" style="animation-delay:3s"/>
    </svg>
    <div class="absolute top-1/2 left-1/4 pulse-ring pulse-ring-1 glow-effect"></div>
    <div class="absolute bottom-1/3 right-1/3 pulse-ring pulse-ring-2"></div>
    <div class="absolute top-1/4 right-1/2 pulse-ring pulse-ring-3 glow-effect"></div>
    <div class="absolute top-1/6 left-1/6 w-20 h-20 border border-blue-500/20 rounded-full animate-rot-s border-flow"></div>
    <div class="absolute bottom-1/6 right-1/6 w-16 h-16 border border-purple-500/20 rounded-full animate-rot-sr border-flow"></div>
</div>
<div class="bg-gray-900 shadow-2xl p-8 w-full max-w-md relative z-10 fade-in rounded-2xl border-2 border-gray-700">
        <!-- Logo -->
        <div class="flex justify-center mb-6">
            <img src="logo.avif" alt="LOOK Logo" class="w-32 h-32 object-contain rounded-lg shadow-lg">
        </div>
        <h1 class="text-5xl font-bold text-white mb-2 tracking-wide relative z-50 text-center">
            <span class="relative z-10">LOOK</span>
            <div class="absolute -top-1 left-1/2 -translate-x-1/2 w-20 h-px bg-gradient-to-r from-transparent via-white/90 to-transparent pointer-events-none"></div>
        </h1>
        <p class="text-gray-300 text-sm font-light relative text-center">
            <span class="relative z-10">Lost Object Observation Kit</span>
            <div class="absolute inset-0 bg-gradient-to-r from-blue-400/10 to-purple-400/10 blur-xs pointer-events-none"></div>
        </p>
        <div class="flex items-center justify-center mt-3 relative">
            <div class="h-px bg-gradient-to-r from-transparent via-white/30 to-transparent w-16 animate-pulse-s"></div>
            <span class="px-3 text-xs text-gray-400 uppercase tracking-widest relative z-10">Secure Portal</span>
            <div class="h-px bg-gradient-to-l from-transparent via-white/30 to-transparent w-16 animate-pulse-s"></div>
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <div class="w-1 h-1 bg-white/20 rounded-full animate-ping-s"></div>
            </div>

    </div>

    <!-- Error -->
    <?php if ($error): ?>
    <div class="bg-red-500/20 border border-red-500/30 text-red-200 px-4 py-3 rounded-xl mb-6 fade-in relative z-10 flex items-center">
        <div class="w-2 h-2 bg-red-400 rounded-full mr-3 animate-pulse"></div>
        <i class="fas fa-exclamation-circle mr-3 text-red-400"></i>
        <span class="font-medium"><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php endif; ?>

    <!-- Login Form -->
    <form method="POST" action="login.php" class="space-y-5 relative z-10">
        <input type="hidden" name="login" value="1">
        <div class="form-group relative">
            <label for="username" class="flex items-center text-white text-sm font-bold mb-2">
                <i class="fas fa-user mr-2 text-blue-400"></i>
                Username
            </label>
            <div class="relative">
                <input type="text" id="username" name="username" required
                       class="w-full px-4 py-3 bg-gray-800 border-2 border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white placeholder-gray-400 pr-10"
                       placeholder="Enter your username"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                <i class="fas fa-user-check text-gray-400 text-sm absolute right-3 top-1/2 -translate-y-1/2"></i>
            </div>
        </div>
        <div class="form-group relative">
            <label for="password" class="flex items-center text-white text-sm font-bold mb-2">
                <i class="fas fa-lock mr-2 text-blue-400"></i>
                Password
            </label>
            <div class="relative">
                <input type="password" id="password" name="password" required
                       class="w-full px-4 py-3 bg-gray-800 border-2 border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white placeholder-gray-400 pr-10"
                       placeholder="Enter your password">
                <i class="fas fa-key text-gray-400 text-sm absolute right-3 top-1/2 -translate-y-1/2"></i>
            </div>
        </div>
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200">
            <i class="fas fa-sign-in-alt mr-2"></i>
            Sign In
        </button>
    </form>

    <!-- Back Button -->
    <div class="mt-4 relative z-10">
        <a href="index.php" class="w-full bg-gray-700 hover:bg-gray-600 text-white font-bold py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
            <i class="fas fa-arrow-left mr-2"></i>
            Back
        </a>
    </div>

    <!-- Security Note -->
    <div class="mt-5 pt-5 border-t border-white/10 text-center relative z-10">
        <div class="absolute inset-0 bg-gradient-to-r from-green-500/5 to-transparent blur-sm pointer-events-none"></div>
        <div class="relative inline-flex items-center px-4 py-2 bg-white/5 rounded-full border border-white/10">
            <div class="absolute inset-0 bg-gradient-to-r from-green-500/10 to-transparent rounded-full animate-pulse-s pointer-events-none"></div>
            <div class="absolute inset-0 border border-green-400/20 rounded-full animate-rot-s pointer-events-none" style="animation-duration:25s;"></div>
            <p class="text-gray-400 text-xs relative z-10 flex items-center">
                <i class="fas fa-shield-alt mr-1 text-green-400"></i>
                <span class="relative z-10">Secure authentication &bull; Encrypted connection</span>
                <div class="absolute -top-1 -right-1 w-1 h-1 bg-green-400 rounded-full animate-ping-s pointer-events-none"></div>
            </p>
            <div class="absolute -top-2 -left-2 w-1 h-1 bg-blue-400 rounded-full animate-float-s pointer-events-none"></div>
            <div class="absolute -bottom-1 -right-2 w-1 h-1 bg-purple-400 rounded-full animate-float-sr pointer-events-none"></div>
        </div>
    </div>

    </div>

<!-- ══ OTP MODAL ══ -->
<div id="otpOverlay">
    <div id="otpModal">
        <button class="otp-close" onclick="closeOTPModal()" title="Close"><i class="fas fa-times"></i></button>
        
        <!-- Logo -->
        <div class="flex justify-center mb-6">
            <img src="logo.avif" alt="LOOK Logo" class="w-24 h-24 object-contain rounded-lg shadow-xl">
        </div>
        
        <h1 class="text-4xl font-bold text-white mb-2 tracking-wide relative z-50 text-center">
            <span class="relative z-10">LOOK</span>
            <div class="absolute -top-1 left-1/2 -translate-x-1/2 w-16 h-px bg-gradient-to-r from-transparent via-white/90 to-transparent pointer-events-none"></div>
        </h1>
        <p class="text-gray-300 text-sm font-light relative text-center mb-6">
            <span class="relative z-10">Verification Portal</span>
            <div class="absolute inset-0 bg-gradient-to-r from-blue-400/10 to-purple-400/10 blur-xs pointer-events-none"></div>
        </p>
        
        <div class="flex items-center justify-center mb-6 relative">
            <div class="h-px bg-gradient-to-r from-transparent via-white/30 to-transparent w-12 animate-pulse-s"></div>
            <span class="px-3 text-xs text-gray-400 uppercase tracking-widest relative z-10">Two-Factor Authentication</span>
            <div class="h-px bg-gradient-to-l from-transparent via-white/30 to-transparent w-12 animate-pulse-s"></div>
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <div class="w-1 h-1 bg-white/20 rounded-full animate-ping-s"></div>
            </div>
        </div>
        
        <p class="otp-subtitle mb-6">Enter the 6-digit code sent to <span class="text-blue-400 font-semibold"><?php echo $otp_sent_to ?? 'your contact'; ?></span></p>
        
        <div class="otp-error" id="otpError"><?php echo htmlspecialchars($otp_error); ?></div>
        
        <form method="POST" action="login.php" id="otpForm" class="space-y-6 relative z-10">
            <input type="hidden" name="verify_otp" value="1">
            <div class="otp-inputs">
                <input type="text" name="otp_digit_1" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric" autocomplete="one-time-code">
                <input type="text" name="otp_digit_2" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                <input type="text" name="otp_digit_3" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                <input type="text" name="otp_digit_4" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                <input type="text" name="otp_digit_5" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                <input type="text" name="otp_digit_6" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
            </div>
            
            <div class="otp-actions">
                <button type="button" class="otp-btn otp-btn-secondary" onclick="closeOTPModal()">Cancel</button>
                <button type="submit" class="otp-btn otp-btn-primary">Verify Code</button>
            </div>
        </form>
        
        <form method="POST" action="login.php" class="mt-4">
            <input type="hidden" name="resend_otp" value="1">
            <button type="submit" class="text-blue-400 hover:text-blue-300 text-sm transition transform hover:scale-105">
                <i class="fas fa-redo mr-1"></i>Resend Code
            </button>
        </form>
        
        <p class="otp-timer mt-4">Code expires in <span id="otpTimer">5:00</span></p>
    </div>
</div>

<!-- System active indicator -->
<div class="absolute bottom-4 left-4 flex items-center gap-2 text-white/30 text-xs">
    <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
    System Active
</div>

<script>
// OTP MODAL FUNCTIONALITY
// ═══════════════════════════════════════════════════════
<?php if ($show_otp_modal): ?>
document.addEventListener('DOMContentLoaded', function() {
    openOTPModal();
});
<?php endif; ?>

function openOTPModal() {
    document.getElementById('otpOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Focus first input
    const firstInput = document.querySelector('.otp-digit');
    if (firstInput) firstInput.focus();
    
    // Start timer
    startOTPTimer(300); // 5 minutes
}

function closeOTPModal() {
    document.getElementById('otpOverlay').classList.remove('active');
    document.body.style.overflow = '';
}

// Handle overlay click
document.getElementById('otpOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeOTPModal();
});

// OTP Input Handling
const otpInputs = document.querySelectorAll('.otp-digit');

otpInputs.forEach((input, index) => {
    // Auto-advance on input
    input.addEventListener('input', function(e) {
        const value = e.target.value;
        // Only allow digits
        if (value && !/^\d$/.test(value)) {
            e.target.value = '';
            return;
        }
        // Move to next input
        if (value && index < otpInputs.length - 1) {
            otpInputs[index + 1].focus();
        }
        // Auto-submit when all filled
        if (index === otpInputs.length - 1 && value) {
            document.getElementById('otpForm').submit();
        }
    });
    
    // Handle backspace - go to previous
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && !e.target.value && index > 0) {
            otpInputs[index - 1].focus();
        }
        // Handle arrow keys
        if (e.key === 'ArrowLeft' && index > 0) {
            otpInputs[index - 1].focus();
        }
        if (e.key === 'ArrowRight' && index < otpInputs.length - 1) {
            otpInputs[index + 1].focus();
        }
    });
    
    // Handle paste
    input.addEventListener('paste', function(e) {
        e.preventDefault();
        const paste = (e.clipboardData || window.clipboardData).getData('text');
        const digits = paste.replace(/\D/g, '').slice(0, 6);
        
        if (digits.length === 6) {
            digits.split('').forEach((digit, i) => {
                if (otpInputs[i]) otpInputs[i].value = digit;
            });
            document.getElementById('otpForm').submit();
        }
    });
});

// OTP Timer
function startOTPTimer(seconds) {
    const timerEl = document.getElementById('otpTimer');
    if (!timerEl) return;
    
    const updateTimer = () => {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        timerEl.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
        
        if (seconds > 0) {
            seconds--;
            setTimeout(updateTimer, 1000);
        } else {
            timerEl.textContent = 'Expired';
            timerEl.classList.add('text-red-400');
        }
    };
    updateTimer();
}

// Show OTP error if exists
<?php if ($otp_error): ?>
document.addEventListener('DOMContentLoaded', function() {
    const errorEl = document.getElementById('otpError');
    if (errorEl && errorEl.textContent.trim()) {
        errorEl.classList.add('show');
    }
});
<?php endif; ?>
</script>
</body>
</html>
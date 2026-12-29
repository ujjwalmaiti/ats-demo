<?php
/**
 * Login Page
 * ATS - Applicant Tracking System
 */
require_once __DIR__ . '/config/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    $dashboards = ROLE_DASHBOARDS;
    header('Location: ' . ($dashboards[$_SESSION['role']] ?? BASE_URL . '/index.php'));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $result = login_user($email, $password);
        if ($result['success']) {
            header('Location: ' . $result['redirect']);
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login —
        <?= APP_NAME ?>
    </title>
    <meta name="description" content="ATS Pro Login — Streamlined Recruitment Platform">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            min-height: 100vh;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Animated background */
        .bg-blobs {
            position: fixed;
            inset: 0;
            overflow: hidden;
            z-index: 0;
        }

        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            animation: float 8s ease-in-out infinite;
        }

        .blob-1 {
            width: 500px;
            height: 500px;
            background: rgba(79, 70, 229, 0.25);
            top: -150px;
            left: -150px;
            animation-delay: 0s;
        }

        .blob-2 {
            width: 400px;
            height: 400px;
            background: rgba(139, 92, 246, 0.2);
            bottom: -100px;
            right: -100px;
            animation-delay: -3s;
        }

        .blob-3 {
            width: 300px;
            height: 300px;
            background: rgba(20, 184, 166, 0.15);
            top: 50%;
            left: 60%;
            animation-delay: -6s;
        }

        @keyframes float {

            0%,
            100% {
                transform: translate(0, 0) scale(1);
            }

            33% {
                transform: translate(30px, -30px) scale(1.05);
            }

            66% {
                transform: translate(-20px, 20px) scale(0.97);
            }
        }

        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 440px;
            padding: 20px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 40px 40px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
        }

        .brand-section {
            text-align: center;
            margin-bottom: 36px;
        }

        .brand-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4f46e5, #8b5cf6);
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #fff;
            margin-bottom: 16px;
            box-shadow: 0 8px 24px rgba(79, 70, 229, 0.4);
        }

        .brand-title {
            font-size: 26px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.5px;
        }

        .brand-sub {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.45);
            margin-top: 6px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.65);
            margin-bottom: 7px;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.35);
            font-size: 15px;
        }

        .form-input {
            width: 100%;
            padding: 11px 14px 11px 40px;
            background: rgba(255, 255, 255, 0.07);
            border: 1.5px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }

        .form-input:focus {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.12);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.2);
        }

        .pw-toggle {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: rgba(255, 255, 255, 0.35);
            font-size: 15px;
            background: none;
            border: none;
            padding: 0;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #6ee7b7;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 20px rgba(79, 70, 229, 0.4);
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 28px rgba(79, 70, 229, 0.5);
        }

        .btn-login:active {
            transform: translateY(0);
        }


        /* Demo Tabs */
        .demo-tabs {
            display: flex;
            gap: 4px;
            background: rgba(255, 255, 255, 0.04);
            padding: 4px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .tab-btn {
            flex: 1;
            padding: 8px 4px;
            border: none;
            background: none;
            color: rgba(255, 255, 255, 0.4);
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .tab-btn:hover {
            color: rgba(255, 255, 255, 0.8);
        }

        .tab-btn.active {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .demo-credentials {
            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .demo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .demo-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 9px;
            padding: 10px 11px;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }

        .demo-card:hover {
            background: rgba(255, 255, 255, 0.09);
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
        }

        .demo-card-top {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 6px;
        }

        .demo-icon {
            font-size: 15px;
        }

        .demo-role-name {
            font-size: 11.5px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.2;
        }

        .demo-info {
            font-size: 10.5px;
            color: rgba(255, 255, 255, 0.38);
            line-height: 1.6;
        }

        .demo-info span {
            display: block;
        }

        /* Full-width card for last odd item */
        .demo-card.full {
            grid-column: 1 / -1;
        }

        .demo-title {
            font-size: 11.5px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.35);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .demo-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            cursor: pointer;
            border-radius: 6px;
            padding: 6px 8px;
            transition: background 0.15s ease;
        }

        .demo-row:last-child {
            border-bottom: none;
        }

        .demo-row:hover {
            background: rgba(255, 255, 255, 0.06);
        }

        .demo-role {
            font-size: 12px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.7);
        }

        .demo-creds {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.35);
            text-align: right;
        }

        .demo-badge {
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-admin {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        .badge-bde {
            background: rgba(79, 70, 229, 0.2);
            color: #a5b4fc;
        }

        .badge-dept {
            background: rgba(249, 115, 22, 0.2);
            color: #fdba74;
        }

        .badge-tl {
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
        }

        .badge-rec {
            background: rgba(20, 184, 166, 0.2);
            color: #5eead4;
        }

        .badge-stl {
            background: rgba(234, 179, 8, 0.2);
            color: #fde047;
        }

        .badge-cand {
            background: rgba(236, 72, 153, 0.2);
            color: #f9a8d4;
        }

        .badge-client {
            background: rgba(14, 165, 233, 0.2);
            color: #7dd3fc;
        }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .6s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>

    <div class="bg-blobs">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="blob blob-3"></div>
    </div>

    <div class="login-wrapper">
        <div class="login-card">
            <!-- Brand -->
            <div class="brand-section">
                <div class="brand-logo"><i class="bi bi-layers-half"></i></div>
                <div class="brand-title">ATS Pro</div>
                <div class="brand-sub">Applicant Tracking System</div>
            </div>

            <!-- Alert -->
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill"></i>
                    <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-wrap">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" name="email" class="form-input" placeholder="you@company.com"
                            value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock input-icon"></i>
                        <input type="password" name="password" id="pwdField" class="form-input"
                            placeholder="Enter your password" required>
                        <button type="button" class="pw-toggle" onclick="togglePwd()">
                            <i class="bi bi-eye" id="pwdIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="loginBtn">
                    <span id="loginText"><i class="bi bi-box-arrow-in-right"></i> Sign In</span>
                    <span id="loginSpinner" style="display:none;"><span class="spinner"></span> Signing in…</span>
                </button>
            </form>

            <!-- Demo Credentials -->
            <div class="demo-credentials">
                <div class="demo-title">🔑 Demo Accounts — Click to Fill</div>

                <div class="demo-tabs">
                    <button type="button" class="tab-btn active" onclick="switchTab(event, 'recruitment')">Core</button>
                    <button type="button" class="tab-btn" onclick="switchTab(event, 'operations')">Ops</button>
                    <button type="button" class="tab-btn" onclick="switchTab(event, 'portals')">Portals</button>
                </div>

                <!-- Recruitment Tab -->
                <div id="recruitment" class="tab-content active">
                    <div class="demo-grid">
                        <div class="demo-card" onclick="fillCreds('admin@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">🛡️</span>
                                <div>
                                    <span class="demo-badge badge-admin">Admin</span>
                                    <div class="demo-role-name">Super Admin</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 admin@ats.com</span>
                                <span>🔒 password</span>
                            </div>
                        </div>
                        <div class="demo-card" onclick="fillCreds('bde@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">💼</span>
                                <div>
                                    <span class="demo-badge badge-bde">BDE</span>
                                    <div class="demo-role-name">Business Dev</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 bde@ats.com</span>
                                <span>🔒 password</span>
                            </div>
                        </div>
                        <div class="demo-card full" onclick="fillCreds('dept@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">🏢</span>
                                <div>
                                    <span class="demo-badge badge-dept">Dept</span>
                                    <div class="demo-role-name">Department Head Access</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 dept@ats.com | 🔒 password</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Operations Tab -->
                <div id="operations" class="tab-content">
                    <div class="demo-grid">
                        <div class="demo-card" onclick="fillCreds('seniortl.med@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">⭐</span>
                                <div>
                                    <span class="demo-badge badge-stl">Sr. TL</span>
                                    <div class="demo-role-name">Senior Team Lead</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 seniortl.med@ats.com</span>
                                <span>🔒 password</span>
                            </div>
                        </div>
                        <div class="demo-card" onclick="fillCreds('tl@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">👥</span>
                                <div>
                                    <span class="demo-badge badge-tl">TL</span>
                                    <div class="demo-role-name">Team Lead</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 tl@ats.com</span>
                                <span>🔒 password</span>
                            </div>
                        </div>
                        <div class="demo-card full" onclick="fillCreds('recruiter@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">🔍</span>
                                <div>
                                    <span class="demo-badge badge-rec">Recruiter</span>
                                    <div class="demo-role-name">Full Lifecycle Recruiter</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 recruiter@ats.com | 🔒 password</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Portals Tab -->
                <div id="portals" class="tab-content">
                    <div class="demo-grid">
                        <div class="demo-card" onclick="fillCreds('candidate@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">🎓</span>
                                <div>
                                    <span class="demo-badge badge-cand">Candidate</span>
                                    <div class="demo-role-name">Candidate User</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 candidate@ats.com</span>
                                <span>🔒 password</span>
                            </div>
                        </div>
                        <div class="demo-card" onclick="fillCreds('client@ats.com','password')">
                            <div class="demo-card-top">
                                <span class="demo-icon">🏦</span>
                                <div>
                                    <span class="demo-badge badge-client">Client</span>
                                    <div class="demo-role-name">Client Portal</div>
                                </div>
                            </div>
                            <div class="demo-info">
                                <span>📧 client@ats.com</span>
                                <span>🔒 password</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>

        function switchTab(evt, tabName) {
            const contents = document.getElementsByClassName("tab-content");
            for (let i = 0; i < contents.length; i++) contents[i].classList.remove("active");

            const btns = document.getElementsByClassName("tab-btn");
            for (let i = 0; i < btns.length; i++) btns[i].classList.remove("active");

            document.getElementById(tabName).classList.add("active");
            evt.currentTarget.classList.add("active");
        }

        function togglePwd() {
            const f = document.getElementById('pwdField');
            const i = document.getElementById('pwdIcon');
            if (f.type === 'password') { f.type = 'text'; i.className = 'bi bi-eye-slash'; }
            else { f.type = 'password'; i.className = 'bi bi-eye'; }
        }

        function fillCreds(email, pwd) {
            document.querySelector('input[name="email"]').value = email;
            document.getElementById('pwdField').value = pwd;
        }

        document.getElementById('loginForm').addEventListener('submit', function () {
            document.getElementById('loginText').style.display = 'none';
            document.getElementById('loginSpinner').style.display = 'inline-flex';
            document.getElementById('loginBtn').disabled = true;
        });
    </script>
</body>

</html>
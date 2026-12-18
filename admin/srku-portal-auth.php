<?php
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

define('ADMIN_RESET_EMAIL', 'webmaster@srku.edu.in');

function ensurePasswordResetsTable(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `password_resets` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(191) NOT NULL,
        `token_hash` VARCHAR(64) NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `used` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_token_hash` (`token_hash`),
        INDEX `idx_email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$action = $_GET['action'] ?? 'login';
if (!in_array($action, ['login', 'forgot', 'reset'], true)) {
    $action = 'login';
}

$error = '';
if (($_GET['err'] ?? '') === 'suspended') {
    $error = "Your admin account has been suspended or deactivated. Please contact the Super Admin.";
}
$success = '';
$resetTokenValid = false;
$resetToken = trim($_GET['token'] ?? $_POST['token'] ?? '');

if ($action === 'reset') {
    if ($resetToken !== '' && preg_match('/^[a-f0-9]{64}$/', $resetToken)) {
        $pdo = getDBConnection();
        ensurePasswordResetsTable($pdo);
        $tokenHash = hash('sha256', $resetToken);
        $stmt = $pdo->prepare("SELECT id, email FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > NOW() LIMIT 1");
        $stmt->execute([$tokenHash]);
        $resetRow = $stmt->fetch();
        if ($resetRow) {
            $resetTokenValid = true;
        } else {
            $error = "This password reset link is invalid or has expired. Please request a new one.";
        }
    } else {
        $error = "Invalid password reset token.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = "Security token expired or invalid. Please refresh the page and try again.";
    } else {
        $postAction = $_POST['form_action'] ?? 'login';

        if ($postAction === 'forgot') {
            $action = 'forgot';
            $email = strtolower(trim($_POST['email'] ?? ''));

            if (!isset($_SESSION['forgot_attempts'])) {
                $_SESSION['forgot_attempts'] = 0;
                $_SESSION['forgot_last_attempt'] = 0;
            }
            if (!rateLimitAllow('admin_forgot', 3, 900)) {
                $error = "Too many reset requests. Please wait 15 minutes before trying again.";
            } elseif ($_SESSION['forgot_attempts'] >= 3 && (time() - $_SESSION['forgot_last_attempt']) < 900) {
                $remainingMins = ceil((900 - (time() - $_SESSION['forgot_last_attempt'])) / 60);
                $error = "Too many reset requests. Please wait {$remainingMins} minutes before trying again.";
            } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } elseif ($email !== strtolower(ADMIN_RESET_EMAIL)) {
                $_SESSION['forgot_attempts']++;
                $_SESSION['forgot_last_attempt'] = time();
                $error = "Password reset is only permitted for the registered admin email (" . ADMIN_RESET_EMAIL . ").";
            } else {
                $pdo = getDBConnection();
                ensurePasswordResetsTable($pdo);
                $uStmt = $pdo->prepare("SELECT id, username, email FROM users WHERE username = 'admin' LIMIT 1");
                $uStmt->execute();
                $adminUser = $uStmt->fetch();

                if ($adminUser) {
                    // Invalidate previous unused tokens for this email
                    $pdo->prepare("UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0")->execute([ADMIN_RESET_EMAIL]);

                    $rawToken = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $rawToken);
                    $expiresAt = date('Y-m-d H:i:s', time() + 900); // 15 minutes

                    $ins = $pdo->prepare("INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, ?)");
                    $ins->execute([ADMIN_RESET_EMAIL, $tokenHash, $expiresAt]);

                    $resetUrl = BASE_URL . 'admin/srku-portal-auth.php?action=reset&token=' . urlencode($rawToken);

                    $subject = "SRKU Admin CMS - Password Reset Request";
                    $message = "
                    <html><body style='font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6;'>
                        <div style='max-width: 560px; margin: 20px auto; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;'>
                            <div style='background: #18183d; color: #ffffff; padding: 20px; text-align: center;'>
                                <h2 style='margin: 0; font-size: 20px;'>SRKU Central CMS - Password Reset</h2>
                            </div>
                            <div style='padding: 24px;'>
                                <p>Hello Admin,</p>
                                <p>A password reset request was received for the SRKU Admin CMS account (<strong>admin</strong>).</p>
                                <p>Click the button below to set a new password. This link will expire in <strong>15 minutes</strong>:</p>
                                <p style='text-align: center; margin: 28px 0;'>
                                    <a href='" . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . "' style='background: #a30407; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;'>Reset Admin Password</a>
                                </p>
                                <p style='font-size: 13px; color: #64748b;'>If you did not request this reset, you can safely ignore this email.</p>
                            </div>
                        </div>
                    </body></html>";

                    $_SESSION['forgot_attempts']++;
                    $_SESSION['forgot_last_attempt'] = time();

                    if (sendSystemEmail(ADMIN_RESET_EMAIL, $subject, $message, ADMIN_RESET_EMAIL)) {
                        $success = "Password reset link has been sent to " . ADMIN_RESET_EMAIL . ". Please check your inbox (and spam folder).";
                    } else {
                        $error = "Unable to send reset email. Please check SMTP_PASS in config/config.php or server mail settings.";
                    }
                } else {
                    $error = "Admin account not found.";
                }
            }
        } elseif ($postAction === 'reset') {
            $action = 'reset';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            if (!$resetTokenValid) {
                $error = "This password reset link is invalid or has expired.";
            } elseif (strlen($newPass) < 10 || !preg_match('/[A-Za-z]/', $newPass) || !preg_match('/[0-9]/', $newPass)) {
                $error = "New password must be at least 10 characters and contain both letters and numbers.";
            } elseif ($newPass !== $confirmPass) {
                $error = "New password and confirm password do not match.";
            } else {
                $pdo = getDBConnection();
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
                $upd->execute([$newHash]);

                $tokenHash = hash('sha256', $resetToken);
                $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token_hash = ?")->execute([$tokenHash]);

                $_SESSION['login_failed_attempts'] = 0;
                $_SESSION['last_failed_attempt'] = 0;
                $action = 'login';
                $success = "Password updated successfully! You can now sign in with your new password.";
            }
        } else {
            // Standard Login
            if (!isset($_SESSION['login_failed_attempts'])) {
                $_SESSION['login_failed_attempts'] = 0;
                $_SESSION['last_failed_attempt'] = 0;
            }

            if (!rateLimitCheck('admin_login_fail', 5, 900)) {
                // IP-based lockout: bots cannot bypass this by discarding the session cookie
                securityLog('ADMIN_LOGIN_LOCKED', 'too many failed logins');
                $error = "Too many failed login attempts. For security, please wait 15 minutes before trying again.";
            } elseif ($_SESSION['login_failed_attempts'] >= 5 && (time() - $_SESSION['last_failed_attempt']) < 900) {
                $remainingMins = ceil((900 - (time() - $_SESSION['last_failed_attempt'])) / 60);
                $error = "Too many failed login attempts. For security, please wait {$remainingMins} minutes before trying again.";
            } else {
                $username = trim((string)($_POST['username'] ?? ''));
                $password = $_POST['password'] ?? '';

                if ($username && $password) {
                    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
                        $_SESSION['login_failed_attempts'] = ($_SESSION['login_failed_attempts'] ?? 0) + 1;
                        $_SESSION['last_failed_attempt'] = time();
                        rateLimitRecord('admin_login_fail');
                        securityLog('ADMIN_LOGIN_INVALID_USERNAME', 'user=' . substr($username, 0, 50));
                        usleep(800000);
                        $error = "Invalid username or password credentials.";
                    } else {
                        $pdo = getDBConnection();
                        ensureAdminUsersSchema($pdo);
                        $stmt = $pdo->prepare("SELECT id, username, full_name, password, role, status, permitted_modules FROM users WHERE username = :u LIMIT 1");
                        $stmt->execute([':u' => $username]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);

                        if ($user && password_verify($password, $user['password'])) {
                            if (($user['status'] ?? 'active') !== 'active') {
                                securityLog('ADMIN_LOGIN_SUSPENDED', 'user=' . $user['username']);
                                $error = "Your account is currently suspended. Please contact the Super Admin.";
                            } else {
                                rateLimitClear('admin_login_fail');
                                securityLog('ADMIN_LOGIN_OK', 'user=' . $user['username'] . ' role=' . ($user['role'] ?? 'super_admin'));
                                session_regenerate_id(true);
                                $_SESSION['admin_logged_in'] = true;
                                $_SESSION['admin_user_id'] = (int)$user['id'];
                                $_SESSION['admin_user'] = $user['username'];
                                $_SESSION['admin_role'] = $user['role'] ?: 'super_admin';
                                $_SESSION['admin_full_name'] = $user['full_name'] ?: $user['username'];
                                $decodedMods = !empty($user['permitted_modules']) ? json_decode($user['permitted_modules'], true) : null;
                                $_SESSION['admin_permitted_modules'] = is_array($decodedMods) ? $decodedMods : null;
                                $_SESSION['login_failed_attempts'] = 0;
                                $_SESSION['last_failed_attempt'] = 0;
                                try {
                                    $upd = $pdo->prepare("UPDATE users SET last_login_at = CURRENT_TIMESTAMP, last_login_ip = :ip WHERE id = :id");
                                    $upd->execute([':ip' => getClientIpAddress(), ':id' => (int)$user['id']]);
                                } catch (Exception $e) {}
                                header("Location: index.php");
                                exit;
                            }
                        } else {
                            $_SESSION['login_failed_attempts'] = ($_SESSION['login_failed_attempts'] ?? 0) + 1;
                            $_SESSION['last_failed_attempt'] = time();
                            rateLimitRecord('admin_login_fail');
                            securityLog('ADMIN_LOGIN_FAIL', 'user=' . $username);
                            usleep(800000); // slow down password-guessing bots
                            $error = "Invalid username or password credentials.";
                        }
                    }
                } else {
                    $error = "Please fill in both username and password.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Portal - SRKU Central CMS</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/images/favicon.png?v=<?php echo @filemtime(__DIR__ . '/../assets/images/favicon.png') ?: time(); ?>">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background: linear-gradient(135deg, #18183d 0%, #2a2a68 50%, #a30407 100%);">

    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 w-100 bg-white" style="max-width: 440px; box-shadow: 0 20px 45px rgba(0,0,0,0.25) !important;">
        <div class="text-center mb-4">
            <div class="p-3 bg-light rounded-3 d-inline-block mb-3 border shadow-sm">
                <img src="<?php echo BASE_URL; ?>assets/uploads/2026/07/SRK-logo.webp" alt="SRKU Logo" style="max-height: 52px; width: auto;" onerror="this.src='<?php echo BASE_URL; ?>assets/images/SRK-logo.webp'">
            </div>
            <h2 class="h4 fw-bold text-navy mb-1" style="font-family: var(--font-heading);">
                <?php
                if ($action === 'forgot') echo 'Forgot Password';
                elseif ($action === 'reset') echo 'Set New Password';
                else echo 'SRKU CMS Portal';
                ?>
            </h2>
            <p class="text-muted small mb-0">
                <?php
                if ($action === 'forgot') echo 'Reset link will be sent to ' . ADMIN_RESET_EMAIL;
                elseif ($action === 'reset') echo 'Enter your new admin password below';
                else echo 'Centralized Institutional Management Console';
                ?>
            </p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger small py-2 d-flex align-items-center gap-2">
                <i class="fas fa-exclamation-circle"></i>
                <div><?php echo sanitize($error); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success small py-2 d-flex align-items-center gap-2">
                <i class="fas fa-check-circle"></i>
                <div><?php echo sanitize($success); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($action === 'forgot'): ?>
            <form action="srku-portal-auth.php?action=forgot" method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="form_action" value="forgot">
                <div class="mb-4">
                    <label class="form-label fw-bold text-dark small">Registered Admin Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control py-2" value="<?php echo htmlspecialchars($_POST['email'] ?? ADMIN_RESET_EMAIL); ?>" placeholder="<?php echo ADMIN_RESET_EMAIL; ?>" required autofocus>
                    </div>
                    <div class="form-text small">Only <strong><?php echo ADMIN_RESET_EMAIL; ?></strong> is authorized for admin password reset.</div>
                </div>
                <button type="submit" class="btn btn-danger w-100 py-2 fw-bold shadow-sm" style="background: linear-gradient(135deg, #a30407, #d62529);">
                    <i class="fas fa-paper-plane me-1"></i> Send Password Reset Link
                </button>
                <div class="text-center mt-3">
                    <a href="srku-portal-auth.php" class="text-secondary small text-decoration-none fw-semibold">
                        <i class="fas fa-arrow-left me-1"></i> Back to Sign In
                    </a>
                </div>
            </form>

        <?php elseif ($action === 'reset'): ?>
            <?php if ($resetTokenValid): ?>
                <form action="srku-portal-auth.php?action=reset&token=<?php echo urlencode($resetToken); ?>" method="POST">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="form_action" value="reset">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($resetToken); ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                            <input type="password" name="new_password" class="form-control py-2" placeholder="Minimum 6 characters" minlength="6" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark small">Confirm New Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-check-double text-muted"></i></span>
                            <input type="password" name="confirm_password" class="form-control py-2" placeholder="Re-enter new password" minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 py-2 fw-bold shadow-sm" style="background: linear-gradient(135deg, #a30407, #d62529);">
                        <i class="fas fa-key me-1"></i> Update Password
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center">
                    <a href="srku-portal-auth.php?action=forgot" class="btn btn-outline-danger w-100 py-2 fw-semibold mb-2">
                        <i class="fas fa-redo me-1"></i> Request New Reset Link
                    </a>
                    <a href="srku-portal-auth.php" class="text-secondary small text-decoration-none fw-semibold d-inline-block mt-2">
                        <i class="fas fa-arrow-left me-1"></i> Back to Sign In
                    </a>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <form action="srku-portal-auth.php" method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="form_action" value="login">
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                        <input type="text" name="username" class="form-control py-2" placeholder="admin" required autofocus>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark small mb-0">Password</label>
                        <a href="srku-portal-auth.php?action=forgot" class="text-danger small fw-semibold text-decoration-none">Forgot Password?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                        <input type="password" name="password" class="form-control py-2" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-danger w-100 py-2 fw-bold shadow-sm mt-2" style="background: linear-gradient(135deg, #a30407, #d62529);">
                    <i class="fas fa-sign-in-alt me-1"></i> Sign In to Dashboard
                </button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-4 pt-3 border-top">
            <a href="<?php echo BASE_URL; ?>" class="text-danger fw-bold small text-decoration-none d-inline-flex align-items-center gap-1">
                <i class="fas fa-arrow-left"></i> Back to Live Website
            </a>
        </div>
    </div>

</body>
</html>

<?php
require_once __DIR__ . '/header.php';
requireAdminRole(['super_admin']);

$pdo = getDBConnection();
ensureAdminUsersSchema($pdo);
$rolesDef   = getAdminRolesDefinition();
$modulesDef = getAdminModulesDefinition();
$allModKeys = array_keys($modulesDef);
$currentUserId = (int)($_SESSION['admin_user_id'] ?? 0);

// Sanitize & whitelist posted module keys
$sanitizeModules = function ($rawMods, $role) use ($allModKeys, $rolesDef) {
    if ($role === 'super_admin') {
        return $allModKeys;
    }
    if (!is_array($rawMods)) {
        return $rolesDef[$role]['default_modules'] ?? [];
    }
    $clean = [];
    foreach ($rawMods as $mk) {
        $mk = (string)$mk;
        if (in_array($mk, $allModKeys, true)) {
            $clean[] = $mk;
        }
    }
    return array_values(array_unique($clean));
};

// Handle Create / Update / Delete User Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['user_action'] ?? '';

    if ($action === 'create_user') {
        $username = trim((string)($_POST['username'] ?? ''));
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = (string)($_POST['role'] ?? 'content_editor');
        $status   = (string)($_POST['status'] ?? 'active');
        $mods     = $sanitizeModules($_POST['modules'] ?? [], $role);

        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            setFlashMsg('danger', 'Username must be 3-50 characters (letters, numbers, dot, underscore, hyphen only).');
        } elseif ($fullName !== '' && !preg_match("/^[a-zA-Z\s\.\'-]{2,100}$/", $fullName)) {
            setFlashMsg('danger', 'Full Name must contain only alphabets and spaces.');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlashMsg('danger', 'Please enter a valid email address.');
        } elseif (!isset($rolesDef[$role])) {
            setFlashMsg('danger', 'Invalid role selected.');
        } elseif (!in_array($status, ['active', 'suspended'], true)) {
            setFlashMsg('danger', 'Invalid account status.');
        } elseif ($role !== 'super_admin' && empty($mods)) {
            setFlashMsg('danger', 'Please select at least one permitted module for this user.');
        } elseif (strlen($password) < 10 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            setFlashMsg('danger', 'Password must be at least 10 characters and include both letters and numbers.');
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
            $chk->execute([':u' => $username]);
            if ($chk->fetch()) {
                setFlashMsg('danger', 'Username "' . sanitize($username) . '" already exists.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare("INSERT INTO users (username, full_name, email, password, role, status, permitted_modules) VALUES (:u, :fn, :e, :p, :r, :s, :pm)");
                $ins->execute([
                    ':u'  => $username,
                    ':fn' => $fullName ?: $username,
                    ':e'  => $email ?: null,
                    ':p'  => $hash,
                    ':r'  => $role,
                    ':s'  => $status,
                    ':pm' => json_encode($mods),
                ]);
                securityLog('ADMIN_USER_CREATED', 'by=' . ($_SESSION['admin_user'] ?? '') . ' new_user=' . $username . ' role=' . $role);
                setFlashMsg('success', 'User "' . sanitize($username) . '" created with ' . count($mods) . ' permitted module(s).');
            }
        }
        header("Location: manage_users.php");
        exit;
    }

    if ($action === 'update_user') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $role     = (string)($_POST['role'] ?? 'content_editor');
        $status   = (string)($_POST['status'] ?? 'active');
        $newPass  = (string)($_POST['new_password'] ?? '');
        $mods     = $sanitizeModules($_POST['modules'] ?? [], $role);

        $uStmt = $pdo->prepare("SELECT id, username, role, status FROM users WHERE id = :id LIMIT 1");
        $uStmt->execute([':id' => $targetId]);
        $targetUser = $uStmt->fetch(PDO::FETCH_ASSOC);

        if (!$targetUser) {
            setFlashMsg('danger', 'User not found.');
        } elseif ($fullName !== '' && !preg_match("/^[a-zA-Z\s\.\'-]{2,100}$/", $fullName)) {
            setFlashMsg('danger', 'Full Name must contain only alphabets and spaces.');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlashMsg('danger', 'Please enter a valid email address.');
        } elseif (!isset($rolesDef[$role])) {
            setFlashMsg('danger', 'Invalid role selected.');
        } elseif (!in_array($status, ['active', 'suspended'], true)) {
            setFlashMsg('danger', 'Invalid account status.');
        } elseif ($role !== 'super_admin' && empty($mods)) {
            setFlashMsg('danger', 'Please select at least one permitted module for this user.');
        } elseif ($targetId === $currentUserId && ($status !== 'active' || $role !== 'super_admin')) {
            setFlashMsg('danger', 'You cannot suspend or downgrade your own active Super Admin account.');
        } elseif ($targetUser['username'] === 'admin' && ($status !== 'active' || $role !== 'super_admin')) {
            setFlashMsg('danger', 'The primary "admin" account must remain an active Super Admin.');
        } elseif ($newPass !== '' && (strlen($newPass) < 10 || !preg_match('/[A-Za-z]/', $newPass) || !preg_match('/[0-9]/', $newPass))) {
            setFlashMsg('danger', 'New password must be at least 10 characters and include both letters and numbers.');
        } else {
            if ($newPass !== '') {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET full_name = :fn, email = :e, role = :r, status = :s, permitted_modules = :pm, password = :p WHERE id = :id");
                $upd->execute([
                    ':fn' => $fullName ?: $targetUser['username'],
                    ':e'  => $email ?: null,
                    ':r'  => $role,
                    ':s'  => $status,
                    ':pm' => json_encode($mods),
                    ':p'  => $hash,
                    ':id' => $targetId,
                ]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET full_name = :fn, email = :e, role = :r, status = :s, permitted_modules = :pm WHERE id = :id");
                $upd->execute([
                    ':fn' => $fullName ?: $targetUser['username'],
                    ':e'  => $email ?: null,
                    ':r'  => $role,
                    ':s'  => $status,
                    ':pm' => json_encode($mods),
                    ':id' => $targetId,
                ]);
            }
            securityLog('ADMIN_USER_UPDATED', 'by=' . ($_SESSION['admin_user'] ?? '') . ' target=' . $targetUser['username'] . ' role=' . $role . ' status=' . $status);
            setFlashMsg('success', 'User "' . sanitize($targetUser['username']) . '" updated successfully.');
        }
        header("Location: manage_users.php");
        exit;
    }

    if ($action === 'delete_user') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $uStmt = $pdo->prepare("SELECT id, username FROM users WHERE id = :id LIMIT 1");
        $uStmt->execute([':id' => $targetId]);
        $targetUser = $uStmt->fetch(PDO::FETCH_ASSOC);

        if (!$targetUser) {
            setFlashMsg('danger', 'User not found.');
        } elseif ($targetId === $currentUserId) {
            setFlashMsg('danger', 'You cannot delete your own logged-in account.');
        } elseif ($targetUser['username'] === 'admin') {
            setFlashMsg('danger', 'The primary "admin" account cannot be deleted.');
        } else {
            $del = $pdo->prepare("DELETE FROM users WHERE id = :id");
            $del->execute([':id' => $targetId]);
            securityLog('ADMIN_USER_DELETED', 'by=' . ($_SESSION['admin_user'] ?? '') . ' deleted=' . $targetUser['username']);
            setFlashMsg('success', 'User "' . sanitize($targetUser['username']) . '" deleted.');
        }
        header("Location: manage_users.php");
        exit;
    }
}

$usersList = $pdo->query("SELECT id, username, full_name, email, role, status, permitted_modules, last_login_at, last_login_ip, created_at FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Check if editing an existing user via ?edit=ID
$editUser = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($usersList as $uRow) {
        if ((int)$uRow['id'] === $editId) {
            $editUser = $uRow;
            break;
        }
    }
}

$formRole = $editUser ? ($editUser['role'] ?: 'content_editor') : 'content_editor';
$formMods = $editUser && !empty($editUser['permitted_modules'])
    ? (json_decode($editUser['permitted_modules'], true) ?: [])
    : ($rolesDef[$formRole]['default_modules'] ?? []);
if ($formRole === 'super_admin') {
    $formMods = $allModKeys;
}
?>

<style>
    .module-perm-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
    }
    .module-perm-card:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .module-perm-card.is-checked {
        border-color: #0d6efd;
        background: #f0f7ff;
        box-shadow: 0 2px 8px rgba(13, 110, 253, 0.08);
    }
    .module-perm-key {
        font-size: 0.72rem;
        color: #64748b;
        font-family: monospace;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1"><i class="fas fa-users-cog text-danger me-2"></i>User Management &amp; Module Access Control</h4>
        <p class="text-muted small mb-0">Create and manage admin sub-users with scoped role-based &amp; per-module permissions (SQLi-protected).</p>
    </div>
    <?php if ($editUser): ?>
        <a href="manage_users.php" class="btn btn-sm btn-outline-secondary fw-semibold">
            <i class="fas fa-plus me-1"></i> Create New User Instead
        </a>
    <?php endif; ?>
</div>

<!-- Create / Edit Admin User Form -->
<form action="manage_users.php" method="POST" class="mb-5">
    <?php echo csrfField(); ?>
    <input type="hidden" name="user_action" value="<?php echo $editUser ? 'update_user' : 'create_user'; ?>">
    <?php if ($editUser): ?>
        <input type="hidden" name="user_id" value="<?php echo (int)$editUser['id']; ?>">
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h5 class="fw-bold text-navy mb-0">
                <i class="fas <?php echo $editUser ? 'fa-user-edit text-primary' : 'fa-user-plus text-danger'; ?> me-2"></i>
                <?php echo $editUser ? 'Edit Admin User: @' . sanitize($editUser['username']) : 'Create New Admin Sub-User'; ?>
            </h5>
            <?php if ($editUser): ?>
                <a href="manage_users.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <!-- Left Column: Account Credentials -->
            <div class="col-12 col-lg-6">
                <div class="p-3 bg-light rounded-4 border h-100">
                    <h6 class="fw-bold text-navy mb-3">Account Credentials</h6>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name *</label>
                        <input type="text" name="full_name" class="form-control form-control-sm" placeholder="e.g. Dr. Rajesh Sharma" value="<?php echo $editUser ? sanitize($editUser['full_name']) : ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username *</label>
                        <input type="text" name="username" class="form-control form-control-sm" placeholder="e.g. admissions_desk" pattern="[a-zA-Z0-9._-]{3,50}" value="<?php echo $editUser ? sanitize($editUser['username']) : ''; ?>" <?php echo $editUser ? 'readonly disabled' : 'required'; ?>>
                        <small class="text-muted" style="font-size:0.72rem;">Used for login. Letters, numbers, dots, underscores, and hyphens (3–50 chars).</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" class="form-control form-control-sm" placeholder="e.g. admissions@srku.edu.in" value="<?php echo $editUser ? sanitize($editUser['email']) : ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold"><?php echo $editUser ? 'Reset Password (Optional)' : 'Password *'; ?></label>
                        <input type="password" name="<?php echo $editUser ? 'new_password' : 'password'; ?>" class="form-control form-control-sm" minlength="10" placeholder="<?php echo $editUser ? 'Leave blank to keep existing password' : 'Min 10 characters (letters + numbers)'; ?>" <?php echo $editUser ? '' : 'required'; ?>>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">Account Status *</label>
                        <select name="status" class="form-select form-select-sm" required>
                            <option value="active" <?php echo (!$editUser || ($editUser['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active (Can Log In)</option>
                            <option value="suspended" <?php echo ($editUser && ($editUser['status'] ?? 'active') === 'suspended') ? 'selected' : ''; ?>>Suspended (Session Terminated)</option>
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size:0.72rem;">If suspended, the user's active session is immediately terminated on next click.</small>
                    </div>
                </div>
            </div>

            <!-- Right Column: Role & Preset Category -->
            <div class="col-12 col-lg-6">
                <div class="p-3 bg-light rounded-4 border h-100">
                    <h6 class="fw-bold text-navy mb-3">Role &amp; Preset Category</h6>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Assigned Role Preset *</label>
                        <select name="role" id="rolePresetSelect" class="form-select form-select-sm" onchange="applyRolePreset(this.value)" required>
                            <?php foreach ($rolesDef as $rKey => $rInfo): ?>
                                <option value="<?php echo sanitize($rKey); ?>" <?php echo $formRole === $rKey ? 'selected' : ''; ?>>
                                    <?php echo sanitize($rInfo['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="p-3 bg-white rounded-3 border border-dashed mb-3" id="rolePresetInfoBox">
                        <span class="badge <?php echo $rolesDef[$formRole]['badge']; ?> rounded-pill mb-2" id="rolePresetBadge"><?php echo sanitize($rolesDef[$formRole]['label']); ?></span>
                        <p class="small text-muted mb-0" id="rolePresetDesc"><?php echo sanitize($rolesDef[$formRole]['desc']); ?></p>
                    </div>

                    <div class="alert alert-info small mb-0 py-2 px-3">
                        <i class="fas fa-info-circle me-1"></i>
                        Selecting a preset role automatically pre-checks the appropriate website modules below. You can also customize module checkboxes directly.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Permitted Modules & Website Sections -->
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
            <div>
                <h5 class="fw-bold text-navy mb-0">Permitted Modules &amp; Website Sections</h5>
                <small class="text-muted">Users will ONLY see and access the modules checked below in their sidebar and pages.</small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAllModules(true)"><i class="far fa-check-square me-1"></i> Select All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAllModules(false)"><i class="far fa-square me-1"></i> Deselect All</button>
            </div>
        </div>

        <div class="row g-3 mb-4" id="modulesCheckboxGrid">
            <?php foreach ($modulesDef as $mKey => $mInfo):
                $isChecked = in_array($mKey, $formMods, true);
            ?>
            <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                <label class="module-perm-card d-flex align-items-start gap-2 h-100 <?php echo $isChecked ? 'is-checked' : ''; ?>">
                    <input type="checkbox" name="modules[]" value="<?php echo sanitize($mKey); ?>" class="form-check-input mt-1 flex-shrink-0 mod-checkbox" <?php echo $isChecked ? 'checked' : ''; ?> onchange="syncCardHighlight(this)">
                    <div>
                        <div class="fw-semibold small text-navy">
                            <i class="<?php echo sanitize($mInfo['icon']); ?> me-1"></i>
                            <?php echo sanitize($mInfo['label']); ?>
                        </div>
                        <div class="module-perm-key">Key: <?php echo sanitize($mKey); ?></div>
                    </div>
                </label>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <button type="submit" class="btn btn-danger fw-bold px-4 py-2 shadow-sm">
                <i class="fas fa-save me-1"></i> <?php echo $editUser ? 'Save & Update User' : 'Save & Create User'; ?>
            </button>
            <?php if ($editUser): ?>
                <a href="manage_users.php" class="btn btn-outline-secondary px-4">Cancel</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Registered Admin Accounts Table -->
<div class="card border-0 shadow-sm rounded-4 p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-navy mb-0"><i class="fas fa-users text-primary me-2"></i>Registered Admin Accounts</h5>
        <span class="badge bg-light text-dark border"><?php echo count($usersList); ?> Users</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Permitted Modules</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usersList as $u):
                    $rKey = $u['role'] ?: 'super_admin';
                    $rMeta = $rolesDef[$rKey] ?? ['label' => $rKey, 'badge' => 'bg-secondary text-white'];
                    $isActive = ($u['status'] ?? 'active') === 'active';
                    $uMods = !empty($u['permitted_modules']) ? (json_decode($u['permitted_modules'], true) ?: []) : ($rMeta['default_modules'] ?? []);
                ?>
                <tr>
                    <td>
                        <div class="fw-bold text-navy"><?php echo sanitize($u['full_name'] ?: $u['username']); ?></div>
                        <div class="text-muted" style="font-size:0.75rem;">
                            @<?php echo sanitize($u['username']); ?>
                            <?php if (!empty($u['email'])): ?> &bull; <?php echo sanitize($u['email']); ?><?php endif; ?>
                        </div>
                    </td>
                    <td><span class="badge <?php echo $rMeta['badge']; ?> rounded-pill"><?php echo sanitize($rMeta['label']); ?></span></td>
                    <td>
                        <?php if ($rKey === 'super_admin'): ?>
                            <span class="badge bg-dark-subtle text-dark border">All Modules (<?php echo count($allModKeys); ?>)</span>
                        <?php else: ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?php echo count($uMods); ?> Modules</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isActive): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                        <?php else: ?>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Suspended</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted" style="font-size:0.75rem;">
                        <?php echo !empty($u['last_login_at']) ? sanitize($u['last_login_at']) : 'Never'; ?>
                        <?php if (!empty($u['last_login_ip'])): ?><br>IP: <?php echo sanitize($u['last_login_ip']); ?><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="action-btn-group">
                            <a href="manage_users.php?edit=<?php echo (int)$u['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit User &amp; Permissions">
                                <i class="fas fa-pen"></i>
                            </a>
                            <?php if ((int)$u['id'] !== $currentUserId && $u['username'] !== 'admin'): ?>
                            <form action="manage_users.php" method="POST" class="d-inline" onsubmit="return confirm('Delete user @<?php echo sanitize($u['username']); ?>?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="user_action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User"><i class="fas fa-trash-alt"></i></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const srkuRolesPresets = <?php echo json_encode($rolesDef); ?>;

function syncCardHighlight(cb) {
    const card = cb.closest('.module-perm-card');
    if (card) {
        card.classList.toggle('is-checked', cb.checked);
    }
}

function toggleAllModules(checked) {
    document.querySelectorAll('.mod-checkbox').forEach(cb => {
        cb.checked = checked;
        syncCardHighlight(cb);
    });
}

function applyRolePreset(roleKey) {
    const info = srkuRolesPresets[roleKey];
    if (!info) return;
    const badge = document.getElementById('rolePresetBadge');
    const desc  = document.getElementById('rolePresetDesc');
    if (badge) {
        badge.className = 'badge ' + info.badge + ' rounded-pill mb-2';
        badge.textContent = info.label;
    }
    if (desc) {
        desc.textContent = info.desc;
    }
    const defaults = info.default_modules || [];
    document.querySelectorAll('.mod-checkbox').forEach(cb => {
        cb.checked = defaults.includes(cb.value);
        syncCardHighlight(cb);
    });
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>

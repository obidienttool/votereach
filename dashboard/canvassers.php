<?php
/**
 * VoteReach NG
 * File: dashboard/canvassers.php
 * Purpose: Admin interface to manage canvassers and rewards
 * Last Updated: 2026-03-09
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/settings_helper.php';
require_once __DIR__ . '/../includes/rewards_helper.php';

// Require admin role
requireRole(['admin', 'superadmin']);

$app_name = getSetting('app_name', 'VoteReach NG');
$primary_color = getSetting('primary_color', '#16a34a');
$states = require __DIR__ . '/../data/states.php';

$message = getFlash();

// Handle Account Creation
if (isset($_POST['create_user'])) {
    try {
        if (!verifyCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Invalid token.");
        
        $name = sanitizeInput($_POST['full_name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? 'canvasser');
        $state_id = (int)($_POST['state_id'] ?? 0);
        $password = sanitizeInput($_POST['password'] ?? '');
        
        if (!$email || empty($name) || empty($password)) throw new Exception("Missing required fields.");
        
        $refCode = ($role === 'canvasser') ? generateReferralCode($state_id) : 'ADM-' . bin2hex(random_bytes(2));
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, state_id, referral_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $hash, $role, $state_id ?: null, $refCode]);
        
        logActivity('user_created', "Created $role: $email");
        setFlash('success', "Account created for $name! Role: $role");
        header('Location: canvassers.php');
        exit;
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

// Handle Account Edit
if (isset($_POST['edit_user'])) {
    try {
        if (!verifyCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Invalid token.");
        
        $uid = (int)$_POST['user_id'];
        $name = sanitizeInput($_POST['full_name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? 'canvasser');
        $state_id = (int)($_POST['state_id'] ?? 0);
        $password = $_POST['password'] ?? '';
        
        if (!$email || empty($name)) throw new Exception("Name and Email are required.");
        
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, state_id = ?, password_hash = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $role, $state_id ?: null, $hash, $uid]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, state_id = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $role, $state_id ?: null, $uid]);
        }
        
        logActivity('user_updated', "Updated user ID: $uid");
        setFlash('success', "User $name updated successfully!");
        header('Location: canvassers.php');
        exit;
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

// Handle Account Delete
if (isset($_POST['delete_user'])) {
    try {
        if (!verifyCSRF($_POST['csrf_token'] ?? '')) throw new Exception("Invalid token.");
        
        $uid = (int)$_POST['user_id'];
        if ($uid === $_SESSION['user_id']) throw new Exception("You cannot delete your own account.");
        
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        
        logActivity('user_deleted', "Deleted user ID: $uid");
        setFlash('success', "User deleted successfully.");
        header('Location: canvassers.php');
        exit;
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

// Handle Reward
if (isset($_POST['award_reward'])) {
    try {
        $cid = (int)$_POST['canvasser_id'];
        $type = sanitizeInput($_POST['reward_type'] ?? 'Bonus');
        $desc = sanitizeInput($_POST['description'] ?? '');
        $amt = (float)$_POST['amount'];
        
        $stmt = $pdo->prepare("INSERT INTO canvasser_rewards (canvasser_id, reward_type, description, amount, awarded_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$cid, $type, $desc, $amt, $_SESSION['user_id']]);
        
        logActivity('reward_awarded', "Awarded $cid: $type Amount: $amt");
        setFlash('success', "Reward awarded successfully!");
        header('Location: canvassers.php');
        exit;
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
}

// Fetch all staff members (Admins and Canvassers)
$stmt = $pdo->query("SELECT u.*, s.name as state_name, 
    (SELECT COUNT(*) FROM voters WHERE canvasser_id = u.id) as total_regs, 
    (SELECT COUNT(*) FROM voters WHERE canvasser_id = u.id AND MONTH(created_at) = MONTH(CURRENT_DATE())) as month_regs
    FROM users u 
    LEFT JOIN states s ON u.state_id = s.id 
    WHERE u.role != 'superadmin' OR u.id = " . (int)$_SESSION['user_id'] . "
    ORDER BY FIELD(u.role, 'superadmin', 'admin', 'canvasser'), total_regs DESC");
$canvassers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Canvassers | <?= htmlspecialchars($app_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .modal { display: none; }
        .modal.active { display: flex; }
    </style>
</head>
<body class="bg-gray-50 pb-20 md:pb-0 md:pl-64 font-sans text-gray-900">

    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="p-4 md:p-8">
        
        <?php if ($message): ?>
            <div class="<?= $message['type'] === 'success' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' ?> p-4 rounded-xl mb-6 flex justify-between items-center shadow-sm">
                <span><?= htmlspecialchars($message['message']) ?></span>
                <button onclick="this.parentElement.remove()" class="opacity-50"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
            <div>
                <h2 class="text-2xl font-extrabold text-gray-900">Team Management</h2>
                <p class="text-gray-500 text-sm">Monitor activity, manage roles, and issue rewards.</p>
            </div>
            <button onclick="toggleModal('createModal')" class="bg-primary text-white px-6 py-3 rounded-xl font-bold shadow-lg shadow-green-100 hover:opacity-90 transition flex items-center justify-center" style="background-color: <?= $primary_color ?>;">
                <i class="fas fa-user-plus mr-2"></i> Add Team Member
            </button>
        </div>

        <!-- Canvassers Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-black tracking-widest">
                        <tr>
                            <th class="px-6 py-4">User</th>
                            <th class="px-6 py-4">Role</th>
                            <th class="px-6 py-4">State</th>
                            <th class="px-6 py-4">Total Regs</th>
                            <th class="px-6 py-4">Earnings</th>
                            <th class="px-6 py-4">Ref Code</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($canvassers as $c): ?>
                        <tr class="hover:bg-gray-50 transition <?= $c['id'] == $_SESSION['user_id'] ? 'bg-blue-50/30' : '' ?>">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold mr-3 <?= $c['role'] === 'admin' ? 'bg-blue-100 text-blue-700' : ($c['role'] === 'superadmin' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700') ?>">
                                        <?= substr($c['full_name'], 0, 1) ?>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-900"><?= htmlspecialchars($c['full_name']) ?> <?= $c['id'] == $_SESSION['user_id'] ? '<span class="text-[10px] bg-blue-100 text-blue-600 px-1.5 py-0.5 rounded ml-1">YOU</span>' : '' ?></p>
                                        <p class="text-xs text-gray-400"><?= htmlspecialchars($c['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-[10px] font-black uppercase tracking-tighter px-2 py-1 rounded-md <?= $c['role'] === 'admin' ? 'bg-blue-50 text-blue-600' : ($c['role'] === 'superadmin' ? 'bg-purple-50 text-purple-600' : 'bg-green-50 text-green-600') ?>">
                                    <?= $c['role'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-500"><?= htmlspecialchars($c['state_name'] ?? 'National') ?></td>
                            <td class="px-6 py-4 font-black"><?= number_format($c['total_regs']) ?></td>
                            <td class="px-6 py-4 font-bold text-amber-600">
                                <?php 
                                    if ($c['role'] === 'canvasser') {
                                        $rewards = calculateCanvasserEarnings((int)$c['id']);
                                        echo '₦' . number_format($rewards['total']);
                                    } else {
                                        echo '-';
                                    }
                                ?>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-green-600 font-bold"><?= $c['referral_code'] ?></td>
                            <td class="px-6 py-4 text-right space-x-1">
                                <?php if ($c['role'] === 'canvasser'): ?>
                                <button onclick="openRewardModal(<?= $c['id'] ?>, '<?= addslashes($c['full_name']) ?>')" class="text-amber-600 hover:bg-amber-50 p-2 rounded-lg transition" title="Award Reward">
                                    <i class="fas fa-medal"></i>
                                </button>
                                <?php endif; ?>
                                <button onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)" class="text-blue-600 hover:bg-blue-50 p-2 rounded-lg transition" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($c['id'] != $_SESSION['user_id']): ?>
                                <button onclick="openDeleteModal(<?= $c['id'] ?>, '<?= addslashes($c['full_name']) ?>')" class="text-red-600 hover:bg-red-50 p-2 rounded-lg transition" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Create Modal -->
    <div id="createModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-[60] p-4 items-center justify-center">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
            <div class="p-6 border-b flex justify-between items-center bg-gray-900 text-white">
                <h3 class="font-bold text-xl">Add Team Member</h3>
                <button onclick="toggleModal('createModal')" class="text-white opacity-70"><i class="fas fa-times"></i></button>
            </div>
            <form action="canvassers.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="create_user" value="1">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Full Name</label>
                        <input type="text" name="full_name" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Role</label>
                        <select name="role" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                            <option value="canvasser">Canvasser</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Email Address</label>
                    <input type="email" name="email" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Phone Number</label>
                    <input type="tel" name="phone" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Assigned State (Optional)</label>
                    <select name="state_id" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                        <option value="">National / None</option>
                        <?php foreach ($states as $id => $s): ?>
                            <option value="<?= $id ?>"><?= $s['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Login Password</label>
                    <input type="password" name="password" required placeholder="Set initial password" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                </div>
                <button type="submit" class="w-full bg-gray-900 text-white p-4 rounded-xl font-bold mt-4 shadow-lg hover:bg-black transition">Create Account</button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-[60] p-4 items-center justify-center">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
            <div class="p-6 border-b flex justify-between items-center bg-blue-600 text-white">
                <h3 class="font-bold text-xl">Edit User</h3>
                <button onclick="toggleModal('editModal')" class="text-white opacity-70"><i class="fas fa-times"></i></button>
            </div>
            <form action="canvassers.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="edit_user" value="1">
                <input type="hidden" name="user_id" id="edit_uid">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Full Name</label>
                        <input type="text" name="full_name" id="edit_name" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Role</label>
                        <select name="role" id="edit_role" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                            <option value="canvasser">Canvasser</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Email Address</label>
                    <input type="email" name="email" id="edit_email" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Phone Number</label>
                    <input type="tel" name="phone" id="edit_phone" required class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Assigned State</label>
                    <select name="state_id" id="edit_state" class="w-full border rounded-xl p-3 focus:ring-2 focus:ring-green-500">
                        <option value="">National / None</option>
                        <?php foreach ($states as $id => $s): ?>
                            <option value="<?= $id ?>"><?= $s['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bg-blue-50 p-4 rounded-xl">
                    <label class="block text-xs font-black text-blue-600 uppercase tracking-widest mb-1">Change Password</label>
                    <input type="password" name="password" placeholder="Leave blank to keep current" class="w-full border border-blue-100 rounded-xl p-3 focus:ring-2 focus:ring-blue-500">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white p-4 rounded-xl font-bold mt-4 shadow-lg hover:bg-blue-700 transition">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-[60] p-4 items-center justify-center">
        <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl overflow-hidden">
            <div class="p-8 text-center">
                <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Delete User?</h3>
                <p class="text-gray-500 text-sm mb-6">Are you sure you want to delete <span id="del_name" class="font-bold text-gray-900"></span>? This action cannot be undone.</p>
                <form action="canvassers.php" method="POST" class="flex space-x-3">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                    <input type="hidden" name="delete_user" value="1">
                    <input type="hidden" name="user_id" id="del_uid">
                    <button type="button" onclick="toggleModal('deleteModal')" class="flex-1 px-4 py-3 rounded-xl border border-gray-200 font-bold text-gray-400 hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" class="flex-1 px-4 py-3 rounded-xl bg-red-600 text-white font-bold hover:bg-red-700 transition shadow-lg shadow-red-100">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Reward Modal -->
    <div id="rewardModal" class="modal fixed inset-0 bg-black bg-opacity-50 z-[60] p-4 items-center justify-center">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
            <div class="p-6 border-b flex justify-between items-center bg-amber-500 text-white">
                <h3 class="font-bold text-xl">Issue Reward</h3>
                <button onclick="toggleModal('rewardModal')" class="text-white opacity-70"><i class="fas fa-times"></i></button>
            </div>
            <form action="canvassers.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="award_reward" value="1">
                <input type="hidden" name="canvasser_id" id="rw_id">
                <p class="text-sm font-bold text-gray-600">Rewarding: <span id="rw_name" class="text-amber-600"></span></p>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Reward Type</label>
                    <select name="reward_type" class="w-full border rounded-xl p-3">
                        <option>Monthly Bonus</option>
                        <option>Top Performer Prize</option>
                        <option>Airtime Reward</option>
                        <option>Achievement Badge</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Amount (NGN)</label>
                    <input type="number" name="amount" placeholder="0.00" class="w-full border rounded-xl p-3">
                </div>
                <div>
                    <label class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-1">Description / Note</label>
                    <textarea name="description" class="w-full border rounded-xl p-3 h-24" placeholder="Great job exceeding target..."></textarea>
                </div>
                <button type="submit" class="w-full bg-amber-500 text-white p-4 rounded-xl font-bold mt-4 shadow-lg shadow-amber-100">Send Reward</button>
            </form>
        </div>
    </div>

    <!-- Mobile Nav (Same as admin.php) -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 flex md:hidden z-50">
        <a href="admin.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-chart-pie text-xl mb-1"></i> OVERVIEW
        </a>
        <a href="canvassers.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-green-600">
            <i class="fas fa-users text-xl mb-1"></i> TEAM
        </a>
        <a href="voters.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-id-card text-xl mb-1"></i> VOTERS
        </a>
        <a href="settings.php" class="flex-1 flex flex-col items-center py-3 text-[10px] font-bold text-gray-400">
            <i class="fas fa-cog text-xl mb-1"></i> SETTINGS
        </a>
    </nav>

    <script>
        function toggleModal(id) {
            document.getElementById(id).classList.toggle('active');
        }
        function openRewardModal(id, name) {
            document.getElementById('rw_id').value = id;
            document.getElementById('rw_name').textContent = name;
            toggleModal('rewardModal');
        }
        function openEditModal(user) {
            document.getElementById('edit_uid').value = user.id;
            document.getElementById('edit_name').value = user.full_name;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_phone').value = user.phone;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_state').value = user.state_id || "";
            toggleModal('editModal');
        }
        function openDeleteModal(id, name) {
            document.getElementById('del_uid').value = id;
            document.getElementById('del_name').textContent = name;
            toggleModal('deleteModal');
        }
    </script>
    <?php include __DIR__ . '/../includes/mobile_nav.php'; ?>
</body>
</html>

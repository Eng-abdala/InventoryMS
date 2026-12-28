<?php
include '../includes/auth_check.php';
include '../config/db.php';
if (($_SESSION['user_type'] ?? '') !== 'admin') { http_response_code(403); exit('Access denied. Administrators only.'); }
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    if (!$id || $id < 1) $message = 'Select a valid user.';
    elseif ($id === (int)$_SESSION['user_id']) $message = 'You cannot delete or change your own account here.';
    elseif ($action === 'delete') {
        $q = mysqli_prepare($conn, "DELETE FROM users WHERE id=? AND user_type<>'admin'");
        mysqli_stmt_bind_param($q, 'i', $id);
        mysqli_stmt_execute($q);
        $message = mysqli_stmt_affected_rows($q) ? 'User deleted.' : 'User not found or administrator accounts cannot be deleted here.';
    }
}
$users = mysqli_query($conn, "SELECT id,first_name,last_name,username,email,user_type,status,created_at FROM users ORDER BY id DESC");
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manage users</title><script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script></head><body>
<?php $pageTitle='Users';$pageSubtitle='Administrator account management';include '../includes/sidebar.php'; ?>
<main class="mx-auto max-w-6xl"><div class="mb-6 flex items-end justify-between gap-4"><div><h1 class="text-2xl font-bold text-slate-900">Users</h1><p class="mt-1 text-sm text-slate-500">Create accounts, update details, or remove staff accounts.</p></div><a href="user_form.php" class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">+ Add user</a></div><?php if($message){?><p class="mb-4 rounded-xl bg-blue-50 p-4 text-sm text-blue-800"><?=htmlspecialchars($message)?></p><?php }?><div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"><table class="w-full text-left"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="p-4">Name</th><th class="p-4">Username</th><th class="p-4">Email</th><th class="p-4">Role</th><th class="p-4">Status</th><th class="p-4">Actions</th></tr></thead><tbody><?php while($u=mysqli_fetch_assoc($users)){?><tr class="border-t border-slate-100 hover:bg-slate-50"><td class="p-4 font-semibold text-slate-800"><?=htmlspecialchars($u['first_name'].' '.$u['last_name'])?></td><td class="p-4"><?=htmlspecialchars($u['username'])?></td><td class="p-4"><?=htmlspecialchars($u['email']??'')?></td><td class="p-4"><?=htmlspecialchars(ucfirst($u['user_type']))?></td><td class="p-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?=$u['status']==='active'?'bg-emerald-100 text-emerald-700':'bg-slate-100 text-slate-600'?>"><?=htmlspecialchars(ucfirst($u['status']))?></span></td><td class="whitespace-nowrap p-4"><a class="rounded-lg px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50" href="user_form.php?id=<?=$u['id']?>">Edit</a><?php if($u['id']!=$_SESSION['user_id']&&$u['user_type']!=='admin'){?><form class="inline" method="post" onsubmit="return confirm('Delete this user?')"><input type="hidden" name="id" value="<?=$u['id']?>"><input type="hidden" name="action" value="delete"><button class="rounded-lg px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Delete</button></form><?php }?></td></tr><?php }?></tbody></table></div></main></body></html>

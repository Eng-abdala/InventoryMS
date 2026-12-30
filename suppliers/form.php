<?php
include '../includes/auth_check.php';
include '../config/db.php';
$id=(int)($_GET['id']??0);$edit=$id>0;
$s=['supplier_name'=>'','phone'=>'','email'=>'','address'=>''];
if($edit){$q=mysqli_prepare($conn,"SELECT * FROM suppliers WHERE id=?");mysqli_stmt_bind_param($q,'i',$id);mysqli_stmt_execute($q);$found=mysqli_fetch_assoc(mysqli_stmt_get_result($q));if(!$found){header('Location: index.php');exit;}$s=array_merge($s,$found);}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $s=['supplier_name'=>trim($_POST['supplier_name']??''),'phone'=>trim($_POST['phone']??''),'email'=>trim($_POST['email']??''),'address'=>trim($_POST['address']??'')];
    $digits=preg_replace('/\D/','',$s['phone']);
    if($s['supplier_name']==='')$error='Supplier name is required.';
    elseif(strlen($s['supplier_name'])<3)$error='Supplier name must be at least 3 characters.';
    elseif(strlen($s['supplier_name'])>100)$error='Supplier name must be 100 characters or fewer.';
    elseif(strlen($s['phone'])>20||!preg_match('/^[0-9+()\-\s]+$/',$s['phone'])||strlen($digits)<7)$error='Enter a phone number with at least 7 digits.';
    elseif(strlen($s['email'])>100||!preg_match('/^[A-Za-z][A-Za-z0-9._%+-]*@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/',$s['email'])||!filter_var($s['email'],FILTER_VALIDATE_EMAIL))$error='Enter a valid email address that starts with a letter.';
    elseif(strlen($s['address'])>255)$error='Address must be 255 characters or fewer.';
    else{if($edit){$q=mysqli_prepare($conn,"UPDATE suppliers SET supplier_name=?,phone=?,email=?,address=? WHERE id=?");mysqli_stmt_bind_param($q,'ssssi',$s['supplier_name'],$s['phone'],$s['email'],$s['address'],$id);}else{$q=mysqli_prepare($conn,"INSERT INTO suppliers(supplier_name,phone,email,address) VALUES(?,?,?,?)");mysqli_stmt_bind_param($q,'ssss',$s['supplier_name'],$s['phone'],$s['email'],$s['address']);}if(mysqli_stmt_execute($q)){header('Location: index.php');exit;}$error='Could not save supplier.';}
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Supplier</title><script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script></head><body class="bg-gray-100 p-6">
<?php include '../includes/sidebar.php'; ?>
<main class="mx-auto max-w-2xl"><section class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm"><h1 class="mb-1 text-2xl font-bold text-slate-900"><?=$edit?'Edit':'Add'?> supplier</h1><p class="mb-6 text-sm text-slate-500">Supplier contact information.</p><?php if($error)echo '<p class="mb-3 rounded-lg bg-rose-50 p-3 text-rose-700">'.htmlspecialchars($error).'</p>';?><form method="post" class="space-y-4"><label class="block text-sm font-medium text-slate-700">Supplier name<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" name="supplier_name" minlength="3" maxlength="100" value="<?=htmlspecialchars($s['supplier_name']??'')?>" required></label><label class="block text-sm font-medium text-slate-700">Phone<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" type="tel" name="phone" maxlength="20" value="<?=htmlspecialchars($s['phone']??'')?>" required></label><label class="block text-sm font-medium text-slate-700">Email<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" type="email" name="email" maxlength="100" pattern="[A-Za-z][A-Za-z0-9._%+-]*@.*" value="<?=htmlspecialchars($s['email']??'')?>" required></label><label class="block text-sm font-medium text-slate-700">Address<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" name="address" maxlength="255" value="<?=htmlspecialchars($s['address']??'')?>"></label><div class="flex gap-3"><button class="rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white">Save supplier</button><a class="rounded-xl bg-slate-100 px-5 py-3 font-semibold text-slate-700" href="index.php">Cancel</a></div></form></section></main></body></html>

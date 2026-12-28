<?php
include '../includes/auth_check.php';
include '../config/db.php';
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { header('Location: index.php'); exit; }
$q = mysqli_prepare($conn, "SELECT id,customer_name,total_amount,amount_paid,balance_due,payment_status FROM sales WHERE id=?");
mysqli_stmt_bind_param($q, 'i', $id); mysqli_stmt_execute($q); $sale = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
if (!$sale) { header('Location: index.php'); exit; }
$error = '';
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentText = trim($_POST['payment'] ?? '');
    $payment = filter_var($paymentText, FILTER_VALIDATE_FLOAT);
    if (!preg_match('/^\\d{1,8}(?:\\.\\d{1,2})?$/', $paymentText) || $payment === false || !is_finite((float)$payment) || $payment <= 0) {
        $error = 'Enter a payment greater than zero.';
    } else {
        $payment = round((float)$payment, 2);
        if ($payment > (float)$sale['balance_due']) {
            $error = 'Payment cannot be greater than the remaining balance.';
        } else {
            $paid = round((float)$sale['amount_paid'] + $payment, 2);
            $due = round((float)$sale['balance_due'] - $payment, 2);
            $status = $due <= 0 ? 'paid' : 'partial';
            $q = mysqli_prepare($conn, "UPDATE sales SET amount_paid=?,balance_due=?,payment_status=? WHERE id=? AND balance_due>=?");
            mysqli_stmt_bind_param($q, 'ddsid', $paid, $due, $status, $id, $payment);
            if (mysqli_stmt_execute($q) && mysqli_stmt_affected_rows($q) === 1) {
                if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['ok'=>true,'paid'=>$paid,'due'=>$due,'status'=>$status]); exit; }
                header('Location: index.php');
                exit;
            }
            $error = 'Payment could not be saved. Refresh the page and check the remaining balance.';
        }
    }
}
if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(422); header('Content-Type: application/json'); echo json_encode(['ok'=>false,'message'=>$error]); exit; }
?>
<!doctype html><html><head><meta charset="utf-8"><title>Receive payment</title><script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script></head><body class="bg-gray-100 p-6">
<?php include '../includes/sidebar.php'; ?>
<main class="mx-auto max-w-xl"><section class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm"><h1 class="mb-1 text-2xl font-bold text-slate-900">Receive payment</h1><p id="paymentBalance" class="mb-6 text-sm text-slate-500">Sale #<?=$sale['id']?> for <?=htmlspecialchars($sale['customer_name']?:'Walk-in customer')?> · current balance $<?=number_format($sale['balance_due'],2)?></p><p id="paymentMessage" class="mb-4 hidden rounded-lg p-3 text-sm"></p><?php if($error)echo '<p class="mb-4 rounded-lg bg-rose-50 p-3 text-rose-700">'.htmlspecialchars($error).'</p>';?><form method="post" id="paymentForm" class="space-y-4"><input type="hidden" name="id" value="<?=$sale['id']?>"><label class="block text-sm font-medium text-slate-700">Payment amount<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" type="number" name="payment" min="0.01" max="<?=$sale['balance_due']?>" step="0.01" required></label><div class="flex gap-3"><button class="rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white">Save payment</button><a class="rounded-xl bg-slate-100 px-5 py-3 font-semibold text-slate-700" href="index.php">Cancel</a></div></form></section></main><script>document.getElementById('paymentForm').addEventListener('submit',async event=>{event.preventDefault();const button=event.submitter,message=document.getElementById('paymentMessage');button.disabled=true;try{const response=await fetch(location.href,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:new FormData(event.currentTarget)}),result=await response.json();if(!result.ok)throw new Error(result.message);document.getElementById('paymentBalance').textContent='Remaining balance: $'+Number(result.due).toFixed(2);message.textContent=result.due===0?'Sale is now paid in full.':'Payment saved. The remaining balance is $'+Number(result.due).toFixed(2)+'.';message.className='mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700';event.currentTarget.elements.payment.max=result.due;if(result.due===0)event.currentTarget.remove();}catch(e){message.textContent=e.message||'Could not save payment.';message.className='mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700';}finally{button.disabled=false;}});</script></body></html>

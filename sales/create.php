<?php
include '../includes/auth_check.php';
include '../config/db.php';
$error = '';
$form = $_POST;
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
$products = mysqli_query($conn, "SELECT id, product_name, quantity, price, selling_price FROM products WHERE quantity > 0 ORDER BY product_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $qty = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $priceText = trim($_POST['selling_price'] ?? '');
    $discountText = trim($_POST['discount_amount'] ?? '0');
    $paidText = trim($_POST['amount_paid'] ?? '');
    $salePrice = filter_var($priceText, FILTER_VALIDATE_FLOAT);
    $discount = filter_var($discountText, FILTER_VALIDATE_FLOAT);
    $paid = filter_var($paidText, FILTER_VALIDATE_FLOAT);
    $customer = trim($_POST['customer_name'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $moneyPattern = '/^\\d{1,8}(?:\\.\\d{1,2})?$/';
    if ($pid === false || $pid === null || $pid < 1) {
        $error = 'Choose a valid product.';
    } elseif ($qty === false || $qty === null || $qty < 1) {
        $error = 'Quantity must be a whole number of at least 1.';
    } elseif (!preg_match($moneyPattern, $priceText) || $salePrice === false || !is_finite((float)$salePrice)) {
        $error = 'Enter a valid selling price with up to two decimal places.';
    } elseif (!preg_match($moneyPattern, $discountText) || $discount === false || !is_finite((float)$discount)) {
        $error = 'Enter a valid discount amount with up to two decimal places.';
    } elseif (!preg_match($moneyPattern, $paidText) || $paid === false || !is_finite((float)$paid)) {
        $error = 'Enter a valid amount received with up to two decimal places.';
    } else {
        $q = mysqli_prepare($conn, "SELECT product_name, quantity, price FROM products WHERE id = ?");
        mysqli_stmt_bind_param($q, 'i', $pid);
        mysqli_stmt_execute($q);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
        $salePrice = round((float)$salePrice, 2);
        $discount = round((float)$discount, 2);
        $paid = round((float)$paid, 2);
        $subtotal = round($qty * $salePrice, 2);
        $total = round($subtotal - $discount, 2);
        if (!$product) {
            $error = 'Choose a valid product.';
        } elseif ($qty > (int)$product['quantity']) {
            $error = 'Quantity exceeds available stock.';
        } elseif ($salePrice < (float)$product['price']) {
            $error = 'Selling price cannot be below the original cost.';
        } elseif ($discount < 0) {
            $error = 'Discount cannot be negative.';
        } elseif ($total < $qty * (float)$product['price']) {
            $error = 'Discount is too large. The final price cannot be below product cost.';
        } elseif ($paid < 0 || $paid > $total) {
            $error = 'Amount received must be from zero up to the sale total.';
        } elseif ($total > 99999999.99) {
            $error = 'Sale total is above the maximum amount this system can store.';
        } elseif (strlen($customer) > 100) {
            $error = 'Customer name must be 100 characters or fewer.';
        } elseif (strlen($customerPhone) > 20 || ($customerPhone !== '' && (!preg_match('/^[0-9+()\-\s]{7,20}$/', $customerPhone) || preg_match_all('/[0-9]/', $customerPhone) < 7))) {
            $error = 'Enter a valid customer phone number (7 to 20 characters).';
        } else {
            $balance = round($total - $paid, 2);
            $status = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            if ($balance > 0 && $customer === '') {
                $error = 'Enter the customer name when any balance is still due.';
            } elseif ($balance > 0 && $customerPhone === '') {
                $error = 'Enter the customer phone number when any balance is still due.';
            } else {
                mysqli_begin_transaction($conn);
                try {
                    $uid = (int)$_SESSION['user_id'];
                    $q = mysqli_prepare($conn, "INSERT INTO sales(customer_name,customer_phone,total_amount,discount_amount,amount_paid,balance_due,payment_status,user_id) VALUES(?,?,?,?,?,?,?,?)");
                    mysqli_stmt_bind_param($q, 'ssddddsi', $customer, $customerPhone, $total, $discount, $paid, $balance, $status, $uid);
                    mysqli_stmt_execute($q);
                    $saleId = mysqli_insert_id($conn);
                    $cost = (float)$product['price'];
                    $effectiveUnitPrice = $total / $qty;
                    $q = mysqli_prepare($conn, "INSERT INTO sale_details(sale_id, product_id, quantity, unit_price, unit_cost, subtotal) VALUES(?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($q, 'iiiddd', $saleId, $pid, $qty, $effectiveUnitPrice, $cost, $total);
                    mysqli_stmt_execute($q);
                    $q = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
                    mysqli_stmt_bind_param($q, 'iii', $qty, $pid, $qty);
                    mysqli_stmt_execute($q);
                    if (mysqli_stmt_affected_rows($q) !== 1) throw new Exception('Stock changed.');
                    mysqli_commit($conn);
                    if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['ok'=>true,'message'=>'Sale saved.','product_id'=>$pid,'remaining'=>(int)$product['quantity']-$qty]); exit; }
                    header('Location: index.php'); exit;
                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    $error = 'Sale was not saved. Please check stock and try again.';
                }
            }
        }
    }
}
if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(422); header('Content-Type: application/json'); echo json_encode(['ok'=>false,'message'=>$error]); exit; }
?>
<!doctype html><html><head><meta charset="utf-8"><title>Record sale</title><script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script></head><body class="bg-gray-100 p-6">
<?php include '../includes/sidebar.php'; ?>
<main class="mx-auto max-w-2xl"><section class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm"><h1 class="mb-1 text-2xl font-bold text-slate-900">Record sale</h1><p class="mb-6 text-sm text-slate-500">Set the sale price and record the payment received.</p><p id="saleMessage" class="mb-3 hidden rounded-lg p-3 text-sm"></p><?php if($error)echo '<p class="mb-3 rounded-lg bg-rose-50 p-3 text-rose-700">'.htmlspecialchars($error).'</p>';?><form method="post" class="space-y-5" id="saleForm"><label class="block text-sm font-medium text-slate-700">Customer name <span class="font-normal text-slate-400">(required if balance is due)</span><input class="mt-1 w-full rounded-xl border border-slate-300 p-3" name="customer_name" id="customerName" maxlength="100" value="<?=htmlspecialchars($form['customer_name']??'')?>" placeholder="Customer full name"></label><label class="block text-sm font-medium text-slate-700">Product<select class="mt-1 w-full rounded-xl border border-slate-300 p-3" name="product_id" id="product" required><option value="">Select product</option><?php while($p=mysqli_fetch_assoc($products)){?><option value="<?=$p['id']?>" data-cost="<?=$p['price']?>" data-selling="<?=$p['selling_price']?>" data-stock="<?=$p['quantity']?>"><?=htmlspecialchars($p['product_name'])?> · <?=$p['quantity']?> in stock · cost $<?=number_format($p['price'],2)?></option><?php }?></select></label><div class="grid gap-4 sm:grid-cols-2"><label class="block text-sm font-medium text-slate-700">Quantity<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" type="number" name="quantity" id="quantity" min="1" step="1" value="<?=htmlspecialchars($form['quantity']??'1')?>" required></label><label class="block text-sm font-medium text-slate-700">Selling price per unit<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" type="number" name="selling_price" id="sellingPrice" min="0" step="0.01" value="<?=htmlspecialchars($form['selling_price']??'')?>" required></label></div><label class="block text-sm font-medium text-slate-700">Amount received now<input class="mt-1 w-full rounded-xl border border-slate-300 p-3" type="number" name="amount_paid" id="amountPaid" min="0" step="0.01" value="<?=htmlspecialchars($form['amount_paid']??'0')?>" required><span class="mt-1 block text-xs font-normal text-slate-500">Use 0 when the customer has not paid yet.</span></label><div class="rounded-xl bg-slate-50 p-4 text-sm"><div class="flex justify-between"><span>Sale total</span><strong id="saleTotal">$0.00</strong></div><div class="mt-1 flex justify-between text-rose-700"><span>Balance due</span><strong id="balanceDue">$0.00</strong></div></div><div class="flex gap-3"><button class="rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white hover:bg-blue-700">Save sale</button><a class="rounded-xl bg-slate-100 px-5 py-3 font-semibold text-slate-700" href="index.php">Cancel</a></div></form></section></main><script>
const product=document.getElementById('product'), qty=document.getElementById('quantity'), price=document.getElementById('sellingPrice'), paid=document.getElementById('amountPaid'), customer=document.getElementById('customerName');
const phoneLabel=document.createElement('label');phoneLabel.className='block text-sm font-medium text-slate-700';phoneLabel.textContent='Customer phone number (required if balance is due)';const customerPhone=document.createElement('input');customerPhone.className='mt-1 w-full rounded-xl border border-slate-300 p-3';customerPhone.type='tel';customerPhone.name='customer_phone';customerPhone.id='customerPhone';customerPhone.maxLength=20;customerPhone.placeholder='e.g. +1 555 123 4567';customerPhone.value=<?=json_encode($_POST['customer_phone']??'')?>;phoneLabel.appendChild(customerPhone);customer.closest('label').after(phoneLabel);
const discountLabel=document.createElement('label');discountLabel.className='block text-sm font-medium text-slate-700';discountLabel.textContent='Discount amount (optional)';const discount=document.createElement('input');discount.className='mt-1 w-full rounded-xl border border-slate-300 p-3';discount.type='number';discount.name='discount_amount';discount.id='discountAmount';discount.min='0';discount.step='0.01';discount.defaultValue='0';discount.value=<?=json_encode($_POST['discount_amount']??'0')?>;discountLabel.appendChild(discount);paid.closest('label').before(discountLabel);
function updateSale(){const option=product.options[product.selectedIndex], cost=Number(option.dataset.cost||0), stock=Number(option.dataset.stock||0), count=Number(qty.value||0), unit=Number(price.value||0), discountValue=Number(discount.value||0), received=Number(paid.value||0), subtotal=count*unit, total=subtotal-discountValue;price.min=cost.toFixed(2);qty.max=stock;discount.max=Math.max(0,subtotal-cost*count).toFixed(2);paid.max=Math.max(0,total).toFixed(2);document.getElementById('saleTotal').textContent='$'+Math.max(0,total).toFixed(2);document.getElementById('balanceDue').textContent='$'+Math.max(0,total-received).toFixed(2);price.setCustomValidity(unit>0&&unit<cost?'Selling price cannot be below cost.':'');qty.setCustomValidity(count>stock?'Quantity exceeds current stock.':'');discount.setCustomValidity(discountValue<0||total<cost*count?'Discount cannot reduce the sale below product cost.':'');paid.setCustomValidity(received>total?'Amount received cannot exceed the sale total.':'');customer.setCustomValidity(total>received&&customer.value.trim()===''?'Add a customer name when a balance is due.':'');customerPhone.setCustomValidity(total>received&&customerPhone.value.trim()===''?'Add a customer phone number when a balance is due.':'');}
product.addEventListener('change',()=>{const option=product.options[product.selectedIndex];if(option.value){price.value=option.dataset.selling;qty.max=option.dataset.stock;}updateSale();});[qty,price,discount,paid,customer,customerPhone].forEach(input=>input.addEventListener('input',updateSale));document.getElementById('saleForm').addEventListener('submit',updateSale);updateSale();
document.getElementById('saleForm').addEventListener('submit',async event=>{event.preventDefault();const form=event.currentTarget,button=event.submitter,message=document.getElementById('saleMessage');button.disabled=true;let committed=false;try{const response=await fetch(location.href,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:new FormData(form)});let result;if(response.redirected&&response.url.endsWith('/sales/index.php'))result={ok:true,message:'Sale saved.',product_id:Number(product.value),remaining:Math.max(0,Number(product.options[product.selectedIndex].dataset.stock)-Number(qty.value))};else result=await response.json();if(!result.ok)throw new Error(result.message||'Could not save the sale.');committed=true;message.textContent=result.message;message.className='mb-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700';const option=[...product.options].find(item=>item.value===String(result.product_id));if(option){option.dataset.stock=result.remaining;option.textContent=option.textContent.replace(/\d+ in stock/,result.remaining+' in stock');if(result.remaining<=0)option.disabled=true;}form.reset();paid.value='0';updateSale();}catch(e){message.textContent=committed?'Sale saved. The form could not reset; refresh this page before recording another sale.':(e.message||'Could not save the sale. Please try again.');message.className='mb-3 rounded-lg p-3 text-sm '+(committed?'bg-emerald-50 text-emerald-700':'bg-rose-50 text-rose-700');}finally{button.disabled=false;}});
</script></body></html>

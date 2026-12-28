
<?php
include 'includes/auth_check.php';
include 'config/db.php';

$productData = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM products"));

// Get total products
$amountQuery = mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS revenue, COALESCE(SUM(amount_paid),0) AS received, COALESCE(SUM(balance_due),0) AS due FROM sales");
$amountData = mysqli_fetch_assoc($amountQuery);
$profitQuery = mysqli_query($conn, "SELECT COALESCE(SUM((unit_price - unit_cost) * quantity),0) AS total FROM sale_details");
$profitData = mysqli_fetch_assoc($profitQuery);

$lowStockQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity <= 5");
$lowStockData = mysqli_fetch_assoc($lowStockQuery);

// Get recent products
$recentQuery = mysqli_query($conn, "
    SELECT products.*, categories.category_name
    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
    ORDER BY products.id DESC
    LIMIT 5
");
$trendQuery = mysqli_query($conn, "SELECT DATE(s.sale_date) AS sale_day, SUM(s.total_amount) AS revenue, COALESCE(SUM((d.unit_price-d.unit_cost)*d.quantity),0) AS profit FROM sales s LEFT JOIN sale_details d ON d.sale_id=s.id WHERE DATE(s.sale_date)>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(s.sale_date) ORDER BY sale_day");
$trendMap = [];
while ($trend = mysqli_fetch_assoc($trendQuery)) $trendMap[$trend['sale_day']] = $trend;
$trendLabels = $revenueValues = $profitValues = [];
for ($day = 6; $day >= 0; $day--) { $date = date('Y-m-d', strtotime("-$day days")); $trendLabels[] = date('M j', strtotime($date)); $revenueValues[] = (float)($trendMap[$date]['revenue'] ?? 0); $profitValues[] = (float)($trendMap[$date]['profit'] ?? 0); }
$stockQuery = mysqli_query($conn, "SELECT COALESCE(c.category_name,'Uncategorized') AS category, SUM(p.quantity) AS stock FROM products p LEFT JOIN categories c ON c.id=p.category_id GROUP BY c.id,c.category_name ORDER BY stock DESC LIMIT 6");
$stockLabels = $stockValues = [];
while ($stock = mysqli_fetch_assoc($stockQuery)) { $stockLabels[] = $stock['category']; $stockValues[] = (int)$stock['stock']; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inventory Management System</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-slate-50">
<?php $pageTitle = 'Dashboard'; $pageSubtitle = 'A clear view of your stock and sales.'; include 'includes/sidebar.php'; ?>
<main class="mx-auto max-w-7xl">


        <!-- Dashboard Content -->
        <div class="space-y-8">

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Products in inventory</p>
                    <h3 class="mt-2 text-3xl font-bold text-blue-700"><?=$productData['total']?></h3>
                </div>

                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-6 shadow-sm">
                    <p class="text-sm font-medium text-emerald-700">Gross Profit</p>
                    <h3 class="mt-2 text-3xl font-bold text-emerald-700">$<?php echo number_format((float)$profitData['total'], 2); ?></h3>
                    <p class="mt-1 text-xs text-emerald-700">Revenue less recorded product cost</p>
                </div>

                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-6 shadow-sm">
                    <p class="text-sm font-medium text-amber-800">Customer Balances Due</p>
                    <h3 class="mt-2 text-3xl font-bold text-amber-800">$<?php echo number_format((float)$amountData['due'], 2); ?></h3>
                    <p class="mt-1 text-xs text-amber-800">Outstanding payments</p>
                </div>

                <!-- Low Stock -->
                <div class="rounded-2xl border border-rose-100 bg-rose-50 p-6 shadow-sm">
                    <p class="text-sm font-medium text-rose-700">Low Stock Products</p>

                    <h3 class="text-3xl font-bold mt-2 text-red-600">
                        <?php echo $lowStockData['total']; ?>
                    </h3>
                </div>

            </div>


            <div class="grid gap-5 xl:grid-cols-3">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm xl:col-span-2">
                    <div class="mb-4"><h2 class="font-bold text-slate-900">Revenue and profit</h2><p class="mt-1 text-sm text-slate-500">Daily totals for the last seven days.</p></div>
                    <div class="h-64"><canvas id="salesChart" aria-label="Revenue and profit over the last seven days"></canvas></div>
                </section>
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-4"><h2 class="font-bold text-slate-900">Stock by category</h2><p class="mt-1 text-sm text-slate-500">Units currently in inventory.</p></div>
                    <div class="h-64"><canvas id="stockChart" aria-label="Inventory stock by category"></canvas></div>
                </section>
            </div>

            <!-- Recent Products -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex items-center justify-between gap-4 border-b border-slate-100 p-6">

                    <div><h3 class="text-lg font-bold text-slate-900">Recently Added Products</h3><p class="mt-1 text-sm text-slate-500">The latest items added to your inventory.</p></div>

                    <a href="products/index.php"
                       class="shrink-0 rounded-xl bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-100">
                        View all products <span aria-hidden="true">→</span>
                    </a>

                </div>


                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>
                            <tr class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">

                                <th class="p-4">Product</th>
                                <th class="p-4">Category</th>
                                <th class="p-4">In stock</th>
                                <th class="p-4">Cost</th>
                                <th class="p-4">Selling price</th>
                                <th class="p-4">Status</th>

                            </tr>
                        </thead>


                        <tbody>

                            <?php if (mysqli_num_rows($recentQuery) > 0) { ?>

                                <?php while ($product = mysqli_fetch_assoc($recentQuery)) { ?>

                                    <tr class="border-t border-slate-100 hover:bg-slate-50">

                                        <td class="p-4 font-semibold text-slate-800">
                                            <?php echo htmlspecialchars($product['product_name']); ?>
                                        </td>

                                        <td class="p-4 text-slate-600">
                                            <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                        </td>

                                        <td class="p-4">
                                            <?php echo $product['quantity']; ?>
                                        </td>

                                        <td class="p-4 text-slate-700">
                                            $<?php echo number_format((float)$product['price'], 2); ?>
                                        </td>

                                        <td class="p-4 text-slate-700">
                                            $<?php echo number_format((float)($product['selling_price'] ?? $product['price']), 2); ?>
                                        </td>

                                        <td class="p-4">

                                            <?php if ($product['quantity'] <= 5) { ?>

                                                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
                                                    Low Stock
                                                </span>

                                            <?php } else { ?>

                                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                                    Available
                                                </span>

                                            <?php } ?>

                                        </td>

                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="6" class="p-6 text-center text-gray-500">
                                        No products found. Add your first product.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

</main>

<script>
new Chart(document.getElementById('salesChart'), {type:'line',data:{labels:<?=json_encode($trendLabels)?>,datasets:[{label:'Revenue',data:<?=json_encode($revenueValues)?>,borderColor:'#2563eb',backgroundColor:'rgba(37,99,235,.12)',fill:true,tension:.35},{label:'Gross profit',data:<?=json_encode($profitValues)?>,borderColor:'#059669',tension:.35}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true}}}});
new Chart(document.getElementById('stockChart'), {type:'doughnut',data:{labels:<?=json_encode($stockLabels)?>,datasets:[{data:<?=json_encode($stockValues)?>,backgroundColor:['#2563eb','#10b981','#f59e0b','#8b5cf6','#f43f5e','#06b6d4'],borderWidth:0}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}});
</script>

</body>
</html>

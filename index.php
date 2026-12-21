
<?php
include 'includes/auth_check.php';
include 'config/db.php';

// Get total products
$productQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$productData = mysqli_fetch_assoc($productQuery);

// Get total categories
$categoryQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM categories");
$categoryData = mysqli_fetch_assoc($categoryQuery);

// Get total suppliers
$supplierQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM suppliers");
$supplierData = mysqli_fetch_assoc($supplierQuery);

// Get total sales
$salesQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM sales");
$salesData = mysqli_fetch_assoc($salesQuery);

// Get total sales amount
$amountQuery = mysqli_query($conn, "SELECT SUM(total_amount) AS total FROM sales");
$amountData = mysqli_fetch_assoc($amountQuery);

// Get low stock products (5 or less)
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inventory Management System</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-100">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-white hidden md:block">

        <div class="p-6 border-b border-slate-700">
            <h1 class="text-xl font-bold">Inventory System</h1>
            <p class="text-sm text-gray-400 mt-1">Management Panel</p>
        </div>

        <nav class="p-4 space-y-2">

            <a href="index.php"
               class="block bg-blue-600 p-3 rounded-lg">
                Dashboard
            </a>

            <a href="products/index.php"
               class="block p-3 rounded-lg hover:bg-slate-700">
                Products
            </a>

            <a href="categories/index.php"
               class="block p-3 rounded-lg hover:bg-slate-700">
                Categories
            </a>

            <a href="suppliers/index.php"
               class="block p-3 rounded-lg hover:bg-slate-700">
                Suppliers
            </a>

            <a href="sales/create.php"
               class="block p-3 rounded-lg hover:bg-slate-700">
                New Sale
            </a>

            <a href="sales/index.php"
               class="block p-3 rounded-lg hover:bg-slate-700">
                Sales History
            </a>

            <a href="auth/users.php"
               class="block p-3 rounded-lg hover:bg-slate-700">
                Users
            </a>

        </nav>

    </aside>


    <!-- Main Content -->
    <main class="flex-1">

        <!-- Header -->
        <header class="bg-white shadow p-5 flex justify-between items-center">

            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Dashboard
                </h2>

                <p class="text-gray-500 text-sm">
                    Welcome to your inventory management system
                </p>
            </div>

            <div class="flex items-center gap-4">

    <span class="text-sm text-gray-600">
        Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
    </span>

    <a href="auth/logout.php"
       class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600">
        Logout
    </a>

</div>

        </header>


        <!-- Dashboard Content -->
        <div class="p-6">

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

                <!-- Products -->
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-500">
                    <p class="text-gray-500">Total Products</p>

                    <h3 class="text-3xl font-bold mt-2 text-blue-600">
                        <?php echo $productData['total']; ?>
                    </h3>
                </div>


                <!-- Categories -->
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-green-500">
                    <p class="text-gray-500">Total Categories</p>

                    <h3 class="text-3xl font-bold mt-2 text-green-600">
                        <?php echo $categoryData['total']; ?>
                    </h3>
                </div>


                <!-- Suppliers -->
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-purple-500">
                    <p class="text-gray-500">Total Suppliers</p>

                    <h3 class="text-3xl font-bold mt-2 text-purple-600">
                        <?php echo $supplierData['total']; ?>
                    </h3>
                </div>


                <!-- Sales -->
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-yellow-500">
                    <p class="text-gray-500">Total Sales</p>

                    <h3 class="text-3xl font-bold mt-2 text-yellow-600">
                        <?php echo $salesData['total']; ?>
                    </h3>
                </div>


                <!-- Sales Amount -->
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-indigo-500">
                    <p class="text-gray-500">Total Sales Amount</p>

                    <h3 class="text-3xl font-bold mt-2 text-indigo-600">
                        $<?php echo number_format((float)$amountData['total'], 2); ?>
                    </h3>
                </div>


                <!-- Low Stock -->
                <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-red-500">
                    <p class="text-gray-500">Low Stock Products</p>

                    <h3 class="text-3xl font-bold mt-2 text-red-600">
                        <?php echo $lowStockData['total']; ?>
                    </h3>
                </div>

            </div>


            <!-- Recent Products -->
            <div class="bg-white rounded-xl shadow-sm mt-8 p-6">

                <div class="flex justify-between items-center mb-5">

                    <h3 class="text-xl font-bold text-gray-800">
                        Recently Added Products
                    </h3>

                    <a href="products/index.php"
                       class="text-blue-600 hover:underline text-sm">
                        View All
                    </a>

                </div>


                <div class="overflow-x-auto">

                    <table class="w-full text-left">

                        <thead>
                            <tr class="bg-gray-50 text-gray-600 text-sm">

                                <th class="p-3">Product Name</th>
                                <th class="p-3">Category</th>
                                <th class="p-3">Quantity</th>
                                <th class="p-3">Price</th>
                                <th class="p-3">Status</th>

                            </tr>
                        </thead>


                        <tbody>

                            <?php if (mysqli_num_rows($recentQuery) > 0) { ?>

                                <?php while ($product = mysqli_fetch_assoc($recentQuery)) { ?>

                                    <tr class="border-b hover:bg-gray-50">

                                        <td class="p-3 font-medium">
                                            <?php echo htmlspecialchars($product['product_name']); ?>
                                        </td>

                                        <td class="p-3">
                                            <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                        </td>

                                        <td class="p-3">
                                            <?php echo $product['quantity']; ?>
                                        </td>

                                        <td class="p-3">
                                            $<?php echo number_format((float)$product['price'], 2); ?>
                                        </td>

                                        <td class="p-3">

                                            <?php if ($product['quantity'] <= 5) { ?>

                                                <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs">
                                                    Low Stock
                                                </span>

                                            <?php } else { ?>

                                                <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs">
                                                    Available
                                                </span>

                                            <?php } ?>

                                        </td>

                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="5" class="p-6 text-center text-gray-500">
                                        No products found. Add your first product.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </main>

</div>

</body>
</html>

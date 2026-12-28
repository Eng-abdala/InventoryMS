
<?php
include '../includes/auth_check.php';
include '../config/db.php';

// Get all categories
$query = "SELECT * FROM categories ORDER BY id DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Inventory System</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-100 min-h-screen p-8">
    <?php include '../includes/sidebar.php'; ?>

    <div class="max-w-6xl mx-auto">

        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Categories</h1>
                <p class="text-gray-500 mt-2">Manage your product categories</p>
            </div>

            <a href="create.php"
               class="bg-blue-600 text-white px-5 py-3 rounded-lg hover:bg-blue-700">
                + Add Category
            </a>
        </div>

        <div class="bg-white rounded-xl shadow overflow-hidden">

            <table class="w-full text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="p-4">ID</th>
                        <th class="p-4">Category Name</th>
                        <th class="p-4">Description</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result) > 0) { ?>

                        <?php while ($category = mysqli_fetch_assoc($result)) { ?>
                            <tr class="border-t">
                                <td class="p-4">
                                    <?php echo $category['id']; ?>
                                </td>

                                <td class="p-4 font-medium">
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </td>

                                <td class="p-4 text-gray-600">
                                    <?php echo htmlspecialchars($category['description'] ?? ''); ?>
                                </td>
                                <td class="p-4">
    <a href="edit.php?id=<?php echo $category['id']; ?>"
       class="text-blue-600 hover:underline mr-3">
        Edit
    </a>

    <form action="delete.php" method="POST" class="inline"
          onsubmit="return confirm('Are you sure you want to delete this category?');">

        <input type="hidden" name="delete_id"
               value="<?php echo $category['id']; ?>">

        <button type="submit" class="text-red-600 hover:underline">
            Delete
        </button>

    </form>
</td>
                            </tr>
                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                                    <td colspan="4" class="p-6 text-center text-gray-500">
                                No categories found.
                            </td>
                        </tr>

                    <?php } ?>
                </tbody>
            </table>

        </div>

    </div>

</body>
</html>

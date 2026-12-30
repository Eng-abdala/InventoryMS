
<?php
include '../includes/auth_check.php';
include '../config/db.php';

$message = "";

if (isset($_POST['save'])) {

    $category_name = trim($_POST['category_name']);
    $description = trim($_POST['description']);

    if ($category_name === '') {
        $message = "Category name is required.";
    } elseif (strlen($category_name) < 3) {
        $message = "Category name must be at least 3 characters.";
    } elseif (strlen($category_name) > 100) {
        $message = "Category name must be 100 characters or fewer.";
    } else {

        $query = mysqli_prepare(
            $conn,
            "INSERT INTO categories (category_name, description) VALUES (?, ?)"
        );

        mysqli_stmt_bind_param($query, "ss", $category_name, $description);

        if (mysqli_stmt_execute($query)) {
            header("Location: index.php");
            exit();
        } else {
            $message = "Error adding category.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Category</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-5">
    <?php include '../includes/sidebar.php'; ?>

    <div class="bg-white w-full max-w-lg p-8 rounded-xl shadow">

        <h1 class="text-2xl font-bold text-gray-800 mb-2">Add Category</h1>
        <p class="text-gray-500 mb-6">Enter the category information below.</p>

        <?php if (!empty($message)) { ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-5">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST">

            <div class="mb-5">
                <label class="block font-medium mb-2">Category Name</label>

                <input
                    type="text"
                    name="category_name"
                    required
                    minlength="3"
                    maxlength="100"
                    class="w-full border rounded-lg p-3"
                    placeholder="e.g. Electronics"
                >
            </div>

            <div class="mb-6">
                <label class="block font-medium mb-2">Description</label>

                <textarea
                    name="description"
                    rows="4"
                    class="w-full border rounded-lg p-3"
                    placeholder="Enter category description"
                ></textarea>
            </div>

            <button
                type="submit"
                name="save"
                class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 font-semibold"
            >
                Save Category
            </button>

        </form>

        <a href="index.php" class="block text-center text-blue-600 mt-5 hover:underline">
            ← Back to Categories
        </a>

    </div>

</body>
</html>

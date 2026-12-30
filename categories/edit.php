
<?php
include '../includes/auth_check.php';
include '../config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int) $_GET['id'];

// Get existing category
$query = mysqli_prepare($conn, "SELECT * FROM categories WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);
$result = mysqli_stmt_get_result($query);

if (mysqli_num_rows($result) == 0) {
    header("Location: index.php");
    exit();
}

$category = mysqli_fetch_assoc($result);
$message = "";

// Update category
if (isset($_POST['update'])) {

    $category_name = trim($_POST['category_name']);
    $description = trim($_POST['description']);

    if ($category_name === '') {
        $message = "Category name is required.";
    } elseif (strlen($category_name) < 3) {
        $message = "Category name must be at least 3 characters.";
    } elseif (strlen($category_name) > 100) {
        $message = "Category name must be 100 characters or fewer.";
    } else {

        $update = mysqli_prepare(
            $conn,
            "UPDATE categories SET category_name = ?, description = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "ssi",
            $category_name,
            $description,
            $id
        );

        if (mysqli_stmt_execute($update)) {
            header("Location: index.php");
            exit();
        } else {
            $message = "Error updating category.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Category</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-5">
    <?php include '../includes/sidebar.php'; ?>

    <div class="bg-white w-full max-w-lg p-8 rounded-xl shadow">

        <h1 class="text-2xl font-bold mb-6">Edit Category</h1>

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
                    minlength="3"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($category['category_name']); ?>"
                    required
                    class="w-full border rounded-lg p-3"
                >
            </div>

            <div class="mb-6">
                <label class="block font-medium mb-2">Description</label>

                <textarea
                    name="description"
                    rows="4"
                    class="w-full border rounded-lg p-3"
                ><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
            </div>

            <button
                type="submit"
                name="update"
                class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700"
            >
                Update Category
            </button>

        </form>

        <a href="index.php" class="block text-center text-blue-600 mt-5">
            ← Back to Categories
        </a>

    </div>

</body>
</html>

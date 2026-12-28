
<?php
include '../includes/auth_check.php';
include '../config/db.php';

if (isset($_POST['delete_id'])) {

    $id = (int) $_POST['delete_id'];

    $query = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($query, "i", $id);

    if (mysqli_stmt_execute($query)) {
        header("Location: index.php");
        exit();
    } else {
        echo "Cannot delete this category. It may be used by existing products.";
    }

} else {
    header("Location: index.php");
    exit();
}
?>

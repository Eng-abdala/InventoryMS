
<?php
include '../config/db.php';


// Check whether an administrator already exists
$adminQuery = mysqli_query(
    $conn,
    "SELECT id FROM users WHERE user_type = 'admin' LIMIT 1"
);

if (mysqli_num_rows($adminQuery) > 0) {
    header("Location: login.php");
    exit();
}

$message = "";
$success = false;

if (isset($_POST['register'])) {

    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $gender = $_POST['gender'];
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    // Check required fields
    if (
        empty($first_name) || empty($last_name) ||
        empty($username) || empty($password) ||
        empty($email)
    ) {
        $message = "Please fill in all required fields.";
    }

    // Check email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    }

    // Check password
    elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    }

    elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    }

    else {

        // Check if username already exists
        $checkQuery = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($checkQuery, "s", $username);
        mysqli_stmt_execute($checkQuery);

        $checkResult = mysqli_stmt_get_result($checkQuery);

        if (mysqli_num_rows($checkResult) > 0) {

            $message = "Username already exists.";

        } else {

            $profile_picture = "";

            // Upload profile picture if provided
            if (!empty($_FILES['profile_picture']['name'])) {

                $imageInfo = getimagesize($_FILES['profile_picture']['tmp_name']);

                if ($imageInfo === false || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {

                    $message = "Please select a valid image.";

                } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {

                    $message = "Image must be less than 2MB.";

                } else {

                    $extension = image_type_to_extension(
                        $imageInfo[2],
                        false
                    );

                    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {

                        $message = "Only JPG, PNG and GIF images are allowed.";

                    } else {

                        $newName = uniqid() . "." . $extension;

                        $uploadPath = "../uploads/" . $newName;

                        if (move_uploaded_file(
                            $_FILES['profile_picture']['tmp_name'],
                            $uploadPath
                        )) {

                            $profile_picture = $newName;

                        } else {

                            $message = "Image upload failed.";

                        }
                    }
                }
            }

            // Register user if there is no error
            if (empty($message)) {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Public registration is only enabled before an admin exists.
                // Make that first account the administrator for the project.
                $user_type = "admin";
                $status = "active";

                $insertQuery = mysqli_prepare(
                    $conn,
                    "INSERT INTO users
                    (first_name, last_name, gender, username,
                    password, phone, email, profile_picture,
                    user_type, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $insertQuery,
                    "ssssssssss",
                    $first_name,
                    $last_name,
                    $gender,
                    $username,
                    $hashed_password,
                    $phone,
                    $email,
                    $profile_picture,
                    $user_type,
                    $status
                );

                if (mysqli_stmt_execute($insertQuery)) {

                    $success = true;
                    $message = "Registration successful! You can now login.";

                } else {

                    $message = "Registration failed. Please try again.";

                }
            }
        }

        mysqli_stmt_close($checkQuery);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Registration</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-5">

    <div class="bg-white w-full max-w-2xl p-8 rounded-xl shadow-lg">

        <h1 class="text-2xl font-bold text-center text-gray-800 mb-2">
            Create Account
        </h1>

        <p class="text-gray-500 text-center mb-6">
            Inventory Management System
        </p>

        <?php if (!empty($message)) { ?>

            <div class="<?php echo $success ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?> p-3 rounded-lg mb-5">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <!-- First Name -->
                <div>
                    <label class="block mb-2 font-medium">First Name *</label>
                    <input type="text" name="first_name" required
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Last Name -->
                <div>
                    <label class="block mb-2 font-medium">Last Name *</label>
                    <input type="text" name="last_name" required
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Gender -->
                <div>
                    <label class="block mb-2 font-medium">Gender</label>
                    <select name="gender"
                        class="w-full border rounded-lg p-3 bg-white">
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>

                <!-- Username -->
                <div>
                    <label class="block mb-2 font-medium">Username *</label>
                    <input type="text" name="username" required
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Email -->
                <div>
                    <label class="block mb-2 font-medium">Email *</label>
                    <input type="email" name="email" required
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Phone -->
                <div>
                    <label class="block mb-2 font-medium">Phone</label>
                    <input type="text" name="phone"
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Password -->
                <div>
                    <label class="block mb-2 font-medium">Password *</label>
                    <input type="password" name="password" required
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Confirm Password -->
                <div>
                    <label class="block mb-2 font-medium">Confirm Password *</label>
                    <input type="password" name="confirm_password" required
                        class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Profile Picture -->
                <div class="md:col-span-2">
                    <label class="block mb-2 font-medium">Profile Picture</label>
                    <input type="file" name="profile_picture" accept="image/*"
                        class="w-full border rounded-lg p-3">
                    <p class="text-sm text-gray-500 mt-1">
                        Maximum image size: 2MB.
                    </p>
                </div>

            </div>

            <!-- User Type and Status -->
            <div class="bg-gray-50 p-4 rounded-lg mt-5">
                <p class="text-sm text-gray-600">
                    User Type: <strong>Staff</strong>
                </p>

                <p class="text-sm text-gray-600 mt-1">
                    Account Status: <strong>Active</strong>
                </p>
            </div>

            <!-- Buttons -->
            <div class="flex gap-4 mt-6">

                <button type="submit" name="register"
                    class="flex-1 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700">
                    Register
                </button>

                <button type="reset"
                    class="flex-1 bg-gray-200 text-gray-700 py-3 rounded-lg hover:bg-gray-300">
                    Reset
                </button>

            </div>

            <p class="text-center text-gray-600 mt-5">
                Already have an account?
                <a href="login.php" class="text-blue-600 font-semibold">
                    Login
                </a>
            </p>

        </form>

    </div>

</body>
</html>

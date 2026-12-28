
<?php
session_start();

include '../config/db.php';

$message = "";

if (isset($_GET['expired'])) {
    $message = "Your session has expired. Please login again.";
}

// Check if user submitted login form
if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Find user by username
    $query = mysqli_prepare(
        $conn,
        "SELECT * FROM users WHERE username = ?"
    );

    mysqli_stmt_bind_param($query, "s", $username);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        // Verify password
        if (password_verify($password, $user['password'])) {

            // Check account status
            if ($user['status'] == 'active') {

                // Create session
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['full_name'] = $user['first_name'] . " " . $user['last_name'];
                $_SESSION['last_activity'] = time();

                // Remember username using cookie
                if (isset($_POST['remember'])) {

                    setcookie('remember_username', $username, [
                        'expires' => time() + (30 * 24 * 60 * 60),
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);

                } else {

                    setcookie('remember_username', '', [
                        'expires' => time() - 3600,
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);

                }

                // Go to dashboard
                header("Location: ../index.php");
                exit();

            } else {

                $message = "Your account is inactive. Contact administrator.";

            }

        } else {

            $message = "Incorrect username or password.";

        }

    } else {

        $message = "Incorrect username or password.";

    }

    mysqli_stmt_close($query);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Inventory System</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-5">

    <div class="bg-white w-full max-w-md p-8 rounded-xl shadow-lg">

        <h1 class="text-2xl font-bold text-center text-gray-800">
            Welcome Back
        </h1>

        <p class="text-gray-500 text-center mt-2 mb-6">
            Login to your Inventory Management System
        </p>

        <?php if (!empty($message)) { ?>

            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-5">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>

        <form method="POST">

            <!-- Username -->
            <div class="mb-5">

                <label class="block font-medium mb-2">
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    required
                    value="<?php echo htmlspecialchars($_COOKIE['remember_username'] ?? ''); ?>"
                    class="w-full border rounded-lg p-3 outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="Enter your username"
                >

            </div>

            <!-- Password -->
            <div class="mb-5">

                <label class="block font-medium mb-2">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    required
                    class="w-full border rounded-lg p-3 outline-none focus:ring-2 focus:ring-blue-500"
                    placeholder="Enter your password"
                >

            </div>

            <!-- Remember Me -->
            <div class="flex items-center mb-6">

                <input
                    type="checkbox"
                    name="remember"
                    id="remember"
                    class="w-4 h-4"
                >

                <label for="remember" class="ml-2 text-gray-600">
                    Remember me
                </label>

            </div>

            <!-- Login Button -->
            <button
                type="submit"
                name="login"
                class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 font-semibold"
            >
                Login
            </button>

        </form>

        <p class="text-center text-gray-500 text-sm mt-6">
            Inventory Management System
        </p>

    </div>

</body>
</html>

<?php
session_start();
require_once 'User.php';

$message = '';        // initialize to prevent undefined variable warnings
$user = new User();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $name = $_POST['name'] ?? '';
    $student_id = $_POST['student_id'] ?? '';
    $role = $_POST['role'] ?? '';

    $loggedInUser = $user->login($name, $student_id, $role);

    if ($loggedInUser) {
        // Successful login
        $_SESSION['user_id'] = $loggedInUser['id'];
        $_SESSION['student_id'] = $loggedInUser['student_id'];
        $_SESSION['user_name'] = $loggedInUser['name'];
        $_SESSION['user_role'] = $loggedInUser['role'];

        if ($loggedInUser['role'] === 'admin') {
            header("Location: adminPage.php");
            exit();
        } else {
            header("Location: studentPage.php");
            exit();
        }
    } else {
        $message = "Login failed. Please check your credentials and account type.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-r from-green-400 via-blue-500 to-purple-600 min-h-screen flex items-center justify-center">

  <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
    <div class="text-center">
      <i class="fa-solid fa-user-circle text-6xl text-green-500 mb-4"></i>
      <h1 class="text-3xl font-extrabold text-gray-800">Welcome Back</h1>
      <p class="text-gray-500 mt-1">Login to access your account</p>
    </div>

    <!-- Message (only shown if $message is not empty) -->
    <?php if (!empty($message)): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mt-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
      </div>
    <?php endif; ?>

    <!-- Login Form -->
    <form action="login.php" method="POST" class="mt-8 space-y-5">
      <div>
        <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">Full Name</label>
        <div class="relative">
          <i class="fa-solid fa-user absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="name" name="name"
                 class="pl-10 w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-green-400 focus:outline-none"
                 placeholder="Enter your full name" required>
        </div>
      </div>

      <div>
        <label for="student_id" class="block text-sm font-semibold text-gray-700 mb-1">ID Number</label>
        <div class="relative">
          <i class="fa-solid fa-id-card absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="student_id" name="student_id"
                 class="pl-10 w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-green-400 focus:outline-none"
                 placeholder="Enter your ID" required>
        </div>
      </div>

      <div>
        <label for="role" class="block text-sm font-semibold text-gray-700 mb-1">Account Type</label>
        <div class="relative">
          <i class="fa-solid fa-user-gear absolute left-3 top-3 text-gray-400"></i>
          <select id="role" name="role"
                  class="pl-10 w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-green-400 focus:outline-none">
            <option value="student">Student</option>
            <option value="admin">Admin</option>
          </select>
        </div>
      </div>

      <button type="submit" name="login"
              class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg shadow-lg transition duration-200">
        <i class="fa-solid fa-right-to-bracket mr-2"></i> Login
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">
      Don't have an account?
      <a href="index.php" class="text-blue-600 hover:underline font-semibold">Register here</a>
    </p>
  </div>
</body>
</html>

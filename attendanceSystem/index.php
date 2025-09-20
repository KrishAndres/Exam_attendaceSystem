<?php
session_start();
require_once 'User.php';

$message = '';   // initialize to prevent undefined variable warning
$user = new User();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name = $_POST['name'] ?? '';
    $student_id = $_POST['student_id'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($user->register($name, $student_id, $role)) {
        $message = "Registration successful! You can now log in.";
    } else {
        $message = "Registration failed. The ID number '{$student_id}' is already registered. Please use a different ID or log in to an existing account.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 min-h-screen flex items-center justify-center">

  <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
    <div class="text-center">
      <i class="fa-solid fa-user-plus text-6xl text-blue-500 mb-4"></i>
      <h1 class="text-3xl font-extrabold text-gray-800">Create an Account</h1>
      <p class="text-gray-500 mt-1">Fill in the details to get started</p>
    </div>

    <!-- Message -->
    <?php if (!empty($message)): ?>
      <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded relative mt-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
      </div>
    <?php endif; ?>

    <!-- Registration Form -->
    <form action="index.php" method="POST" class="mt-8 space-y-5">
      <div>
        <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">Full Name</label>
        <div class="relative">
          <i class="fa-solid fa-user absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="name" name="name" 
                 class="pl-10 w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-400 focus:outline-none" 
                 placeholder="Enter your full name" required>
        </div>
      </div>

      <div>
        <label for="student_id" class="block text-sm font-semibold text-gray-700 mb-1">ID Number</label>
        <div class="relative">
          <i class="fa-solid fa-id-card absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="student_id" name="student_id" 
                 class="pl-10 w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-400 focus:outline-none" 
                 placeholder="Enter your student ID" required>
        </div>
      </div>

      <div>
        <label for="role" class="block text-sm font-semibold text-gray-700 mb-1">Account Type</label>
        <div class="relative">
          <i class="fa-solid fa-user-gear absolute left-3 top-3 text-gray-400"></i>
          <select id="role" name="role" 
                  class="pl-10 w-full border border-gray-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-400 focus:outline-none">
            <option value="student">Student</option>
            <option value="admin">Admin</option>
          </select>
        </div>
      </div>

      <button type="submit" name="register" 
              class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg shadow-lg transition duration-200">
        <i class="fa-solid fa-user-check mr-2"></i> Register
      </button>
    </form>

    <!-- Login Link -->
    <p class="mt-6 text-center text-sm text-gray-600">
      Already have an account?
      <a href="login.php" class="text-purple-600 hover:underline font-semibold">Login here</a>
    </p>
  </div>
</body>
</html>

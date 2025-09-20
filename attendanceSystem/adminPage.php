<?php
session_start();
require_once 'Admin.php';
require_once 'Student.php';
require_once 'Database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin = new Admin();
$student = new Student();
$db = Database::getInstance()->getConnection();

$message = '';
$allCourses = $admin->getAllCourses();
$allStudents = $student->getAllStudents();
$attendanceRecords = [];
$excuseLetters = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course'])) {
        $course_name = $_POST['course_name'];
        $year_level = $_POST['year_level'];
        if ($admin->addCourse($course_name, $year_level)) {
            $message = " Course added successfully.";
            $allCourses = $admin->getAllCourses(); 
        } else {
            $message = " Failed to add course. It may already exist.";
        }
    } elseif (isset($_POST['check_attendance'])) {
        $selected_course_id = $_POST['course_id'];
        $selected_year_level = $_POST['year_level'];
        $attendanceRecords = $admin->getAttendanceByCourseAndYear($selected_course_id, $selected_year_level);
        if (empty($attendanceRecords)) {
            $message = "ℹ No attendance records found for the selected criteria.";
        }
    } elseif (isset($_POST['update_excuse_status'])) {
        $excuse_letter_id = $_POST['excuse_letter_id'];
        $new_status = $_POST['status'];
        
        try {
            $stmt = $db->prepare("UPDATE excuse_letters SET status = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $excuse_letter_id])) {
                $message = " Excuse letter status updated successfully.";
            } else {
                $message = " Failed to update excuse letter status.";
            }
        } catch (PDOException $e) {
            $message = " Database error: " . $e->getMessage();
        }
    }
}

// Get all excuse letters
try {
    $stmt = $db->query("
        SELECT el.*, u.name as student_name, u.student_id, c.name as course_name, c.year_level 
        FROM excuse_letters el 
        JOIN users u ON el.user_id = u.id 
        JOIN courses c ON el.course_id = c.id 
        ORDER BY el.date_submitted DESC
    ");
    $excuseLetters = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = " Error fetching excuse letters: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 min-h-screen">

  <!-- Navbar -->
  <nav class="bg-white shadow-md px-6 py-4 flex justify-between items-center">
    <h1 class="text-xl font-bold text-gray-800">
      <i class="fa-solid fa-user-gear text-blue-600 mr-2"></i> Admin Panel
    </h1>
    <div class="flex items-center space-x-4">
      <span class="text-gray-600">Welcome, <b><?php echo htmlspecialchars($_SESSION['user_name']); ?></b></span>
      <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg shadow">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </a>
    </div>
  </nav>

  <div class="container mx-auto px-4 py-8">

    <!-- Message -->
    <?php if ($message): ?>
      <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6" role="alert">
        <span class="block sm:inline"><?php echo $message; ?></span>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

      <!-- Add Course Section -->
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Add New Course
        </h2>
        <form action="adminPage.php" method="POST" class="space-y-5">
          <div>
            <label for="course_name" class="block text-gray-700 font-semibold mb-2">Course Name</label>
            <input type="text" id="course_name" name="course_name" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
          </div>
          <div>
            <label for="year_level" class="block text-gray-700 font-semibold mb-2">Year Level</label>
            <input type="number" id="year_level" name="year_level" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
          </div>
          <button type="submit" name="add_course" 
            class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg shadow">
            <i class="fa-solid fa-plus mr-2"></i> Add Course
          </button>
        </form>
      </div>

      <!-- Check Attendance Section -->
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fa-solid fa-clipboard-list text-purple-500 mr-2"></i> Check Attendance
        </h2>
        <form action="adminPage.php" method="POST" class="space-y-5">
          <div>
            <label for="course_id" class="block text-gray-700 font-semibold mb-2">Select Course</label>
            <select id="course_id" name="course_id" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
              <option value="">-- Select Course --</option>
              <?php foreach ($allCourses as $course): ?>
                <option value="<?php echo htmlspecialchars($course['id']); ?>">
                  <?php echo htmlspecialchars($course['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="year_level" class="block text-gray-700 font-semibold mb-2">Select Year Level</label>
            <input type="number" id="year_level" name="year_level" 
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
          </div>
          <button type="submit" name="check_attendance" 
            class="w-full bg-purple-500 hover:bg-purple-600 text-white font-bold py-2 px-4 rounded-lg shadow">
            <i class="fa-solid fa-search mr-2"></i> View Attendance
          </button>
        </form>
      </div>

    </div>

    <!-- Excuse Letters Management Section -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mt-8">
      <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fa-solid fa-file-medical text-orange-500 mr-2"></i> Excuse Letters Management
      </h2>
      <?php if (empty($excuseLetters)): ?>
        <div class="text-center py-8">
          <i class="fa-solid fa-inbox text-6xl text-gray-300 mb-4"></i>
          <p class="text-gray-500 text-lg">No excuse letters submitted yet.</p>
        </div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden text-sm">
            <thead class="bg-gray-800 text-white">
              <tr>
                <th class="py-3 px-4 text-left">Student</th>
                <th class="py-3 px-4 text-left">Student ID</th>
                <th class="py-3 px-4 text-left">Course</th>
                <th class="py-3 px-4 text-left">Date Submitted</th>
                <th class="py-3 px-4 text-left">Excuse Letter</th>
                <th class="py-3 px-4 text-left">Status</th>
                <th class="py-3 px-4 text-left">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($excuseLetters as $letter): ?>
                <tr class="border-t hover:bg-gray-50">
                  <td class="py-3 px-4"><?php echo htmlspecialchars($letter['student_name']); ?></td>
                  <td class="py-3 px-4"><?php echo htmlspecialchars($letter['student_id']); ?></td>
                  <td class="py-3 px-4">
                    <span class="text-xs text-gray-600">Year <?php echo $letter['year_level']; ?></span><br>
                    <span class="font-medium"><?php echo htmlspecialchars($letter['course_name']); ?></span>
                  </td>
                  <td class="py-3 px-4"><?php echo date('M j, Y g:i A', strtotime($letter['date_submitted'])); ?></td>
                  <td class="py-3 px-4">
                    <a href="<?php echo htmlspecialchars($letter['letter_file_path']); ?>" target="_blank" 
                       class="text-blue-600 hover:underline">
                      <i class="fa-solid fa-file-pdf mr-1"></i>
                      <?php echo basename($letter['letter_file_path']); ?>
                    </a>
                  </td>
                  <td class="py-3 px-4">
                    <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full 
                        <?php echo strtolower($letter['status']) === 'approved' ? 'bg-green-100 text-green-800' : (strtolower($letter['status']) === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                        <?php echo htmlspecialchars($letter['status']); ?>
                    </span>
                  </td>
                  <td class="py-3 px-4">
                    <form method="POST" class="flex items-center space-x-2">
                      <input type="hidden" name="excuse_letter_id" value="<?php echo $letter['id']; ?>">
                      <select name="status" class="border border-gray-300 rounded px-2 py-1 text-xs">
                        <option value="Pending" <?php echo $letter['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $letter['status'] === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Rejected" <?php echo $letter['status'] === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                      </select>
                      <button type="submit" name="update_excuse_status" 
                              class="bg-green-500 text-white px-3 py-1 rounded text-xs hover:bg-green-600 transition">
                        <i class="fa-solid fa-check mr-1"></i>Update
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Summary Stats -->
        <div class="mt-6 grid grid-cols-1 md:grid-cols-4 gap-4">
          <?php
          $total = count($excuseLetters);
          $pending = count(array_filter($excuseLetters, fn($l) => $l['status'] === 'Pending'));
          $approved = count(array_filter($excuseLetters, fn($l) => $l['status'] === 'Approved'));
          $rejected = count(array_filter($excuseLetters, fn($l) => $l['status'] === 'Rejected'));
          ?>
          <div class="bg-blue-100 text-blue-800 p-4 rounded-lg text-center">
            <div class="text-2xl font-bold"><?php echo $total; ?></div>
            <div class="text-sm">Total Letters</div>
          </div>
          <div class="bg-yellow-100 text-yellow-800 p-4 rounded-lg text-center">
            <div class="text-2xl font-bold"><?php echo $pending; ?></div>
            <div class="text-sm">Pending</div>
          </div>
          <div class="bg-green-100 text-green-800 p-4 rounded-lg text-center">
            <div class="text-2xl font-bold"><?php echo $approved; ?></div>
            <div class="text-sm">Approved</div>
          </div>
          <div class="bg-red-100 text-red-800 p-4 rounded-lg text-center">
            <div class="text-2xl font-bold"><?php echo $rejected; ?></div>
            <div class="text-sm">Rejected</div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Attendance Records Table -->
    <?php if (!empty($attendanceRecords)): ?>
    <div class="bg-white rounded-2xl shadow-xl p-6 mt-8">
      <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fa-solid fa-table-list text-green-500 mr-2"></i> Attendance Records
      </h2>
      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden text-sm">
          <thead class="bg-gray-100 text-gray-600">
            <tr>
              <th class="py-2 px-4 text-left">Student Name</th>
              <th class="py-2 px-4 text-left">Student ID</th>
              <th class="py-2 px-4 text-left">Date</th>
              <th class="py-2 px-4 text-left">Time</th>
              <th class="py-2 px-4 text-left">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attendanceRecords as $record): ?>
              <tr class="hover:bg-gray-50">
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['name']); ?></td>
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['student_id']); ?></td>
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['date']); ?></td>
                <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['time']); ?></td>
                <td class="py-2 px-4 border-t font-bold <?php echo $record['is_late'] ? 'text-red-500' : 'text-green-500'; ?>">
                  <?php echo $record['is_late'] ? 'Late' : 'Present'; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div>

</body>
</html>
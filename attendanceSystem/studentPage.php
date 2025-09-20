<?php
session_start();
require_once 'Student.php';
require_once 'Admin.php';
require_once 'Database.php';

// Redirect if not logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student = new Student();
$admin = new Admin();

$message = '';
$allCourses = $admin->getAllCourses(); 
$attendanceHistory = $student->getAttendanceHistory($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['file_attendance'])) {
    $course_id = $_POST['course_id'];
    $is_late = (int)$_POST['is_late'];

    if ($student->fileAttendance($_SESSION['user_id'], $course_id, $is_late)) {
        $message = " Attendance filed successfully.";
        $attendanceHistory = $student->getAttendanceHistory($_SESSION['user_id']);
    } else {
        $message = " Failed to file attendance. You may have already filed today.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 min-h-screen">

  <!-- Navbar -->
  <nav class="bg-white shadow-md px-6 py-4 flex justify-between items-center">
    <h1 class="text-xl font-bold text-gray-800">
      <i class="fa-solid fa-user-graduate mr-2 text-blue-600"></i> Student Dashboard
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

     <div class="mb-8">
      <h2 class="text-2xl font-bold text-white mb-4 flex items-center">
      </h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="excuseLetter.php" class="bg-blue-600 hover:bg-orange-600 text-white rounded-xl p-6 shadow-lg transform hover:scale-105 transition-all duration-200">
          <div class="flex items-center">
            <i class="fa-solid fa-file-medical text-2xl mr-4"></i>
            <div>
              <h3 class="text-lg font-bold">Submit Excuse Letter</h3>
              <p class="text-sm opacity-90">Upload your excuse letter for absences</p>
            </div>
          </div>
        </a>
        
        <div class="bg-blue-600 rounded-xl p-6 shadow-lg">
          <div class="flex items-center">
            <i class="fa-solid fa-calendar-check text-2xl mr-4 text-white"></i>
            <div class="text-white">
              <h3 class="text-lg font-bold">Total Present</h3>
              <p class="text-2xl font-bold">
                <?php 
                $presentCount = count(array_filter($attendanceHistory, function($record) {
                    return !$record['is_late'];
                }));
                echo $presentCount;
                ?>
              </p>
            </div>
          </div>
        </div>

        <div class="bg-red-600 rounded-xl p-6 shadow-lg">
          <div class="flex items-center">
            <i class="fa-solid fa-clock text-2xl mr-4 text-white"></i>
            <div class="text-white">
              <h3 class="text-lg font-bold">Total Late</h3>
              <p class="text-2xl font-bold">
                <?php 
                $lateCount = count(array_filter($attendanceHistory, function($record) {
                    return $record['is_late'];
                }));
                echo $lateCount;
                ?>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8"></div>

      <!-- File Attendance -->
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fa-solid fa-clipboard-check text-green-500 mr-2"></i> File Attendance
        </h2>
        <form action="studentPage.php" method="POST" class="space-y-5">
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
            <label class="block text-gray-700 font-semibold mb-2">Attendance Status</label>
            <div class="flex space-x-6">
              <label class="inline-flex items-center">
                <input type="radio" name="is_late" value="0" checked class="form-radio text-green-500">
                <span class="ml-2">Present</span>
              </label>
              <label class="inline-flex items-center">
                <input type="radio" name="is_late" value="1" class="form-radio text-red-500">
                <span class="ml-2">Late</span>
              </label>
            </div>
          </div>

          <button type="submit" name="file_attendance" 
            class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg shadow">
            <i class="fa-solid fa-check mr-2"></i> Submit Attendance
          </button>
        </form>
      </div>

      <!-- Attendance History -->
      <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fa-solid fa-clock-rotate-left text-purple-500 mr-2"></i> Attendance History
        </h2>
        <div class="overflow-x-auto">
          <?php if (empty($attendanceHistory)): ?>
            <p class="text-gray-500">No attendance history yet.</p>
          <?php else: ?>
            <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
              <thead class="bg-gray-100 text-gray-600 text-sm">
                <tr>
                  <th class="py-2 px-4 text-left">Course</th>
                  <th class="py-2 px-4 text-left">Date</th>
                  <th class="py-2 px-4 text-left">Time</th>
                  <th class="py-2 px-4 text-left">Status</th>
                </tr>
              </thead>
              <tbody class="text-sm">
                <?php foreach ($attendanceHistory as $record): ?>
                  <tr class="hover:bg-gray-50">
                    <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['course_name']); ?></td>
                    <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['date']); ?></td>
                    <td class="py-2 px-4 border-t"><?php echo htmlspecialchars($record['time']); ?></td>
                    <td class="py-2 px-4 border-t font-bold <?php echo $record['is_late'] ? 'text-red-500' : 'text-green-500'; ?>">
                      <?php echo $record['is_late'] ? 'Late' : 'Present'; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>

</body>
</html>

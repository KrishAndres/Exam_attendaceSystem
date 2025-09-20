<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle form submission
if (isset($_POST['submitExcuseBtn'])) {
    try {
        $course_id = $_POST['course_id'];
        $upload_dir = 'uploads/excuse_letters/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Handle file upload
        if (isset($_FILES['excuse_letter_file']) && $_FILES['excuse_letter_file']['error'] == 0) {
            $file_extension = pathinfo($_FILES['excuse_letter_file']['name'], PATHINFO_EXTENSION);
            $file_name = time() . '_' . $_FILES['excuse_letter_file']['name'];
            $file_path = $upload_dir . $file_name;
            
            if (strtolower($file_extension) === 'pdf' && move_uploaded_file($_FILES['excuse_letter_file']['tmp_name'], $file_path)) {
                // Insert into database
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("INSERT INTO excuse_letters (user_id, course_id, letter_file_path) VALUES (?, ?, ?)");
                
                if ($stmt->execute([$user_id, $course_id, $file_path])) {
                    $_SESSION['message'] = 'Excuse letter submitted successfully!';
                    $_SESSION['status'] = '200';
                } else {
                    $_SESSION['message'] = 'Failed to save excuse letter to database.';
                    $_SESSION['status'] = '400';
                }
            } else {
                $_SESSION['message'] = 'Failed to upload file. Please ensure it is a PDF file.';
                $_SESSION['status'] = '400';
            }
        } else {
            $_SESSION['message'] = 'Please select a file to upload.';
            $_SESSION['status'] = '400';
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
        
    } catch (Exception $e) {
        $_SESSION['message'] = 'An error occurred: ' . $e->getMessage();
        $_SESSION['status'] = '400';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Submit Excuse Letter</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 min-h-screen">

  <div class="flex justify-center mt-8 px-4">
    <div class="w-full max-w-5xl">
        <div class="bg-white p-6 rounded-lg shadow-lg">

            <?php  
            if (isset($_SESSION['message']) && isset($_SESSION['status'])) {
                $color = $_SESSION['status'] == "200" ? "text-green-600" : "text-red-600";
                echo "<p class='text-center text-lg font-semibold {$color}'>{$_SESSION['message']}</p>";
                unset($_SESSION['message'], $_SESSION['status']);
            }
            ?>

            <h2 class="text-xl font-bold text-gray-800 mb-2">Submit Excuse Letter</h2>
            <p class="text-md text-gray-800 mb-5"><b class="text-red-600">Note:</b> Please upload an excuse letter in PDF format. Make sure to include the date(s) of absence, the reason for absence, your signature, your parent/guardian's signature, and a photo of their valid ID. Failure to comply will result in the absence being marked as unexcused.</p>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
            
            <div>
                <label for="course_id" class="block text-gray-700 font-medium mb-1">Select Course:</label>
                <select name="course_id" id="course_id" class="block w-full border border-gray-300 rounded-md px-4 py-2 text-sm" required>
                    <option value="">-- Select Course --</option>
                    <?php 
                    try {
                        $db = Database::getInstance()->getConnection();
                        $stmt = $db->query("SELECT id, name, year_level FROM courses ORDER BY year_level, name");
                        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (empty($courses)) {
                            echo "<option value=''>No courses found in database</option>";
                        } else {
                            foreach ($courses as $course) {
                                echo "<option value='{$course['id']}'>Year {$course['year_level']} - " . htmlspecialchars($course['name']) . "</option>";
                            }
                        }
                    } catch (PDOException $e) {
                        echo "<option value=''>Database Error</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <label for="excuse_letter_file" class="block text-gray-700 font-medium mb-1">Upload Excuse Letter: <b>(File Name Format: Surname_Date-of-Excuse)</b></label>
                <input type="file" name="excuse_letter_file" id="excuse_letter_file" accept=".pdf"
                class="block w-full border border-gray-300 rounded-md px-4 py-2 text-sm"
                required>
            </div>
            <button type="submit" name="submitExcuseBtn"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-md transition">
                    Submit
                </button>
            </form>

            <!-- Go back button below submit button -->
            <div class="mt-4">
                <a href="studentPage.php"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-md transition inline-block">
                    Go back
                </a>
            </div>
      </div>
    </div>
  </div>

  <div class="container mx-auto mt-8 px-4 mb-4">
    <?php 
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT el.*, c.name as course_name, c.year_level 
            FROM excuse_letters el 
            JOIN courses c ON el.course_id = c.id 
            WHERE el.user_id = ? 
            ORDER BY el.date_submitted DESC
        ");
        $stmt->execute([$user_id]);
        $excuseletters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $excuseletters = [];
    }
    ?>
    
    <?php if (empty($excuseletters)): ?>
        <div class="bg-yellow-100 text-yellow-800 p-4 rounded-lg text-center">
            <strong>No excuse letters to show at the moment.</strong>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto bg-white shadow-md rounded-lg">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="py-3 px-4 text-left">Course</th>
                        <th class="py-3 px-4 text-left">Excuse Letter</th>
                        <th class="py-3 px-4 text-left">Status</th>
                        <th class="py-3 px-4 text-left">Date Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($excuseletters as $letter): ?>
                        <tr class="border-t hover:bg-gray-100">
                            <td class="py-3 px-4">
                                <span class="text-sm text-gray-600">Year <?php echo $letter['year_level']; ?></span><br>
                                <span class="font-medium"><?php echo htmlspecialchars($letter['course_name']); ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <a href="<?php echo htmlspecialchars($letter['letter_file_path']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                    <?php echo basename($letter['letter_file_path']); ?>
                                </a>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full 
                                    <?php echo strtolower($letter['status']) === 'approved' ? 'bg-green-100 text-green-800' : (strtolower($letter['status']) === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                    <?php echo htmlspecialchars($letter['status']); ?>
                                </a>
                            </td>
                            <td class="py-3 px-4"><?php echo date('M j, Y g:i A', strtotime($letter['date_submitted'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
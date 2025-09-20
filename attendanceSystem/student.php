<?php
require_once 'Database.php';

class Student {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllStudents() {
        $stmt = $this->db->prepare("SELECT id, name, student_id FROM users WHERE role = 'student'");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fileAttendance($user_id, $course_id, $is_late) {
        $date = date("Y-m-d");
        $time = date("H:i:s");
        
        try {
            // Check if attendance has already been filed for this student and course today
            $checkStmt = $this->db->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND course_id = ? AND date = ?");
            $checkStmt->execute([$user_id, $course_id, $date]);
            if ($checkStmt->fetchColumn() > 0) {
                return false; // Attendance already filed
            }

            $stmt = $this->db->prepare("INSERT INTO attendance (student_id, course_id, date, time, is_late) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $course_id, $date, $time, $is_late]);
            return true;
        } catch(PDOException $e) {
            error_log("Error filing attendance: " . $e->getMessage());
            return false;
        }
    }

    public function getAttendanceHistory($user_id) {
        $query = "
            SELECT c.name as course_name, a.date, a.time, a.is_late
            FROM attendance a
            JOIN courses c ON a.course_id = c.id
            WHERE a.student_id = ?
            ORDER BY a.date DESC, a.time DESC
        ";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<?php
require_once 'Database.php';

class Admin {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function addCourse($course_name, $year_level) {
        try {
            $stmt = $this->db->prepare("INSERT INTO courses (name, year_level) VALUES (?, ?)");
            $stmt->execute([htmlspecialchars(strip_tags($course_name)), htmlspecialchars(strip_tags($year_level))]);
            return true;
        } catch(PDOException $e) {
            error_log("Error adding course: " . $e->getMessage());
            return false;
        }
    }

    public function getAllCourses() {
        $stmt = $this->db->query("SELECT * FROM courses ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
  public function getAttendanceByCourseAndYear($course_id, $year_level) {
    $stmt = $this->db->prepare("
        SELECT u.name, u.student_id, a.date, a.time, a.is_late, c.name as course_name, c.year_level
        FROM attendance a
        JOIN users u ON a.student_id = u.id
        JOIN courses c ON a.course_id = c.id
        WHERE a.course_id = ? AND c.year_level = ?
        ORDER BY a.date DESC, a.time DESC
    ");
    $stmt->execute([$course_id, $year_level]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

}
?>

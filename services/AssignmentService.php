<?php
/**
 * Student-Tutor Assignment Service
 */
class AssignmentService {
    private $db;
    
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    /**
     * Assign student to tutor (admin action)
     */
    public function assignStudentToTutor($studentId, $tutorId) {
        // Prevent duplicates
        $exists = $this->db->first("SELECT id FROM student_tutors WHERE student_id = ? AND tutor_id = ?", [$studentId, $tutorId]);
        if ($exists) return false;
        
        // Auto-enroll in tutor's courses
        $courses = $this->db->getAll("
            SELECT s.id FROM subjects s 
            JOIN tutor_courses tc ON s.id = tc.course_id 
            WHERE tc.tutor_id = ?
        ", [$tutorId]);
        
        foreach ($courses as $course) {
            // Enroll student in course
            $this->db->execute("
                INSERT IGNORE INTO user_subjects (user_id, subject_id) 
                VALUES (?, ?)
            ", [$studentId, $course['id']]);
        }
        
        // Create assignment
        return $this->db->insert("
            INSERT INTO student_tutors (student_id, tutor_id, assigned_by, assigned_at) 
            VALUES (?, ?, 1, NOW())
        ", [$studentId, $tutorId]);
    }
    
    /**
     * Auto-assign when student enrolls course
     */
    public function autoAssignCourseEnrollment($studentId, $subjectId) {
        // Find tutors teaching this course
        $tutors = $this->db->getAll("
            SELECT DISTINCT u.id, u.name, u.email 
            FROM users u 
            JOIN tutor_courses tc ON u.id = tc.tutor_id 
            WHERE tc.course_id = ?
        ", [$subjectId]);
        
        foreach ($tutors as $tutor) {
            $this->assignStudentToTutor($studentId, $tutor['id']);
        }
    }
    
    /**
     * Get student's assigned tutors
     */
    public function getStudentTutors($studentId) {
        return $this->db->getAll("
            SELECT t.*, tc.course_id 
            FROM student_tutors st 
            JOIN users t ON st.tutor_id = t.id 
            LEFT JOIN tutor_courses tc ON t.id = tc.tutor_id
            WHERE st.student_id = ?
        ", [$studentId]);
    }
}


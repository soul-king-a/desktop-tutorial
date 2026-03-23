<?php
/**
 * Subject Model - Handles all subject-related database operations
 */

class Subject {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Create a new subject
     */
    public function create($data) {
        $sql = "INSERT INTO subjects (name, description, icon, color) VALUES (?, ?, ?, ?)";
        
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['icon'] ?? 'fa-book',
            $data['color'] ?? 'blue'
        ]);
        
        if ($result) {
            return $this->pdo->lastInsertId();
        }
        return false;
    }
    
    /**
     * Get subject by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM subjects WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all subjects
     */
    public function getAll($status = null) {
        $sql = "SELECT * FROM subjects";
        
        if ($status) {
            $sql .= " WHERE status = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$status]);
        } else {
            $stmt = $this->pdo->query($sql);
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get active subjects
     */
    public function getActive() {
        return $this->getAll('active');
    }
    
    /**
     * Update subject
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];
        
        $allowedFields = ['name', 'description', 'icon', 'color', 'status'];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = "$key = ?";
                $params[] = $value;
            }
        }
        
        if (empty($fields)) return false;
        
        $params[] = $id;
        $sql = "UPDATE subjects SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Delete subject
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM subjects WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Get subjects by tutor
     */
    public function getByTutor($tutorId) {
        $stmt = $this->pdo->prepare("
            SELECT s.* FROM subjects s
            JOIN users u ON 1=1
            WHERE s.status = 'active'
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get enrolled students count for a subject
     */
    public function getEnrolledCount($subjectId) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM user_subjects WHERE subject_id = ?");
        $stmt->execute([$subjectId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    /**
     * Get session count for a subject
     */
    public function getSessionCount($subjectId) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM sessions WHERE subject_id = ?");
        $stmt->execute([$subjectId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    /**
     * Get tutor count for a subject
     */
    public function getTutorCount($subjectId) {
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'tutor'");
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    /**
     * Assign course to tutor
     */
    public function assignCourseToTutor($tutorId, $courseId) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO tutor_courses (tutor_id, course_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE course_id = course_id");
            return $stmt->execute([$tutorId, $courseId]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Get courses assigned to tutor
     */
    public function getCoursesByTutor($tutorId) {
        $stmt = $this->pdo->prepare("
            SELECT s.* FROM subjects s
            JOIN tutor_courses tc ON s.id = tc.course_id
            WHERE tc.tutor_id = ?
        ");
        $stmt->execute([$tutorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


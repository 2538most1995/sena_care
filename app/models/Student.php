<?php
/**
 * ============================================================
 * Student Model
 * ============================================================
 */

if (!defined('APP_ROOT')) {
    die('Direct access not permitted');
}

require_once APP_ROOT.'/app/models/TeacherAssignment.php';

class Student
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /**
     * Find student by ID with address, current enrollment, and risk info
     */
    public function findById(int $id, ?int $termId = null): ?array
    {
        $enrollmentTerm = $termId === null ? '' : 'AND e.academic_term_id = ?';
        $sql = "SELECT s.*, 
                       sa.house_no, sa.moo, sa.village, sa.road, sa.subdistrict, sa.district, sa.province, sa.zipcode, sa.latitude, sa.longitude, sa.landmark,
                       e.id AS enrollment_id, e.academic_term_id, e.education_level, e.learning_center_id, e.teacher_id, e.enrollment_status,
                       lc.center_name,
                       u.prefix AS teacher_prefix, u.firstname AS teacher_firstname, u.lastname AS teacher_lastname,
                       at.term_name,
                       sr.risk_level, sr.total_score AS risk_score, sr.risk_factors
                FROM students s
                LEFT JOIN student_addresses sa ON s.id = sa.student_id AND sa.address_type = 'home'
                LEFT JOIN enrollments e ON s.id = e.student_id {$enrollmentTerm}
                LEFT JOIN learning_centers lc ON e.learning_center_id = lc.id
                LEFT JOIN users u ON e.teacher_id = u.id
                LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                LEFT JOIN student_risks sr ON sr.id = (
                    SELECT latest_risk.id FROM student_risks latest_risk
                    WHERE latest_risk.student_id=s.id AND latest_risk.enrollment_id=e.id
                    ORDER BY latest_risk.assessed_at DESC, latest_risk.id DESC LIMIT 1
                )
                WHERE s.id = ? AND s.deleted_at IS NULL
                ORDER BY e.academic_term_id DESC, sa.id DESC LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($termId === null ? [$id] : [$termId, $id]);
        $student = $stmt->fetch();
        return $student ?: null;
    }

    /**
     * Get paginated students with rich filtering
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $where = ['s.deleted_at IS NULL', "NOT EXISTS(SELECT 1 FROM sdl_links current_source WHERE current_source.entity='student' AND current_source.local_id=s.id AND current_source.source_present=0)"];
        $params = [];
        $activity = $filters['activity'] ?? null;
        $activityRoster = in_array($activity, ['survey', 'visit'], true);

        // Search text: name, student_code, citizen_id
        $words = preg_split('/\s+/u', mb_substr((string)($filters['search'] ?? ''), 0, 100), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($words as $word) {
            $search = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(s.firstname LIKE ? ESCAPE '!' OR s.lastname LIKE ? ESCAPE '!' OR s.student_code LIKE ? ESCAPE '!' OR s.citizen_id LIKE ? ESCAPE '!')";
            $params = array_merge($params, [$search, $search, $search, $search]);
        }

        // Academic Term
        if ($activityRoster || !empty($filters['term_id'])) {
            $where[] = 'e.academic_term_id = ?';
            $params[] = (int)($filters['term_id'] ?? 0);
        }

        // Education level
        if (!empty($filters['level'])) {
            $where[] = 'e.education_level = ?';
            $params[] = $filters['level'];
        }

        // Learning center
        if (!empty($filters['center_id'])) {
            $where[] = 'e.learning_center_id = ?';
            $params[] = (int)$filters['center_id'];
        }

        // Teacher
        if (!empty($filters['teacher_id'])) {
            $where[] = '(e.teacher_id = ? OR EXISTS(SELECT 1 FROM sdl_enrollment_teachers st WHERE st.enrollment_id=e.id AND st.teacher_id=?))';
            $params[] = (int)$filters['teacher_id'];
            $params[] = (int)$filters['teacher_id'];
        }

        // Visit status: visited vs not_visited
        if (!empty($filters['visit_status'])) {
            if ($filters['visit_status'] === 'visited') {
                $where[] = 'EXISTS (SELECT 1 FROM home_visits hv WHERE hv.student_id = s.id AND hv.enrollment_id = e.id AND hv.status = "completed")';
            } elseif ($filters['visit_status'] === 'not_visited') {
                $where[] = 'NOT EXISTS (SELECT 1 FROM home_visits hv WHERE hv.student_id = s.id AND hv.enrollment_id = e.id AND hv.status = "completed")';
            }
        }

        if (($filters['survey_status'] ?? '') === 'surveyed') $where[] = 'EXISTS(SELECT 1 FROM student_surveys ss WHERE ss.enrollment_id=e.id AND ss.cancelled_at IS NULL)';
        if (($filters['survey_status'] ?? '') === 'not_surveyed') $where[] = 'NOT EXISTS(SELECT 1 FROM student_surveys ss WHERE ss.enrollment_id=e.id AND ss.cancelled_at IS NULL)';

        // Risk level
        $filterRisk = !empty($filters['risk_level']);
        if ($filterRisk) {
            if ($filters['risk_level'] === 'high_any') {
                $where[] = "sr.risk_level IN ('high','critical')";
            } else {
                $where[] = 'sr.risk_level = ?';
                $params[] = $filters['risk_level'];
            }
        }

        // Missing GPS filter
        if (($filters['gps_status'] ?? '') === 'missing') {
            $where[] = "NOT EXISTS (SELECT 1 FROM student_addresses sa_gps WHERE sa_gps.student_id = s.id AND sa_gps.address_type = 'home' AND sa_gps.latitude IS NOT NULL AND sa_gps.longitude IS NOT NULL)";
        }

        $whereClause = implode(' AND ', $where);
        $riskJoin = 'LEFT JOIN student_risks sr ON sr.id = (
            SELECT latest_risk.id FROM student_risks latest_risk
            WHERE latest_risk.student_id=s.id AND latest_risk.enrollment_id=e.id
            ORDER BY latest_risk.assessed_at DESC, latest_risk.id DESC LIMIT 1
        )';
        $enrollmentJoin = $activityRoster ? 'JOIN' : 'LEFT JOIN';
        $countRiskJoin = $filterRisk ? $riskJoin : '';

        // Count query
        $countSql = "SELECT COUNT(DISTINCT s.id) 
                     FROM students s
                     {$enrollmentJoin} enrollments e ON s.id = e.student_id
                     {$countRiskJoin}
                     WHERE {$whereClause}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Data query
        $totalPages = (int)ceil($total / $perPage);
        if ($activityRoster) $page = min($page, max(1, $totalPages));
        $offset = ($page - 1) * $perPage;
        $groupTeacher=TeacherAssignment::nameSql();
        $visitStats = $activityRoster ? '' : ",
            (SELECT COUNT(*) FROM home_visits hv WHERE hv.student_id = s.id AND hv.enrollment_id = e.id AND hv.status = 'completed') AS visit_count,
            (SELECT hv3.id FROM home_visits hv3 WHERE hv3.student_id=s.id AND hv3.enrollment_id=e.id AND hv3.status='completed' ORDER BY hv3.visit_date DESC,hv3.id DESC LIMIT 1) AS latest_visit_id,
            (SELECT MAX(hv2.visit_date) FROM home_visits hv2 WHERE hv2.student_id = s.id AND hv2.enrollment_id = e.id AND hv2.status = 'completed') AS last_visit_date";
        $surveyStats = $activity === 'visit' ? '' : ",
            (SELECT COUNT(*) FROM student_surveys ss WHERE ss.enrollment_id = e.id AND ss.cancelled_at IS NULL) AS survey_count,
            (SELECT ss2.id FROM student_surveys ss2 WHERE ss2.enrollment_id = e.id AND ss2.cancelled_at IS NULL ORDER BY ss2.surveyed_at DESC, ss2.id DESC LIMIT 1) AS latest_survey_id,
            (SELECT MAX(ss3.surveyed_at) FROM student_surveys ss3 WHERE ss3.enrollment_id = e.id AND ss3.cancelled_at IS NULL) AS last_survey_at";
        $details = $activityRoster ? '' : ', sa.house_no, sa.moo, sa.subdistrict, sa.latitude, sa.longitude';
        $studentColumns = $activityRoster ? 's.id, s.student_code, s.prefix, s.firstname, s.lastname' : 's.*';
        $addressJoin = $activityRoster ? '' : "LEFT JOIN student_addresses sa ON sa.id = (
            SELECT MAX(address.id) FROM student_addresses address WHERE address.student_id = s.id AND address.address_type = 'home'
        )";
        $riskDetails = !$activityRoster || $filterRisk ? ', sr.risk_level, sr.total_score AS risk_score' : '';
        $dataRiskJoin = $riskDetails !== '' ? $riskJoin : '';
        $dataSql = "SELECT {$groupTeacher} AS group_teacher_name, {$studentColumns},
                           e.id AS enrollment_id, e.education_level, e.learning_center_id, e.teacher_id,
                           lc.center_name,
                           u.firstname AS teacher_firstname, u.lastname AS teacher_lastname
                           {$details}{$riskDetails}{$visitStats}{$surveyStats}
                    FROM students s
                    {$addressJoin}
                    {$enrollmentJoin} enrollments e ON s.id = e.student_id
                    LEFT JOIN learning_centers lc ON e.learning_center_id = lc.id
                    LEFT JOIN users u ON e.teacher_id = u.id
                    {$dataRiskJoin}
                    WHERE {$whereClause}
                    ORDER BY s.student_code ASC, s.id ASC, e.id ASC
                    LIMIT ? OFFSET ?";

        $dataParams = array_merge($params, [$perPage, $offset]);
        $dataStmt = $this->pdo->prepare($dataSql);
        $dataStmt->execute($dataParams);
        $data = $dataStmt->fetchAll();

        return [
            'data'        => $data,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Lightweight summary counts for 1-tap filter chips on roster pages
     */
    public function rosterSummary(int $termId, ?int $teacherId = null, ?int $centerId = null): array
    {
        $where = [
            's.deleted_at IS NULL',
            'e.academic_term_id = ?',
            "NOT EXISTS(SELECT 1 FROM sdl_links current_source WHERE current_source.entity='student' AND current_source.local_id=s.id AND current_source.source_present=0)",
        ];
        $params = [$termId];

        if ($teacherId) {
            $where[] = '(e.teacher_id = ? OR EXISTS(SELECT 1 FROM sdl_enrollment_teachers st WHERE st.enrollment_id=e.id AND st.teacher_id=?))';
            $params[] = $teacherId;
            $params[] = $teacherId;
        }
        if ($centerId) {
            $where[] = 'e.learning_center_id = ?';
            $params[] = $centerId;
        }

        $sql = "SELECT
                    COUNT(DISTINCT s.id) AS total,
                    COUNT(DISTINCT CASE WHEN EXISTS (
                        SELECT 1 FROM home_visits hv WHERE hv.student_id = s.id AND hv.enrollment_id = e.id AND hv.status = 'completed'
                    ) THEN s.id END) AS visited,
                    COUNT(DISTINCT CASE WHEN EXISTS (
                        SELECT 1 FROM student_surveys ss WHERE ss.enrollment_id = e.id AND ss.cancelled_at IS NULL
                    ) THEN s.id END) AS surveyed,
                    COUNT(DISTINCT CASE WHEN sr.risk_level IN ('high','critical') THEN s.id END) AS high_risk,
                    COUNT(DISTINCT CASE WHEN NOT EXISTS (
                        SELECT 1 FROM student_addresses sa WHERE sa.student_id = s.id AND sa.address_type = 'home' AND sa.latitude IS NOT NULL AND sa.longitude IS NOT NULL
                    ) THEN s.id END) AS missing_gps
                FROM students s
                JOIN enrollments e ON s.id = e.student_id
                LEFT JOIN student_risks sr ON sr.id = (
                    SELECT latest_risk.id FROM student_risks latest_risk
                    WHERE latest_risk.student_id = s.id AND latest_risk.enrollment_id = e.id
                    ORDER BY latest_risk.assessed_at DESC, latest_risk.id DESC LIMIT 1
                )
                WHERE " . implode(' AND ', $where);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        $total = (int)($row['total'] ?? 0);
        $visited = (int)($row['visited'] ?? 0);
        $surveyed = (int)($row['surveyed'] ?? 0);
        return [
            'total'        => $total,
            'visited'      => $visited,
            'not_visited'  => max(0, $total - $visited),
            'surveyed'     => $surveyed,
            'not_surveyed' => max(0, $total - $surveyed),
            'high_risk'    => (int)($row['high_risk'] ?? 0),
            'missing_gps'  => (int)($row['missing_gps'] ?? 0),
            'visit_pct'    => $total > 0 ? (int)round(($visited / $total) * 100) : 0,
            'survey_pct'   => $total > 0 ? (int)round(($surveyed / $total) * 100) : 0,
        ];
    }

    /**
     * Create student record
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO students (student_code, citizen_id, prefix, firstname, lastname, nickname, gender, birthdate, phone, email, occupation, profile_image, student_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['student_code'],
            $data['citizen_id'] ?? null,
            $data['prefix'] ?? null,
            $data['firstname'],
            $data['lastname'],
            $data['nickname'] ?? null,
            $data['gender'] ?? 'other',
            $data['birthdate'] ?? null,
            $data['phone'] ?? null,
            $data['email'] ?? null,
            $data['occupation'] ?? null,
            $data['profile_image'] ?? null,
            $data['student_status'] ?? 'active',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Update student record
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];
        $allowed = ['student_code', 'citizen_id', 'prefix', 'firstname', 'lastname', 'nickname', 'gender', 'birthdate', 'phone', 'email', 'occupation', 'profile_image', 'student_status'];

        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "{$f} = ?";
                $params[] = $data[$f];
            }
        }

        if (empty($fields)) return false;

        $params[] = $id;
        $stmt = $this->pdo->prepare("UPDATE students SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($params);
    }

    /**
     * Soft delete student
     */
    public function softDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE students SET deleted_at = NOW() WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

<?php
/**
 * ============================================================
 * Dashboard Controller
 * ============================================================
 */

if (!defined('APP_ROOT')) {
    die('Direct access not permitted');
}

require_once APP_ROOT.'/app/models/TeacherAssignment.php';

class DashboardController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /**
     * Show dashboard
     */
    public function index(): void
    {
        requireLogin();

        $termId = currentTermId();
        $userId = currentUserId() ?? 0;
        $role = currentRole() ?? '';

        // Get stats
        $stats = $this->getStats($termId, $userId, $role);

        // Get recent visits
        $recentVisits = $this->getRecentVisits($termId, $userId, $role, 5);

        // Get today's schedule


        // Get pending followups
        $pendingFollowups = $this->getPendingFollowups($userId, $role, 5);

        // Priority students queue (unvisited / high risk first) for quick action
        $priorityStudents = $this->getPriorityStudents($termId, $userId, $role, 6);

        // Activity window summary for teachers
        $teacherWindow = null;
        if ($role === 'teacher') {
            $centerId = currentLearningCenterId();
            if (!$centerId && !empty($priorityStudents[0]['learning_center_id'])) {
                $centerId = (int)$priorityStudents[0]['learning_center_id'];
            }
            if ($centerId) {
                $teacherWindow = [
                    'visit'  => centerActivityState($centerId, 'visit'),
                    'survey' => centerActivityState($centerId, 'survey'),
                ];
            }
        }

        // Get per-center progress summary for admins / executives
        $centerProgress = in_array($role, ['super_admin', 'admin', 'executive'], true)
            ? $this->getCenterProgress($termId)
            : [];

        // Get academic terms for filter
        $termModel = new AcademicTerm();
        $terms = $termModel->getActiveTerms();

        $pageTitle = 'แดชบอร์ด';
        $currentPage = 'dashboard';
        include APP_ROOT . '/app/views/layouts/header.php';
        include APP_ROOT . '/app/views/dashboard/index.php';
        include APP_ROOT . '/app/views/layouts/footer.php';
    }

    /**
     * Get dashboard statistics
     */
    private function getStats(?int $termId, int $userId, string $role): array
    {
        $teacherFilter = '';
        $params = [];

        if ($role === 'teacher') {
            $teacherFilter = ' AND (e.teacher_id = ? OR EXISTS(SELECT 1 FROM sdl_enrollment_teachers st WHERE st.enrollment_id=e.id AND st.teacher_id=?))';
            $params[] = $userId;
            $params[] = $userId;
        }

        // Total students in term
        $sql = "SELECT COUNT(DISTINCT e.student_id) FROM enrollments e 
                WHERE e.academic_term_id = ? AND e.enrollment_status = 'active'{$teacherFilter}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$termId], $params));
        $totalStudents = (int)$stmt->fetchColumn();

        // Visited students
        $sql = "SELECT COUNT(DISTINCT hv.student_id) FROM home_visits hv
                JOIN enrollments e ON hv.enrollment_id = e.id
                WHERE e.academic_term_id = ? AND hv.status = 'completed'{$teacherFilter}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$termId], $params));
        $visited = (int)$stmt->fetchColumn();

        // Count learners once even when they have several survey rounds.
        $sql = "SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
                WHERE e.academic_term_id = ? AND e.enrollment_status = 'active'
                AND EXISTS (SELECT 1 FROM student_surveys ss WHERE ss.enrollment_id = e.id AND ss.cancelled_at IS NULL){$teacherFilter}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$termId], $params));
        $surveyed = (int)$stmt->fetchColumn();

        // High risk students
        $sql = "SELECT COUNT(DISTINCT hv.student_id) FROM home_visits hv
                JOIN enrollments e ON hv.enrollment_id = e.id
                WHERE e.academic_term_id = ? AND hv.risk_level IN ('high','critical') 
                AND hv.status = 'completed' AND hv.id=(SELECT v.id FROM home_visits v WHERE v.enrollment_id=e.id AND v.status='completed' ORDER BY v.visit_date DESC,v.id DESC LIMIT 1){$teacherFilter}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$termId], $params));
        $highRisk = (int)$stmt->fetchColumn();

        // Pending followups
        $fParams = [];
        $fFilter = '';
        if ($role === 'teacher') {
            $fFilter = ' AND f.assigned_to = ?';
            $fParams[] = $userId;
        }
        $sql = "SELECT COUNT(*) FROM followups f
                WHERE f.status IN ('pending','in_progress'){$fFilter}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($fParams);
        $pendingFollowup = (int)$stmt->fetchColumn();

        // Today's completed records, rather than planned appointments.
        $sql="SELECT COUNT(*) FROM home_visits hv JOIN enrollments e ON e.id=hv.enrollment_id WHERE e.academic_term_id=? AND hv.visit_date=? AND hv.status='completed'{$teacherFilter}";
        $stmt=$this->pdo->prepare($sql); $stmt->execute(array_merge([$termId,date('Y-m-d')],$params));
        $todayVisits=(int)$stmt->fetchColumn();

        // Education levels breakdown
        $sql = "SELECT e.education_level, COUNT(DISTINCT e.student_id) as cnt 
                FROM enrollments e 
                WHERE e.academic_term_id = ? AND e.enrollment_status = 'active'{$teacherFilter}
                GROUP BY e.education_level";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$termId], $params));
        $levelMap = ['primary' => 0, 'lower_secondary' => 0, 'upper_secondary' => 0];
        while ($row = $stmt->fetch()) {
            if (isset($levelMap[$row['education_level']])) {
                $levelMap[$row['education_level']] = (int)$row['cnt'];
            }
        }

        // Risk levels breakdown
        $sql = "SELECT COALESCE(sr.risk_level, 'low') as rlevel, COUNT(DISTINCT sr.student_id) as cnt
                FROM student_risks sr
                JOIN enrollments e ON sr.enrollment_id = e.id
                WHERE e.academic_term_id = ? AND sr.id=(SELECT r.id FROM student_risks r WHERE r.enrollment_id=e.id ORDER BY r.assessed_at DESC,r.id DESC LIMIT 1){$teacherFilter}
                GROUP BY rlevel";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$termId], $params));
        $riskMap = ['low' => 0, 'medium' => 0, 'high' => 0, 'critical' => 0];
        while ($row = $stmt->fetch()) {
            if (isset($riskMap[$row['rlevel']])) {
                $riskMap[$row['rlevel']] = (int)$row['cnt'];
            }
        }

        return [
            'total_students'   => $totalStudents,
            'visited'          => $visited,
            'surveyed'         => $surveyed,
            'not_visited'      => $totalStudents - $visited,
            'high_risk'        => $highRisk,
            'pending_followup' => $pendingFollowup,
            'today_visits'     => $todayVisits,
            'visit_percent'    => $totalStudents > 0 ? round(($visited / $totalStudents) * 100, 1) : 0,
            'education_levels' => $levelMap,
            'risk_distribution'=> $riskMap,
        ];
    }

    /**
     * Get recent home visits
     */
    private function getRecentVisits(?int $termId, int $userId, string $role, int $limit = 5): array
    {
        $teacherFilter = '';
        $params = [$termId];

        if ($role === 'teacher') {
            $teacherFilter = ' AND (e.teacher_id = ? OR EXISTS(SELECT 1 FROM sdl_enrollment_teachers st WHERE st.enrollment_id=e.id AND st.teacher_id=?))';
            $params[] = $userId;
            $params[] = $userId;
        }

        $params[] = $limit;

        $teacherName=TeacherAssignment::nameSql();
        $stmt = $this->pdo->prepare(
            "SELECT {$teacherName} AS group_teacher_name,hv.*, s.prefix AS s_prefix, s.firstname AS s_firstname, s.lastname AS s_lastname,
                    s.profile_image, u.firstname AS t_firstname, u.lastname AS t_lastname
             FROM home_visits hv
             JOIN students s ON hv.student_id = s.id
             JOIN enrollments e ON hv.enrollment_id = e.id
             JOIN users u ON hv.teacher_id = u.id
             WHERE e.academic_term_id = ? AND hv.status = 'completed'{$teacherFilter}
             ORDER BY hv.visit_date DESC, hv.checkin_time DESC
             LIMIT ?"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get pending followups
     */
    private function getPendingFollowups(int $userId, string $role, int $limit = 5): array
    {
        $params = [];
        $filter = '';

        if ($role === 'teacher') {
            $filter = ' AND f.assigned_to = ?';
            $params[] = $userId;
        }

        $params[] = $limit;

        $stmt = $this->pdo->prepare(
            "SELECT f.*, s.prefix AS s_prefix, s.firstname AS s_firstname, s.lastname AS s_lastname
             FROM followups f
             JOIN students s ON f.student_id = s.id
             WHERE f.status IN ('pending','in_progress') AND f.deleted_at IS NULL{$filter}
             ORDER BY f.due_date ASC
             LIMIT ?"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get prioritized learners for quick action (high risk / unvisited / unsurveyed first)
     */
    private function getPriorityStudents(?int $termId, int $userId, string $role, int $limit = 6): array
    {
        if (!$termId) return [];
        $teacherFilter = '';
        $params = [$termId];

        if ($role === 'teacher') {
            $teacherFilter = ' AND (e.teacher_id = ? OR EXISTS(SELECT 1 FROM sdl_enrollment_teachers st WHERE st.enrollment_id=e.id AND st.teacher_id=?))';
            $params[] = $userId;
            $params[] = $userId;
        }
        $params[] = $limit;

        $stmt = $this->pdo->prepare(
            "SELECT s.id, s.student_code, s.prefix, s.firstname, s.lastname, s.nickname, s.phone,
                    e.id AS enrollment_id, e.education_level, e.learning_center_id,
                    lc.center_name,
                    sa.house_no, sa.moo, sa.subdistrict, sa.latitude, sa.longitude,
                    sr.risk_level,
                    (SELECT COUNT(*) FROM home_visits hv WHERE hv.student_id = s.id AND hv.enrollment_id = e.id AND hv.status = 'completed') AS visit_count,
                    (SELECT COUNT(*) FROM student_surveys ss WHERE ss.enrollment_id = e.id AND ss.cancelled_at IS NULL) AS survey_count
             FROM enrollments e
             JOIN students s ON s.id = e.student_id
             LEFT JOIN learning_centers lc ON lc.id = e.learning_center_id
             LEFT JOIN student_addresses sa ON sa.id = (
                 SELECT MAX(a.id) FROM student_addresses a WHERE a.student_id = s.id AND a.address_type = 'home'
             )
             LEFT JOIN student_risks sr ON sr.id = (
                 SELECT r.id FROM student_risks r WHERE r.student_id = s.id AND r.enrollment_id = e.id
                 ORDER BY r.assessed_at DESC, r.id DESC LIMIT 1
             )
             WHERE e.academic_term_id = ? AND e.enrollment_status = 'active' AND s.deleted_at IS NULL
               AND NOT EXISTS(SELECT 1 FROM sdl_links cs WHERE cs.entity='student' AND cs.local_id=s.id AND cs.source_present=0)
               {$teacherFilter}
             ORDER BY
               CASE WHEN sr.risk_level IN ('critical','high') THEN 0 ELSE 1 END ASC,
               CASE WHEN (SELECT COUNT(*) FROM home_visits hv WHERE hv.student_id = s.id AND hv.enrollment_id = e.id AND hv.status = 'completed') = 0 THEN 0 ELSE 1 END ASC,
               CASE WHEN (SELECT COUNT(*) FROM student_surveys ss WHERE ss.enrollment_id = e.id AND ss.cancelled_at IS NULL) = 0 THEN 0 ELSE 1 END ASC,
               s.firstname ASC
             LIMIT ?"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get visit & survey progress per learning center for district monitoring
     */
    private function getCenterProgress(?int $termId): array
    {
        if (!$termId) return [];
        $stmt = $this->pdo->prepare(
            "SELECT lc.id, lc.center_name,
                    COUNT(DISTINCT e.student_id) AS total_students,
                    COUNT(DISTINCT CASE WHEN EXISTS (
                        SELECT 1 FROM home_visits hv
                        WHERE hv.enrollment_id = e.id AND hv.status = 'completed'
                    ) THEN e.student_id END) AS visited,
                    COUNT(DISTINCT CASE WHEN EXISTS (
                        SELECT 1 FROM student_surveys ss
                        WHERE ss.enrollment_id = e.id AND ss.cancelled_at IS NULL
                    ) THEN e.student_id END) AS surveyed
             FROM learning_centers lc
             JOIN enrollments e ON e.learning_center_id = lc.id
             WHERE e.academic_term_id = ? AND e.enrollment_status = 'active'
             GROUP BY lc.id, lc.center_name
             ORDER BY visited DESC, total_students DESC, lc.center_name ASC"
        );
        $stmt->execute([$termId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $total = (int)$row['total_students'];
            $visited = (int)$row['visited'];
            $row['total_students'] = $total;
            $row['visited'] = $visited;
            $row['surveyed'] = (int)$row['surveyed'];
            $row['percent'] = $total > 0 ? round(($visited / $total) * 100, 1) : 0;
        }
        unset($row);
        return $rows;
    }

    /**
     * API - Dashboard stats (for AJAX refresh)
     */
    public function apiStats(): void
    {
        requireLogin();
        $termId = currentTermId();
        $stats = $this->getStats($termId, currentUserId() ?? 0, currentRole() ?? '');
        jsonResponse(true, '', $stats);
    }
}

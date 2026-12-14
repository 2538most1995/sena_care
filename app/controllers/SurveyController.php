<?php
if (!defined('APP_ROOT')) die();
require_once APP_ROOT.'/app/models/StudentSurvey.php';

class SurveyController
{
    public function index(): void
    {
        requireRole('super_admin','admin','teacher','executive');
        $terms=(new AcademicTerm())->getActiveTerms();
        $termId=(int)($_GET['term_id']??currentTermId()??($terms[0]['id']??0));
        $page=max(1,(int)($_GET['page']??1));
        $filters=['term_id'=>$termId,'search'=>trim($_GET['search']??''),'teacher_id'=>isTeacher()?currentUserId():null,'survey_status'=>$_GET['survey_status']??'','center_id'=>(int)($_GET['center_id']??0),'level'=>$_GET['level']??''];
        $studentModel = new Student();
        $roster = $studentModel->getAll($filters + ['activity' => 'survey'], $page, 20);
        $rosterSummary = $studentModel->rosterSummary($termId, $filters['teacher_id'] ?: null, $filters['center_id'] ?: null);
        $centers = (new LearningCenter())->forStudentRoster($termId, $filters['teacher_id']);
        $pageTitle='สำรวจผู้เรียนรายบุคคล'; $currentPage='surveys';
        include APP_ROOT.'/app/views/layouts/header.php';
        include APP_ROOT.'/app/views/surveys/index.php';
        include APP_ROOT.'/app/views/layouts/footer.php';
    }

    public function form(int $studentId): void
    {
        requireRole('super_admin','admin','teacher','executive');
        $termId=(int)($_GET['term_id']??$_POST['term_id']??currentTermId());
        $student=(new Student())->findById($studentId,$termId);
        if (!$student || empty($student['enrollment_id'])) { http_response_code(404); include APP_ROOT.'/app/views/errors/404.php'; return; }
        if (!$this->canAccess($studentId,$termId)) { http_response_code(403); include APP_ROOT.'/app/views/errors/403.php'; return; }

        $canCreate = canCreateSurveyForCenter(isset($student['learning_center_id']) ? (int)$student['learning_center_id'] : null);
        $model=new StudentSurvey(Database::getConnection());
        $enrollmentId=(int)$student['enrollment_id'];

        if ($_SERVER['REQUEST_METHOD']==='POST') {
            requireRole('super_admin','admin','teacher'); requireCsrf();
            if (!$canCreate) {
                if (isAjaxRequest()) jsonResponse(false, 'ปิดรับการสำรวจสำหรับศกร.นี้ ตามช่วงเวลาที่อำเภอกำหนด', null, 403);
                setFlash('danger','ปิดรับการสำรวจสำหรับศกร.นี้ ตามช่วงเวลาที่อำเภอกำหนด');
                redirect(url('surveys/'.$studentId.'?term_id='.$termId));
            }
            try {
                $revision = filter_var($_POST['revision'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
                $note = $_POST['note'] ?? '';
                if ($revision === false || !is_string($note)) throw new RuntimeException('ข้อมูลแบบสำรวจไม่ถูกต้อง กรุณาเปิดหน้าแบบสำรวจใหม่');
                $model->save($enrollmentId,currentUserId(),$_POST['answers']??[],trim($note),$revision);
                unset($_SESSION['survey_draft'][$enrollmentId]);
                $msg = 'บันทึกการสำรวจครั้งที่ '.($revision+1).' เรียบร้อย';
                if (isAjaxRequest()) {
                    $latest = $model->find($enrollmentId);
                    jsonResponse(true, $msg, [
                        'student_id'   => $studentId,
                        'survey_count' => $model->countActive($enrollmentId),
                        'latest_id'    => (int)($latest['id'] ?? 0),
                        'latest_at'    => !empty($latest['surveyed_at']) ? thaiDateTime($latest['surveyed_at']) : '',
                    ]);
                }
                setFlash('success', $msg);
                redirect(url('surveys/'.$studentId.'?term_id='.$termId));
            } catch (Throwable $e) {
                error_log('Survey save: '.$e->getMessage());
                $_SESSION['survey_draft'][$enrollmentId]=['answers'=>$_POST['answers']??[],'note'=>$_POST['note']??''];
                $errMsg = $e instanceof PDOException ? 'บันทึกไม่สำเร็จ กรุณาโหลดหน้าปัจจุบันแล้วลองใหม่' : $e->getMessage();
                if (isAjaxRequest()) jsonResponse(false, $errMsg, null, 422);
                setFlash('danger', $errMsg);
                redirect(url('surveys/'.$studentId.'?term_id='.$termId));
            }
        }

        $surveyRevision = $model->revision($enrollmentId);
        $survey = $model->find($enrollmentId);
        $surveyHistory = $model->history($enrollmentId);
        $questions = LearnerSurveyQuestions::definitions();
        $answersMap = $survey['answers'] ?? [];
        $draft=$_SESSION['survey_draft'][$enrollmentId]??null;
        if ($draft && is_array($draft['answers'])) $answersMap=$draft['answers'];
        $readOnly=isExecutive() || !$canCreate;
        if (isAjaxRequest() || !empty($_GET['embed'])) {
            ob_start();
            include APP_ROOT.'/app/views/surveys/_form_panel.php';
            jsonResponse(true, '', ['html' => ob_get_clean(), 'student_id' => $studentId]);
        }
        $pageTitle='สำรวจรายบุคคล: '.$student['firstname'].' '.$student['lastname']; $currentPage='surveys';
        include APP_ROOT.'/app/views/layouts/header.php';
        include APP_ROOT.'/app/views/surveys/form.php';
        include APP_ROOT.'/app/views/layouts/footer.php';
    }

    /** View one survey record (what was surveyed in that round). */
    public function detail(int $surveyId): void
    {
        requireRole('super_admin','admin','teacher','executive');
        $model=new StudentSurvey(Database::getConnection());
        $survey=$model->findById($surveyId);
        if (!$survey) { http_response_code(404); include APP_ROOT.'/app/views/errors/404.php'; return; }
        if (!$this->canAccess((int)$survey['student_id'],(int)$survey['academic_term_id'])) {
            http_response_code(403); include APP_ROOT.'/app/views/errors/403.php'; return;
        }
        $questions = LearnerSurveyQuestions::definitions();
        if (array_filter(array_keys($survey['answers']), 'is_int')) {
            $stmt = Database::getConnection()->prepare('SELECT id, section_name, question_text FROM assessment_questions WHERE form_id = ? ORDER BY sort_order, id');
            $stmt->execute([1]);
            $questions = array_merge($questions, $stmt->fetchAll());
        }
        $history=$model->history((int)$survey['enrollment_id']);
        $pageTitle='แบบสำรวจ: '.$survey['s_firstname'].' '.$survey['s_lastname']; $currentPage='surveys';
        include APP_ROOT.'/app/views/layouts/header.php';
        include APP_ROOT.'/app/views/surveys/detail.php';
        include APP_ROOT.'/app/views/layouts/footer.php';
    }

    /** Cancel a survey record and remove it from visible history and counts. */
    public function cancel(int $surveyId): void
    {
        requireRole('super_admin','admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
        requireCsrf();
        $model=new StudentSurvey(Database::getConnection());
        $survey=$model->findById($surveyId);
        if (!$survey) { http_response_code(404); include APP_ROOT.'/app/views/errors/404.php'; return; }
        if (!$this->canAccess((int)$survey['student_id'],(int)$survey['academic_term_id'])) {
            http_response_code(403); include APP_ROOT.'/app/views/errors/403.php'; return;
        }
        if ($model->cancel($surveyId, currentUserId())) {
            setFlash('success','ยกเลิกการสำรวจแล้ว รายการนี้จะไม่แสดงในประวัติ');
        } else {
            setFlash('warning','รายการนี้ถูกยกเลิกไปแล้ว');
        }
        redirect(url('surveys/'.$survey['student_id'].'?term_id='.$survey['academic_term_id']));
    }

    private function canAccess(int $studentId,int $termId): bool
    {
        if (isAdmin()||isExecutive()) return true;
        $stmt=Database::getConnection()->prepare('SELECT 1 FROM enrollments e WHERE e.student_id=? AND e.academic_term_id=? AND (e.teacher_id=? OR EXISTS(SELECT 1 FROM sdl_enrollment_teachers st WHERE st.enrollment_id=e.id AND st.teacher_id=?))');
        $stmt->execute([$studentId,$termId,currentUserId(),currentUserId()]); return (bool)$stmt->fetchColumn();
    }
}

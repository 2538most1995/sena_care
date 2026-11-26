<?php
if (!defined('APP_ROOT')) die('Direct access not permitted');
require_once APP_ROOT . '/app/models/Graduate.php';
require_once APP_ROOT . '/app/services/SdlApiClient.php';
require_once APP_ROOT . '/app/services/GraduateSyncService.php';
require_once APP_ROOT . '/app/services/GraduateDocuments.php';
require_once APP_ROOT . '/app/services/ImageUploader.php';

class GraduateController
{
    /** Outcome categories shown on the tracking form. */
    public const CATEGORIES = [
        'study'       => 'การศึกษาต่อ',
        'career'      => 'การประกอบอาชีพ',
        'development' => 'การพัฒนาตนเองและสังคม/ชุมชน',
    ];

    private Graduate $model;
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->model = new Graduate($this->pdo);
    }

    public function index(): void
    {
        requireRole('super_admin', 'admin', 'teacher', 'executive');

        $filters = [
            'term'            => trim((string)($_GET['term'] ?? '')),
            'search'          => mb_substr(trim(mb_scrub((string)($_GET['search'] ?? ''))), 0, 100),
            'center_id'       => (int)($_GET['center_id'] ?? 0),
            'tracking_status' => $_GET['tracking_status'] ?? '',
            'teacher_center_id' => currentLearningCenterId() ?? 0,
        ];
        $terms = $this->model->terms();
        if ($filters['term'] === '') {
            $filters['term'] = $filters['search'] !== '' ? 'all' : ($terms[0] ?? 'all');
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $teacherGroups = isTeacher() ? $this->teacherGroupCodes(currentUserId()) : null;
        $trackingSummary = $this->model->trackingSummary($filters, $teacherGroups);
        $roster = $this->model->getAll($filters, $page, 20, $teacherGroups);
        if (isAjaxRequest()) {
            ob_start();
            include APP_ROOT . '/app/views/graduates/_results.php';
            jsonResponse(true, '', ['html' => ob_get_clean(), 'term' => $filters['term']]);
        }
        $centers = (new LearningCenter())->getActive();

        $pageTitle = 'ติดตามผู้สำเร็จการศึกษา';
        $currentPage = 'graduates';
        include APP_ROOT . '/app/views/layouts/header.php';
        include APP_ROOT . '/app/views/graduates/index.php';
        include APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function show(int $id): void
    {
        requireRole('super_admin', 'admin', 'teacher', 'executive');

        $graduate = $this->requireAccessibleGraduate($id);
        $trackings = $this->model->trackings($id);
        $categories = self::CATEGORIES;
        $canTrack = hasRole('super_admin', 'admin', 'teacher');

        if (isAjaxRequest()) {
            $this->panelResponse($graduate, $trackings);
        }

        [$graduateDocuments, $documentsUnavailable] = $this->graduateDocuments($graduate);
        $pageTitle = 'ติดตามผู้สำเร็จการศึกษา: ' . $graduate['full_name'];
        $currentPage = 'graduates';
        include APP_ROOT . '/app/views/layouts/header.php';
        include APP_ROOT . '/app/views/graduates/show.php';
        include APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function storeTracking(int $id): void
    {
        requireRole('super_admin', 'admin', 'teacher');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        requireCsrf();

        $graduate = $this->requireAccessibleGraduate($id);

        $submitted = $_POST['categories'] ?? [];
        $submitted = is_array($submitted) ? $submitted : [];
        $categories = array_values(array_intersect(array_keys(self::CATEGORIES), $submitted));
        $detail = trim((string)($_POST['other_detail'] ?? ''));

        if (!$categories && $detail === '') {
            if (isAjaxRequest()) jsonResponse(false, 'กรุณาเลือกหมวดผลลัพธ์หรือพิมพ์รายละเอียดอย่างน้อยหนึ่งอย่าง', null, 422);
            setFlash('warning', 'กรุณาเลือกหมวดผลลัพธ์หรือพิมพ์รายละเอียดอย่างน้อยหนึ่งอย่าง');
            redirect(url('graduates/' . $id));
        }
        if (mb_strlen($detail) > 5000) {
            if (isAjaxRequest()) jsonResponse(false, 'รายละเอียดต้องไม่เกิน 5,000 ตัวอักษร', null, 422);
            setFlash('danger', 'รายละเอียดต้องไม่เกิน 5,000 ตัวอักษร');
            redirect(url('graduates/' . $id));
        }

        $imagePath = null;
        try {
            $imagePath = ImageUploader::saveOne($_FILES['photo'] ?? null, 'graduates', 'grad_' . $id);
            $this->model->saveTracking($id, currentUserId(), $categories, $detail, $imagePath);
            if (isAjaxRequest()) $this->panelResponse($graduate, $this->model->trackings($id), 'บันทึกผลการติดตามผู้สำเร็จการศึกษาแล้ว');
            setFlash('success', 'บันทึกผลการติดตามผู้สำเร็จการศึกษาแล้ว');
        } catch (Throwable $e) {
            if ($imagePath) {
                $absolute = APP_ROOT . '/' . $imagePath;
                if (is_file($absolute)) @unlink($absolute);
            }
            error_log('Graduate tracking: ' . $e->getMessage());
            if (isAjaxRequest()) jsonResponse(false, 'บันทึกไม่สำเร็จ กรุณาตรวจสอบรูปภาพและลองอีกครั้ง', null, 422);
            setFlash('danger', $e->getMessage());
        }
        redirect(url('graduates/' . $id));
    }

    /** Edit an existing tracking record. */
    public function editTracking(int $graduateId, int $trackingId): void
    {
        requireRole('super_admin', 'admin', 'teacher');
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            return;
        }
        if ($method === 'POST') requireCsrf();

        $graduate = $this->requireAccessibleGraduate($graduateId);
        $tracking = $this->model->findTracking($trackingId, $graduateId);
        if (!$tracking || $tracking['cancelled_at'] !== null) {
            $this->graduateError(404, 'ไม่พบผลการติดตามที่แก้ไขได้');
        }

        $editUrl = url('graduates/' . $graduateId . '/track/' . $trackingId . '/edit');
        if ($method === 'POST') {
            $submitted = $_POST['categories'] ?? [];
            $submitted = is_array($submitted) ? $submitted : [];
            $categories = array_values(array_intersect(array_keys(self::CATEGORIES), $submitted));
            $detail = trim((string)($_POST['other_detail'] ?? ''));
            if (!$categories && $detail === '') {
                if (isAjaxRequest()) jsonResponse(false, 'กรุณาเลือกหมวดผลลัพธ์หรือพิมพ์รายละเอียดอย่างน้อยหนึ่งอย่าง', null, 422);
                setFlash('warning', 'กรุณาเลือกหมวดผลลัพธ์หรือพิมพ์รายละเอียดอย่างน้อยหนึ่งอย่าง');
                redirect($editUrl);
            }
            if (mb_strlen($detail) > 5000) {
                if (isAjaxRequest()) jsonResponse(false, 'รายละเอียดต้องไม่เกิน 5,000 ตัวอักษร', null, 422);
                setFlash('danger', 'รายละเอียดต้องไม่เกิน 5,000 ตัวอักษร');
                redirect($editUrl);
            }

            $newImage = null;
            try {
                $newImage = ImageUploader::saveOne($_FILES['photo'] ?? null, 'graduates', 'grad_' . $graduateId);
                $this->pdo->beginTransaction();
                $current = $this->model->findTracking($trackingId, $graduateId, true);
                if (!$current || $current['cancelled_at'] !== null) {
                    $this->pdo->rollBack();
                    $this->deleteImage($newImage);
                    if (isAjaxRequest()) jsonResponse(false, 'รายการนี้ถูกยกเลิกแล้ว', null, 409);
                    setFlash('warning', 'รายการนี้ถูกยกเลิกแล้ว');
                    redirect(url('graduates/' . $graduateId));
                }
                $oldImage = $current['image_path'] ?: null;
                $imagePath = $newImage ?? (empty($_POST['remove_image']) ? $oldImage : null);
                $this->model->updateTracking($trackingId, $graduateId, $categories, $detail, $imagePath);
                $this->pdo->commit();
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                if ($newImage) $this->deleteImage($newImage);
                error_log('Graduate tracking edit: ' . $e->getMessage());
                if (isAjaxRequest()) jsonResponse(false, 'บันทึกไม่สำเร็จ กรุณาตรวจสอบรูปภาพและลองอีกครั้ง', null, 422);
                setFlash('danger', $e->getMessage());
                redirect($editUrl);
            }
            if ($oldImage !== $imagePath) $this->deleteImage($oldImage);
            if (isAjaxRequest()) $this->panelResponse($graduate, $this->model->trackings($graduateId), 'แก้ไขผลการติดตามแล้ว');
            setFlash('success', 'แก้ไขผลการติดตามแล้ว');
            redirect(url('graduates/' . $graduateId));
        }

        $categories = self::CATEGORIES;
        [$graduateDocuments, $documentsUnavailable] = $this->graduateDocuments($graduate);
        if (isAjaxRequest()) {
            $isPanel = true;
            ob_start();
            include APP_ROOT . '/app/views/graduates/edit.php';
            jsonResponse(true, '', ['html' => ob_get_clean(), 'graduate_id' => $graduateId]);
        }
        $pageTitle = 'แก้ไขผลการติดตาม: ' . $graduate['full_name'];
        $currentPage = 'graduates';
        include APP_ROOT . '/app/views/layouts/header.php';
        include APP_ROOT . '/app/views/graduates/edit.php';
        include APP_ROOT . '/app/views/layouts/footer.php';
    }

    public function cancelTracking(int $graduateId, int $trackingId): void
    {
        requireRole('super_admin', 'admin', 'teacher');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        requireCsrf();

        $graduate = $this->requireAccessibleGraduate($graduateId);
        if (!$this->model->findTracking($trackingId, $graduateId)) {
            $this->graduateError(404, 'ไม่พบผลการติดตาม');
        }
        $cancelled = $this->model->cancelTracking($trackingId, $graduateId, currentUserId());
        $message = $cancelled ? 'ยกเลิกผลการติดตามแล้ว' : 'รายการนี้ถูกยกเลิกแล้ว';
        if (isAjaxRequest()) $this->panelResponse($graduate, $this->model->trackings($graduateId), $message);
        setFlash('success', $message);
        redirect(url('graduates/' . $graduateId));
    }

    public function rotateTrackingImage(int $graduateId, int $trackingId): void
    {
        requireRole('super_admin', 'admin', 'teacher');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            jsonResponse(false, 'รองรับการบันทึกด้วย POST เท่านั้น', null, 405);
        }
        requireCsrf();
        $this->requireAccessibleGraduate($graduateId);
        $rotation = $_POST['rotation'] ?? '';
        $photoKey = $_POST['photo_key'] ?? '';
        if (!in_array($rotation, ['0', '90', '180', '270'], true) || !is_string($photoKey)) {
            jsonResponse(false, 'มุมหมุนรูปภาพไม่ถูกต้อง', null, 422);
        }

        try {
            $this->pdo->beginTransaction();
            $tracking = $this->model->findTracking($trackingId, $graduateId, true);
            if (!$tracking || $tracking['cancelled_at'] !== null || empty($tracking['image_path'])
                || !hash_equals(hash('sha256', $tracking['image_path']), $photoKey)) {
                $this->pdo->rollBack();
                jsonResponse(false, 'รูปหลักฐานหรือสถานะรายการเปลี่ยนแล้ว กรุณาเปิดรายการใหม่', null, 409);
            }
            $this->model->setTrackingImageRotation($trackingId, $graduateId, (int)$rotation);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('Graduate photo rotation: ' . $error->getMessage());
            jsonResponse(false, 'บันทึกมุมหมุนไม่สำเร็จ กรุณาลองอีกครั้ง', null, 500);
        }
        jsonResponse(true, 'บันทึกมุมหมุนแล้ว', ['rotation' => (int)$rotation]);
    }

    private function requireAccessibleGraduate(int $id): array
    {
        $graduate = $this->model->findById($id);
        if (!$graduate) $this->graduateError(404, 'ไม่พบผู้สำเร็จการศึกษา');
        if (!$this->canAccess($graduate)) $this->graduateError(403, 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้');
        return $graduate;
    }

    private function graduateError(int $status, string $message): never
    {
        if (isAjaxRequest()) jsonResponse(false, $message, null, $status);
        http_response_code($status);
        include APP_ROOT . '/app/views/errors/' . $status . '.php';
        exit;
    }

    private function graduateDocuments(array $graduate): array
    {
        $api = (new SdlApiClient())->withTimeout(5);
        if (!$api->enabled()) return [null, true];
        try {
            return [(new GraduateDocuments($api))->find($graduate), false];
        } catch (Throwable $error) {
            error_log('SDL graduate documents unavailable');
            return [null, true];
        }
    }

    private function panelResponse(array $graduate, array $trackings, string $message = ''): void
    {
        [$graduateDocuments, $documentsUnavailable] = $this->graduateDocuments($graduate);
        $categories = self::CATEGORIES;
        $canTrack = hasRole('super_admin', 'admin', 'teacher');
        $isPanel = true;
        ob_start();
        include APP_ROOT . '/app/views/graduates/show.php';
        $html = ob_get_clean();
        $activeTrackings = array_values(array_filter($trackings, static fn($tracking) => $tracking['cancelled_at'] === null));
        jsonResponse(true, $message, [
            'html' => $html,
            'graduate_id' => (int)$graduate['id'],
            'tracking_count' => count($activeTrackings),
            'latest_tracked_at' => $activeTrackings ? thaiDateTime($activeTrackings[0]['tracked_at']) : '',
        ]);
    }

    private function deleteImage(?string $path): void
    {
        if (!$path) return;
        $absolute = APP_ROOT . '/' . $path;
        if (is_file($absolute)) @unlink($absolute);
    }

    public function sync(): void
    {
        requireRole('super_admin', 'admin');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        requireCsrf();

        $term = trim((string)($_POST['term'] ?? ''));
        try {
            $summary = (new GraduateSyncService(new SdlApiClient(), $this->pdo))->syncHistory();
            setFlash('success', 'ดึงข้อมูลผู้สำเร็จการศึกษาตั้งแต่ภาคเรียน ' . $summary['from_term'] . ' ถึง ' . $summary['term'] . ' รวม ' . count($summary['terms']) . ' ภาคเรียน จำนวน ' . number_format($summary['graduates']) . ' คน');
            if ($term !== 'all' && !array_key_exists($term, $summary['terms'])) $term = $summary['term'];
        } catch (Throwable $e) {
            error_log('Graduate sync: ' . $e->getMessage());
            setFlash('danger', 'ดึงข้อมูลไม่สำเร็จ: ' . $e->getMessage());
        }
        redirect(url('graduates' . ($term !== '' ? '?term=' . urlencode($term) : '')));
    }

    /** Group codes assigned to a teacher at the source (from the synced snapshot). */
    private function teacherGroupCodes(?int $userId): array
    {
        if (!$userId) return [];
        $stmt = $this->pdo->prepare("SELECT snapshot FROM sdl_links WHERE entity = 'teacher' AND local_id = ?");
        $stmt->execute([$userId]);
        $snapshot = $stmt->fetchColumn();
        if ($snapshot) {
            $data = json_decode($snapshot, true);
            $groups = $data['assigned_groups'] ?? [];
            if (is_array($groups)) {
                $groups = array_values(array_filter(array_map('strval', $groups), static fn($value) => trim($value) !== ''));
                if ($groups) return $groups;
            }
        }
        return [];
    }

    private function canAccess(array $graduate): bool
    {
        if (isAdmin() || isExecutive()) return true;
        if (!isTeacher()) return false;

        $groupCode = $graduate['group_code'];
        $groups = $this->teacherGroupCodes(currentUserId());
        if ($groups) {
            return $groupCode !== null && in_array(ltrim($groupCode, '0'), array_map(static fn($code) => ltrim($code, '0'), $groups), true);
        }
        $centerId = currentLearningCenterId();
        return $centerId && (int)$graduate['learning_center_id'] === (int)$centerId;
    }
}

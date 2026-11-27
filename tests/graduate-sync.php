<?php
// Isolated MySQL tests: never write to the application's database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/services/SdlApiClient.php';
require APP_ROOT . '/app/services/GraduateSyncService.php';
require APP_ROOT . '/app/models/Graduate.php';
$cfg = require APP_ROOT . '/app/config/config.php';
$server = new PDO("mysql:host={$cfg['db_host']};port={$cfg['db_port']};charset=utf8mb4", $cfg['db_user'], $cfg['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'sena_graduates_test_' . bin2hex(random_bytes(5));
$checks = 0;
function check(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
}
class GraduateFixtureApi extends SdlApiClient
{
    public array $terms = ['1/2569', '2/2568', '1/2564', '2/2563'];
    public array $requests = [];
    public bool $outage = false;
    public bool $wrongTerm = false;
    public bool $duplicateCode = false;
    public bool $repeatCompletion = false;
    public function enabled(): bool { return true; }
    public function request(string $path, ?array $body = null): array
    {
        $this->requests[] = $path;
        parse_str(parse_url($path, PHP_URL_QUERY) ?? '', $query);
        if (!isset($query['term'])) return ['data' => [], 'meta' => ['terms' => $this->terms, 'selected_term' => '1/2569']];
        $term = $query['term'];
        $page = (int)($query['page'] ?? 1);
        if ($this->outage && $term === '1/2569' && $page === 2) throw new RuntimeException('fixture outage');
        $code = 'T' . str_replace('/', '', $term) . $page;
        if ($this->duplicateCode) $code = 'DUPLICATE';
        $level = 2;
        $name = $this->duplicateCode ? 'รายการขัดแย้ง ' . $page : 'ผู้สำเร็จการศึกษาทดสอบ';
        if ($this->repeatCompletion && ($term === '1/2564' || ($term === '2/2568' && $page === 1))) {
            $code = 'T125641';
            $level = $term === '1/2564' && $page === 1 ? 2 : 3;
            $name = 'ผู้เรียน   ทดลอง';
        }
        return ['data' => [[
            'code' => $code,
            'name' => ['full_name' => $name],
            'level' => ['id' => $level, 'label' => $level === 2 ? 'มัธยมศึกษาตอนต้น' : 'มัธยมศึกษาตอนปลาย'],
            'group' => ['code' => '220001', 'name' => 'กลุ่มทดสอบ'],
            'graduation_term' => $this->wrongTerm ? '2/2563' : $term,
        ]], 'meta' => ['pagination' => ['last_page' => 2]]];
    }
}
try {
    $server->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host={$cfg['db_host']};port={$cfg['db_port']};dbname=$name;charset=utf8mb4", $cfg['db_user'], $cfg['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    $pdo->exec('CREATE TABLE learning_centers (id INT UNSIGNED PRIMARY KEY, center_code VARCHAR(30)) ENGINE=InnoDB');
    $pdo->exec('CREATE TABLE users (id INT UNSIGNED PRIMARY KEY, firstname VARCHAR(100), lastname VARCHAR(100)) ENGINE=InnoDB');
    $pdo->exec(file_get_contents(APP_ROOT . '/database/graduates.sql'));
    $pdo->exec("INSERT INTO learning_centers VALUES (1, '0001')");
    $pdo->exec('INSERT INTO users (id) VALUES (1)');
    $api = new GraduateFixtureApi([]);
    $sync = new GraduateSyncService($api, $pdo);
    $summary = $sync->syncHistory();
    check($summary['graduates'] === 6, 'Every page of every eligible term imported');
    check(array_keys($summary['terms']) === ['1/2564', '2/2568', '1/2569'], 'Source terms sorted chronologically, before 1/2564 excluded');
    check($summary['term'] === '1/2569', 'Latest source term reported');
    check((int)$pdo->query('SELECT COUNT(*) FROM graduates WHERE learning_center_id=1')->fetchColumn() === 6, 'Historical groups mapped to centers');
    $id = (int)$pdo->query('SELECT MIN(id) FROM graduates')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO graduate_trackings(graduate_id,categories,other_detail,tracked_by) VALUES(?,?,?,?)');
    $stmt->execute([$id, '["study"]', 'ประวัติเดิม', 1]);
    $originalTrackingId = (int)$pdo->lastInsertId();
    $sync->syncHistory();
    check((int)$pdo->query('SELECT COUNT(*) FROM graduates')->fetchColumn() === 6, 'Repeated sync does not duplicate graduates');
    check((int)$pdo->query('SELECT graduate_id FROM graduate_trackings')->fetchColumn() === $id, 'Tracking remains linked to the same graduate ID');
    check($pdo->query('SELECT other_detail FROM graduate_trackings')->fetchColumn() === 'ประวัติเดิม', 'Tracking content preserved');
    $snapshot = $pdo->query('SELECT * FROM graduates ORDER BY id')->fetchAll();
    $api->terms[] = '2/2569';
    $api->outage = true;
    try { $sync->syncHistory(); throw new LogicException('Expected API outage'); }
    catch (RuntimeException $e) { check($e->getMessage() === 'fixture outage', 'Later-page API failure surfaced'); }
    check($pdo->query('SELECT * FROM graduates ORDER BY id')->fetchAll() === $snapshot, 'API failure leaves all destination rows unchanged');
    $api->outage = false;
    $summary = $sync->syncHistory();
    check($summary['term'] === '2/2569' && $summary['graduates'] === 8, 'New latest term automatically included');
    // Source discovery, import, and the real dropdown query must survive a year rollover.
    // Deliberately keep selected_term at 1/2569 and supply new terms out of order.
    array_unshift($api->terms, '2/2570', '1/2570');
    $summary = $sync->syncHistory();
    check($summary['term'] === '2/2570' && $summary['graduates'] === 12, 'New academic year discovered from API without a fixed ending term');
    $model = new Graduate($pdo);
    check(array_slice($model->terms(), 0, 3) === ['2/2570', '1/2570', '2/2569'], 'Dropdown automatically includes new terms in newest-first order');
    check($model->getAll(['term' => '1/2570'], 1, 20)['total'] === 2, 'New-year graduates filter correctly');
    $sync->syncHistory();
    check((int)$pdo->query('SELECT COUNT(*) FROM graduates')->fetchColumn() === 12, 'Repeated sync after a new year creates no duplicates');
    check((int)$pdo->query('SELECT graduate_id FROM graduate_trackings')->fetchColumn() === $id, 'Historical tracking remains linked after future-term imports');
    $api->wrongTerm = true;
    try { $sync->syncHistory(); throw new LogicException('Expected term mismatch rejection'); }
    catch (RuntimeException $e) { check(str_contains($e->getMessage(), 'ไม่ตรง'), 'Unexpected API fallback term rejected'); }
    $api->wrongTerm = false;
    $api->duplicateCode = true;
    $beforeConflict = (int)$pdo->query('SELECT COUNT(*) FROM graduates')->fetchColumn();
    try { $sync->syncHistory(); throw new LogicException('Expected duplicate rejection'); }
    catch (RuntimeException $e) { check(str_contains($e->getMessage(), 'รายละเอียดไม่ตรงกัน'), 'Conflicting copies of one completion are rejected'); }
    check((int)$pdo->query('SELECT COUNT(*) FROM graduates')->fetchColumn() === $beforeConflict, 'Conflicting completion rolls back the import');
    $api->duplicateCode = false;
    $summary = $sync->sync('1/2564');
    check($summary['term'] === '1/2564' && $summary['graduates'] === 2, 'Single-term sync remains supported');

    $filters = ['term' => '1/2564', 'tracking_status' => 'untracked', 'search' => 'T125642', 'teacher_center_id' => 1];
    $photoPath = 'public/uploads/graduates/test-evidence.jpg';
    $secondTrackingId = $model->saveTracking($id, 1, [], 'ติดตามครั้งที่สอง', $photoPath);
    $model->setTrackingImageRotation($secondTrackingId, $id, 90);
    $model->updateTracking($secondTrackingId, $id, [], 'แก้รายละเอียด', $photoPath);
    check((int)$model->findTracking($secondTrackingId, $id)['image_rotation'] === 90, 'Editing the note preserves the photo rotation');
    $model->updateTracking($secondTrackingId, $id, [], 'แนบใหม่', 'replacement.jpg');
    check((int)$model->findTracking($secondTrackingId, $id)['image_rotation'] === 0, 'A replacement photo starts in its original orientation');
    $model->updateTracking($secondTrackingId, $id, [], 'ติดตามครั้งที่สอง', $photoPath);
    $pdo->exec("INSERT INTO learning_centers VALUES (2, '0002')");
    $pdo->exec("UPDATE graduates SET learning_center_id = 2, group_code = '230002' WHERE student_code = 'T125642'");
    $outcomes = static fn(int $study, int $career, int $development): array => compact('study', 'career', 'development');
    $emptyOutcomes = $outcomes(0, 0, 0);
    $model->updateTracking($secondTrackingId, $id, ['study', 'development'], 'ติดตามครั้งที่สอง', $photoPath);
    $mixedSummary = ['total' => 2, 'tracked' => 1, 'untracked' => 1, 'outcomes' => $outcomes(1, 0, 1)];
    check($model->trackingSummary($filters) === $mixedSummary, 'Summary counts each graduate once and ignores roster search and status');
    check($model->getAll($filters, 1, 1)['total'] === 1, 'Roster search and status still apply before pagination');
    $lastPage = $model->getAll($filters, 2, 1);
    check($lastPage['page'] === 1 && count($lastPage['data']) === 1, 'Roster falls back to the last available page when a filtered page disappears');
    check($model->trackingSummary(['term' => '2/2568']) === ['total' => 2, 'tracked' => 0, 'untracked' => 2, 'outcomes' => $emptyOutcomes], 'Summary changes with the selected term');
    $untrackedSummary = ['total' => 1, 'tracked' => 0, 'untracked' => 1, 'outcomes' => $emptyOutcomes];
    check($model->trackingSummary($filters + ['center_id' => 2]) === $untrackedSummary, 'Summary follows the selected center');
    check($model->trackingSummary($filters, ['230002']) === $untrackedSummary, 'Summary is restricted to the assigned group');
    check($model->trackingSummary($filters, []) === ['total' => 1, 'tracked' => 1, 'untracked' => 0, 'outcomes' => $outcomes(1, 0, 1)], 'Summary falls back to the teacher center when no group is assigned');
    check($model->trackingSummary(['term' => '1/2564'], []) === ['total' => 0, 'tracked' => 0, 'untracked' => 0, 'outcomes' => $emptyOutcomes], 'Teacher without a group or center sees zero counts');
    $pendingId = (int)$pdo->query("SELECT id FROM graduates WHERE student_code = 'T125642'")->fetchColumn();
    $pendingTrackingId = $model->saveTracking($pendingId, 1, [], 'บันทึกเฉพาะรายละเอียด', null);
    check($model->trackingSummary($filters) === ['total' => 2, 'tracked' => 2, 'untracked' => 0, 'outcomes' => $outcomes(1, 0, 1)], 'Detail-only tracking changes the tracked total without adding an outcome');
    $model->updateTracking($pendingTrackingId, $pendingId, ['career'], '', null);
    check($model->trackingSummary($filters, ['230002'])['outcomes'] === $outcomes(0, 1, 0), 'An edit updates the outcomes for the assigned group');
    $term = ['term' => '1/2564'];
    check($model->getAll($term, 1, 20, ['00220001'])['total'] === 1, 'Leading zeroes do not hide the assigned group from the roster');
    check(!$model->cancelTracking($secondTrackingId, $pendingId, 1), 'Cancellation cannot affect a tracking record under another graduate');
    check($model->cancelTracking($secondTrackingId, $id, 1), 'Latest tracking can be cancelled');
    check($model->trackingSummary($term)['outcomes'] === $outcomes(1, 1, 0), 'Cancellation removes a category only when no active record for that graduate still has it');
    $cancelled = $model->findTracking($secondTrackingId, $id);
    check($cancelled['cancelled_at'] !== null && (int)$cancelled['cancelled_by'] === 1 && $cancelled['image_path'] === $photoPath, 'Cancellation preserves the record and evidence reference with audit fields');
    check(!$model->cancelTracking($secondTrackingId, $id, 1) && !$model->updateTracking($secondTrackingId, $id, ['study'], 'stale edit', null), 'Repeated cancellation and stale edits leave cancelled history intact');
    $row = $model->getAll($term + ['search' => 'T125641'], 1, 1)['data'][0];
    check((int)$row['tracking_count'] === 1 && (int)$row['latest_tracking_id'] === $originalTrackingId, 'Roster shows the newest active record after cancellation');
    check($model->cancelTracking($originalTrackingId, $id, 1) && $model->trackingSummary($term) === ['total' => 2, 'tracked' => 1, 'untracked' => 1, 'outcomes' => $outcomes(0, 1, 0)], 'Cancelling the last active record moves one graduate to untracked');
    check($model->getAll($term + ['tracking_status' => 'untracked'], 1, 20)['total'] === 1 && count($model->trackings($id)) === 2, 'Untracked filter excludes cancelled records while history retains them');
    $model->saveTracking($id, 1, ['study'], '', null);
    check($model->trackingSummary($term)['tracked'] === 2, 'A graduate can be tracked again after cancellation');

    $api->repeatCompletion = true;
    $sync->syncHistory();
    $allTerms = ['term' => 'all', 'search' => 'ผู้เรียน ทดลอง'];
    $matches = $model->getAll($allTerms, 1, 20)['data'];
    check(count($matches) === 3 && $matches[0]['graduation_term'] === '2/2568', 'Name search finds distinct completions across terms, newest first');
    check($model->getAll(['term' => '1/2564'] + $allTerms, 1, 20)['total'] === 2, 'Selecting a term retains distinct levels within that term');
    check($model->getAll(['search' => '%'] + $allTerms, 1, 20)['total'] === 0, 'Search interprets percent signs literally');
    $repeatId = (int)$matches[0]['id'];
    check($repeatId !== $id && !$model->trackings($repeatId), 'A new completion has its own ID and history');
    $model->saveTracking($repeatId, 1, ['career'], 'ผลติดตามมัธยมศึกษาตอนปลาย', null);
    check($model->trackingSummary($allTerms)['outcomes'] === $outcomes(1, 2, 0), 'All terms count outcomes per completion across terms');
    $sync->syncHistory();
    check((int)$model->getAll($allTerms, 1, 20)['data'][0]['id'] === $repeatId
        && (int)$model->findTracking($originalTrackingId, $id)['graduate_id'] === $id
        && $model->trackings($repeatId)[0]['other_detail'] === 'ผลติดตามมัธยมศึกษาตอนปลาย', 'Resync preserves both completion IDs and their tracking histories');
    echo "Passed $checks checks (isolated database)." . PHP_EOL;
} finally {
    $pdo = null;
    $server->exec("DROP DATABASE IF EXISTS `$name`");
}

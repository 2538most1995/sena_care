<?php
// Uses temporary configuration and synthetic PDF data; never connects to MySQL.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT.'/app/services/TeacherVisitReport.php';
require APP_ROOT.'/app/helpers/response.php';
$directory = sys_get_temp_dir().'/sena-report-settings-'.bin2hex(random_bytes(6));
mkdir($directory, 0700);
$checks = 0;
$check = function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) throw new RuntimeException($message);
    $checks++;
};
$reject = function (callable $action, string $message) use ($check): void {
    try { $action(); } catch (InvalidArgumentException $error) { $check(true, $message); return; }
    throw new RuntimeException($message);
};
try {
    $store = new ReportSettings($directory.'/report.local.php');
    $defaults = $store->load();
    $check($defaults === ReportSettings::defaults(), 'Fresh installs use the default signature layout');
    $check($defaults['show_reporter'] && $defaults['show_reviewer'] && $defaults['show_director'] && !$defaults['show_date'], 'Default layout shows all three roles with no date line');
    $legacy = [
        'director_name'=>'ผู้รับรองเดิม', 'director_position'=>'ผู้อำนวยการเดิม',
        'director_label'=>'ผู้รับทราบรายงาน', 'reporter_label'=>'ผู้รายงาน', 'show_date'=>true,
    ];
    file_put_contents($directory.'/report.local.php', '<?php return ' . var_export($legacy, true) . ';');
    $upgraded = $store->load();
    $check($upgraded['director_name'] === $legacy['director_name'] && $upgraded['director_position'] === $legacy['director_position'], 'Legacy director name and position carry over');
    $check($upgraded['reporter_label'] === 'ผู้รับรายงาน' && $upgraded['director_label'] === 'ผู้รับรอง' && $upgraded['show_reviewer'] && !$upgraded['show_date'], 'Legacy default labels and date adopt the three-signer layout');
    $legacy['director_label'] = 'คำกำกับที่ตั้งเอง';
    $legacy['date_label'] = 'ลงวันที่';
    file_put_contents($directory.'/report.local.php', '<?php return ' . var_export($legacy, true) . ';');
    $upgraded = $store->load();
    $check($upgraded['director_label'] === $legacy['director_label'] && $upgraded['show_date'], 'Legacy custom labels and date option carry over');
    $input = ReportSettings::defaults();
    $input['director_name'] = 'นางสาวผู้ลงนาม ทดสอบ';
    $input['director_position'] = 'ครู รักษาการในตำแหน่งผู้อำนวยการศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอทดสอบ';
    $input['recipient_title'] = 'ผู้อำนวยการศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอทดสอบ';
    $input['reporter_position'] = 'ครูชำนาญการ';
    $input['reviewer_name'] = 'นายผู้ตรวจสอบ ทดสอบ';
    $input['reviewer_position'] = "หัวหน้างานคุณวุฒิ\r\nระดับมัธยมศึกษา";
    $input['signature_label'] = 'ลงลายมือชื่อ';
    $input['date_label'] = 'ลงวันที่';
    $input['unrecognized'] = 'must not persist';
    $saved = $store->save($input);
    $check((new ReportSettings($directory.'/report.local.php'))->load() === $saved, 'Values persist across instances');
    $check($saved['reviewer_position'] === "หัวหน้างานคุณวุฒิ\nระดับมัธยมศึกษา", 'Reviewer position retains normalized line breaks');
    $check(!isset($saved['unrecognized']), 'Only supported settings persist');
    $check((fileperms($directory.'/report.local.php') & 0777) === 0600, 'Configuration permissions are private');
    $reject(fn() => $store->save(array_replace($input, ['director_name'=>str_repeat('ก',151)])), 'Reject overlong Unicode names');
    $reject(fn() => $store->save(array_replace($input, ['reporter_name'=>['bad']])), 'Reject array text fields');
    $reject(fn() => $store->save(array_replace($input, ['reviewer_name'=>str_repeat('ก',151)])), 'Reject overlong reviewer names');
    $reject(fn() => $store->save(array_replace($input, ['show_director'=>['bad']])), 'Reject array checkbox fields');
    $check($store->load() === $saved, 'Rejected writes preserve the previous configuration');
    $unchecked = $input;
    foreach (ReportSettings::CHECKBOXES as $key=>$label) unset($unchecked[$key]);
    $check(!array_filter(array_intersect_key($store->save($unchecked), ReportSettings::CHECKBOXES)), 'Unchecked options persist as false');
    $visit = ['firstname'=>'ผู้เรียน','lastname'=>'ทดสอบ','prefix'=>'นางสาว','student_code'=>'TEST001',
        'group_teacher_name'=>'นายครู เจ้าของบันทึก','term_name'=>'2/2569','visit_date'=>'2026-11-08',
        'organization_name'=>'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอทดสอบ',
        'center_name'=>'ศกร. ทดสอบ','education_level'=>'upper_secondary','risk_level'=>'low',
        'status'=>'completed','visit_type'=>'home_visit','photos'=>[],'answers'=>[],
        'summary'=>'ทดสอบรายงานโดยไม่ใช้ข้อมูลจริง','teacher_recommendation'=>'ติดตามการเรียนอย่างต่อเนื่อง'];
    $html = VisitReportPdf::html($visit, null, $saved);
    $check(str_contains($html, $saved['director_name']) && str_contains($html, nl2br(ReportSettings::directorPositionForReport($saved['director_position']), false)), 'Individual reports use the saved director and position');
    $check(str_contains($html, '(นายผู้ตรวจสอบ ทดสอบ)') && str_contains($html, "หัวหน้างานคุณวุฒิ<br>\nระดับมัธยมศึกษา"), 'Individual reports use the saved reviewer and position');
    $updated = $store->save(array_replace($saved, ['reviewer_name'=>'ผู้ตรวจสอบคนใหม่', 'director_name'=>'ผู้รับรองคนใหม่']));
    $updatedHtml = VisitReportPdf::html($visit, null, $store->load());
    $check(str_contains($updatedHtml, $updated['reviewer_name']) && str_contains($updatedHtml, $updated['director_name']) && !str_contains($updatedHtml, $saved['reviewer_name']), 'New reviewer and director appear after saving');
    $datedHtml = VisitReportPdf::html($visit, null, array_replace($saved, ['show_date'=>true]));
    $check(substr_count($datedHtml, 'ลงวันที่ ..........') === 3, 'Date option adds a line to each visible signer');
    $check(str_contains($html, "ครู รักษาการในตำแหน่ง<br>\nผู้อำนวยการ"), 'Legacy acting-director title starts the director position on a new line');
    $check(ReportSettings::directorPositionForReport('รองผู้อำนวยการ') === 'รองผู้อำนวยการ', 'Ordinary deputy-director titles remain intact');
    $check(ReportSettings::directorPositionForReport('ครู รักษาการในตำแหน่ง ผู้อำนวยการ สกร.ระดับอำเภอเสนา') === "ครู รักษาการในตำแหน่ง\nผู้อำนวยการ สกร.ระดับอำเภอเสนา", 'Existing spaced acting-director title splits before director');
    $multiline = array_replace($saved, ['director_position'=>"ครู รักษาการในตำแหน่ง\r\nผู้อำนวยการ สกร.ระดับอำเภอเสนา", 'reporter_position'=>"ครูชำนาญการ\rผู้รายงาน"]);
    $multiline = $store->save($multiline);
    $check($store->load()['director_position'] === "ครู รักษาการในตำแหน่ง\nผู้อำนวยการ สกร.ระดับอำเภอเสนา", 'User-defined line breaks persist with normalized newlines');
    $htmlMultiline = VisitReportPdf::html($visit, null, $multiline);
    $check(str_contains($htmlMultiline, "ครู รักษาการในตำแหน่ง<br>\nผู้อำนวยการ สกร.ระดับอำเภอเสนา") && str_contains($htmlMultiline, "ครูชำนาญการ<br>\nผู้รายงาน"), 'Both signatory positions honor explicit newlines');
    $manual = "ครู\nรักษาการในตำแหน่ง ผู้อำนวยการ สกร.ระดับอำเภอเสนา";
    $check(ReportSettings::directorPositionForReport($manual) === $manual, 'Explicit line breaks take precedence over the legacy automatic split');
    $htmlUnsafePosition = VisitReportPdf::html($visit, null, array_replace($multiline, ['director_position'=>"<script>x</script>\nตำแหน่ง & ทดสอบ"]));
    $check(str_contains($htmlUnsafePosition, "&lt;script&gt;x&lt;/script&gt;<br>\nตำแหน่ง &amp; ทดสอบ") && !str_contains($htmlUnsafePosition, '<script>'), 'Multiline positions escape HTML before inserting line breaks');
    $check(str_contains($html, 'นายครู เจ้าของบันทึก') && str_contains($html, 'ครูชำนาญการ'), 'Blank reporter uses the actual teacher and saved position');
    $override = array_replace($saved, ['reporter_name'=>'นางผู้รายงาน เฉพาะกิจ']);
    $check(str_contains(VisitReportPdf::html($visit, null, $override), '(นางผู้รายงาน เฉพาะกิจ)'), 'Named reporter overrides the signature only');
    $unsafe = array_replace($saved, ['director_name'=>"<script>alert('x')</script> & test"]);
    $escaped = VisitReportPdf::html($visit, null, $unsafe);
    $check(!str_contains($escaped, '<script>') && str_contains($escaped, '&lt;script&gt;'), 'Signature output escapes HTML');
    $store->save($unsafe);
    $check($store->load()['director_name'] === $unsafe['director_name'], 'Quoted content round-trips without executing PHP');
    $hidden = array_replace($saved, ['show_director'=>false,'show_date'=>false]);
    $html = VisitReportPdf::html($visit, null, $hidden);
    $check(!str_contains($html, $saved['director_name']) && !str_contains($html, 'ลงวันที่ ..........'), 'Hidden director and dates are omitted');
    $hidden['show_reporter'] = false;
    $check(str_contains(VisitReportPdf::html($visit, null, $hidden), '(นายผู้ตรวจสอบ ทดสอบ)'), 'Reviewer can be shown on their own');
    $hidden['show_reviewer'] = false;
    $check(!str_contains(VisitReportPdf::html($visit, null, $hidden), 'การลงนามรับรองรายงาน'), 'No empty signature section when all signers are hidden');
    $check(!str_contains(VisitReportPdf::html($visit, '', $saved), $saved['director_name']), 'Explicit blank per-report director override is respected');
    $homeOnly = array_replace($visit, ['home_lat'=>'14.318116','home_lng'=>'100.412223']);
    $homeUrl = 'https://www.google.com/maps?q=14.318116%2C%20100.412223';
    $homeHtml = VisitReportPdf::html($homeOnly, null, $multiline);
    $check(str_contains($homeHtml, '<barcode code="'.$homeUrl.'"') && str_contains($homeHtml, 'เปิดแผนที่บ้านผู้เรียน'), 'Home-only GPS produces a QR code and accurately labeled map link');
    $bothGps = array_replace($homeOnly, ['checkin_latitude'=>'14.319','checkin_longitude'=>'100.413']);
    $bothHtml = VisitReportPdf::html($bothGps, null, $multiline);
    $check(str_contains($bothHtml, '<barcode code="https://www.google.com/maps?q=14.319000%2C%20100.413000"') && str_contains($bothHtml, 'เปิดแผนที่ตำแหน่งเช็คอิน'), 'Valid check-in remains the preferred QR destination');
    $invalidCheckin = array_replace($homeOnly, ['checkin_latitude'=>'91','checkin_longitude'=>'100.413']);
    $check(str_contains(VisitReportPdf::html($invalidCheckin, null, $multiline), '<barcode code="'.$homeUrl.'"'), 'Invalid check-in falls back to valid home coordinates');
    $noGps = array_replace($visit, ['home_lat'=>'invalid','home_lng'=>'100','checkin_latitude'=>'14','checkin_longitude'=>null]);
    $check(!str_contains(VisitReportPdf::html($noGps, null, $multiline), '<barcode '), 'No QR or misleading destination when neither coordinate pair is valid');
    $report = ['teacher'=>['prefix'=>'นาย','firstname'=>'ครู','lastname'=>'เจ้าของบันทึก','organization_name'=>'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอทดสอบ'],
        'term'=>['term_name'=>'2/2569'],'assigned'=>1,'visitedStudents'=>1,'highRisk'=>0,'photoCount'=>0,'visits'=>[$visit]];
    $individual = (new VisitReportPdf())->pdf($visit, $saved);
    // Ignore the invisible line-break opportunities added for mPDF.
    $memoHtml = fn($v, $settings) => preg_replace('~<span[^>]*> </span>~', '', VisitReportPdf::memoHtml($v, $settings));
    $memo = $memoHtml($visit, $saved);
    $check(str_contains($memo, 'บันทึกข้อความ') && str_contains($memo, 'resources/images/garuda.png') && is_file(APP_ROOT.'/resources/images/garuda.png'), 'Internal memorandum uses the packaged Garuda');
    $check(str_contains($memo, $saved['recipient_title']) && str_contains($memo, $visit['group_teacher_name']) && str_contains($memo, '๘ พฤศจิกายน ๒๕๖๙'), 'Memo uses the configured recipient, visit teacher and actual visit date');
    $check(str_contains($memo, 'ศธ ๐๗๐๖๓.๑๕ /') && str_contains($memo, 'ด้วยข้าพเจ้า นายครู เจ้าของบันทึก ตำแหน่งครูชำนาญการ ได้ดำเนินการลงพื้นที่เยี่ยมบ้านผู้เรียนรายบุคคล คือ นางสาวผู้เรียน ทดสอบ'), 'Memo reference and configured title precede the visit details');
    $check(str_contains($memo, 'ผู้เรียนระดับมัธยมศึกษาตอนปลาย ศกร. ทดสอบ ภาคเรียนที่ ๒/๒๕๖๙ เมื่อวันที่ ๘ พฤศจิกายน ๒๕๖๙ เพื่อศึกษาข้อมูลพื้นฐาน สภาพความเป็นอยู่ ปัญหา อุปสรรค ตลอดจนความพร้อมและความต้องการในการเรียนรู้ของผู้เรียน'), 'Learner, term, date and purpose use the official order');
    $customMemo = $memoHtml($visit, array_replace($override, ['reporter_position'=>"ตำแหน่งครูชำนาญการ\nผู้รายงาน"]));
    $check(str_contains($customMemo,'ด้วยข้าพเจ้า นางผู้รายงาน เฉพาะกิจ ตำแหน่งครูชำนาญการ ได้ดำเนินการ'), 'The introduction honors overrides without duplicating the title or signature annotations');
    $hiddenMemo = $memoHtml($visit, $hidden);
    $check(!str_contains($hiddenMemo, 'ความเห็นของผู้ตรวจสอบ') && !str_contains($hiddenMemo, $saved['director_name']) && !str_contains($hiddenMemo, $visit['group_teacher_name']), 'Hidden signatures stay hidden on the memo');
    $phoneMemo = $memoHtml(array_replace($visit, [
        'visit_type'=>'phone', 'organization_phone'=>'012-345', 'firstname'=>'<b>ทดสอบ</b>',
        'followup_required'=>true, 'next_followup_date'=>'2026-12-21',
    ]), $override);
    $check(str_contains($phoneMemo, 'ทางโทรศัพท์') && !str_contains($phoneMemo, 'เยี่ยมบ้าน') && str_contains($phoneMemo, '๒๑ ธันวาคม ๒๕๖๙'), 'Telephone follow-up is not presented as an in-person visit');
    $check(str_contains($phoneMemo, '๐๑๒-๓๔๕') && str_contains($phoneMemo, '&lt;b&gt;ทดสอบ&lt;/b&gt;') && str_contains($phoneMemo, $override['reporter_name']), 'Memo uses the office phone, escapes the student name and honors the signer override');
    $senaMemo = $memoHtml(array_replace($visit, ['organization_name'=>'สกร.ระดับอำเภอเสนา', 'organization_phone'=>'035-201-234']), $saved);
    $check(str_contains($senaMemo, '๐๓๕-๙๐๐-๐๙๑') && !str_contains($senaMemo, '๐๓๕-๒๐๑-๒๓๔'), 'Sena district memo replaces legacy placeholder phone with official 035-900-091');
    $customPhoneMemo = $memoHtml(array_replace($visit, ['organization_name'=>'สกร.ระดับอำเภอเสนา', 'organization_phone'=>'035-201-234']), array_replace($saved, ['office_phone'=>'035-111-222']));
    $check(str_contains($customPhoneMemo, '๐๓๕-๑๑๑-๒๒๒'), 'Configured office_phone setting overrides the memo phone');
    foreach (['draft', 'cancelled'] as $status) {
        $unsubmitted = (new VisitReportPdf())->pdf(array_replace($visit, ['status'=>$status]), $saved);
        $check(preg_match_all('~/Type\s*/Page\b~', $unsubmitted) === 2, $status.' records have no submission memo');
    }
    $teacher = (new TeacherVisitReport(new PDO('sqlite::memory:')))->pdf($report, null, $saved);
    $check(str_starts_with($individual,'%PDF-') && strlen($individual)>10000, 'Individual PDF renders');
    $check(str_starts_with($teacher,'%PDF-') && strlen($teacher)>10000, 'Teacher PDF and included visit render');
    $twoPhotoVisit = array_replace($homeOnly, ['photos'=>[
        ['stored_name'=>'__report_fixture_missing_a.jpg','caption'=>'หลักฐานทดสอบ 1'],
        ['stored_name'=>'__report_fixture_missing_b.jpg','caption'=>'หลักฐานทดสอบ 2'],
    ]]);
    $twoPhotoPdf = (new VisitReportPdf())->pdf($twoPhotoVisit, $multiline);
    $check(preg_match_all('~/Type\s*/Page\b~', $twoPhotoPdf) === 3, 'One memo plus two report pages with photo slots, home QR and multiline signatures');
    // Optional destination retains only synthetic artifacts for visual QA.
    if (isset($argv[1])) {
        if (!is_dir($argv[1])) mkdir($argv[1],0700,true);
        file_put_contents($argv[1].'/individual.pdf', $individual);
        file_put_contents($argv[1].'/teacher.pdf', $teacher);
        file_put_contents($argv[1].'/multiline-individual.pdf', (new VisitReportPdf())->pdf($visit, $multiline));
        file_put_contents($argv[1].'/multiline-teacher.pdf', (new TeacherVisitReport(new PDO('sqlite::memory:')))->pdf($report, null, $multiline));
        file_put_contents($argv[1].'/home-qr.pdf', (new VisitReportPdf())->pdf($homeOnly, $multiline));
        $homeReport = array_replace($report, ['visits'=>[$homeOnly]]);
        file_put_contents($argv[1].'/home-qr-teacher.pdf', (new TeacherVisitReport(new PDO('sqlite::memory:')))->pdf($homeReport, null, $multiline));
        file_put_contents($argv[1].'/checkin-qr.pdf', (new VisitReportPdf())->pdf($bothGps, $multiline));
        $singleSigner = array_replace($multiline, ['show_reporter'=>false,'show_reviewer'=>false,'signature_label'=>'ลงชื่อ']);
        file_put_contents($argv[1].'/single-signature.pdf', (new VisitReportPdf())->pdf($homeOnly, $singleSigner));
        file_put_contents($argv[1].'/two-photo-slots.pdf', $twoPhotoPdf);
    }
    echo "Passed {$checks} report settings checks (no MySQL).\n";
} finally {
    foreach (glob($directory.'/*') as $file) unlink($file);
    rmdir($directory);
}

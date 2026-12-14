<?php
// All images, PDF cache and paths live in a disposable root; no database or user uploads.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$sourceRoot = dirname(__DIR__);
define('APP_ROOT', sys_get_temp_dir().'/sena-report-photos-'.bin2hex(random_bytes(6)));
mkdir(APP_ROOT, 0700);
$checks = 0;
$check = function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) throw new RuntimeException($message);
    $checks++;
};
try {
    foreach (['app','resources','vendor'] as $directory) symlink($sourceRoot.'/'.$directory, APP_ROOT.'/'.$directory);
    mkdir(APP_ROOT.'/public/uploads/visits', 0700, true);
    mkdir(APP_ROOT.'/storage', 0700);
    require APP_ROOT.'/app/services/TeacherVisitReport.php';
    require APP_ROOT.'/app/services/VisitReportWord.php';
    require APP_ROOT.'/app/helpers/response.php';
    $signatures = ReportSettings::defaults();
    $signatures['director_name'] = 'ผู้ลงนาม ทดสอบ';
    $signatures['director_position'] = "ครู รักษาการในตำแหน่ง\nผู้อำนวยการ สกร.ระดับอำเภอเสนา";
    $definitions = ['wide'=>[1600,900,[42,108,163]], 'standard'=>[1200,900,[84,139,93]],
        'portrait'=>[900,1200,[42,108,163]], 'square'=>[900,900,[84,139,93]]];
    $hashes = [];
    foreach ($definitions as $name=>[$width,$height,$rgb]) {
        $image = imagecreatetruecolor($width,$height);
        $background = imagecolorallocate($image,...$rgb);
        $white = imagecolorallocate($image,255,255,255);
        imagefill($image,0,0,$background);
        // The centered circle and cross reveal stretching or an off-center crop visually.
        imageellipse($image,(int)($width/2),(int)($height/2),240,240,$white);
        imageline($image,0,(int)($height/2),$width,(int)($height/2),$white);
        imageline($image,(int)($width/2),0,(int)($width/2),$height,$white);
        imagestring($image,5,(int)($width/2)-30,(int)($height/2)-30,$name,$white);
        $path = APP_ROOT.'/public/uploads/visits/'.$name.'.png';
        imagepng($image,$path); imagedestroy($image);
        $hashes[$name] = hash_file('sha256',$path);
    }
    $photo = fn(string $name) => ['stored_name'=>$name.'.png','caption'=>'ภาพทดสอบ '.$name];
    $visit = ['firstname'=>'ผู้เรียน','lastname'=>'ทดสอบ','prefix'=>'นางสาว','student_code'=>'PHOTO001',
        'group_teacher_name'=>'ครู เจ้าของบันทึก','term_name'=>'2/2569','visit_date'=>'2026-11-08',
        'center_name'=>'ศกร. ทดสอบ','education_level'=>'upper_secondary','risk_level'=>'low',
        'status'=>'completed','visit_type'=>'home_visit','answers'=>[],
        'home_lat'=>'14.318116','home_lng'=>'100.412223','summary'=>'ทดสอบกรอบรูปแนวนอน',
        'teacher_recommendation'=>'ติดตามการเรียนอย่างต่อเนื่อง'];
    $pdfs = [];
    foreach (['landscape'=>['wide','standard'], 'mixed'=>['portrait','square'],
        'single'=>['wide'], 'odd'=>['wide','standard','portrait']] as $name=>$images) {
        $record = $visit + ['photos'=>array_map($photo,$images)];
        $html = VisitReportPdf::html($record,null,$signatures);
        $check(!str_contains($html,'ไม่พบไฟล์รูปภาพแนบ'), $name.': valid photos render');
        $pdfs[$name] = (new VisitReportPdf())->pdf($record,$signatures);
        $check(str_starts_with($pdfs[$name],'%PDF-'), $name.': PDF renders');
        if (count($images)<=2) $check(preg_match_all('~/Type\s*/Page\b~',$pdfs[$name])===3, $name.': memo followed by two pages with photos, QR and signatures');
    }
    $detailedVisit = array_replace($visit, [
        'photos'=>[$photo('wide'),$photo('portrait')],
        'home_lat'=>null, 'home_lng'=>null,
        'checkin_latitude'=>'14.322556', 'checkin_longitude'=>'100.402158',
        'summary'=>"ผู้เรียนทำงานเป็นกะและเตรียมส่งงานช่วงเย็น\nตรวจดูพื้นที่สำหรับอ่านหนังสือและทำแบบฝึกหัด\nพูดคุยกับผู้เรียนและผู้ดูแลเรื่องการเข้าชั้นเรียน",
        'problem'=>"ตารางงานเปลี่ยนทุกสัปดาห์\nการเดินทางไปศูนย์ใช้เวลานาน\nช่วงกลางวันใช้อุปกรณ์ร่วมกับคนในครอบครัว",
        'student_need'=>"ขอรับเอกสารสำหรับทบทวนบทเรียนที่บ้าน\nขอนัดครูในช่วงวันหยุด\nต้องการวางแผนเรียนต่อควบคู่กับการทำงาน",
        'teacher_recommendation'=>"นัดส่งงานหลังเลิกงานและตกลงช่องทางติดต่อ\nประสานครูประจำกลุ่มเพื่อเตรียมเอกสาร\nประเมินผลการติดตามในรอบถัดไป",
        'followup_required'=>true, 'next_followup_date'=>'2026-11-15',
        'followups'=>[['title'=>'ติดตามแผนส่งงานกับผู้เรียน','status'=>'pending','due_date'=>'2026-11-15']],
    ]);
    $pdfs['detailed'] = (new VisitReportPdf())->pdf($detailedVisit, $signatures);
    $check(preg_match_all('~/Type\s*/Page\b~', $pdfs['detailed']) === 3, 'Detailed visit, two photos, check-in QR and all signers fit two A4 pages after the memo');
    $report = ['teacher'=>['prefix'=>'นาย','firstname'=>'ครู','lastname'=>'ทดสอบ','organization_name'=>'ศูนย์ทดสอบ'],
        'term'=>['term_name'=>'2/2569'],'assigned'=>1,'visitedStudents'=>1,'highRisk'=>0,'photoCount'=>2,
        'visits'=>[$detailedVisit]];
    $pdfs['teacher'] = (new TeacherVisitReport(new PDO('sqlite::memory:')))->pdf($report,null,$signatures);
    $check(preg_match_all('~/Type\s*/Page\b~',$pdfs['teacher'])===3, 'Teacher report keeps the detailed visit on two pages after the summary cover');
    $missing = $visit+['photos'=>[$photo('absent')]];
    $check(str_contains(VisitReportPdf::html($missing,null,$signatures),'ไม่พบไฟล์รูปภาพแนบ'), 'Missing files retain the existing placeholder');
    $service = new VisitReportWord($signatures);
    $wordFile = APP_ROOT.'/report.docx';
    $wordVisit = array_replace($detailedVisit, ['organization_name'=>'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอทดสอบ', 'lastname'=>'ทดสอบ & <ครู>']);
    $service->individual($wordVisit)->save($wordFile);
    $zip = new ZipArchive();
    $check($zip->open($wordFile) === true, 'DOCX is a ZIP package');
    for ($i=0; $i<$zip->numFiles; $i++) {
        $part = $zip->getNameIndex($i);
        if (preg_match('/\.(xml|rels)$/',$part)) {
            $check((new DOMDocument())->loadXML($zip->getFromIndex($i)), 'Valid XML: '.$part);
        }
    }
    $xml = $zip->getFromName('word/document.xml');
    $cover = str_replace("\u{200B}", '', explode('<w:sectPr>', $xml, 2)[0]);
    $check(str_contains($cover, 'ศธ ๐๗๐๖๓.๑๕ /') && str_contains($cover, 'ด้วยข้าพเจ้า ครู เจ้าของบันทึก ตำแหน่งครูศูนย์การเรียนรู้ ได้ดำเนินการลงพื้นที่เยี่ยมบ้านผู้เรียนรายบุคคล คือ นางสาวผู้เรียน ทดสอบ &amp; &lt;ครู&gt;'), 'Word includes the same reference, teacher, default title and learner as the PDF memo');
    $check(str_contains($cover, 'ภาคเรียนที่ ๒/๒๕๖๙ เมื่อวันที่ ๘ พฤศจิกายน ๒๕๖๙') && str_contains($cover, 'ตลอดจนความพร้อมและความต้องการในการเรียนรู้ของผู้เรียน'), 'Word includes the visit date and expanded purpose');
    $check(str_contains($xml,'บันทึกข้อความ') && substr_count($xml,'<w:sectPr>')===2 && str_contains($xml,'ทดสอบ &amp; &lt;ครู&gt;'), 'Editable cover and escaped learner details');
    $check(str_contains($xml,'thaiDistribute') && str_contains($xml,'w:szCs w:val="32"') && str_contains($xml,'w:val="th-TH"') && str_contains($xml,'w:val="dotted"'), 'Thai formatting for native Word paragraphs');
    $check(str_contains($xml,'ช่วงเย็น</w:t><w:br/>') && str_contains($xml,'<w:tbl>') && str_contains($xml,'ผู้ลงนาม ทดสอบ'), 'Manual line breaks, tables and signatures');
    $check(substr_count($zip->getFromName('word/header1.xml'),'<w:p>')===1 && str_contains($zip->getFromName('word/settings.xml'),'doNotExpandShiftReturn'), 'Single header paragraph and manual break compatibility');
    $check(substr_count($xml,'<w:drawing>')===4 && str_contains($zip->getFromName('word/_rels/document.xml.rels'),'14.322556%2C%20100.402158'), 'Garuda, two images and check-in QR with map link');
    $check(hash('sha256',$zip->getFromName('word/media/image2.png'))===$hashes['wide'], 'Photo is embedded and available offline');
    $zip->close();
    $long = str_repeat('ศึกษาความพร้อมในการเรียนรู้ภาษาไทย',5).' Word 2569';
    $hints = ThaiWordDocument::thaiBreaks($long);
    $check(str_replace("\u{200B}",'',$hints)===$long && (!class_exists(IntlBreakIterator::class) || $hints!==$long) && str_ends_with($hints,' Word 2569'), 'Break hints preserve the text and English tokens');
    $service->individual(array_replace($missing,['status'=>'cancelled']))->save(APP_ROOT.'/cancelled.docx');
    $zip->open(APP_ROOT.'/cancelled.docx');
    $cancelled = $zip->getFromName('word/document.xml');
    $check(!str_contains($cancelled,'บันทึกข้อความ') && str_contains($cancelled,'ไม่พบไฟล์รูปภาพแนบ'), 'No cover for cancelled records; missing images are labeled');
    $zip->close();
    foreach ($hashes as $name=>$hash) $check(hash_file('sha256',APP_ROOT.'/public/uploads/visits/'.$name.'.png')===$hash, $name.': original remains unchanged');
    if (isset($argv[1])) {
        if (!is_dir($argv[1])) mkdir($argv[1],0700,true);
        foreach ($pdfs as $name=>$bytes) file_put_contents($argv[1].'/'.$name.'.pdf',$bytes);
        copy($wordFile, $argv[1].'/detailed.docx');
    }
    echo "Passed {$checks} report photo checks (temporary images only).\n";
} finally {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isLink() || $file->isFile()) unlink($file->getPathname());
        else rmdir($file->getPathname());
    }
    rmdir(APP_ROOT);
}

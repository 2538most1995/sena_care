<?php
if (!defined('APP_ROOT')) die();
$escape=fn($s)=>htmlspecialchars((string)($s??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$text=fn($s)=>nl2br($escape(trim((string)($s??''))===''?'ไม่ได้บันทึก':$s));
['studentName'=>$studentName, 'teacherName'=>$teacherName, 'sections'=>$sections, 'address'=>$address,
 'checkin'=>$checkin, 'home'=>$home, 'mapLabel'=>$mapLabel, 'mapUrl'=>$mapUrl] = $details;
$pairs=function(array $items) use($text) {
    if (!$items) $items=[['ผลการสำรวจ','ไม่ได้บันทึก']];
    echo '<table class="formal-data" autosize="1"><tbody>';
    foreach(array_chunk($items,2) as $pair) {
        echo '<tr>';
        foreach($pair as $item) echo '<td class="field">'.$text($item[0]).'</td><td class="value">'.$text($item[1]).(!empty($item[2])?'<br><span class="small">มีคำตอบเดิมต่างกัน โปรดตรวจยืนยัน</span>':'').'</td>';
        if(count($pair)===1) echo '<td class="field"></td><td class="value"></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
};
$notes=function(array $items) use($text) {
    echo '<table class="formal-data notes" autosize="1"><tbody>';
    foreach($items as $item) echo '<tr><td class="field">'.$text($item[0]).'</td><td>'.$text($item[1]).(!empty($item[2])?'<br><span class="small">คำตอบเดิมอีกชุดที่แตกต่างกัน</span>':'').'</td></tr>';
    echo '</tbody></table>';
};
?>
<style>
body {font-family:thsarabun;font-size:16pt;line-height:1.17;color:#263c53}
.formal-title {text-align:center;margin:0 0 6mm}
.formal-title h1 {font-size:20pt;font-weight:bold;color:#263c53;margin:0 0 1mm}
.formal-title p {margin:0.5mm 0}
.formal-subtitle {color:#657b94;font-size:14pt}
h2.formal-section {font-size:17pt;font-weight:bold;margin:5mm 0 2.5mm;color:#263c53;page-break-after:avoid}
table.formal-data {width:100%;border-collapse:collapse;font-size:15pt;table-layout:fixed;margin:0}
.formal-data td {border:0;border-bottom:0.2mm solid #d3dfea;padding:1.6mm 2.2mm;vertical-align:middle;line-height:1.14}
.formal-data .field {width:19%;background:#f0f4f8;color:#344d66}
.formal-data .value {width:31%;color:#263442}
.formal-data.notes .field {width:26%}
.formal-data.notes td {vertical-align:top}
.formal-caption {font-size:13pt;color:#657b94;margin:1.5mm 0 0}
.formal-photo {width:100%;border-collapse:collapse;page-break-inside:avoid;margin:0 0 3mm}
.formal-photo td {width:50%;text-align:center;border:0;padding:0 2mm;vertical-align:middle}
.formal-photo .photo-frame {height:55mm;vertical-align:top}
.formal-photo .photo-crop {width:82mm;border-collapse:collapse;margin:0 auto}
.formal-photo .photo-crop td {width:82mm;height:55mm;padding:0;border:0;background-repeat:no-repeat;background-position:50% 50%}
.formal-photo img {vertical-align:middle}
.formal-location {width:100%;border-collapse:collapse;font-size:14pt;background:#f0f4f8;page-break-inside:avoid}
.formal-location td {border:0;padding:2.5mm;vertical-align:middle}
.small {font-size:12pt;color:#657b94}
.formal-evidence .formal-title {margin-bottom:3mm}
.formal-evidence h2.formal-section {margin:2.5mm 0 1.5mm}
</style>
<div class="formal-title">
    <h1><?= $escape($v['organization_name']??'ระบบติดตามและเยี่ยมบ้านผู้เรียน สกร.') ?></h1>
    <p>รายงานผลการติดตามเยี่ยมบ้านผู้เรียนรายบุคคล</p>
    <p class="formal-subtitle">ภาคเรียน <?= $escape($v['term_name']??'-') ?> &nbsp; • &nbsp; วันที่เยี่ยม <?= $escape(thaiDate($v['visit_date'])) ?></p>
</div>
<h2 class="formal-section">1. &nbsp; ข้อมูลทั่วไปและการเยี่ยมบ้าน</h2>
<?php $pairs($details['general']); ?>
<?php if($address!==''): ?><p class="formal-caption"><b>ที่อยู่ผู้เรียน:</b> <?= $escape($address) ?></p><?php endif; ?>

<h2 class="formal-section">2. &nbsp; สภาพครอบครัวและการดำรงชีวิต</h2>
<?php $pairs($sections['family']); ?>
<h2 class="formal-section">3. &nbsp; ความพร้อมด้านการเรียนรู้</h2>
<?php $pairs($sections['learning']); ?>
<h2 class="formal-section">4. &nbsp; ปัญหา ความเสี่ยง และความต้องการ</h2>
<?php $pairs($sections['needs']); ?>
<?php if($sections['other']): ?><h2 class="formal-section">ผลสำรวจเพิ่มเติม</h2><?php $notes($sections['other']); endif; ?>

<h2 class="formal-section">5. &nbsp; สรุปผลการเยี่ยมและข้อเสนอแนะ</h2>
<?php
$notes($details['summaryItems']);
?>

<!--REPORT_CHUNK-->
<div class="formal-evidence">
<div class="formal-title">
    <h1>หลักฐานประกอบการเยี่ยมบ้านและการรับรองรายงาน</h1>
    <p class="formal-subtitle"><?= $escape($studentName) ?> &nbsp; | &nbsp; รหัส <?= $escape($v['student_code']) ?> &nbsp; | &nbsp; <?= $escape(thaiDate($v['visit_date'])) ?></p>
</div>
<h2 class="formal-section">6. &nbsp; ภาพประกอบการเยี่ยมบ้าน (<?= count($v['photos']) ?> รูป)</h2>
<?php foreach(array_chunk($v['photos'],2) as $pairIndex=>$pair): ?>
<table class="formal-photo"><tr>
<?php foreach($pair as $photo):
    $path=APP_ROOT.'/public/uploads/visits/'.basename($photo['stored_name']);
    $size=is_file($path)?@getimagesize($path):false;
    // mPDF table backgrounds support proportional width (4) or height (5) scaling.
    // Select the covering dimension; the fixed cell clips the excess at its center.
    if($size && $size[0]>0 && $size[1]>0) $resize=$size[0]/$size[1]>=82/55?5:4;
?><td class="photo-frame"><?php if($size): ?><table class="photo-crop"><tr><td style="background-image:url('<?= $escape($path) ?>');background-image-resize:<?= $resize ?>">&nbsp;</td></tr></table><?php else: ?><span class="formal-caption">ไม่พบไฟล์รูปภาพแนบ</span><?php endif; ?></td><?php endforeach; ?>
<?php if(count($pair)===1): ?><td></td><?php endif; ?>
</tr><tr><?php foreach($pair as $photoIndex=>$photo): ?><td><p class="formal-caption">ภาพที่ <?= $pairIndex*2+$photoIndex+1 ?> &nbsp; <?= $escape(trim((string)($photo['caption']??''))?:'หลักฐานที่แนบในบันทึกเยี่ยมบ้าน') ?></p></td><?php endforeach; ?><?php if(count($pair)===1): ?><td></td><?php endif; ?></tr></table>
<?php endforeach; ?>
<?php if(!$v['photos']): ?><p class="formal-caption">ไม่มีภาพแนบในบันทึกนี้</p><?php endif; ?>

<h2 class="formal-section">7. &nbsp; แนวทางการติดตามเพิ่มเติม</h2>
<?php $notes([['การติดตามผล',$details['followup']]]);
foreach($details['tasks'] as $task): ?><p class="formal-caption"><?= $escape($task) ?></p><?php endforeach; ?>

<div style="page-break-inside:avoid">
<h2 class="formal-section">8. &nbsp; การยืนยันพิกัด GPS และแผนที่</h2>
<table class="formal-location"><tr><td>
<b>พิกัดเช็คอิน:</b> <?= $escape($checkin??'ไม่ได้บันทึก') ?><br>
<b>พิกัดบ้านผู้เรียน:</b> <?= $escape($home??'ไม่ได้บันทึก') ?><br>
<b>ระยะห่างจากบ้าน:</b> <?= isset($v['distance_from_home'])?number_format((int)$v['distance_from_home']).' เมตร':'ไม่ได้บันทึก' ?>
<?php if($mapUrl): ?><br><a href="<?= $escape($mapUrl) ?>" style="color:#344d66">เปิดแผนที่<?= $escape($mapLabel) ?></a><?php endif; ?>
</td><?php if($mapUrl): ?><td style="width:30mm;text-align:center"><barcode code="<?= $escape($mapUrl) ?>" type="QR" size="0.8" error="M" /><br><span class="small">สแกนเปิดแผนที่</span></td><?php endif; ?></tr></table>

<?php if ($signatures['show_reporter'] || $signatures['show_reviewer'] || $signatures['show_director']): ?>
<h2 class="formal-section">9. &nbsp; การลงนามรับรองรายงาน</h2>
<?php $reporterDefaultName = $teacherName; include APP_ROOT.'/app/views/reports/_signatures.php'; ?>
<?php endif; ?>
</div>
</div>

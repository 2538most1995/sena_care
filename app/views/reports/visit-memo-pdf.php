<?php
if (!defined('APP_ROOT')) die('Direct access not permitted');
$memo = VisitReportContent::memo($visit, $signatures);
$memoText = static function (string $text): string {
    // Keep short names and dates intact. This font prints a box for raw U+200B in mPDF.
    $wrapped = preg_replace_callback('/[ก-๎]{14,}/u', fn($m) => thaiWordBreaks($m[0]), $text);
    return str_replace("\u{200B}", '<span style="font-size:0.1pt"> </span>', e($wrapped));
};
$signer = function (string $role) use ($signatures, $memo): void {
    $name = $role === 'reporter' ? $memo['reporter'] : $signatures[$role.'_name'];
    $position = $role === 'reporter' ? $memo['reporterPosition'] : $signatures[$role.'_position'];
    if ($role === 'director') $position = ReportSettings::directorPositionForReport($position);
?>
    <div class="memo-name">(<?= e($name ?: '....................................................') ?>)
    <?php if ($position !== ''): ?><br><?= nl2br(e($position), false) ?><?php endif; ?>
    <?php if ($signatures['show_date']): ?><br><?= e($signatures['date_label']) ?> .......... / .......... / ..........<?php endif; ?>
    </div>
<?php };
$reviewers = array_filter(['reviewer', 'director'], fn($role) => $signatures['show_'.$role]);
?>
<style>
.memo {font-family:thsarabun;font-size:16pt;color:#000;line-height:1.43}
.memo table {width:100%;border-collapse:collapse;font-size:16pt}
.memo td {padding:0;vertical-align:middle}
.memo .memo-title {font-size:29pt;font-weight:bold;text-align:center;line-height:35pt}
.memo .memo-label {font-size:20pt;font-weight:bold;padding-top:4.5mm;line-height:0.8;vertical-align:bottom}
.memo .memo-field {border-bottom:0.34mm dotted #000;padding:2mm 0 0 1mm;vertical-align:bottom;line-height:0.68}
.memo p {margin:6pt 0 0;text-indent:25mm;text-align:<?= class_exists(IntlBreakIterator::class) ? 'justify' : 'left' ?>}
.memo .memo-name {text-align:center;line-height:1.05}
.memo .memo-review td {vertical-align:top;padding:0 3mm}
.memo .memo-rule {height:8mm;border-bottom:0.2mm dotted #000}
</style>
<div class="memo">
    <table><tr>
        <td style="width:16mm"><img src="<?= e(APP_ROOT.'/resources/images/garuda.png') ?>" style="height:15mm" alt="ตราครุฑ"></td>
        <td class="memo-title">บันทึกข้อความ</td><td style="width:16mm"></td>
    </tr></table>
    <table><tr>
        <td class="memo-label" style="width:26mm">ส่วนราชการ</td>
        <td class="memo-field"><?= e($memo['office']) ?></td>
    </tr></table>
    <table><tr>
        <td class="memo-label" style="width:5mm">ที่</td><td class="memo-field" style="width:72mm"><?= e($memo['reference']) ?>&nbsp;</td>
        <td class="memo-label" style="width:15mm;padding-left:2mm">วันที่</td>
        <td class="memo-field"><?= e($memo['date']) ?></td>
    </tr></table>
    <table><tr>
        <td class="memo-label" style="width:13mm">เรื่อง</td>
        <td class="memo-field"><?= e($memo['subject']) ?></td>
    </tr></table>
    <div style="margin-top:14pt">เรียน &nbsp; <?= e($memo['recipient']) ?></div>
    <?php foreach ($memo['paragraphs'] as $paragraph): ?>
        <p><?= $memoText($paragraph) ?></p>
    <?php endforeach; ?>
    <?php if ($signatures['show_reporter']): ?>
        <div style="margin:19mm 0 0 75mm"><?php $signer('reporter'); ?></div>
    <?php endif; ?>
    <?php if ($reviewers): ?>
        <table class="memo-review" style="margin-top:14mm;page-break-inside:avoid"><tr>
        <?php foreach ($reviewers as $role): ?>
            <td style="width:50%;text-align:center">
                <b><?= $role === 'director' ? 'ความเห็นและข้อสั่งการของผู้อำนวยการ' : 'ความเห็นของผู้ตรวจสอบ' ?></b>
                <table>
                    <tr><td class="memo-rule">&nbsp;</td></tr>
                    <tr><td class="memo-rule">&nbsp;</td></tr>
                    <tr><td style="height:16mm">&nbsp;</td></tr>
                </table>
                <?php $signer($role); ?>
            </td>
        <?php endforeach; ?>
        </tr></table>
    <?php endif; ?>
</div>

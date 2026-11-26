<?php
if (!defined('APP_ROOT')) die('Direct access not permitted');
// Two signers share the top row. A full-width cell centers a signer on its own row.
$topSigners = array_filter(['reporter', 'reviewer'], fn($role) => $signatures['show_' . $role]);
$signatureRows = array_values(array_filter([$topSigners, $signatures['show_director'] ? ['director'] : []]));
?>
<?php if ($signatureRows): ?>
<table class="report-signatures" style="width:100%;border-collapse:collapse;page-break-inside:avoid;margin-top:2mm">
<?php foreach ($signatureRows as $rowIndex => $signatureColumns): ?>
<tr>
<?php foreach ($signatureColumns as $role):
    $signatureName = $signatures[$role . '_name'];
    if ($role === 'reporter' && $signatureName === '') $signatureName = $reporterDefaultName;
    $signaturePosition = $signatures[$role . '_position'];
    if ($role === 'director') $signaturePosition = ReportSettings::directorPositionForReport($signaturePosition);
    $singleColumn = count($signatureColumns) === 1;
?>
<td<?= $singleColumn ? ' colspan="2"' : '' ?> style="width:<?= $singleColumn ? '100' : '50' ?>%;border:0;text-align:center;vertical-align:top;padding:<?= $rowIndex > 0 ? '5mm' : '6mm' ?> 1mm 0">
<table align="center" style="width:85mm;border-collapse:collapse;font-size:15pt"><tr>
<td style="width:27mm;border:0;padding:0;text-align:right;vertical-align:top;line-height:1.2"><?= $escape($signatures['signature_label']) ?>&nbsp;</td>
<td style="width:31mm;border:0;padding:0;text-align:center;vertical-align:top;line-height:1.2">................................</td>
<td style="width:27mm;border:0;padding:0;text-align:left;vertical-align:top;line-height:1.2">&nbsp;<?= $escape($signatures[$role . '_label']) ?></td>
</tr><tr><td colspan="3" style="width:100%;border:0;padding:0;text-align:center;vertical-align:top;line-height:1.2">
(<?= $signatureName !== '' ? $escape($signatureName) : '....................................................' ?>)
<?php if ($signaturePosition !== ''): ?><br><?= nl2br($escape($signaturePosition), false) ?><?php endif; ?>
<?php if ($signatures['show_date']): ?><br><?= $escape($signatures['date_label']) ?> .......... / .......... / ..........<?php endif; ?>
</td></tr></table>
</td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>

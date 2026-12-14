<?php
if (!defined('APP_ROOT')) die('Direct access not permitted');
require_once APP_ROOT.'/app/services/VisitReportContent.php';
require_once APP_ROOT.'/app/services/ReportSettings.php';

/** Shared A4 document and individual visit layout for print and teacher exports. */
class VisitReportPdf
{
    public static function document(string $title, ?string $memo = null): \Mpdf\Mpdf
    {
        require_once APP_ROOT.'/vendor/autoload.php';
        $cache=APP_ROOT.'/storage/pdf-cache';
        if (!is_dir($cache) && !mkdir($cache,0700,true) && !is_dir($cache)) throw new RuntimeException('ไม่สามารถสร้างรายงาน PDF ได้');
        $defaults=(new \Mpdf\Config\FontVariables())->getDefaults();
        $pdf=new \Mpdf\Mpdf([
            'mode'=>'utf-8','format'=>'A4','margin_left'=>18,'margin_right'=>18,
            'margin_top'=>21,'margin_bottom'=>18,'margin_header'=>9,'margin_footer'=>9,
            'tempDir'=>$cache,'fontDir'=>[APP_ROOT.'/resources/fonts'],
            'fontdata'=>$defaults['fontdata']+['thsarabun'=>['R'=>'THSarabunNew.ttf','B'=>'THSarabunNew Bold.ttf','I'=>'THSarabunNew Italic.ttf','BI'=>'THSarabunNew BoldItalic.ttf','useOTL'=>0]],
            'default_font'=>'thsarabun','default_font_size'=>16,
            'shrink_tables_to_fit'=>1,
        ]);
        $pdf->SetTitle($title);
        $pdf->SetAuthor('SENA Care');
        if ($memo !== null) {
            // The memorandum has its own margins and is outside the numbered attachment.
            $pdf->AddPageByArray(['margin-left'=>30, 'margin-right'=>20, 'margin-top'=>15, 'margin-bottom'=>20]);
            $pdf->WriteHTML($memo);
            $pdf->AddPageByArray(['margin-left'=>18, 'margin-right'=>18, 'margin-top'=>21, 'margin-bottom'=>18, 'resetpagenum'=>1]);
        }
        $pdf->SetHTMLHeader('<div style="font-family:thsarabun;text-align:right;font-size:12pt;color:#657b94">SENA CARE &nbsp; | &nbsp; รายงานการติดตามเยี่ยมบ้านผู้เรียน</div>', '', $memo !== null);
        $pdf->SetHTMLFooter('<table style="width:100%;border-top:0.2mm solid #d6dfe7;font-family:thsarabun;font-size:12pt;color:#657b94"><tr><td style="border:0;padding-top:2mm">เอกสารเพื่อการติดตามดูแลผู้เรียน</td><td style="border:0;text-align:right;padding-top:2mm">หน้า {PAGENO} / {nbpg}</td></tr></table>');
        return $pdf;
    }

    public static function html(array $v, ?string $director = null, ?array $signatures = null): string
    {
        $signatures = $signatures === null ? (new ReportSettings())->load() : array_replace(ReportSettings::defaults(), $signatures);
        if ($director !== null) $signatures['director_name'] = $director;
        $details = VisitReportContent::details($v);
        ob_start();
        include APP_ROOT.'/app/views/reports/visit-pdf.php';
        return ob_get_clean();
    }

    public static function memoHtml(array $visit, array $signatures): string
    {
        ob_start();
        include APP_ROOT.'/app/views/reports/visit-memo-pdf.php';
        return ob_get_clean();
    }

    public function pdf(array $visit, ?array $signatures = null): string
    {
        $signatures = $signatures === null ? (new ReportSettings())->load() : array_replace(ReportSettings::defaults(), $signatures);
        $memo = $visit['status'] === 'completed' ? self::memoHtml($visit, $signatures) : null;
        $pdf=self::document('รายงานผลการเยี่ยมบ้านผู้เรียน - '.$visit['firstname'].' '.$visit['lastname'], $memo);
        self::writeVisit($pdf, $visit, $signatures);
        return $pdf->Output('',\Mpdf\Output\Destination::STRING_RETURN);
    }

    public static function writeVisit(\Mpdf\Mpdf $pdf, array $visit, ?array $signatures): void
    {
        [$body, $evidence] = explode('<!--REPORT_CHUNK-->', self::html($visit, null, $signatures), 2);
        $firstPage = max(1, $pdf->page);
        $pdf->WriteHTML($body);

        // Reuse the continuation page when the summary has already overflowed.
        if ($pdf->page === $firstPage) $pdf->AddPage();
        $pdf->WriteHTML($evidence);
    }
}

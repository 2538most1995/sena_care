<?php
use ThaiWordDocument as Word;

if (!defined('APP_ROOT')) die('Direct access not permitted');
require_once APP_ROOT.'/vendor/autoload.php';
require_once APP_ROOT.'/app/services/ThaiWordDocument.php';
require_once APP_ROOT.'/app/services/VisitReportContent.php';
require_once APP_ROOT.'/app/services/ReportSettings.php';

final class VisitReportWord
{
    private Word $doc;
    private array $settings;

    public function __construct(?array $settings = null)
    {
        $this->settings = $settings === null ? (new ReportSettings())->load() : array_replace(ReportSettings::defaults(), $settings);
    }

    public function individual(array $visit): Word
    {
        $this->doc = new Word();
        if ($visit['status'] === 'completed') {
            $this->memo($visit);
            $this->doc->endSection(true);
        }
        $this->visit($visit);
        return $this->doc;
    }

    public function teacher(array $report): Word
    {
        $this->doc = new Word();
        $teacher = $report['teacher'];
        $name = trim(($teacher['prefix'] ?? '').$teacher['firstname'].' '.$teacher['lastname']);
        $this->title('รายงานผลการเยี่ยมบ้านผู้เรียน');
        $this->doc->add(Word::paragraph(Word::run(($teacher['organization_name'] ?? '').'   ภาคเรียน '.$report['term']['term_name']), 'center', after:120));
        $this->doc->add(Word::paragraph(Word::run('เรียน   '.$this->settings['recipient_title'].' '.$this->settings['director_name'])));
        $reporter = $this->settings['reporter_name'] ?: $name;
        $this->doc->add(Word::paragraph(Word::run('ผู้รายงาน   '.$reporter.'      วันที่จัดทำ   '.thaiDate(date('Y-m-d')))));
        $this->doc->add(Word::paragraph(Word::run('ขอรายงานผลการติดตามและเยี่ยมบ้านผู้เรียน พร้อมผลประเมิน สรุปปัญหา แนวทางช่วยเหลือ และภาพประกอบ ตามรายละเอียดต่อไปนี้', hints:true), 'thaiDistribute', before:120, first:1417));
        $this->heading('1. สรุปผลการดำเนินงาน');
        $this->fields([
            ['ผู้เรียนในความรับผิดชอบปัจจุบัน',$report['assigned'].' คน'],
            ['ผู้เรียนที่เยี่ยมแล้ว',$report['visitedStudents'].' คน'],
            ['บันทึกเยี่ยมที่เสร็จสมบูรณ์',count($report['visits']).' ครั้ง'],
            ['ความเสี่ยงสูง / วิกฤต',$report['highRisk'].' คน'],
            ['รูปภาพแนบ',$report['photoCount'].' รูป'],
        ], false);
        $this->doc->add(Word::paragraph(Word::run('นับผู้เรียนที่เยี่ยมซ้ำเพียงครั้งเดียว โดยใช้ระดับความเสี่ยงจากการเยี่ยมครั้งล่าสุด รวมกรณีผู้ดูแลระบบบันทึกแทน',14,false,'526C81',hints:true)));
        $this->heading('2. รายการเยี่ยมบ้าน');
        $risk = ['low'=>'ปกติ / ต่ำ','medium'=>'ปานกลาง','high'=>'สูง','critical'=>'วิกฤต'];
        $rows = [array_map(fn($s) => self::cell($s,true), ['ลำดับ','ผู้เรียน / รหัสผู้เรียน','วันที่เยี่ยม','ศกร. / กลุ่มเรียน','ความเสี่ยง'])];
        foreach ($report['visits'] as $i=>$v) {
            $rows[] = array_map(fn($s) => self::cell($s), [
                $i+1, ($v['prefix'] ?? '').$v['firstname'].' '.$v['lastname']."\n".$v['student_code'],
                thaiDate($v['visit_date']), $v['center_name'] ?? '-', $risk[$v['risk_level']] ?? $v['risk_level'],
            ]);
        }
        if ($report['visits']) $this->doc->add(Word::table([9,29,22,24,16],$rows,header:true,together:true));
        else $this->doc->add(Word::paragraph(Word::run('ยังไม่มีบันทึกเยี่ยมที่เสร็จสมบูรณ์ของครูในภาคเรียนนี้')));
        $this->doc->add(Word::paragraph(Word::run('จึงเรียนมาเพื่อโปรดทราบและพิจารณาแนวทางช่วยเหลือผู้เรียนตามความเหมาะสม'),before:120,first:1417));
        $this->signatures($name);
        foreach ($report['visits'] as $v) {
            $this->doc->endSection();
            $this->visit($v);
        }
        return $this->doc;
    }

    private function memo(array $visit): void
    {
        $memo = VisitReportContent::memo($visit, $this->settings);
        $emblem = $this->doc->image(APP_ROOT.'/resources/images/garuda.png',15,15,'ตราครุฑ');
        $this->doc->add(Word::table([11,78,11], [[
            Word::paragraph($emblem), Word::paragraph(Word::run('บันทึกข้อความ',29,true),'center',style:'Title'), Word::paragraph(''),
        ]], plain:true, width:9071));
        $label = fn($s) => Word::run($s.'  ',20,true);
        $field = fn($s) => Word::run($s,underline:'dotted');
        $tab = '<w:r><w:tab/></w:r>';
        $end = '<w:tab w:val="right" w:leader="dot" w:pos="9060"/>';
        $tabs = '<w:tabs>'.$end.'</w:tabs>';
        $this->doc->add(Word::paragraph($label('ส่วนราชการ').$field($memo['office']).$tab, tabs:$tabs));
        $this->doc->add(Word::paragraph($label('ที่').$field($memo['reference'].'  ').$tab.$label(' วันที่').$field($memo['date']).$tab,
            tabs:'<w:tabs><w:tab w:val="left" w:leader="dot" w:pos="4420"/>'.$end.'</w:tabs>'));
        $this->doc->add(Word::paragraph($label('เรื่อง').$field($memo['subject']).$tab, tabs:$tabs));
        $this->doc->add(Word::paragraph(Word::run('เรียน   '.$memo['recipient']), before:120));
        foreach ($memo['paragraphs'] as $p) {
            $this->doc->add(Word::paragraph(Word::run($p,hints:true),'thaiDistribute',before:120,line:264,first:1417));
        }
        if ($this->settings['show_reporter']) {
            $this->doc->add($this->signer('reporter',$memo['reporter'],true,$memo['reporterPosition']));
        }
        $reviews = [];
        foreach (['reviewer'=>'ความเห็นของผู้ตรวจสอบ','director'=>'ความเห็นและข้อสั่งการของผู้อำนวยการ'] as $role=>$title) {
            if (!$this->settings['show_'.$role]) continue;
            $reviews[] = Word::paragraph(Word::run($title,16,true),'center',before:560)
                .str_repeat(Word::paragraph(Word::run(' '),dotted:true),2).$this->signer($role,'',true);
        }
        if ($reviews) $this->doc->add(Word::table(count($reviews) === 2 ? [50,50] : [100], [$reviews],plain:true,together:true,width:9071,top:true));
    }

    private function signer(string $role, string $default, bool $memo = false, ?string $position = null): string
    {
        $s = $this->settings;
        $name = $s[$role.'_name'] ?: ($role === 'reporter' ? $default : '');
        $position ??= $s[$role.'_position'];
        if ($role === 'director') $position = ReportSettings::directorPositionForReport($position);
        $lines = [];
        if (!$memo) $lines[] = $s['signature_label'].'  ................................  '.$s[$role.'_label'];
        $lines[] = '('.($name ?: '....................................................').')';
        if ($position !== '') $lines[] = $position;
        if ($s['show_date']) $lines[] = $s['date_label'].' .......... / .......... / ..........';
        return Word::paragraph(Word::run(implode("\n",$lines),$memo ? 16 : 15),'center',
            before:$memo ? 1000 : 880, left:$memo && $role === 'reporter' ? 4252 : 0);
    }

    private function signatures(string $name): void
    {
        $top = [];
        foreach (['reporter','reviewer'] as $role) {
            if ($this->settings['show_'.$role]) $top[] = $this->signer($role,$name);
        }
        if ($top) $this->doc->add(Word::table(count($top) === 2 ? [50,50] : [100],[$top],plain:true,together:true,top:true));
        if ($this->settings['show_director']) $this->doc->add(Word::table([100],[[$this->signer('director','')]],plain:true,together:true));
    }

    private function title(string $text, bool $page = false): void
    {
        $this->doc->add(Word::paragraph(Word::run($text,20,true,'04395E'),'center',keep:true,page:$page,style:'Title'));
    }

    private function heading(string $text): void
    {
        $this->doc->add(Word::paragraph(Word::run($text,17,true,'04395E'),before:120,after:40,keep:true,style:'Heading1'));
    }

    private static function cell(string $text, bool $bold = false): string
    {
        return Word::paragraph(Word::run($text,15,$bold,'263C53',hints:true),line:220);
    }

    private function fields(array $items, bool $pairs = true): void
    {
        $rows = [];
        foreach (array_chunk($items ?: [['ผลการสำรวจ','ไม่ได้บันทึก']], $pairs ? 2 : 1) as $group) {
            $row = [];
            foreach ($group as $item) {
                $row[] = self::cell($item[0],true);
                $value = trim((string)$item[1]) === '' ? 'ไม่ได้บันทึก' : $item[1];
                $row[] = self::cell($value.(!empty($item[2]) ? "\nมีคำตอบเดิมต่างกัน โปรดตรวจยืนยัน" : ''));
            }
            $rows[] = array_pad($row,$pairs ? 4 : 2,Word::paragraph(''));
        }
        $this->doc->add(Word::table($pairs ? [22,28,22,28] : [32,68],$rows,$pairs ? [0,2] : [0]));
    }

    private function visit(array $v): void
    {
        $data = VisitReportContent::details($v);
        $this->title($v['organization_name'] ?? 'ระบบติดตามและเยี่ยมบ้านผู้เรียน สกร.');
        $this->doc->add(Word::paragraph(Word::run('รายงานผลการติดตามเยี่ยมบ้านผู้เรียนรายบุคคล',17,true),'center'));
        $this->doc->add(Word::paragraph(Word::run('ภาคเรียน '.($v['term_name'] ?? '-').'     วันที่เยี่ยม '.thaiDate($v['visit_date']),14,false,'526C81'),'center'));
        $this->heading('1. ข้อมูลทั่วไปและการเยี่ยมบ้าน');
        $this->fields($data['general']);
        if ($data['address'] !== '') $this->doc->add(self::cell('ที่อยู่ผู้เรียน  '.$data['address']));
        foreach (['family'=>'2. สภาพครอบครัวและการดำรงชีวิต','learning'=>'3. ความพร้อมด้านการเรียนรู้',
                  'needs'=>'4. ปัญหา ความเสี่ยง และความต้องการ','other'=>'ผลสำรวจเพิ่มเติม'] as $key=>$title) {
            if ($key === 'other' && !$data['sections'][$key]) continue;
            $this->heading($title);
            $this->fields($data['sections'][$key],$key !== 'other');
        }
        $this->heading('5. สรุปผลการเยี่ยมและข้อเสนอแนะ');
        $this->fields($data['summaryItems'],false);
        $this->title('หลักฐานประกอบการเยี่ยมบ้านและการรับรองรายงาน',true);
        $this->doc->add(Word::paragraph(Word::run($data['studentName'].'     รหัส '.$v['student_code'].'     '.thaiDate($v['visit_date']),14,false,'526C81'),'center'));
        $this->heading('6. ภาพประกอบการเยี่ยมบ้าน ('.count($v['photos']).' รูป)');
        $photos = [];
        foreach ($v['photos'] as $i=>$photo) {
            $path = APP_ROOT.'/public/uploads/visits/'.basename($photo['stored_name']);
            $caption = 'ภาพที่ '.($i+1).'  '.(trim($photo['caption'] ?? '') ?: 'หลักฐานที่แนบในบันทึกเยี่ยมบ้าน');
            $photos[] = Word::paragraph($this->doc->image($path,82,55,$caption),'center')
                .Word::paragraph(Word::run($caption,13,false,'526C81'),'center');
        }
        if (!$photos) $this->doc->add(self::cell('ไม่มีภาพแนบในบันทึกนี้'));
        else {
            if (count($photos)%2) $photos[] = Word::paragraph('');
            $this->doc->add(Word::table([50,50],array_chunk($photos,2),plain:true,together:true));
        }
        $this->heading('7. แนวทางการติดตามเพิ่มเติม');
        $this->fields([['การติดตามผล',$data['followup']]],false);
        foreach ($data['tasks'] as $task) $this->doc->add(self::cell($task));
        $this->heading('8. การยืนยันพิกัด GPS และแผนที่');
        $distance = isset($v['distance_from_home']) ? number_format((int)$v['distance_from_home']).' เมตร' : 'ไม่ได้บันทึก';
        $info = self::cell('พิกัดเช็คอิน  '.($data['checkin'] ?? 'ไม่ได้บันทึก')."\nพิกัดบ้านผู้เรียน  ".($data['home'] ?? 'ไม่ได้บันทึก')."\nระยะห่างจากบ้าน  ".$distance);
        if ($url = $data['mapUrl']) {
            $info .= Word::paragraph($this->doc->link($url,'เปิดแผนที่'.$data['mapLabel']));
            $this->doc->add(Word::table([78,22],[[$info,Word::paragraph($this->doc->qr($url),'center')]], [0,1],plain:true,together:true));
        } else $this->doc->add($info);
        if ($this->settings['show_reporter'] || $this->settings['show_reviewer'] || $this->settings['show_director']) {
            $this->heading('9. การลงนามรับรองรายงาน');
            $this->signatures($data['teacherName']);
        }
    }
}

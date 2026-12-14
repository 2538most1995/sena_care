<?php
if (!defined('APP_ROOT')) die('Direct access not permitted');
require_once APP_ROOT.'/app/models/AssessmentQuestion.php';

/** Plain text only. PDF and Word escape it separately for their output format. */
final class VisitReportContent
{
    public static function details(array $v): array
    {
        $sections=['family'=>[],'learning'=>[],'needs'=>[],'recommendation'=>[],'other'=>[]];
        $labels=[
            'ลักษณะที่อยู่อาศัย'=>'ที่อยู่อาศัย','สภาพที่อยู่อาศัยโดยรวม'=>'สภาพที่พัก',
            'จำนวนสมาชิกในครอบครัว (คน)'=>'สมาชิกครอบครัว (คน)','ผู้เรียนอาศัยอยู่กับใคร'=>'อาศัยอยู่กับ',
            'รายได้ครอบครัวต่อเดือน (โดยประมาณ)'=>'รายได้ครอบครัว','อาชีพหลักของครอบครัว'=>'อาชีพครอบครัว',
            'ระยะทางจากบ้านถึง ศกร. (โดยประมาณ)'=>'ระยะทางถึง ศกร.','พาหนะในการเดินทาง'=>'พาหนะเดินทาง',
            'ผู้เรียนทำงานหรือไม่'=>'สถานะการทำงาน','ผู้เรียนมีโทรศัพท์มือถือหรือไม่'=>'โทรศัพท์มือถือ',
            'ผู้เรียนมีคอมพิวเตอร์/แท็บเล็ตหรือไม่'=>'คอมพิวเตอร์ / แท็บเล็ต','มีอินเทอร์เน็ตใช้งานที่บ้านหรือไม่'=>'อินเทอร์เน็ตที่บ้าน',
            'ปัญหาด้านการเรียน'=>'ปัญหาการเรียน','ปัญหาด้านเศรษฐกิจ'=>'ปัญหาเศรษฐกิจ',
            'ปัญหาด้านครอบครัว'=>'ปัญหาครอบครัว','ผู้เรียนมีความเสี่ยงหลุดจากระบบการศึกษาหรือไม่'=>'ความเสี่ยงหลุดจากระบบ',
        ];
        $positions=[];
        foreach ($v['answers'] as $a) {
            $section=match($a['section_name']) {
                'สภาพที่อยู่อาศัย','ครอบครัว','เศรษฐกิจ','การเดินทาง','การทำงาน'=>'family',
                'อุปกรณ์การเรียน'=>'learning','ปัญหา','ความต้องการ'=>'needs','ข้อเสนอแนะ'=>'recommendation',default=>'other'
            };
            $value=(string)$a['answer_value'];
            if ($a['question_type']==='checkbox') {
                $decoded=json_decode($value,true);
                if (is_array($decoded)) $value=implode(' • ',array_map('strval',$decoded));
            }
            if ($a['question_type']==='yes_no') $value=match($value){'ใช่'=>'มี','ไม่ใช่'=>'ไม่มี',default=>$value};
            $definition=AssessmentQuestion::signature($a);
            if (!empty($a['historical_variant']) && isset($positions[$definition])) {
                [$originalSection,$index]=$positions[$definition];
                $sections[$originalSection][$index][1].="\nคำตอบเดิมอีกชุด: ".$value;
                $sections[$originalSection][$index][2]=true;
            } else {
                $positions[$definition]=[$section,count($sections[$section])];
                $sections[$section][]=[$labels[$a['question_text']]??$a['question_text'],$value,false];
            }
        }
        $studentName=trim(($v['prefix']??'').$v['firstname'].' '.$v['lastname']);
        $teacherName=$v['group_teacher_name']?:'ยังไม่ระบุครูประจำกลุ่ม';
        $riskNames=['low'=>'เสี่ยงต่ำ','medium'=>'เสี่ยงปานกลาง','high'=>'เสี่ยงสูง','critical'=>'เสี่ยงวิกฤต'];
        $visitTypes=['home_visit'=>'ลงพื้นที่เยี่ยมบ้าน','phone'=>'โทรศัพท์','line'=>'LINE','at_center'=>'พบที่ศูนย์การเรียนรู้','parent_meeting'=>'ประชุมผู้ปกครอง','online'=>'ออนไลน์','other'=>'อื่นๆ'];
        $statusNames=['completed'=>'เยี่ยมแล้ว','draft'=>'ฉบับร่าง','cancelled'=>'ยกเลิก'];
        $general=[
            ['ชื่อ - สกุล',$studentName],['รหัสผู้เรียน',$v['student_code']],
            ['กลุ่มเรียน / ศกร.',$v['center_name']??''],['ระดับชั้น',educationLevelName($v['education_level']??'')],
            ['ครูผู้เยี่ยม',$teacherName],['วันที่เยี่ยม',thaiDate($v['visit_date'])],
            ['ระดับความเสี่ยง',$riskNames[$v['risk_level']]??$v['risk_level']],['สถานะ / ประเภท',($statusNames[$v['status']]??$v['status']).' / '.($visitTypes[$v['visit_type']]??$v['visit_type'])],
        ];
        $summaryItems=[['ผลการเยี่ยมบ้าน',$v['summary']??'']];
        if(trim((string)($v['problem']??''))!=='') $summaryItems[]=['ปัญหาที่พบ',$v['problem']];
        if(trim((string)($v['student_need']??''))!=='') $summaryItems[]=['ความต้องการของผู้เรียน',$v['student_need']];
        $summaryItems[]=['ข้อเสนอแนะของครู',$v['teacher_recommendation']??''];
        foreach($sections['recommendation'] as $item) {
            if(trim($item[1])!=='' && trim($item[1])!==trim((string)($v['teacher_recommendation']??''))) $summaryItems[]=$item;
        }
        $followup=($v['followup_required']??false)?'ต้องติดตามต่อ':'ไม่ได้ระบุให้ติดตามต่อ';
        if(!empty($v['next_followup_date'])) $followup.=' • กำหนด '.thaiDate($v['next_followup_date']);
        $address=implode(' ',array_filter([
            !empty($v['house_no'])?'บ้านเลขที่ '.$v['house_no']:null,!empty($v['moo'])?'หมู่ '.$v['moo']:null,
            !empty($v['subdistrict'])?'ต.'.$v['subdistrict']:null,!empty($v['district'])?'อ.'.$v['district']:null,
            !empty($v['province'])?'จ.'.$v['province']:null,$v['zipcode']??null
        ]));
        $coordinate=function($lat,$lng) {
            if ($lat===null || $lng===null || $lat==='' || $lng==='' || !is_numeric($lat) || !is_numeric($lng) || abs((float)$lat)>90 || abs((float)$lng)>180) return null;
            return number_format((float)$lat,6,'.','').', '.number_format((float)$lng,6,'.','');
        };
        $checkin=$coordinate($v['checkin_latitude']??null,$v['checkin_longitude']??null);
        $home=$coordinate($v['home_lat']??null,$v['home_lng']??null);
        $mapCoordinate=$checkin??$home;
        $mapLabel=$checkin?'ตำแหน่งเช็คอิน':'บ้านผู้เรียน';
        $mapUrl=$mapCoordinate?'https://www.google.com/maps?q='.rawurlencode($mapCoordinate):null;

        $tasks = [];
        $states = ['pending'=>'รอดำเนินการ','in_progress'=>'กำลังดำเนินการ','completed'=>'เสร็จสิ้น','cancelled'=>'ยกเลิก'];
        foreach ($v['followups'] ?? [] as $task) {
            $tasks[] = $task['title'].' ('.($states[$task['status']] ?? $task['status']).')'
                .(!empty($task['due_date']) ? ' กำหนด '.thaiDate($task['due_date']) : '');
        }
        return compact('studentName','teacherName','general','sections','summaryItems','followup','tasks',
            'address','checkin','home','mapLabel','mapUrl');
    }

    public static function memo(array $visit, array $signatures): array
    {
        $digits = fn(string $text) => strtr($text, ['๐','๑','๒','๓','๔','๕','๖','๗','๘','๙']);
        $organization = trim($visit['organization_name'] ?? '');
        $center = trim($visit['center_name'] ?? '');
        $configuredPhone = trim((string)($signatures['office_phone'] ?? ''));
        $dbPhone = trim((string)($visit['organization_phone'] ?? ''));
        $isSenaOrg = str_contains($organization, 'เสนา') || str_contains($center, 'เสนา');
        if ($configuredPhone !== '') {
            $phone = $configuredPhone;
        } elseif ($dbPhone !== '' && $dbPhone !== '035-201-234') {
            $phone = $dbPhone;
        } elseif ($dbPhone === '035-201-234' || $isSenaOrg) {
            $phone = '035-900-091';
        } else {
            $phone = '';
        }
        $recipient = trim($signatures['recipient_title']) ?: 'ผู้อำนวยการ';
        if ($recipient === 'ผู้อำนวยการ' && $organization !== '') $recipient .= ' '.$organization;
        $student = trim(($visit['prefix'] ?? '').$visit['firstname'].' '.$visit['lastname']);
        $level = trim($visit['education_level'] ?? '');
        $term = trim($visit['term_name'] ?? '');
        $reference = 'ศธ ๐๗๐๖๓.๑๕ /';
        $reporter = trim($signatures['reporter_name']) ?: trim($visit['group_teacher_name'] ?? '');
        $reporterPosition = trim($signatures['reporter_position']);
        // The original role label is not a formal job title. Preserve custom titles.
        if (preg_replace('/\s+/u', '', $reporterPosition) === 'ครูผู้เยี่ยม/ครูประจำกลุ่ม') {
            $reporterPosition = 'ครูศูนย์การเรียนรู้';
        }
        $author = 'ด้วยข้าพเจ้า';
        if ($signatures['show_reporter']) {
            $author .= ' '.($reporter ?: '....................................................');
            // Additional signature lines (e.g. ผู้รายงาน) do not belong in the sentence.
            $title = trim(preg_split('/\R/u', $reporterPosition, 2)[0]);
            if ($title !== '') $author .= ' ตำแหน่ง'.preg_replace('/^ตำแหน่ง\s*/u', '', $title);
            $author .= ' ';
        }
        $homeVisit = $visit['visit_type'] === 'home_visit';
        $activity = match ($visit['visit_type']) {
            'home_visit' => 'ดำเนินการลงพื้นที่เยี่ยมบ้านผู้เรียนรายบุคคล คือ '.$student,
            'phone' => 'ติดต่อ'.$student.'ทางโทรศัพท์',
            'line' => 'ติดต่อ'.$student.'ผ่าน LINE',
            'at_center' => 'พบ'.$student.'ที่ศูนย์การเรียนรู้',
            'parent_meeting' => 'พบผู้ปกครองของ'.$student,
            'online' => 'ติดต่อ'.$student.'ผ่านช่องทางออนไลน์',
            default => 'ติดตามการเรียนของ'.$student,
        };
        $office = ($organization ?: $center).($phone !== '' ? '   โทร. '.$digits($phone) : '');
        $date = $digits(thaiDate(date('Y-m-d')));
        $subject = 'รายงานผลการ'.($homeVisit ? 'เยี่ยมบ้าน' : 'ติดตาม').'ผู้เรียนรายบุคคล';
        $intro = $author.'ได้'.$activity
            .($level !== '' ? ' ผู้เรียนระดับ'.educationLevelName($level) : '')
            .($center !== '' ? ' '.$center : '')
            .($term !== '' ? ' ภาคเรียนที่ '.$digits($term) : '')
            .' เมื่อวันที่ '.$digits(thaiDate($visit['visit_date']))
            .' เพื่อศึกษาข้อมูลพื้นฐาน สภาพความเป็นอยู่ ปัญหา อุปสรรค ตลอดจนความพร้อมและความต้องการในการเรียนรู้ของผู้เรียน';
        $submission = 'ในการนี้ ข้าพเจ้าขอส่ง'.$subject.' จำนวน ๑ ฉบับ ตามที่แนบมาพร้อมนี้'
            .' เพื่อใช้ประกอบการวางแผนดูแลและช่วยเหลือผู้เรียนให้ตรงกับความต้องการ';
        if (!empty($visit['followup_required']) && !empty($visit['next_followup_date'])) {
            $submission .= ' ทั้งนี้ กำหนดติดตามผลครั้งต่อไปในวันที่ '.$digits(thaiDate($visit['next_followup_date']));
        }
        $paragraphs = [$intro, $submission, 'จึงเรียนมาเพื่อโปรดทราบ'];
        return compact('office','reference','date','subject','recipient','paragraphs','reporter','reporterPosition');
    }
}

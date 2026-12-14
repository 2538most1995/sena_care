<?php
if(!defined('APP_ROOT')) die();
$rows = $studentsData['data'];
$summary = $rosterSummary ?? ['total' => $studentsData['total'], 'visited' => 0, 'not_visited' => 0, 'visit_pct' => 0];
$visitWindow = $visitWindow ?? null;
$chipBase = array_filter([
    'term_id'   => $filters['term_id'],
    'search'    => $filters['search'],
    'center_id' => $filters['center_id'] ?: '',
    'level'     => $filters['level'],
], static fn($v) => $v !== '' && $v !== null);
$chipUrl = static function (string $status) use ($chipBase): string {
    $q = $chipBase;
    if ($status !== '') $q['visit_status'] = $status;
    return url('visits') . ($q ? '?' . http_build_query($q) : '');
};
?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0"><i class="bi bi-house-heart text-primary me-2"></i>บันทึกเยี่ยมบ้าน</h4>
                <?php if ($visitWindow): ?>
                    <?php $isOpen = !empty($visitWindow['open']); ?>
                    <span class="badge rounded-pill <?= $isOpen ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                        <i class="bi <?= $isOpen ? 'bi-unlock-fill' : 'bi-lock-fill' ?> me-1"></i>
                        <?= $isOpen ? 'เปิดรับบันทึก' : 'ปิดรับชั่วคราว' ?>
                        <?php if ($isOpen && !empty($visitWindow['close_at'])): ?>
                            ถึง <?= e(thaiDate($visitWindow['close_at'], 'short')) ?>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">บันทึกสิ่งที่พบระหว่างลงพื้นที่ การช่วยเหลือที่ตกลงกับผู้เรียน และแผนติดตามต่อ</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(url('map')) ?>"><i class="bi bi-geo-alt-fill me-1"></i>ดูบนแผนที่</a>
            <a class="btn btn-outline-primary" href="<?= e(url('visits/history?term_id=' . $filters['term_id'])) ?>"><i class="bi bi-clock-history me-1"></i>ประวัติทั้งหมด</a>
        </div>
    </div>

    <!-- Calm Visit Progress Strip -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar avatar-md bg-success-subtle text-success flex-shrink-0">
                    <i class="bi bi-house-check-fill"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark">เยี่ยมบ้านแล้ว <?= number_format($summary['visited']) ?> / <?= number_format($summary['total']) ?> คน <span class="badge bg-success-subtle text-success rounded-pill ms-1"><?= (int)$summary['visit_pct'] ?>%</span></div>
                    <div class="small text-muted">เหลือยังไม่เยี่ยม <?= number_format($summary['not_visited']) ?> คนในภาคเรียนที่เลือก</div>
                </div>
            </div>
            <div style="min-width:200px;max-width:300px;width:100%;">
                <div class="progress" style="height:8px;">
                    <div class="progress-bar bg-success" style="width:<?= min(100, (int)$summary['visit_pct']) ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 1-Tap Visit Status Chips -->
    <div class="filter-chips mb-3" role="navigation" aria-label="สถานะการเยี่ยมบ้าน">
        <a href="<?= e($chipUrl('not_visited')) ?>" class="filter-chip <?= ($filters['visit_status'] ?? '') === 'not_visited' ? 'active' : '' ?>">
            <span>ยังไม่เยี่ยม</span><span class="chip-cnt"><?= number_format($summary['not_visited']) ?></span>
        </a>
        <a href="<?= e($chipUrl('visited')) ?>" class="filter-chip <?= ($filters['visit_status'] ?? '') === 'visited' ? 'active' : '' ?>">
            <span>เยี่ยมแล้ว</span><span class="chip-cnt"><?= number_format($summary['visited']) ?></span>
        </a>
        <a href="<?= e($chipUrl('')) ?>" class="filter-chip <?= empty($filters['visit_status']) ? 'active' : '' ?>">
            <span>ทั้งหมด</span><span class="chip-cnt"><?= number_format($summary['total']) ?></span>
        </a>
    </div>

    <form method="get" action="<?= e(url('visits')) ?>" class="card card-body border-0 shadow-sm rounded-4 mb-4">
        <div class="filter-grid">
            <div><label class="form-label" for="visitSearch">ค้นหาผู้เรียน</label><input class="form-control" id="visitSearch" name="search" value="<?= e($filters['search']) ?>" placeholder="ชื่อหรือรหัสนักศึกษา"></div>
            <div><label class="form-label" for="visitGroup">กลุ่มเรียน / ศกร.</label><select class="form-select" id="visitGroup" name="center_id"><option value="">ทุกกลุ่มเรียน<?= isTeacher()?'ที่รับผิดชอบ':'' ?></option><?php foreach($centers as $center): ?><option value="<?= $center['id'] ?>" <?= $filters['center_id']===(int)$center['id']?'selected':'' ?>><?= e($center['center_name']) ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="visitLevel">ระดับการศึกษา</label><select class="form-select" id="visitLevel" name="level"><?php foreach([''=>'ทุกระดับ','primary'=>'ประถมศึกษา','lower_secondary'=>'มัธยมศึกษาตอนต้น','upper_secondary'=>'มัธยมศึกษาตอนปลาย'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filters['level']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="visitTerm">ภาคเรียน</label><select class="form-select" id="visitTerm" name="term_id"><?php foreach($terms as $term): ?><option value="<?= $term['id'] ?>" <?= $filters['term_id']===(int)$term['id']?'selected':'' ?>><?= e($term['term_name']) ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="visitState">สถานะการเยี่ยม</label><select class="form-select" id="visitState" name="visit_status"><?php foreach([''=>'ทั้งหมด','not_visited'=>'ยังไม่เยี่ยม','visited'=>'เยี่ยมแล้ว'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filters['visit_status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
            <div class="filter-actions"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>กรอง</button><a class="btn btn-outline-secondary" href="<?= e(url('visits')) ?>">ล้างตัวกรอง</a></div>
        </div>
    </form>

    <p class="small text-muted mb-2">พบผู้เรียน <?= number_format($studentsData['total']) ?> คน</p>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if(!$rows): ?>
            <div class="empty-state py-5 px-3 text-center">
                <i class="bi bi-house-heart fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted mb-0">ไม่พบผู้เรียนตามเงื่อนไขที่เลือก</p>
            </div>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-hover records-table align-middle mb-0"><thead><tr><th class="ps-4">ผู้เรียน / ระดับ</th><th>กลุ่มเรียน / ครูผู้เยี่ยม</th><th>สถานะการเยี่ยม</th><th class="text-end pe-4">ดำเนินการ</th></tr></thead><tbody>
        <?php foreach($rows as $row): ?>
        <?php $rounds=$visitRounds[(int)$row['enrollment_id']]??[]; $selectedVisit=$rounds ? (int)$rounds[count($rounds)-1]['id'] : null; ?>
        <tr>
            <td class="ps-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-sm <?= $rounds ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> fw-bold flex-shrink-0">
                        <?= e(avatarInitial($row['firstname'] ?? '', $row['prefix'] ?? '')) ?>
                    </div>
                    <div>
                        <strong class="text-dark"><?= e($row['prefix'].$row['firstname'].' '.$row['lastname']) ?></strong>
                        <br><small class="text-muted"><?= e($row['student_code']) ?> · <?= e(educationLevelName($row['education_level'])) ?></small>
                    </div>
                </div>
            </td>
            <td><?= e($row['center_name']??'-') ?><br><small class="text-muted"><?= e($row['group_teacher_name']?:'ยังไม่ระบุครูประจำกลุ่ม') ?></small></td>
            <td>
                <?php if($rounds): ?>
                <?php if(count($rounds)>1): ?>
                <div class="dropdown d-inline-block">
                <button type="button" class="badge bg-success dropdown-toggle visit-round-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="เลือกครั้งที่เยี่ยมของ <?= e($row['prefix'].$row['firstname'].' '.$row['lastname']) ?>"><span data-visit-status-label>เยี่ยมครั้งที่ <?= count($rounds) ?></span></button>
                <input type="hidden" data-visit-round data-visit-enrollment="<?= (int)$row['enrollment_id'] ?>" data-visit-base="<?= e(url('visits')) ?>" value="<?= $selectedVisit ?>">
                <ul class="dropdown-menu visit-round-menu">
                <?php for($i=count($rounds)-1;$i>=0;$i--): $round=$rounds[$i]; ?>
                <li><button type="button" class="dropdown-item <?= (int)$round['id']===$selectedVisit?'active':'' ?>" data-visit-choice data-visit-id="<?= (int)$round['id'] ?>" data-visit-round-number="<?= $i+1 ?>" data-visit-label="ครั้งที่ <?= $i+1 ?> · <?= e(thaiDate($round['visit_date'],'short')) ?>" aria-current="<?= (int)$round['id']===$selectedVisit?'true':'false' ?>">ครั้งที่ <?= $i+1 ?> · <?= e(thaiDate($round['visit_date'],'short')) ?></button></li>
                <?php endfor; ?>
                </ul>
                </div>
                <div class="small text-muted mt-1" data-visit-round-label aria-live="polite">ครั้งที่ <?= count($rounds) ?> · <?= e(thaiDate($rounds[count($rounds)-1]['visit_date'],'short')) ?></div>
                <?php else: ?>
                <span class="badge bg-success rounded-pill"><i class="bi bi-check-circle me-1"></i>เยี่ยมแล้ว 1 ครั้ง</span><br><small class="text-muted"><?= e(thaiDate($rounds[0]['visit_date'],'short')) ?></small>
                <?php endif; ?>
                <?php else: ?><span class="badge bg-secondary rounded-pill">ยังไม่เยี่ยม</span><?php endif; ?>
            </td>
            <td class="text-end pe-4">
                <div class="action-buttons justify-content-end gap-1 flex-wrap">
                    <?php if($selectedVisit): ?>
                    <a class="btn btn-sm btn-outline-secondary" data-visit-action="view" href="<?= e(url('visits/'.$selectedVisit)) ?>"><i class="bi bi-eye me-1"></i>ดูผล</a>
                    <a class="btn btn-sm btn-outline-secondary" data-visit-action="pdf" href="<?= e(url('visits/'.$selectedVisit.'/pdf')) ?>" target="_blank" rel="noopener"><i class="bi bi-printer me-1"></i>PDF</a>
                    <?php if(hasRole('teacher','admin','super_admin')): ?><a class="btn btn-sm btn-outline-secondary btn-icon" data-visit-action="edit" href="<?= e(url('visits/'.$selectedVisit.'/edit')) ?>" title="แก้ไขบันทึกครั้งที่เลือก" aria-label="แก้ไขบันทึกครั้งที่เลือก" data-bs-toggle="tooltip" data-bs-placement="top"><i class="bi bi-pencil"></i></a><?php endif; ?>
                    <?php if(canCancelRecords()): ?><form method="post" data-visit-action="cancel" action="<?= e(url('visits/'.$selectedVisit.'/cancel')) ?>" class="d-inline" onsubmit="return confirm('ยืนยันยกเลิกบันทึกการเยี่ยมครั้งที่เลือก? ประวัติจะยังถูกเก็บไว้');"><?= csrfField() ?><button class="btn btn-sm btn-outline-danger btn-icon" title="ยกเลิกบันทึกครั้งที่เลือก" aria-label="ยกเลิกบันทึกครั้งที่เลือก" data-bs-toggle="tooltip" data-bs-placement="top"><i class="bi bi-x-circle"></i></button></form><?php endif; ?>
                    <?php endif; ?>
                    <?php if(canCreateVisitForCenter((int)($row['learning_center_id'] ?? 0))): ?><a class="btn btn-sm <?= $rounds?'btn-outline-primary':'btn-primary' ?>" href="<?= e(url('visits/create/'.$row['id'].'?term_id='.$filters['term_id'])) ?>"><i class="bi bi-house-heart<?= $rounds?'':'-fill' ?> me-1"></i><?= $rounds?'เยี่ยมเพิ่ม':'บันทึกเยี่ยมบ้าน' ?></a><?php elseif(isTeacher()): ?><button type="button" class="btn btn-sm btn-outline-secondary" disabled title="ปิดรับการเยี่ยมบ้านสำหรับศกร.นี้"><i class="bi bi-lock me-1"></i>ปิดรับ</button><?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
    </div>
    <div class="mt-3"><?= paginationHtml($studentsData['page'],$studentsData['total_pages'],url('visits'),$filters) ?></div>
</div>

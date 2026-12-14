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
$hasFilter = !empty($filters['search']) || !empty($filters['center_id']) || !empty($filters['level']) || !empty($filters['visit_status']);
?>
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- Compact Header + Deadline Pill (Matches Mockup 05) -->
    <div class="page-head-row">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">บันทึกเยี่ยมบ้านผู้เรียน</h4>
                <?php if ($visitWindow): ?>
                    <?php $isOpen = !empty($visitWindow['open']); ?>
                    <span class="soft-badge <?= $isOpen ? 'soft-badge-sage' : 'soft-badge-gray' ?>">
                        <i class="bi <?= $isOpen ? 'bi-unlock-fill' : 'bi-lock-fill' ?>"></i>
                        <?= $isOpen ? 'เปิดรับบันทึก' : 'ปิดรับชั่วคราว' ?>
                        <?php if ($isOpen && !empty($visitWindow['close_at'])): ?>
                            ถึง <?= e(thaiDate($visitWindow['close_at'], 'short')) ?>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">เยี่ยมแล้ว <?= number_format($summary['visited']) ?> / <?= number_format($summary['total']) ?> คน (<?= (int)$summary['visit_pct'] ?>%) · เหลือยังไม่เยี่ยม <?= number_format($summary['not_visited']) ?> คน</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary rounded-pill px-3" href="<?= e(url('visits/history?term_id=' . $filters['term_id'])) ?>"><i class="bi bi-clock-history me-1"></i>ประวัติทั้งหมด</a>
            <a class="btn btn-sm btn-outline-primary rounded-pill px-3" href="<?= e(url('map')) ?>"><i class="bi bi-geo-alt-fill me-1"></i>ดูบนแผนที่</a>
        </div>
    </div>

    <!-- Single-Row Compact Toolbar: Chips + Inline Search + Pill Selects (Zero bulky filter card) -->
    <form method="get" action="<?= e(url('visits')) ?>" class="toolbar-row">
        <?php if (!empty($filters['visit_status'])): ?><input type="hidden" name="visit_status" value="<?= e($filters['visit_status']) ?>"><?php endif; ?>
        <div class="filter-chips" role="navigation" aria-label="สถานะการเยี่ยมบ้าน">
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

        <div class="toolbar-controls">
            <div class="inline-search-box" style="max-width:230px;">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control" id="visitSearch" type="search" name="search" value="<?= e($filters['search']) ?>" placeholder="ค้นหาชื่อหรือรหัส..." aria-label="ค้นหาผู้เรียน">
            </div>
            <select class="form-select toolbar-select" name="level" data-auto-submit aria-label="ระดับการศึกษา">
                <option value="">ทุกระดับ</option>
                <option value="primary" <?= $filters['level']==='primary'?'selected':'' ?>>ประถมศึกษา</option>
                <option value="lower_secondary" <?= $filters['level']==='lower_secondary'?'selected':'' ?>>ม.ต้น</option>
                <option value="upper_secondary" <?= $filters['level']==='upper_secondary'?'selected':'' ?>>ม.ปลาย</option>
            </select>
            <?php if (!isTeacher() || count($centers) > 1): ?>
            <select class="form-select toolbar-select" name="center_id" data-auto-submit aria-label="กลุ่มเรียน / ศกร.">
                <option value="">ทุกกลุ่มเรียน</option>
                <?php foreach($centers as $center): ?>
                <option value="<?= $center['id'] ?>" <?= $filters['center_id']===(int)$center['id']?'selected':'' ?>><?= e($center['center_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <select class="form-select toolbar-select" name="term_id" data-auto-submit aria-label="ภาคเรียน">
                <?php foreach($terms as $term): ?>
                <option value="<?= $term['id'] ?>" <?= $filters['term_id']===(int)$term['id']?'selected':'' ?>><?= e($term['term_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($hasFilter): ?>
            <a class="btn btn-sm btn-outline-secondary rounded-pill px-3" href="<?= e(url('visits')) ?>"><i class="bi bi-x-lg me-1"></i>ล้าง</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Floating Minimal Visit Roster Cards (Matches Mockup 05) -->
    <?php if(!$rows): ?>
        <div class="card border-0 shadow-sm rounded-4 empty-state py-5 px-3 text-center">
            <i class="bi bi-house-heart fs-1 text-muted d-block mb-2"></i>
            <p class="text-muted mb-0">ไม่พบผู้เรียนตามเงื่อนไขที่เลือก</p>
        </div>
    <?php else: ?>
        <div class="roster-card-list mb-3">
            <?php foreach($rows as $row):
                $rounds = $visitRounds[(int)$row['enrollment_id']] ?? [];
                $selectedVisit = $rounds ? (int)$rounds[count($rounds)-1]['id'] : null;
                $canVisit = canCreateVisitForCenter((int)($row['learning_center_id'] ?? 0));
                $levelShort = match ($row['education_level'] ?? '') {
                    'primary' => 'ประถม',
                    'lower_secondary' => 'ม.ต้น',
                    'upper_secondary' => 'ม.ปลาย',
                    default => educationLevelName($row['education_level'] ?? ''),
                };
            ?>
            <div class="roster-card <?= $rounds ? 'is-muted' : '' ?>">
                <div class="roster-card-main">
                    <div class="avatar avatar-md <?= $rounds ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> fw-bold flex-shrink-0">
                        <?= e(avatarInitial($row['firstname'] ?? '', $row['prefix'] ?? '')) ?>
                    </div>
                    <div class="roster-card-info">
                        <div class="roster-card-title-row">
                            <a href="<?= e(url('students/' . (int)$row['id'])) ?>" class="roster-card-name">
                                <?= e($row['prefix'].$row['firstname'].' '.$row['lastname']) ?>
                            </a>
                            <span class="soft-badge soft-badge-navy"><?= e($levelShort) ?></span>
                            <?php if($rounds): ?>
                                <?php if(count($rounds) > 1): ?>
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="soft-badge soft-badge-sage border-0 dropdown-toggle visit-round-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="เลือกครั้งที่เยี่ยมของ <?= e($row['prefix'].$row['firstname'].' '.$row['lastname']) ?>">
                                        <i class="bi bi-check-circle-fill"></i><span data-visit-status-label>ครั้งที่ <?= count($rounds) ?></span>
                                    </button>
                                    <input type="hidden" data-visit-round data-visit-enrollment="<?= (int)$row['enrollment_id'] ?>" data-visit-base="<?= e(url('visits')) ?>" value="<?= $selectedVisit ?>">
                                    <ul class="dropdown-menu visit-round-menu">
                                    <?php for($i=count($rounds)-1;$i>=0;$i--): $round=$rounds[$i]; ?>
                                        <li><button type="button" class="dropdown-item <?= (int)$round['id']===$selectedVisit?'active':'' ?>" data-visit-choice data-visit-id="<?= (int)$round['id'] ?>" data-visit-round-number="<?= $i+1 ?>" data-visit-label="ครั้งที่ <?= $i+1 ?> · <?= e(thaiDate($round['visit_date'],'short')) ?>" aria-current="<?= (int)$round['id']===$selectedVisit?'true':'false' ?>">ครั้งที่ <?= $i+1 ?> · <?= e(thaiDate($round['visit_date'],'short')) ?></button></li>
                                    <?php endfor; ?>
                                    </ul>
                                </div>
                                <?php else: ?>
                                <span class="soft-badge soft-badge-sage"><i class="bi bi-check-circle-fill"></i>ครั้งที่ 1 · <?= e(thaiDate($rounds[0]['visit_date'],'short')) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="soft-badge soft-badge-gray">ยังไม่เยี่ยม</span>
                            <?php endif; ?>
                        </div>
                        <div class="roster-card-meta">
                            <span><?= e($row['student_code']) ?></span>
                            <span>· <?= e($row['center_name'] ?? '-') ?></span>
                            <span>· <?= e($row['group_teacher_name'] ?: 'ยังไม่ระบุครูประจำกลุ่ม') ?></span>
                            <?php if(count($rounds) > 1): ?>
                                <span data-visit-round-label aria-live="polite">· ครั้งที่ <?= count($rounds) ?> · <?= e(thaiDate($rounds[count($rounds)-1]['visit_date'],'short')) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="roster-card-actions">
                    <?php if($selectedVisit): ?>
                        <a class="btn btn-outline-secondary" data-visit-action="view" href="<?= e(url('visits/'.$selectedVisit)) ?>"><i class="bi bi-eye me-1"></i>ดูบันทึก</a>
                        <a class="btn btn-outline-secondary" data-visit-action="pdf" href="<?= e(url('visits/'.$selectedVisit.'/pdf')) ?>" target="_blank" rel="noopener" title="พิมพ์ PDF ครั้งที่เลือก"><i class="bi bi-printer me-1"></i>PDF</a>
                        <a class="btn btn-outline-primary" data-visit-action="docx" href="<?= e(url('visits/'.$selectedVisit.'/docx')) ?>" download title="ดาวน์โหลด Word ครั้งที่เลือก"><i class="bi bi-file-earmark-word me-1"></i>Word</a>
                        <?php if(hasRole('teacher','admin','super_admin')): ?>
                        <a class="btn btn-outline-secondary" data-visit-action="edit" href="<?= e(url('visits/'.$selectedVisit.'/edit')) ?>"><i class="bi bi-pencil me-1"></i>แก้ไข</a>
                        <?php endif; ?>
                        <?php if(canCancelRecords()): ?>
                        <form method="post" data-visit-action="cancel" action="<?= e(url('visits/'.$selectedVisit.'/cancel')) ?>" class="d-inline" onsubmit="return confirm('ยืนยันยกเลิกบันทึกการเยี่ยมครั้งที่เลือก? ประวัติจะยังถูกเก็บไว้');">
                            <?= csrfField() ?>
                            <button class="btn btn-outline-danger btn-icon" title="ยกเลิกบันทึกครั้งที่เลือก" aria-label="ยกเลิกบันทึกครั้งที่เลือก"><i class="bi bi-x-circle"></i></button>
                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if($canVisit): ?>
                        <a class="btn <?= $rounds ? 'btn-outline-primary' : 'btn-primary' ?>" href="<?= e(url('visits/create/'.$row['id'].'?term_id='.$filters['term_id'])) ?>">
                            <i class="bi bi-house-heart<?= $rounds ? '' : '-fill' ?> me-1"></i><?= $rounds ? 'เยี่ยมเพิ่ม' : 'บันทึกเยี่ยมบ้าน' ?>
                        </a>
                    <?php elseif(isTeacher()): ?>
                        <button type="button" class="btn btn-outline-secondary" disabled><i class="bi bi-lock me-1"></i>ปิดรับ</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="py-2"><?= paginationHtml($studentsData['page'],$studentsData['total_pages'],url('visits'),$filters) ?></div>
    <?php endif; ?>
</div>

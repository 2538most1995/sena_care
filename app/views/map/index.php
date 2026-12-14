<?php
if (!defined('APP_ROOT')) die();
$baseUrl = rtrim((require APP_ROOT . '/app/config/config.php')['app_url'], '/');
?>
<div class="container-fluid px-3 px-md-4 py-3 map-page">

    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-geo-alt-fill text-danger me-2"></i>แผนที่บ้านผู้เรียน</h4>
            <p class="text-muted small mb-0">แสดงตำแหน่งบ้านผู้เรียนทั้งหมดบนแผนที่ พร้อมตัวกรองและปุ่มนำทาง</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary" id="btnToggleMapHeight" title="ปรับขนาดแผนที่ (ย่อ/ขยาย)">
                <i class="bi bi-arrows-angle-expand me-1" id="btnToggleMapIcon"></i> <span id="btnToggleMapText">ขยาย</span>
            </button>
            <button type="button" class="btn btn-outline-primary" id="btnLocateMe">
                <i class="bi bi-crosshair me-1"></i> ตำแหน่งของฉัน
            </button>
            <button type="button" class="btn btn-primary" id="btnNearbyUnvisited">
                <i class="bi bi-radar me-1"></i> ยังไม่เยี่ยมใกล้ฉัน
            </button>
        </div>
    </div>

    <!-- Quick Map Chips -->
    <div class="filter-chips mb-3" id="mapQuickChips" role="group" aria-label="ตัวกรองด่วนแผนที่">
        <button type="button" class="filter-chip active" data-map-chip="all"><span>ทั้งหมด</span></button>
        <button type="button" class="filter-chip" data-map-chip="not_visited"><span>ยังไม่เยี่ยม</span></button>
        <button type="button" class="filter-chip" data-map-chip="visited"><span>เยี่ยมแล้ว</span></button>
        <button type="button" class="filter-chip" data-map-chip="high_risk"><i class="bi bi-exclamation-triangle-fill text-danger"></i><span>เสี่ยงสูง</span></button>
    </div>

    <!-- Filters Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                <div class="col-6 col-md-3 col-lg-2">
                    <select id="filterTerm" class="form-select form-select-sm" aria-label="ภาคเรียน">
                        <?php foreach ($terms as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= $t['id'] == currentTermId() ? 'selected' : '' ?>><?= e($t['term_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <select id="filterLevel" class="form-select form-select-sm" aria-label="ระดับการศึกษา">
                        <option value="">ทุกระดับการศึกษา</option>
                        <option value="primary">ประถมศึกษา</option>
                        <option value="lower_secondary">มัธยมศึกษาตอนต้น</option>
                        <option value="upper_secondary">มัธยมศึกษาตอนปลาย</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <select id="filterCenter" class="form-select form-select-sm" aria-label="ศกร.ตำบล">
                        <option value="">ทุก ศกร.ตำบล</option>
                        <?php foreach ($centers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['center_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <select id="filterVisitStatus" class="form-select form-select-sm" aria-label="สถานะการเยี่ยม">
                        <option value="">สถานะการเยี่ยมทั้งหมด</option>
                        <option value="visited">เยี่ยมแล้ว</option>
                        <option value="not_visited">ยังไม่เยี่ยม</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <select id="filterRisk" class="form-select form-select-sm" aria-label="ระดับความเสี่ยง">
                        <option value="">ทุกระดับความเสี่ยง</option>
                        <option value="low">เสี่ยงต่ำ</option>
                        <option value="medium">เสี่ยงปานกลาง</option>
                        <option value="high">เสี่ยงสูง</option>
                        <option value="critical">เสี่ยงสูงมาก</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <button type="button" class="btn btn-sm btn-primary w-100" id="btnApplyFilter">
                        <i class="bi bi-funnel-fill me-1"></i> กรองแผนที่
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Map Workspace: Map + Nearby Unvisited Side Panel -->
    <div class="map-workspace">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden position-relative map-card">
            <div id="allStudentsMap" class="map-container"></div>

            <!-- Floating Legend Badge (Collapsible) -->
            <div class="position-absolute bottom-0 start-0 m-2 m-md-3 p-2 p-md-3 bg-white bg-opacity-95 rounded-3 shadow-sm border" style="z-index: 1000; max-width: 250px;" id="mapLegendBox">
                <div class="d-flex justify-content-between align-items-center cursor-pointer" id="btnToggleLegend" role="button" title="คลิกเพื่อย่อ/ขยายคำอธิบาย">
                    <span class="fw-bold small text-dark"><i class="bi bi-info-circle me-1 text-primary"></i> สัญลักษณ์ความเสี่ยง</span>
                    <i class="bi bi-chevron-down small text-muted ms-2" id="legendChevron"></i>
                </div>
                <div id="legendContent">
                    <div class="d-flex flex-column gap-1 small mt-2">
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 12px; height: 12px; border-radius: 50%; background: var(--risk-critical); display: inline-block;"></span>
                            <span style="font-size: 0.8rem;">เสี่ยงสูงมาก</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 12px; height: 12px; border-radius: 50%; background: var(--risk-high); display: inline-block;"></span>
                            <span style="font-size: 0.8rem;">เสี่ยงสูง</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 12px; height: 12px; border-radius: 50%; background: var(--risk-medium); display: inline-block;"></span>
                            <span style="font-size: 0.8rem;">เสี่ยงปานกลาง</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 12px; height: 12px; border-radius: 50%; background: var(--risk-low); display: inline-block;"></span>
                            <span style="font-size: 0.8rem;">เสี่ยงต่ำ</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 12px; height: 12px; border-radius: 50%; background: var(--secondary-color); display: inline-block;"></span>
                            <span style="font-size: 0.8rem;">ยังไม่เยี่ยม</span>
                        </div>
                    </div>
                    <div class="mt-2 pt-1 border-top text-muted" style="font-size: 0.75rem;" id="markerCountText">
                        กำลังโหลดข้อมูล...
                    </div>
                </div>
            </div>
        </div>

        <!-- Side Panel: Nearby / Unvisited Route List -->
        <aside class="card border-0 shadow-sm rounded-4 map-nearby-panel">
            <div class="card-header bg-white border-0 pt-3 px-3 pb-2">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-signpost-split-fill text-primary me-1"></i>บ้านที่ยังไม่เยี่ยม</h6>
                    <span class="badge rounded-pill bg-primary-subtle text-primary" id="nearbyCountBadge">0</span>
                </div>
                <p class="small text-muted mb-0 mt-1" id="nearbySubtitle">กด “ยังไม่เยี่ยมใกล้ฉัน” เพื่อเรียงจากระยะทางใกล้สุด</p>
            </div>
            <div class="card-body p-3 pt-2 map-nearby-list" id="nearbyList">
                <div class="text-center text-muted small py-4">กำลังโหลดรายชื่อพิกัดบ้าน...</div>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const map = L.map('allStudentsMap', {
        scrollWheelZoom: false // ปิดการดัก scroll เมาส์ เพื่อให้ผู้ใช้เลื่อนหน้าจอได้อย่างราบรื่น
    }).setView([14.3350, 100.4100], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    let markersLayer = L.layerGroup().addTo(map);
    let userLocationMarker = null;
    let lastLoadedStudents = [];
    let userCoords = null;
    let markerById = new Map();

    function formatDistanceLabel(meters) {
        return meters >= 1000 ? (meters / 1000).toFixed(1) + ' กม.' : meters + ' ม.';
    }

    function renderNearbyPanel() {
        const listEl = document.getElementById('nearbyList');
        const badgeEl = document.getElementById('nearbyCountBadge');
        const subEl = document.getElementById('nearbySubtitle');
        if (!listEl) return;

        let items = lastLoadedStudents
            .map(s => {
                const lat = parseFloat(s.latitude);
                const lng = parseFloat(s.longitude);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
                const dist = userCoords ? calculateDistance(userCoords.latitude, userCoords.longitude, lat, lng) : null;
                return { s, lat, lng, dist };
            })
            .filter(Boolean);

        // Prioritize unvisited when showing all
        const unvisited = items.filter(it => Number(it.s.visit_count) === 0);
        const displayList = unvisited.length ? unvisited : items;
        if (userCoords) {
            displayList.sort((a, b) => (a.dist ?? Infinity) - (b.dist ?? Infinity));
            if (subEl) subEl.textContent = 'เรียงลำดับจากระยะใกล้ตำแหน่งปัจจุบันของคุณ';
        }
        if (badgeEl) badgeEl.textContent = String(displayList.length);

        listEl.textContent = '';
        if (!displayList.length) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-muted small py-4';
            empty.textContent = 'ไม่พบพิกัดบ้านตามเงื่อนไขที่เลือก';
            listEl.appendChild(empty);
            return;
        }

        displayList.slice(0, 15).forEach((entry, idx) => {
            const { s, lat, lng, dist } = entry;
            const card = document.createElement('div');
            card.className = 'nearby-item';

            const head = document.createElement('div');
            head.className = 'd-flex align-items-start gap-2';

            const num = document.createElement('span');
            num.className = 'nearby-rank';
            num.textContent = String(idx + 1);

            const body = document.createElement('div');
            body.className = 'min-w-0 flex-grow-1';

            const title = document.createElement('button');
            title.type = 'button';
            title.className = 'btn btn-link p-0 text-start fw-semibold text-dark text-decoration-none nearby-title';
            title.textContent = (s.prefix || '') + (s.firstname || '') + ' ' + (s.lastname || '');
            title.addEventListener('click', () => {
                map.setView([lat, lng], 16);
                markerById.get(Number(s.id))?.openPopup();
            });

            const meta = document.createElement('div');
            meta.className = 'small text-muted text-truncate';
            meta.textContent = (dist !== null ? `ห่าง ${formatDistanceLabel(dist)} · ` : '') + formatAddressLine(s);

            body.appendChild(title);
            body.appendChild(meta);
            head.appendChild(num);
            head.appendChild(body);

            const actions = document.createElement('div');
            actions.className = 'd-flex gap-1 mt-2';

            if (s.navigation_url) {
                const navBtn = document.createElement('a');
                navBtn.href = s.navigation_url;
                navBtn.target = '_blank';
                navBtn.rel = 'noopener noreferrer';
                navBtn.className = 'btn btn-sm btn-outline-secondary flex-grow-1';
                navBtn.innerHTML = '<i class="bi bi-sign-turn-right-fill me-1"></i>นำทาง';
                actions.appendChild(navBtn);
            }
            const visitBtn = document.createElement('a');
            visitBtn.href = '<?= $baseUrl ?>/visits/create/' + Number(s.id);
            visitBtn.className = 'btn btn-sm btn-primary flex-grow-1';
            visitBtn.innerHTML = '<i class="bi bi-house-heart-fill me-1"></i>เยี่ยมบ้าน';
            actions.appendChild(visitBtn);

            card.appendChild(head);
            card.appendChild(actions);
            listEl.appendChild(card);
        });
    }

    function escHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function formatAddressLine(s) {
        const parts = [];
        const houseNo = (s.house_no || '').trim();
        const subdistrict = (s.subdistrict || '').trim();
        if (houseNo && houseNo !== '-') parts.push('บ้านเลขที่ ' + houseNo);
        if (subdistrict && subdistrict !== '-') parts.push('ต.' + subdistrict);
        return parts.length ? parts.join(' ') : 'ยังไม่ระบุที่อยู่';
    }

    function formatPhoneHtml(raw) {
        const clean = String(raw || '').trim();
        const digits = clean.replace(/[^0-9]/g, '');
        if (digits.length >= 9 && digits.length <= 15) {
            return `<a href="tel:${escHtml(digits)}" class="phone-link">${escHtml(clean)}</a>`;
        }
        return clean ? escHtml(clean) : '-';
    }

    const mapTheme = getComputedStyle(document.documentElement);
    const mapColor = token => mapTheme.getPropertyValue(token).trim();
    const riskBadges = {
        low: { className: 'risk-low', label: 'เสี่ยงต่ำ' },
        medium: { className: 'risk-medium', label: 'เสี่ยงปานกลาง' },
        high: { className: 'risk-high', label: 'เสี่ยงสูง' },
        critical: { className: 'risk-critical', label: 'เสี่ยงสูงมาก' }
    };

    function getMarkerColor(student) {
        if (student.visit_count == 0) {
            return mapColor('--secondary-color'); // Gray for not visited
        }
        switch (student.risk_level) {
            case 'critical': return mapColor('--risk-critical');
            case 'high':     return mapColor('--risk-high');
            case 'medium':   return mapColor('--risk-medium');
            case 'low':
            default:         return mapColor('--risk-low');
        }
    }

    async function loadMarkers() {
        markersLayer.clearLayers();
        markerById.clear();
        document.getElementById('markerCountText').innerText = 'กำลังโหลดข้อมูล...';

        const termId = document.getElementById('filterTerm').value;
        const level = document.getElementById('filterLevel').value;
        const centerId = document.getElementById('filterCenter').value;
        const visitStatus = document.getElementById('filterVisitStatus').value;
        const riskLevel = document.getElementById('filterRisk').value;

        const params = new URLSearchParams({
            term_id: termId,
            level: level,
            center_id: centerId,
            visit_status: visitStatus,
            risk_level: riskLevel
        });

        try {
            const res = await apiFetch('<?= $baseUrl ?>/api/map/students?' + params.toString());
            if (res.success && res.data) {
                const students = res.data;
                lastLoadedStudents = students;
                document.getElementById('markerCountText').innerText = `พบ ${students.length} หลังคาเรือน`;

                const latLngs = [];

                students.forEach(s => {
                    const lat = parseFloat(s.latitude);
                    const lng = parseFloat(s.longitude);
                    if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;

                    latLngs.push([lat, lng]);
                    const color = getMarkerColor(s);
                    const markerInk = s.visit_count == 0 || !['medium', 'high'].includes(s.risk_level) ? mapColor('--on-primary') : mapColor('--palette-ink');
                    const riskBadge = riskBadges[s.risk_level] || { className: 'risk-unknown', label: 'ไม่ระบุ' };

                    const icon = L.divIcon({
                        className: 'student-pin',
                        html: `<div style="background-color: ${color}; width: 30px; height: 30px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); border: 2px solid white; box-shadow: 0 3px 8px rgba(0,0,0,0.3); display:flex; align-items:center; justify-content:center;"><i class="bi bi-house-door-fill" style="color:${markerInk}; transform: rotate(45deg); font-size: 14px;"></i></div>`,
                        iconSize: [30, 30],
                        iconAnchor: [15, 30],
                        popupAnchor: [0, -30]
                    });

                    const popupContent = `
                        <div style="min-width: 220px;">
                            <div class="fw-bold fs-6 mb-1 text-dark">${escHtml((s.prefix || '') + (s.firstname || '') + ' ' + (s.lastname || ''))}</div>
                            <div class="small text-muted mb-2"><i class="bi bi-card-heading me-1"></i> ${escHtml(s.student_code)}</div>
                            <div class="small mb-1"><i class="bi bi-geo-alt me-1 text-danger"></i> ${escHtml(formatAddressLine(s))}</div>
                            <div class="small mb-2"><i class="bi bi-telephone me-1 text-primary"></i> ${formatPhoneHtml(s.phone)}</div>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span class="badge ${s.visit_count > 0 ? 'bg-success' : 'bg-secondary'}">${s.visit_count > 0 ? 'เยี่ยมแล้ว' : 'ยังไม่เยี่ยม'}</span>
                                <span class="badge rounded-pill ${riskBadge.className}">${riskBadge.label}</span>
                            </div>
                            <div class="d-flex flex-column gap-1 mt-2 pt-2 border-top">
                                <a href="<?= $baseUrl ?>/students/${Number(s.id)}" class="btn btn-xs btn-outline-primary w-100" style="padding: 4px 8px; font-size: 0.82rem;">
                                    <i class="bi bi-person me-1"></i> ดูข้อมูลผู้เรียน
                                </a>
                                <a href="<?= $baseUrl ?>/visits/create/${Number(s.id)}" class="btn btn-xs btn-primary w-100" style="padding: 4px 8px; font-size: 0.82rem;">
                                    <i class="bi bi-house-heart me-1"></i> บันทึกเยี่ยมบ้าน
                                </a>
                                ${s.navigation_url ? `<a href="${escHtml(s.navigation_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-secondary w-100" style="padding: 4px 8px; font-size: 0.82rem;">
                                    <i class="bi bi-sign-turn-right-fill me-1"></i> นำทาง Google Maps
                                </a>` : ''}
                            </div>
                        </div>
                    `;

                    const m = L.marker([lat, lng], { icon: icon })
                        .bindPopup(popupContent)
                        .addTo(markersLayer);
                    markerById.set(Number(s.id), m);
                });

                renderNearbyPanel();
                if (latLngs.length > 0) {
                    // Keep a useful overview even for one home or identical coordinates.
                    map.fitBounds(latLngs, { padding: [40, 40], maxZoom: 15 });
                }
            }
        } catch (err) {
            console.error('Error loading map students:', err);
        }
    }

    // Apply Filter Button & Quick Chips
    document.getElementById('btnApplyFilter').addEventListener('click', loadMarkers);
    document.querySelectorAll('[data-map-chip]').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('[data-map-chip]').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            const mode = chip.dataset.mapChip;
            const visitSel = document.getElementById('filterVisitStatus');
            const riskSel = document.getElementById('filterRisk');
            if (mode === 'all') { visitSel.value = ''; riskSel.value = ''; }
            else if (mode === 'not_visited') { visitSel.value = 'not_visited'; riskSel.value = ''; }
            else if (mode === 'visited') { visitSel.value = 'visited'; riskSel.value = ''; }
            else if (mode === 'high_risk') { visitSel.value = ''; riskSel.value = 'high'; }
            loadMarkers();
        });
    });

    async function showUserLocation() {
        const pos = await getCurrentPosition();
        userCoords = pos;
        if (userLocationMarker) {
            userLocationMarker.setLatLng([pos.latitude, pos.longitude]);
        } else {
            userLocationMarker = L.circleMarker([pos.latitude, pos.longitude], {
                radius: 9,
                fillColor: mapColor('--primary-color'),
                color: '#ffffff',
                weight: 3,
                opacity: 1,
                fillOpacity: 0.9
            }).bindPopup('<strong>ตำแหน่งปัจจุบันของคุณ</strong>').addTo(map);
        }
        renderNearbyPanel();
        return pos;
    }

    // Locate Me Button
    document.getElementById('btnLocateMe').addEventListener('click', async function() {
        try {
            const pos = await showUserLocation();
            map.setView([pos.latitude, pos.longitude], 16);
            showToast('info', 'ระบุตำแหน่งปัจจุบันของคุณเรียบร้อย');
        } catch (err) {
            showToast('danger', err.message);
        }
    });

    // Nearby Unvisited Quick Focus
    document.getElementById('btnNearbyUnvisited')?.addEventListener('click', async function() {
        try {
            const pos = await showUserLocation();
            document.getElementById('filterVisitStatus').value = 'not_visited';
            await loadMarkers();
            let nearest = null;
            let bestDist = Infinity;
            lastLoadedStudents.forEach(s => {
                const lat = parseFloat(s.latitude);
                const lng = parseFloat(s.longitude);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
                const d = calculateDistance(pos.latitude, pos.longitude, lat, lng);
                if (d < bestDist) {
                    bestDist = d;
                    nearest = { s, lat, lng };
                }
            });
            if (nearest) {
                map.fitBounds([[pos.latitude, pos.longitude], [nearest.lat, nearest.lng]], { padding: [60, 60], maxZoom: 15 });
                const km = bestDist >= 1000 ? (bestDist / 1000).toFixed(1) + ' กม.' : bestDist + ' ม.';
                showToast('success', `ผู้เรียนที่ยังไม่เยี่ยมใกล้สุด: ${(nearest.s.prefix || '') + nearest.s.firstname} (ห่างประมาณ ${km})`);
            } else {
                map.setView([pos.latitude, pos.longitude], 14);
                showToast('info', 'ไม่พบพิกัดบ้านผู้เรียนที่ยังไม่เยี่ยมตามเงื่อนไขที่เลือก');
            }
        } catch (err) {
            showToast('danger', err.message);
        }
    });

    // Toggle Map Height (Expand / Compact)
    const mapEl = document.getElementById('allStudentsMap');
    const btnToggleHeight = document.getElementById('btnToggleMapHeight');
    const toggleIcon = document.getElementById('btnToggleMapIcon');
    const toggleText = document.getElementById('btnToggleMapText');
    let isMapExpanded = false;

    if (btnToggleHeight && mapEl) {
        btnToggleHeight.addEventListener('click', function() {
            isMapExpanded = !isMapExpanded;
            if (isMapExpanded) {
                mapEl.classList.add('is-expanded');
                toggleIcon.className = 'bi bi-arrows-angle-contract me-1';
                toggleText.innerText = 'ย่อ';
            } else {
                mapEl.classList.remove('is-expanded');
                toggleIcon.className = 'bi bi-arrows-angle-expand me-1';
                toggleText.innerText = 'ขยาย';
            }
            setTimeout(() => { map.invalidateSize(); }, 320);
        });
    }

    // Toggle Legend Box
    const btnToggleLegend = document.getElementById('btnToggleLegend');
    const legendContent = document.getElementById('legendContent');
    const legendChevron = document.getElementById('legendChevron');
    if (btnToggleLegend && legendContent) {
        btnToggleLegend.addEventListener('click', function() {
            if (legendContent.classList.contains('d-none')) {
                legendContent.classList.remove('d-none');
                legendChevron.className = 'bi bi-chevron-down small text-muted ms-2';
            } else {
                legendContent.classList.add('d-none');
                legendChevron.className = 'bi bi-chevron-up small text-muted ms-2';
            }
        });
    }

    // Initial load
    loadMarkers();
});
</script>

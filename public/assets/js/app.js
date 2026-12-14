/**
 * ============================================================
 * ระบบติดตามและเยี่ยมบ้านผู้เรียน สกร. (SENA Care)
 * Core Application JavaScript
 * ============================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    initCsrfFetch();
    initSidebarToggle();
    initGlobalSearchShortcut();
    initLightbox();
    initTooltips();
    initGraduateSearch();
    initGraduatePanel();
    initBackLinks();
    initStudentPhones();
    initVisitRoundSelection();
    initVisitForm();
    initThaiDateTimePickers();
    initFilterableSelects();
    initClickableRows();
    initQuickTagChips();
    initGraduateChips();
    initAutoSubmitSelects();
    initPriorityFilter();
    initSurveySplitPanel();
    document.getElementById('termFilter')?.addEventListener('change', async function () {
        const body = new URLSearchParams({term_id:this.value});
        try {
            const response = await fetch('terms/switch', {method:'POST', body, headers:{'X-CSRF-TOKEN':window.csrfToken}});
            if (!response.ok) throw new Error('เปลี่ยนภาคเรียนไม่สำเร็จ');
            location.reload();
        } catch (error) { showToast('danger',error.message); }
    });

});

function initVisitForm() {
    const form = document.querySelector('[data-visit-form]');
    if (!form) return;
    const serverDraft = JSON.parse(form.dataset.visitDraft || '{}');
    const storageKey = 'sena_visit_draft:' + window.location.pathname;
    let localDraft = {};
    if (!Object.keys(serverDraft).length) {
        try {
            const raw = localStorage.getItem(storageKey);
            if (raw) localDraft = JSON.parse(raw) || {};
        } catch (_) {
            localDraft = {};
        }
    }
    const draft = Object.keys(serverDraft).length ? serverDraft : localDraft;
    const restoredFromLocal = !Object.keys(serverDraft).length && Object.keys(localDraft).length > 0;
    const lat = form.elements.namedItem('checkin_latitude');
    const lng = form.elements.namedItem('checkin_longitude');
    const distance = form.elements.namedItem('distance_from_home');
    const followup = form.elements.namedItem('followup_required');
    const followupBox = form.querySelector('#followupBox');
    const checkin = form.querySelector('#btnCheckin');
    const status = form.querySelector('#distanceAlert');
    const mapBox = form.querySelector('#checkinMap');
    const home = form.dataset.homeLat !== '' && form.dataset.homeLng !== ''
        ? [Number(form.dataset.homeLat), Number(form.dataset.homeLng)] : null;

    for (const field of form.elements) {
        if (!field.name || field.type === 'file' || field.name === '_csrf_token') continue;
        const answer = /^answers\[(\d+)\](?:\[\])?$/.exec(field.name);
        const value = answer ? draft.answers?.[answer[1]] : draft[field.name];
        if (value === undefined) continue;
        if (field.type === 'radio' || field.type === 'checkbox') {
            field.checked = Array.isArray(value) ? value.includes(field.value) : String(value) === field.value;
        } else {
            field.value = value;
        }
    }
    if (Object.keys(draft).length && !draft.followup_required) followup.checked = false;
    if (restoredFromLocal) {
        showToast('info', 'กู้คืนข้อความที่พิมพ์ค้างไว้ให้อัตโนมัติ');
    }

    function saveLocalDraft() {
        try {
            const data = { answers: {} };
            for (const field of form.elements) {
                if (!field.name || field.type === 'file' || field.name === '_csrf_token' || field.name === 'term_id') continue;
                const answer = /^answers\[(\d+)\](\[\])?$/.exec(field.name);
                if (field.type === 'checkbox') {
                    if (answer && answer[2]) {
                        if (!Array.isArray(data.answers[answer[1]])) data.answers[answer[1]] = [];
                        if (field.checked) data.answers[answer[1]].push(field.value);
                    } else if (answer) {
                        if (field.checked) data.answers[answer[1]] = field.value;
                    } else if (field.checked) {
                        data[field.name] = field.value;
                    }
                } else if (field.type === 'radio') {
                    if (field.checked) {
                        if (answer) data.answers[answer[1]] = field.value;
                        else data[field.name] = field.value;
                    }
                } else if (answer) {
                    data.answers[answer[1]] = field.value;
                } else {
                    data[field.name] = field.value;
                }
            }
            localStorage.setItem(storageKey, JSON.stringify(data));
        } catch (_) {}
    }
    form.addEventListener('input', saveLocalDraft);
    form.addEventListener('change', saveLocalDraft);

    function toggleFollowup() {
        followupBox.style.display = followup.checked ? '' : 'none';
    }
    toggleFollowup();
    followup.addEventListener('change', toggleFollowup);

    let map;
    let marker;
    let observer;
    function selectedPoint() {
        return lat.value !== '' && lng.value !== '' ? [Number(lat.value), Number(lng.value)] : null;
    }
    function renderMap() {
        const point = selectedPoint();
        if (typeof L === 'undefined' || (!home && !point)) return;
        mapBox.classList.remove('d-none');
        if (!map) {
            map = L.map(mapBox, { scrollWheelZoom: false }).setView(home || point, 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            if (home) L.marker(home, { icon: createMapMarkerIcon() }).bindPopup('บ้านผู้เรียน').addTo(map);
        }
        if (!point) return;
        if (marker) marker.setLatLng(point);
        else marker = L.circleMarker(point, { radius: 8, fillOpacity: 1 }).bindPopup('ตำแหน่งเช็คอิน').addTo(map);
        if (home) map.fitBounds([home, point], { padding: [24, 24], maxZoom: 15 });
        else map.setView(point, 15);
    }

    const checkinCard = form.querySelector('#checkinCardBox');
    const coordHint = form.querySelector('#checkinCoordHint');
    const step1Meta = document.getElementById('step1Meta');

    function updateStep1Meta() {
        if (!step1Meta) return;
        const point = selectedPoint();
        const photoCount = [...form.querySelectorAll('.photo-input')].filter(inp => inp.files && inp.files.length > 0).length;
        const parts = [];
        if (point) {
            const meters = home ? calculateDistance(...home, ...point) : null;
            parts.push(meters === null ? 'เช็คอินแล้ว' : `เช็คอินห่างบ้าน ${meters.toLocaleString('th-TH')} ม.`);
        }
        if (photoCount > 0) parts.push(`แนบแล้ว ${photoCount} รูป`);
        if (parts.length) step1Meta.textContent = parts.join(' · ');
    }

    function showPoint(point) {
        if (!point) return;
        const meters = home ? calculateDistance(...home, ...point) : null;
        distance.value = meters ?? '';
        const isFar = meters !== null && meters > 200;
        if (checkinCard) {
            checkinCard.classList.toggle('is-checked', !isFar);
            checkinCard.classList.toggle('is-far', isFar);
            status.textContent = meters === null
                ? 'เช็คอินพิกัดสำเร็จ (ยังไม่มีพิกัดบ้านสำหรับคำนวณระยะ)'
                : `เช็คอินสำเร็จ · ห่างจากบ้าน ${meters.toLocaleString('th-TH')} เมตร`;
            if (coordHint) {
                coordHint.textContent = `พิกัด ${point[0].toFixed(5)}, ${point[1].toFixed(5)}`;
            }
        } else {
            status.classList.remove('alert-light', 'alert-success', 'alert-warning', 'text-muted');
            status.classList.add(isFar ? 'alert-warning' : 'alert-success');
            status.textContent = meters === null
                ? 'บันทึกพิกัดเช็คอินแล้ว ยังไม่มีพิกัดบ้านสำหรับคำนวณระยะห่าง'
                : `บันทึกพิกัดเช็คอินแล้ว ห่างจากพิกัดบ้าน ${meters.toLocaleString('th-TH')} เมตร`;
        }
        updateStep1Meta();
    }
    showPoint(selectedPoint());
    if (typeof L !== 'undefined' && (home || selectedPoint())) {
        mapBox.classList.remove('d-none');
        if ('IntersectionObserver' in window) {
            observer = new IntersectionObserver(entries => {
                if (!entries.some(entry => entry.isIntersecting)) return;
                observer.disconnect();
                renderMap();
            });
            observer.observe(mapBox);
        } else {
            renderMap();
        }
    }
    checkin.addEventListener('click', async () => {
        checkin.disabled = true;
        const label = checkin.innerHTML;
        checkin.textContent = 'กำลังดึงพิกัด GPS…';
        try {
            const point = await getCurrentPosition();
            lat.value = point.latitude.toFixed(6);
            lng.value = point.longitude.toFixed(6);
            showPoint(selectedPoint());
            observer?.disconnect();
            renderMap();
        } catch (error) {
            showToast('danger', error.message);
        } finally {
            checkin.disabled = false;
            checkin.innerHTML = label;
        }
    });

    for (const input of form.querySelectorAll('.photo-input')) {
        const preview = form.querySelector('#' + input.dataset.preview + ' img');
        const dropzone = input.closest('.photo-dropzone');
        let objectUrl;
        input.addEventListener('change', () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
            if (objectUrl) preview.src = objectUrl;
            else preview.removeAttribute('src');
            preview.classList.toggle('d-none', !objectUrl);
            dropzone?.classList.toggle('has-image', Boolean(objectUrl));
            updateStep1Meta();
        });
    }

    document.querySelectorAll('.visit-step-item').forEach(item => {
        item.addEventListener('click', () => {
            document.querySelectorAll('.visit-step-item').forEach(s => s.classList.toggle('is-active', s === item));
        });
    });

    const submit = form.querySelector('button[type="submit"]');
    const submitLabel = submit.innerHTML;
    form.addEventListener('submit', event => {
        if (submit.disabled) {
            event.preventDefault();
            return;
        }
        try { localStorage.removeItem(storageKey); } catch (_) {}
        submit.disabled = true;
        submit.textContent = 'กำลังบันทึก…';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.innerHTML = submitLabel;
    });
}

/** Keep every row action on the selected round, including restored back navigation. */
function initVisitRoundSelection() {
    function sync(select) {
        const id = select.value;
        if (!/^\d+$/.test(id)) return;
        const row = select.closest('.roster-card, tr');
        if (!row) return;
        const isCard = row.classList.contains('roster-card');
        const base = select.dataset.visitBase + '/' + id;
        row.querySelectorAll('[data-visit-action]').forEach(action => {
            const type = action.dataset.visitAction;
            const suffix = { view: '', edit: '/edit', pdf: '/pdf', docx: '/docx', cancel: '/cancel' }[type];
            if (suffix === undefined) return;
            action.setAttribute(type === 'cancel' ? 'action' : 'href', base + suffix);
        });
        row.querySelectorAll('[data-visit-choice]').forEach(choice => {
            const selected = choice.dataset.visitId === id;
            choice.classList.toggle('active', selected);
            choice.setAttribute('aria-current', String(selected));
            if (selected) {
                const roundLabel = row.querySelector('[data-visit-round-label]');
                const statusLabel = row.querySelector('[data-visit-status-label]');
                if (roundLabel) roundLabel.textContent = isCard ? ('· ' + choice.dataset.visitLabel) : choice.dataset.visitLabel;
                if (statusLabel) statusLabel.textContent = (isCard ? 'ครั้งที่ ' : 'เยี่ยมครั้งที่ ') + choice.dataset.visitRoundNumber;
            }
        });
    }
    const selects = document.querySelectorAll('[data-visit-round]');
    function restore(select) {
        const row = select.closest('.roster-card, tr');
        if (!row) return;
        const saved = window.history.state?.visitRounds?.[select.dataset.visitEnrollment];
        const choices = row.querySelectorAll('[data-visit-choice]');
        if (saved && [...choices].some(choice => choice.dataset.visitId === saved)) select.value = saved;
        sync(select);
    }
    selects.forEach(select => {
        restore(select);
        select.addEventListener('change', () => sync(select));
        const dropdown = select.closest('.dropdown');
        const toggle = dropdown?.querySelector('[data-bs-toggle="dropdown"]');
        if (toggle && window.bootstrap?.Dropdown) {
            bootstrap.Dropdown.getOrCreateInstance(toggle, {
                popperConfig: config => ({ ...config, strategy: 'fixed' })
            });
        }
        dropdown?.querySelectorAll('[data-visit-choice]').forEach(choice => {
            choice.addEventListener('click', () => {
                select.value = choice.dataset.visitId;
                sync(select);
                const state = window.history.state || {};
                window.history.replaceState({ ...state, visitRounds: {
                    ...state.visitRounds, [select.dataset.visitEnrollment]: select.value
                } }, '');
            });
        });
    });
    window.addEventListener('pageshow', () => selects.forEach(restore));
}

/** Fetch profile phones only for visible roster rows; retain the local fallback. */
function initStudentPhones() {
    const rows = document.querySelectorAll('[data-student-phone-url]');
    if (!rows.length) return;
    const queue = [];
    let running = 0;
    async function loadNext() {
        if (running >= 2 || !queue.length) return;
        const row = queue.shift();
        if (!row.isConnected) return;
        running++;
        row.setAttribute('aria-busy', 'true');
        try {
            const result = await apiFetch(row.dataset.studentPhoneUrl, { signal: AbortSignal.timeout(12000) });
            if (result?.success && typeof result.data?.display === 'string') {
                const display = result.data.display;
                const digits = display.replace(/[^0-9]/g, '');
                row.textContent = '';
                if (digits.length >= 9 && digits.length <= 15) {
                    const link = document.createElement('a');
                    link.href = 'tel:' + digits;
                    link.className = 'phone-link';
                    link.textContent = display;
                    row.appendChild(link);
                } else {
                    row.textContent = display;
                }
            }
        } finally {
            row.removeAttribute('aria-busy');
            running--;
            loadNext();
        }
    }
    function enqueue(row) {
        queue.push(row);
        loadNext();
    }
    if (!('IntersectionObserver' in window)) {
        rows.forEach(enqueue);
        return;
    }
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            enqueue(entry.target);
        });
    }, { rootMargin: '150px' });
    rows.forEach(row => observer.observe(row));
}

/**
 * Return one browser navigation step, with a fallback for direct entry.
 */
function initBackLinks() {
    document.addEventListener('click', function (event) {
        const link = event.target.closest('[data-back-link]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        // A direct visit or an external referrer uses the link's safe fallback.
        if (!document.referrer || window.history.length < 2) return;
        const previous = new URL(document.referrer);
        if (previous.origin !== window.location.origin) return;
        event.preventDefault();
        window.history.back();
    });
}

/** Configure Fetch API to automatically send the CSRF token header. */
function initCsrfFetch() {
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    if (metaTag) {
        window.csrfToken = metaTag.getAttribute('content');
    }
}

/**
 * Helper to make JSON fetch request with CSRF token included
 */
async function apiFetch(url, options = {}) {
    const headers = options.headers || {};
    if (window.csrfToken) {
        headers['X-CSRF-TOKEN'] = window.csrfToken;
        headers['X-Requested-With'] = 'XMLHttpRequest';
    }

    options.headers = headers;
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (err) {
        if (err.name !== 'AbortError') console.error('API Fetch error:', err);
        return { success: false, message: 'เกิดข้อผิดพลาดในการเชื่อมต่อเครือข่าย' };
    }
}

/**
 * Mobile Sidebar Toggle
 */
function initSidebarToggle() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const menuToggle = document.getElementById('menuToggle');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (overlay) overlay.classList.add('show');
        document.body.classList.add('sidebar-open');
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (overlay) overlay.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            if (sidebar && sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function (e) {
            e.preventDefault();
            if (sidebar && sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function (e) {
            e.preventDefault();
            closeSidebar();
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            closeSidebar();
        });
    }
}

/**
 * Global command-palette search (Cmd+K / Ctrl+K + live AJAX results)
 */
function initGlobalSearchShortcut() {
    const modalEl = document.getElementById('globalSearchModal');
    const form = document.getElementById('globalSearchForm');
    const input = document.getElementById('globalSearchInput');
    const resultsEl = document.getElementById('searchResults');
    const hintEl = document.getElementById('searchHint');

    window.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (modalEl && window.bootstrap?.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }
    });

    if (!modalEl || !input || !resultsEl || !form) return;

    modalEl.addEventListener('shown.bs.modal', function () {
        input.focus();
        input.select();
    });

    let timer = null;
    let controller = null;
    const apiUrl = form.dataset.searchApi || '';

    function renderResults(items, query) {
        resultsEl.textContent = '';
        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'text-center text-muted small py-3';
            empty.textContent = `ไม่พบผู้เรียนที่ตรงกับ "${query}"`;
            resultsEl.appendChild(empty);
            resultsEl.classList.remove('d-none');
            return;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'search-result-item';

            const main = document.createElement('a');
            main.className = 'search-result-main';
            main.href = item.url;

            const avatar = document.createElement('div');
            avatar.className = 'avatar avatar-sm bg-primary-subtle text-primary fw-bold flex-shrink-0';
            avatar.textContent = item.initial || '?';

            const info = document.createElement('div');
            info.className = 'min-w-0';

            const nameEl = document.createElement('div');
            nameEl.className = 'fw-semibold text-dark text-truncate';
            nameEl.textContent = item.full_name;

            const metaEl = document.createElement('div');
            metaEl.className = 'small text-muted text-truncate';
            const metaParts = [item.student_code, item.education_level, item.center_name].filter(Boolean);
            metaEl.textContent = metaParts.join(' · ');

            info.appendChild(nameEl);
            info.appendChild(metaEl);
            main.appendChild(avatar);
            main.appendChild(info);

            const actions = document.createElement('div');
            actions.className = 'search-result-actions';

            if (item.phone_href) {
                const callBtn = document.createElement('a');
                callBtn.href = item.phone_href;
                callBtn.className = 'btn btn-sm btn-outline-secondary btn-icon';
                callBtn.title = 'โทร ' + item.phone_display;
                callBtn.setAttribute('aria-label', 'โทร ' + item.full_name);
                const icon = document.createElement('i');
                icon.className = 'bi bi-telephone';
                callBtn.appendChild(icon);
                actions.appendChild(callBtn);
            }

            if (item.can_visit && item.visit_url) {
                const visitBtn = document.createElement('a');
                visitBtn.href = item.visit_url;
                visitBtn.className = 'btn btn-sm btn-outline-primary rounded-pill px-2';
                visitBtn.title = 'บันทึกเยี่ยมบ้าน';
                visitBtn.textContent = item.visit_count > 0 ? 'เยี่ยมเพิ่ม' : 'เยี่ยมบ้าน';
                actions.appendChild(visitBtn);
            }

            row.appendChild(main);
            row.appendChild(actions);
            resultsEl.appendChild(row);
        });

        resultsEl.classList.remove('d-none');
    }

    input.addEventListener('input', function () {
        const q = input.value.trim();
        clearTimeout(timer);
        if (controller) controller.abort();

        if (q.length < 2 || !apiUrl) {
            resultsEl.classList.add('d-none');
            resultsEl.textContent = '';
            hintEl?.classList.remove('d-none');
            return;
        }

        hintEl?.classList.add('d-none');
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const res = await apiFetch(apiUrl + '?q=' + encodeURIComponent(q), { signal: controller.signal });
                if (res?.success && Array.isArray(res.data)) {
                    renderResults(res.data, q);
                }
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    resultsEl.classList.add('d-none');
                }
            }
        }, 220);
    });
}

/**
 * Search-filter box linked to a large <select> via data-filter-select="<selectId>"
 */
function initFilterableSelects() {
    document.querySelectorAll('[data-filter-select]').forEach(input => {
        const select = document.getElementById(input.dataset.filterSelect);
        if (!select) return;
        const placeholder = select.options[0] ? { value: select.options[0].value, text: select.options[0].textContent } : null;
        const allOptions = [...select.options].slice(placeholder ? 1 : 0).map(opt => ({
            value: opt.value,
            text: opt.textContent,
            lower: opt.textContent.toLowerCase(),
        }));
        const countEl = document.getElementById('followupStudentCount');

        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            const currentVal = select.value;
            const matched = q ? allOptions.filter(o => o.lower.includes(q)) : allOptions;

            select.textContent = '';
            if (placeholder) {
                const ph = document.createElement('option');
                ph.value = placeholder.value;
                ph.textContent = q
                    ? (matched.length ? `พบ ${matched.length} คน — กดเพื่อเลือก` : 'ไม่พบผู้เรียนที่ตรงกัน')
                    : placeholder.text;
                select.appendChild(ph);
            }
            matched.slice(0, 150).forEach(o => {
                const opt = document.createElement('option');
                opt.value = o.value;
                opt.textContent = o.text;
                if (o.value === currentVal) opt.selected = true;
                select.appendChild(opt);
            });
            if (matched.length === 1) {
                select.value = matched[0].value;
            }
            if (countEl) {
                countEl.textContent = q ? `แสดงผลที่ตรงกัน ${matched.length.toLocaleString('th-TH')} คน` : '';
            }
        });
    });
}

/**
 * Clickable table rows (e.g. dashboard recent visits)
 */
function initClickableRows() {
    document.addEventListener('click', function (e) {
        const row = e.target.closest('tr[data-row-href]');
        if (!row) return;
        if (e.target.closest('a, button, input, select, textarea, form')) return;
        window.location.href = row.dataset.rowHref;
    });
}

/**
 * Image lightbox: any element with [data-lightbox] opens its image in a
 * full-screen overlay, without leaving the current page.
 */
function initLightbox() {
    if (document.getElementById('imageLightbox')) return;

    const overlay = document.createElement('div');
    overlay.className = 'lightbox-overlay';
    overlay.id = 'imageLightbox';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'ดูรูปภาพขนาดเต็ม');
    overlay.innerHTML = `
        <button type="button" class="lightbox-close" aria-label="ปิด">&times;</button>
        <img class="lightbox-img" alt="">
        <div class="lightbox-rotation d-none">
            <div class="d-flex flex-wrap justify-content-center gap-2" role="group" aria-label="หมุนรูปหลักฐาน">
                <button type="button" class="btn btn-sm btn-light" data-rotate-photo="-90"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>หมุนซ้าย</button>
                <button type="button" class="btn btn-sm btn-light" data-rotate-photo="90"><i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>หมุนขวา</button>
                <button type="button" class="btn btn-sm btn-light" data-rotate-photo="reset">คืนมุมเดิม</button>
            </div>
            <p class="mb-0 text-white small text-center" role="status"></p>
        </div>
    `;
    document.body.appendChild(overlay);

    const img = overlay.querySelector('.lightbox-img');
    const controls = overlay.querySelector('.lightbox-rotation');
    const rotationStatus = controls.querySelector('[role="status"]');
    const rotationButtons = controls.querySelectorAll('[data-rotate-photo]');
    let lastFocus = null;
    let activeTrigger = null;
    let savingRotation = false;

    function open(trigger, src, alt) {
        if (!src) return;
        lastFocus = document.activeElement;
        activeTrigger = trigger;
        const canRotate = Boolean(trigger.dataset.photoRotateUrl);
        img.dataset.photoRotation = trigger.querySelector('img')?.dataset.photoRotation || '0';
        controls.classList.toggle('d-none', !canRotate);
        overlay.classList.toggle('has-rotation-tools', canRotate);
        rotationStatus.textContent = '';
        // Keep focus inside Bootstrap's active modal when viewing its photos.
        (document.querySelector('.modal.show') || document.body).appendChild(overlay);
        img.src = src;
        img.alt = alt || '';
        overlay.classList.add('show');
        document.body.classList.add('lightbox-open');
        overlay.querySelector('.lightbox-close').focus();
    }

    function close() {
        activeTrigger = null;
        overlay.classList.remove('show');
        document.body.classList.remove('lightbox-open');
        img.removeAttribute('src');
        document.body.appendChild(overlay);
        if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
    }

    controls.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-rotate-photo]');
        const trigger = activeTrigger;
        const preview = trigger?.querySelector('img');
        if (!button || !trigger?.dataset.photoRotateUrl || !preview || savingRotation) return;
        const previous = Number(preview.dataset.photoRotation || 0);
        const change = button.dataset.rotatePhoto;
        const angle = change === 'reset' ? 0 : (previous + Number(change) + 360) % 360;
        if (angle === previous) return;

        savingRotation = true;
        rotationButtons.forEach(control => { control.disabled = true; });
        img.dataset.photoRotation = String(angle);
        rotationStatus.textContent = 'กำลังบันทึก…';
        const body = new URLSearchParams({ rotation: String(angle), photo_key: trigger.dataset.photoKey });
        const result = await apiFetch(trigger.dataset.photoRotateUrl, { method: 'POST', body, signal: AbortSignal.timeout(8000) });
        savingRotation = false;
        rotationButtons.forEach(control => { control.disabled = false; });
        if (result.success) preview.dataset.photoRotation = String(result.data.rotation);
        if (activeTrigger === trigger) {
            img.dataset.photoRotation = preview.dataset.photoRotation;
            rotationStatus.textContent = result.message || 'บันทึกมุมหมุนไม่สำเร็จ';
        }
    });

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-lightbox]');
        if (trigger) {
            if (trigger.tagName === 'A') e.preventDefault();
            const src = trigger.getAttribute('data-lightbox') || trigger.getAttribute('href');
            const alt = trigger.getAttribute('data-alt') || (trigger.querySelector('img') ? trigger.querySelector('img').alt : '');
            open(trigger, src, alt);
            return;
        }
        if (e.target === overlay || e.target.closest('.lightbox-close')) {
            close();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('show')) {
            e.preventDefault();
            e.stopImmediatePropagation();
            close();
        }
    }, true);
}

/** Search the scoped graduate roster as the user types, keeping the filter form in place. */
function initGraduateSearch() {
    const form = document.getElementById('graduateFilters');
    if (!form) return;
    const results = document.getElementById('graduateResults');
    const status = document.getElementById('graduateFilterStatus');
    const syncTerm = document.getElementById('gradSyncTerm');
    const search = form.elements.namedItem('search');
    const term = form.elements.namedItem('term');
    let timer;
    let pending;

    async function refresh() {
        clearTimeout(timer);
        pending?.abort();
        const request = new AbortController();
        pending = request;
        const destination = new URL(form.action);
        destination.search = new URLSearchParams(new FormData(form)).toString();
        results.setAttribute('aria-busy', 'true');
        status.classList.remove('d-none', 'text-danger');
        status.textContent = 'กำลังค้นหา…';
        const result = await apiFetch(destination, { signal: request.signal });
        if (pending !== request || request.signal.aborted) return;
        results.removeAttribute('aria-busy');
        if (!result.success || typeof result.data?.html !== 'string') {
            status.classList.add('text-danger');
            status.textContent = result.message || 'ค้นหาไม่สำเร็จ กรุณาลองอีกครั้ง';
            return;
        }
        results.innerHTML = result.data.html;
        labelRecordTables(results);
        const kpiGrid = results.querySelector('[data-summary-total]');
        if (kpiGrid) {
            const counts = {
                '': kpiGrid.dataset.summaryTotal,
                tracked: kpiGrid.dataset.summaryTracked,
                untracked: kpiGrid.dataset.summaryUntracked,
            };
            document.querySelectorAll('[data-grad-chip-count]').forEach(el => {
                const val = counts[el.dataset.gradChipCount];
                if (val !== undefined) el.textContent = Number(val).toLocaleString('th-TH');
            });
        }
        term.value = result.data.term;
        if (syncTerm) syncTerm.value = term.value;
        status.classList.add('d-none');
        history.replaceState(history.state, '', destination);
        document.dispatchEvent(new CustomEvent('graduates:rendered'));
    }

    function schedule(event) {
        if (event.isComposing) return;
        if (search.value.trim()) term.value = 'all';
        pending?.abort();
        clearTimeout(timer);
        timer = setTimeout(refresh, 300);
    }

    search.addEventListener('input', schedule);
    search.addEventListener('compositionend', schedule);
    form.addEventListener('change', event => {
        if (event.target.matches('select')) refresh();
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
}

/** Graduate details, editing and uploads stay on the filtered roster. */
function initGraduatePanel() {
    const modalEl = document.getElementById('graduatePanelModal');
    const panel = document.getElementById('graduatePanelBody');
    let requestVersion = 0;
    let trigger = null;
    let saving = false;
    let refreshRosterOnClose = false;
    let previewUrl = null;

    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    // Delegation also supports the standalone form and dynamically loaded edits.
    document.addEventListener('change', function (event) {
        const input = event.target.closest('[data-graduate-photo]');
        if (!input) return;
        clearPreview();
        const preview = input.form.querySelector('[data-graduate-preview]');
        const file = input.files[0];
        preview.classList.toggle('d-none', !file);
        preview.removeAttribute('src');
        if (file) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
        }
    });

    if (!modalEl || !panel || typeof bootstrap === 'undefined') return;
    // The modal must sit above the page's stacking contexts and mobile nav.
    document.body.appendChild(modalEl);
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const footer = modalEl.querySelector('.modal-footer');

    function getSplitPanel() {
        const el = document.getElementById('graduateSplitPanel');
        return (el && window.matchMedia('(min-width: 1024px)').matches) ? el : null;
    }

    function selectGraduateCard(id) {
        document.querySelectorAll('.roster-card[data-graduate-id]').forEach(card => {
            card.classList.toggle('is-selected', String(card.dataset.graduateId) === String(id));
        });
    }

    function clearFooter() {
        footer.replaceChildren();
        footer.classList.add('d-none');
    }

    function render(data, target = panel, mode = 'modal') {
        clearPreview();
        if (mode === 'modal') clearFooter();
        target.innerHTML = data.html;
        const form = target.querySelector('.tracking-form');
        if (mode === 'modal') {
            modalEl.classList.toggle('graduate-panel-form', Boolean(form));
            if (form) {
                // Move the existing controls into the fixed footer; native form
                // association preserves validation, uploads and keyboard submission.
                form.id = 'graduateTrackingForm';
                const actions = form.querySelector('.tracking-form-actions');
                const column = actions.parentElement;
                const submit = actions.querySelector('button[type="submit"]');
                submit.setAttribute('form', form.id);
                actions.classList.remove('pt-3', 'border-top');
                actions.classList.add('w-100');
                actions.appendChild(submit);
                footer.appendChild(actions);
                column.remove();
                footer.classList.remove('d-none');
            }
            modal.handleUpdate();
            target.focus({ preventScroll: true });
        }
        target.scrollTop = 0;
        target.removeAttribute('aria-busy');
        if (data.graduate_id) selectGraduateCard(data.graduate_id);
    }

    async function load(url, target = panel, mode = 'modal') {
        const version = ++requestVersion;
        if (mode === 'modal') clearFooter();
        target.setAttribute('aria-busy', 'true');
        target.innerHTML = '<div class="text-center py-5" role="status"><span class="spinner-border text-primary mb-3" aria-hidden="true"></span><p class="text-muted mb-0">กำลังโหลดผลการติดตาม…</p></div>';
        const result = await apiFetch(url, { signal: AbortSignal.timeout(20000) });
        if (version !== requestVersion) return;
        target.removeAttribute('aria-busy');
        if (result.success && result.data?.html) {
            render(result.data, target, mode);
        } else {
            const error = document.createElement('div');
            error.className = 'alert alert-danger';
            error.setAttribute('role', 'alert');
            error.textContent = result.message || 'โหลดข้อมูลไม่สำเร็จ กรุณาลองอีกครั้ง';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'btn btn-outline-primary';
            retry.textContent = 'ลองอีกครั้ง';
            retry.addEventListener('click', () => load(url, target, mode));
            target.replaceChildren(error, retry);
        }
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest('[data-panel-url]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        if (saving) return;
        const inModal = modalEl.contains(link);
        const splitPanel = inModal ? null : getSplitPanel();
        if (splitPanel) {
            const row = link.closest('[data-graduate-id]');
            if (row) selectGraduateCard(row.dataset.graduateId);
            load(link.dataset.panelUrl, splitPanel, 'split');
            return;
        }
        if (!inModal) {
            trigger = link;
            bootstrap.Tooltip.getInstance(link)?.hide();
        }
        modal.show();
        load(link.dataset.panelUrl, panel, 'modal');
    });

    modalEl.addEventListener('hide.bs.modal', function (event) {
        if (saving) event.preventDefault();
    });
    modalEl.addEventListener('hidden.bs.modal', function () {
        if (refreshRosterOnClose) {
            window.location.reload();
            return;
        }
        ++requestVersion;
        clearPreview();
        panel.replaceChildren();
        clearFooter();
        modalEl.classList.remove('graduate-panel-form');
        trigger?.focus();
    });

    document.addEventListener('submit', async function (event) {
        const form = event.target.closest(
            '#graduatePanelBody .tracking-form, #graduatePanelBody [data-graduate-cancel], ' +
            '#graduateSplitPanel .tracking-form, #graduateSplitPanel [data-graduate-cancel]'
        );
        if (!form || event.defaultPrevented) return;
        event.preventDefault();
        if (saving || !form.reportValidity()) return;
        const inSplit = Boolean(form.closest('#graduateSplitPanel'));
        const container = inSplit ? document.getElementById('graduateSplitPanel') : panel;
        const mode = inSplit ? 'split' : 'modal';
        const cancelling = form.matches('[data-graduate-cancel]');
        const error = cancelling ? container.querySelector('[data-tracking-cancel-error]') : form.querySelector('[data-tracking-error]');
        const button = event.submitter || (cancelling || inSplit ? form : footer).querySelector('button[type="submit"]');
        const label = button.innerHTML;
        const body = new FormData(form);
        error?.classList.add('d-none');
        saving = true;
        button.disabled = true;
        button.textContent = cancelling ? 'กำลังยกเลิก…' : 'กำลังบันทึก…';
        form.setAttribute('aria-busy', 'true');
        try {
            const result = await apiFetch(form.action, { method: 'POST', body });
            if (!result.success || !result.data?.html) {
                if (error) {
                    error.textContent = result.message || (cancelling ? 'ยกเลิกไม่สำเร็จ กรุณาลองอีกครั้ง' : 'บันทึกไม่สำเร็จ กรุณาลองอีกครั้ง');
                    error.classList.remove('d-none');
                    error.focus();
                } else {
                    showToast('danger', result.message || 'ดำเนินการไม่สำเร็จ');
                }
                return;
            }
            render(result.data, container, mode);
            if (!inSplit) refreshRosterOnClose = true;
            const row = document.querySelector(`[data-graduate-id="${Number(result.data.graduate_id)}"]`);
            if (row) {
                const tracked = Number(result.data.tracking_count) > 0;
                const isCard = row.classList.contains('roster-card');
                if (isCard) row.classList.toggle('is-muted', tracked);
                const cell = row.querySelector('[data-tracking-status] .record-value') || row.querySelector('[data-tracking-status]');
                if (cell) {
                    const badge = document.createElement('span');
                    badge.className = isCard
                        ? (tracked ? 'soft-badge soft-badge-sage' : 'soft-badge soft-badge-sand')
                        : (tracked ? 'badge bg-success' : 'badge bg-secondary');
                    badge.textContent = tracked ? `ติดตามแล้ว ${result.data.tracking_count} ครั้ง` : 'ยังไม่ติดตาม';
                    cell.replaceChildren(badge);
                    if (!isCard && tracked && result.data.latest_tracked_at) {
                        const date = document.createElement('small');
                        date.className = 'text-muted';
                        date.textContent = `ล่าสุด ${result.data.latest_tracked_at}`;
                        cell.append(document.createElement('br'), date);
                    }
                }
                const actionBtn = row.querySelector('.roster-card-actions [data-panel-url]') || row.querySelector('[data-panel-url]');
                if (actionBtn) {
                    actionBtn.classList.toggle('btn-primary', !tracked);
                    actionBtn.classList.toggle('btn-outline-primary', tracked);
                    if (isCard) {
                        actionBtn.innerHTML = tracked
                            ? '<i class="bi bi-eye me-1"></i>ดูหลักฐาน'
                            : 'บันทึกผล <i class="bi bi-arrow-right ms-1"></i>';
                    }
                }
            }
            if (result.message) {
                const notice = document.createElement('div');
                notice.className = 'alert alert-success border-0 rounded-3 py-2 small';
                notice.setAttribute('role', 'status');
                notice.textContent = result.message;
                container.prepend(notice);
                showToast('success', result.message);
            }
        } finally {
            saving = false;
            button.disabled = false;
            button.innerHTML = label;
            form.removeAttribute('aria-busy');
        }
    });

    function autoLoadFirstSplit() {
        const splitPanel = getSplitPanel();
        if (!splitPanel) return;
        const firstCard = document.querySelector('#graduateResults .roster-card[data-graduate-id]');
        const firstLink = firstCard?.querySelector('[data-panel-url]');
        if (firstLink) {
            selectGraduateCard(firstCard.dataset.graduateId);
            load(firstLink.dataset.panelUrl, splitPanel, 'split');
        }
    }

    autoLoadFirstSplit();
    document.addEventListener('graduates:rendered', autoLoadFirstSplit);
}

/**
 * Bootstrap tooltips for elements using [data-bs-toggle="tooltip"].
 * Uses the native title as fallback when Bootstrap is unavailable.
 */
function initTooltips() {
    if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
    if (initTooltips.bound) return;
    initTooltips.bound = true;
    const selector = '[data-bs-toggle="tooltip"]';
    let active = null;
    let keyboardNavigation = false;

    function instance(el) {
        return bootstrap.Tooltip.getOrCreateInstance(el, {
            trigger: 'manual', animation: false, container: 'body'
        });
    }

    function hide() {
        if (active) bootstrap.Tooltip.getInstance(active)?.hide();
        active = null;
    }

    function show(el) {
        if (!el || el.matches(':disabled, [aria-disabled="true"]')) return;
        if (active === el) return;
        hide();
        active = el;
        instance(el).show();
    }

    // Manual triggers prevent Bootstrap's mouse and focus states from keeping
    // each other open after a click or focus restoration from a modal.
    document.querySelectorAll(selector).forEach(instance);
    document.addEventListener('pointerover', function (event) {
        if (event.pointerType === 'touch') return;
        const el = event.target.closest(selector);
        if (el && !el.contains(event.relatedTarget)) show(el);
    });
    document.addEventListener('pointerout', function (event) {
        const el = event.target.closest(selector);
        if (el && el === active && !el.contains(event.relatedTarget)) hide();
    });
    document.addEventListener('focusin', function (event) {
        const el = event.target.closest(selector);
        if (keyboardNavigation && el?.matches(':focus-visible')) show(el);
    });
    document.addEventListener('focusout', function (event) {
        if (event.target.closest(selector) === active) hide();
    });
    document.addEventListener('pointerdown', function () {
        keyboardNavigation = false;
        hide();
    }, true);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Tab') keyboardNavigation = true;
        if (event.key === 'Escape' || event.key === 'Enter' || event.key === ' ') hide();
    }, true);
    document.addEventListener('click', hide, true);
    document.addEventListener('scroll', hide, { capture: true, passive: true });
    window.addEventListener('blur', hide);
    window.addEventListener('resize', hide);
    document.addEventListener('visibilitychange', hide);
    ['show.bs.modal', 'hide.bs.modal', 'show.bs.offcanvas', 'hide.bs.offcanvas'].forEach(function (name) {
        document.addEventListener(name, hide);
    });
    new MutationObserver(function () {
        if (active && !active.isConnected) {
            bootstrap.Tooltip.getInstance(active)?.dispose();
            active = null;
        }
    }).observe(document.body, { childList: true, subtree: true });
}


/**
 * Thai Buddhist-era date-time picker.
 * Usage:
 *   <input class="thai-datetime" data-target="hiddenInputId">
 *   <input type="hidden" id="hiddenInputId" name="field" value="2026-11-01T08:00">
 * The visible input shows Thai text (พ.ศ.); the hidden input carries YYYY-MM-DDTHH:mm.
 */
function initThaiDateTimePickers() {
    const inputs = document.querySelectorAll('.thai-datetime, .thai-date');
    if (!inputs.length) return;

    const MONTHS = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    const MONTHS_SHORT = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    const WEEK = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];

    let pop = document.getElementById('thaiDatePop');
    if (!pop) {
        pop = document.createElement('div');
        pop.id = 'thaiDatePop';
        pop.className = 'thai-date-pop';
        pop.innerHTML =
            '<div class="tdp-head">' +
                '<button type="button" class="tdp-nav" data-dir="-1" aria-label="เดือนก่อน">&#8249;</button>' +
                '<span class="tdp-title"></span>' +
                '<button type="button" class="tdp-nav" data-dir="1" aria-label="เดือนถัดไป">&#8250;</button>' +
            '</div>' +
            '<div class="tdp-week">' + WEEK.map(function (w) { return '<span>' + w + '</span>'; }).join('') + '</div>' +
            '<div class="tdp-grid"></div>' +
            '<div class="tdp-time"><span class="tdp-time-label">เวลา</span>' +
                '<select class="tdp-hour form-select form-select-sm" aria-label="ชั่วโมง"></select>' +
                '<span>:</span>' +
                '<select class="tdp-min form-select form-select-sm" aria-label="นาที"></select>' +
            '</div>' +
            '<div class="tdp-actions">' +
                '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="clear">ล้าง</button>' +
                '<span class="d-flex gap-2">' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="today">วันนี้</button>' +
                    '<button type="button" class="btn btn-sm btn-primary" data-act="ok">ตกลง</button>' +
                '</span>' +
            '</div>';
        document.body.appendChild(pop);
    }
    pop.addEventListener('click', function (e) { e.stopPropagation(); });

    const titleEl = pop.querySelector('.tdp-title');
    const gridEl = pop.querySelector('.tdp-grid');
    const timeRow = pop.querySelector('.tdp-time');
    const hourEl = pop.querySelector('.tdp-hour');
    const minEl = pop.querySelector('.tdp-min');

    if (!hourEl.dataset.ready) {
        for (let h = 0; h < 24; h++) hourEl.add(new Option(String(h).padStart(2, '0'), String(h)));
        for (let m = 0; m < 60; m++) minEl.add(new Option(String(m).padStart(2, '0'), String(m)));
        hourEl.dataset.ready = '1';
    }

    let active = null;
    let dateOnly = false;
    let viewY = 0, viewM = 0;
    let selY = null, selM = null, selD = null;

    function pad(n) { return String(n).padStart(2, '0'); }

    function parseValue(v) {
        if (!v) return null;
        const m = /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/.exec(v);
        return m ? { y: +m[1], m: +m[2] - 1, d: +m[3], h: m[4] !== undefined ? +m[4] : 8, mi: m[5] !== undefined ? +m[5] : 0 } : null;
    }

    function formatThai(y, m, d, h, mi) {
        if (dateOnly) return d + ' ' + MONTHS[m] + ' ' + (y + 543);
        return d + ' ' + MONTHS_SHORT[m] + ' ' + (y + 543) + ' ' + pad(h) + ':' + pad(mi) + ' น.';
    }

    // Sync any date-only visible inputs if a restored draft changed the hidden ISO value
    document.querySelectorAll('.thai-date').forEach(function (inp) {
        const hidden = document.getElementById(inp.dataset.target);
        const parsed = parseValue(hidden ? hidden.value : '');
        if (parsed) inp.value = parsed.d + ' ' + MONTHS[parsed.m] + ' ' + (parsed.y + 543);
    });

    function render() {
        titleEl.textContent = MONTHS[viewM] + ' ' + (viewY + 543);
        gridEl.innerHTML = '';
        const first = new Date(viewY, viewM, 1).getDay();
        const days = new Date(viewY, viewM + 1, 0).getDate();
        const today = new Date();
        for (let i = 0; i < first; i++) {
            const blank = document.createElement('span');
            blank.className = 'tdp-empty';
            gridEl.appendChild(blank);
        }
        for (let d = 1; d <= days; d++) {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'tdp-day';
            b.textContent = String(d);
            if (d === today.getDate() && viewM === today.getMonth() && viewY === today.getFullYear()) b.classList.add('is-today');
            if (selY === viewY && selM === viewM && selD === d) b.classList.add('is-selected');
            b.addEventListener('click', function () {
                selY = viewY; selM = viewM; selD = d;
                if (dateOnly) commit();
                else render();
            });
            gridEl.appendChild(b);
        }
    }

    function open(input) {
        active = input;
        dateOnly = input.classList.contains('thai-date');
        if (timeRow) timeRow.classList.toggle('d-none', dateOnly);
        const target = document.getElementById(input.dataset.target);
        const parsed = parseValue(target ? target.value : '');
        const now = new Date();
        if (parsed) {
            viewY = parsed.y; viewM = parsed.m;
            selY = parsed.y; selM = parsed.m; selD = parsed.d;
            hourEl.value = String(parsed.h); minEl.value = String(parsed.mi);
        } else {
            viewY = now.getFullYear(); viewM = now.getMonth();
            selY = null; selM = null; selD = null;
            hourEl.value = String(now.getHours()); minEl.value = String(Math.floor(now.getMinutes() / 5) * 5);
        }
        render();
        pop.classList.add('show');
        const r = input.getBoundingClientRect();
        pop.style.top = (r.bottom + window.scrollY + 6) + 'px';
        pop.style.left = (r.left + window.scrollX) + 'px';
        requestAnimationFrame(function () {
            const pr = pop.getBoundingClientRect();
            if (pr.right > window.innerWidth - 8) {
                pop.style.left = Math.max(8, window.innerWidth - pr.width - 8 + window.scrollX) + 'px';
            }
            if (pr.bottom > window.innerHeight) {
                pop.style.top = Math.max(8, r.top + window.scrollY - pr.height - 6) + 'px';
            }
        });
    }

    function close() { pop.classList.remove('show'); active = null; }

    function commit() {
        if (!active || selY === null) { close(); return; }
        const h = +hourEl.value, mi = +minEl.value;
        const isoDate = selY + '-' + pad(selM + 1) + '-' + pad(selD);
        const iso = dateOnly ? isoDate : (isoDate + 'T' + pad(h) + ':' + pad(mi));
        const hidden = document.getElementById(active.dataset.target);
        if (hidden) {
            hidden.value = iso;
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }
        active.value = formatThai(selY, selM, selD, h, mi);
        close();
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.thai-datetime, .thai-date');
        if (trigger) {
            e.preventDefault();
            open(trigger);
            return;
        }
        if (!e.target.closest('#thaiDatePop')) close();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && pop.classList.contains('show')) { e.preventDefault(); close(); }
    });

    window.addEventListener('scroll', function () {
        if (pop.classList.contains('show')) close();
    }, { passive: true });

    pop.addEventListener('click', function (e) {
        const nav = e.target.closest('.tdp-nav');
        if (nav) {
            viewM += +nav.dataset.dir;
            if (viewM < 0) { viewM = 11; viewY--; }
            if (viewM > 11) { viewM = 0; viewY++; }
            render();
            return;
        }
        const act = e.target.closest('[data-act]');
        if (!act) return;
        if (act.dataset.act === 'clear') {
            if (active) {
                const hidden = document.getElementById(active.dataset.target);
                if (hidden) {
                    hidden.value = '';
                    hidden.dispatchEvent(new Event('change', { bubbles: true }));
                }
                active.value = '';
            }
            close();
        } else if (act.dataset.act === 'today') {
            const n = new Date();
            viewY = n.getFullYear(); viewM = n.getMonth();
            selY = n.getFullYear(); selM = n.getMonth(); selD = n.getDate();
            hourEl.value = String(n.getHours()); minEl.value = String(Math.floor(n.getMinutes() / 5) * 5);
            if (dateOnly) commit();
            else render();
        } else if (act.dataset.act === 'ok') {
            commit();
        }
    });
}

/**
 * Quick observation tag chips (append phrase to visit form textarea without duplicating)
 */
function initQuickTagChips() {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-quick-tag]');
        if (!btn) return;
        const target = document.getElementById(btn.dataset.quickTarget || '');
        const tag = btn.dataset.quickTag || '';
        if (!target || !tag) return;
        const current = target.value.trim();
        if (!current.includes(tag)) {
            target.value = current ? (current + ' · ' + tag) : tag;
            target.dispatchEvent(new Event('input', { bubbles: true }));
        }
        btn.classList.add('is-added');
        target.focus();
    });
}

/**
 * 1-tap tracking status chips on /graduates synced with #gradTrack select
 */
function initGraduateChips() {
    const select = document.getElementById('gradTrack');
    const chips = document.querySelectorAll('[data-grad-chip]');
    if (!select || !chips.length) return;
    function sync() {
        chips.forEach(chip => chip.classList.toggle('active', chip.dataset.gradChip === select.value));
    }
    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            select.value = chip.dataset.gradChip;
            sync();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    select.addEventListener('change', sync);
}

/**
 * Auto-submit compact toolbar dropdowns marked with [data-auto-submit]
 */
function initAutoSubmitSelects() {
    document.addEventListener('change', function (e) {
        const sel = e.target.closest('select[data-auto-submit]');
        if (!sel || !sel.form) return;
        if (sel.required && !sel.value) return;
        sel.form.submit();
    });
}

/**
 * Client-side 1-tap priority queue filter chips on /dashboard
 */
function initPriorityFilter() {
    const container = document.getElementById('priorityFilterChips');
    const list = document.getElementById('priorityQueueList');
    if (!container || !list) return;
    const chips = container.querySelectorAll('[data-priority-filter]');
    const items = list.querySelectorAll('[data-priority-item]');
    let emptyMsg = null;

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            const filter = chip.dataset.priorityFilter || 'all';
            chips.forEach(c => c.classList.toggle('active', c === chip));
            let visible = 0;
            items.forEach(item => {
                const show = filter === 'all'
                    || (filter === 'unvisited' && item.dataset.unvisited === '1')
                    || (filter === 'high' && item.dataset.high === '1');
                item.classList.toggle('d-none', !show);
                if (show) visible++;
            });
            if (emptyMsg) {
                emptyMsg.remove();
                emptyMsg = null;
            }
            if (!visible) {
                emptyMsg = document.createElement('div');
                emptyMsg.className = 'text-center text-muted small py-4';
                emptyMsg.textContent = 'ไม่พบผู้เรียนในหมวดที่เลือกจากคิวเร่งด่วน';
                list.appendChild(emptyMsg);
            }
        });
    });
}

/**
 * Desktop split-view quick survey panel on /surveys (>= 1024px)
 */
function initSurveySplitPanel() {
    const panel = document.getElementById('surveySplitPanel');
    const list = document.getElementById('surveyRosterList');
    if (!panel || !list) return;

    let requestVersion = 0;
    let saving = false;

    function isDesktopSplit() {
        return window.matchMedia('(min-width: 1024px)').matches;
    }

    function selectRow(studentId) {
        list.querySelectorAll('[data-survey-row]').forEach(row => {
            row.classList.toggle('is-selected', String(row.dataset.surveyRow) === String(studentId));
        });
    }

    async function loadSurvey(url, studentId) {
        const version = ++requestVersion;
        selectRow(studentId);
        panel.setAttribute('aria-busy', 'true');
        panel.innerHTML = '<div class="text-center py-5" role="status"><span class="spinner-border text-primary mb-2" aria-hidden="true"></span><p class="small text-muted mb-0">กำลังโหลดแบบสำรวจ…</p></div>';
        const res = await apiFetch(url, { signal: AbortSignal.timeout(15000) });
        if (version !== requestVersion) return;
        panel.removeAttribute('aria-busy');
        if (res.success && typeof res.data?.html === 'string') {
            panel.innerHTML = res.data.html;
            panel.scrollTop = 0;
        } else {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger small mb-0';
            alert.textContent = res.message || 'โหลดแบบสำรวจไม่สำเร็จ กรุณาลองอีกครั้ง';
            panel.replaceChildren(alert);
        }
    }

    list.addEventListener('click', function (e) {
        const link = e.target.closest('[data-survey-panel-url]');
        if (!link || !isDesktopSplit()) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        if (saving) return;
        loadSurvey(link.dataset.surveyPanelUrl, link.dataset.surveyStudent);
    });

    panel.addEventListener('submit', async function (e) {
        const form = e.target.closest('[data-survey-ajax-form]');
        if (!form) return;
        e.preventDefault();
        if (saving || !form.reportValidity()) return;
        const btn = form.querySelector('button[type="submit"]');
        const prevHtml = btn ? btn.innerHTML : '';
        saving = true;
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'กำลังบันทึก…';
        }
        try {
            const res = await apiFetch(form.action, { method: 'POST', body: new FormData(form) });
            if (!res.success) {
                showToast('danger', res.message || 'บันทึกแบบสำรวจไม่สำเร็จ');
                return;
            }
            showToast('success', res.message || 'บันทึกแบบสำรวจเรียบร้อย');
            const sid = res.data?.student_id || form.dataset.studentId;
            const count = Number(res.data?.survey_count || 1);
            const row = list.querySelector(`[data-survey-row="${sid}"]`);
            if (row) {
                row.classList.add('is-muted');
                const badgeWrap = row.querySelector('[data-survey-badge]');
                if (badgeWrap) {
                    badgeWrap.innerHTML = `<span class="soft-badge soft-badge-sage"><i class="bi bi-check-circle-fill"></i>สำรวจแล้ว ${count} ครั้ง</span>`;
                }
                const trigger = row.querySelector('[data-survey-panel-url]');
                if (trigger) {
                    trigger.classList.remove('btn-primary');
                    trigger.classList.add('btn-outline-primary');
                    trigger.textContent = 'สำรวจเพิ่ม';
                }
            }
            const nextUnsurveyed = [...list.querySelectorAll('[data-survey-row]')].find(r =>
                !r.classList.contains('is-muted') && r.querySelector('[data-survey-panel-url]')
            );
            const targetLink = nextUnsurveyed?.querySelector('[data-survey-panel-url]')
                || row?.querySelector('[data-survey-panel-url]');
            if (targetLink) {
                loadSurvey(targetLink.dataset.surveyPanelUrl, targetLink.dataset.surveyStudent);
            }
        } finally {
            saving = false;
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = prevHtml;
            }
        }
    });

    if (isDesktopSplit()) {
        const first = list.querySelector('[data-survey-panel-url]');
        if (first) {
            loadSurvey(first.dataset.surveyPanelUrl, first.dataset.surveyStudent);
        }
    }
}

/**
 * Show Toast Notification
 */
function showToast(type, message, title = '') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const bgMap = {
        success: 'text-bg-success',
        danger: 'text-bg-danger',
        warning: 'text-bg-warning',
        info: 'text-bg-info'
    };

    const iconMap = {
        success: 'bi-check-circle-fill',
        danger: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill'
    };

    const toastId = 'toast_' + Date.now();
    const bgClass = bgMap[type] || 'text-bg-primary';
    const iconClass = iconMap[type] || 'bi-info-circle-fill';
    const closeClass = ['success', 'danger', 'warning'].includes(type) ? '' : 'btn-close-white';

    const toastHtml = `
        <div id="${toastId}" class="toast align-items-center ${bgClass} border-0 shadow-lg rounded-3 mb-2" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi ${iconClass} fs-5"></i>
                    <div>
                        ${title ? `<div class="fw-bold">${title}</div>` : ''}
                        <div>${message}</div>
                    </div>
                </div>
                <button type="button" class="btn-close ${closeClass} me-2 m-auto" data-bs-dismiss="toast" aria-label="ปิดข้อความแจ้งเตือน"></button>
            </div>
        </div>
    `;

    container.insertAdjacentHTML('beforeend', toastHtml);
    const toastEl = document.getElementById(toastId);
    const bsToast = new bootstrap.Toast(toastEl, { delay: 4000 });
    bsToast.show();

    toastEl.addEventListener('hidden.bs.toast', function () {
        toastEl.remove();
    });
}

/**
 * Confirmation Prompt (Modal or native confirm fallback)
 */
function confirmAction(message, onConfirm) {
    if (confirm(message)) {
        if (typeof onConfirm === 'function') onConfirm();
    }
}

/**
 * Browser Geolocation Helper
 * Returns Promise<{lat: number, lng: number, accuracy: number}>
 */
function getCurrentPosition() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('เบราว์เซอร์ของคุณไม่รองรับการระบุพิกัด GPS'));
            return;
        }

        const deadline = setTimeout(() => reject(new Error('รอนานเกินไป กรุณาลองเช็คอินใหม่')), 12000);
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                clearTimeout(deadline);
                resolve({
                    latitude: pos.coords.latitude,
                    longitude: pos.coords.longitude,
                    accuracy: pos.coords.accuracy
                });
            },
            (err) => {
                clearTimeout(deadline);
                let msg = 'ไม่สามารถดึงตำแหน่งพิกัด GPS ได้';
                if (err.code === err.PERMISSION_DENIED) {
                    msg = 'กรุณาอนุญาตให้เข้าถึงตำแหน่งที่ตั้งในเบราว์เซอร์';
                }
                reject(new Error(msg));
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    });
}

/**
 * Calculate Distance in Meters between two Lat/Lng points (Haversine Formula)
 */
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371e3; // metres
    const φ1 = lat1 * Math.PI / 180;
    const φ2 = lat2 * Math.PI / 180;
    const Δφ = (lat2 - lat1) * Math.PI / 180;
    const Δλ = (lon2 - lon1) * Math.PI / 180;

    const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
              Math.cos(φ1) * Math.cos(φ2) *
              Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    return Math.round(R * c);
}

/**
 * Leaflet Map Helper: Create standard map instance
 */
function initLeafletMap(elementId, centerLat = 14.3284, centerLng = 100.4042, zoom = 13) {
    const map = L.map(elementId).setView([centerLat, centerLng], zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(map);

    return map;
}

/**
 * Leaflet Custom Marker Icons
 */
function createMapMarkerIcon(color = null) {
    color ||= getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim();
    return L.divIcon({
        className: 'custom-div-icon',
        html: `<div style="background-color: ${color}; width: 28px; height: 28px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); border: 2px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center;"><i class="bi bi-house-door-fill" style="color: white; transform: rotate(45deg); font-size: 13px;"></i></div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 28],
        popupAnchor: [0, -28]
    });
}

// Label compact record cards from the real table headings; no duplicated row data.
function labelRecordTables(root) {
    root.querySelectorAll('.records-table').forEach(table => {
        const labels = [...table.querySelectorAll('thead th')].map(h => h.textContent.trim());
        table.querySelectorAll('tbody tr').forEach(row => [...row.cells].forEach((cell,i) => {
            cell.dataset.label = labels[i] || '';
            const value = document.createElement('div'); value.className='record-value';
            while (cell.firstChild) value.appendChild(cell.firstChild);
            cell.appendChild(value);
        }));
    });
}
document.addEventListener('DOMContentLoaded', () => labelRecordTables(document));

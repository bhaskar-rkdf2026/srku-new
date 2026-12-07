<?php
/**
 * Modern Responsive Popup Modal for Latest Notifications & Single Creative Event Showcase
 * Sarvepalli Radhakrishnan University (SRKU), Bhopal
 * Fully connected to Database & Admin CMS (Active/Disable, Custom/Dynamic Events, Delay, etc.)
 */

require_once __DIR__ . '/functions.php';

// 1. Check if Popup is enabled in Database Settings
$popupEnabled = getSetting('popup_enabled', '1');
if ($popupEnabled !== '1') {
    return; // Popup is disabled by Administrator from CMS
}

// 2. Fetch Popup Settings from DB
$popupHeaderTitle = getSetting('popup_header_title', 'Notices & Latest Updates');
$popupHeaderSubtitle = getSetting('popup_header_subtitle', 'Sarvepalli Radhakrishnan University (SRKU)');
$popupEventTitle = getSetting('popup_event_title', '');
$popupEventImage = getSetting('popup_event_image', '');
$popupEventLink = getSetting('popup_event_link', '');
$popupEventDate = getSetting('popup_event_date', '');
$popupEventCategory = getSetting('popup_event_category', '');
$popupDelaySec = (float) getSetting('popup_delay_sec', '1.2');
$popupDefaultTab = getSetting('popup_default_tab', 'events');
$popupShowOnceDay = getSetting('popup_show_once_day', '1');

// 3. Fetch Separate Dynamic Popup Items from popup_items table
$popupItems = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT id, title, category, link_url, file_path, publish_date, is_new FROM popup_items WHERE status = 'active' ORDER BY publish_date DESC, id DESC");
    $popupItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 5. Admission Notices & Important Links with themes
// Resolver function to guarantee all notices and document links resolve to valid, existing URLs
if (!function_exists("resolvePopupDocLink")) {
    function resolvePopupDocLink($url, $filePath = "") {
        $raw = !empty($url) ? $url : $filePath;
        if (empty($raw)) return "#";
        if (preg_match("/^https?:\/\//i", $raw)) return $raw;

        $clean = ltrim($raw, "/");
        // Check exact path relative to root
        if (file_exists(__DIR__ . "/../" . $clean)) {
            return BASE_URL . $clean;
        }
        // If missing "assets/", check with "assets/"
        if (strpos($clean, "assets/") !== 0 && file_exists(__DIR__ . "/../assets/" . $clean)) {
            return BASE_URL . "assets/" . $clean;
        }
        $base = basename($clean);
        // Check in assets/uploads/2026/07/
        if (file_exists(__DIR__ . "/../assets/uploads/2026/07/" . $base)) {
            return BASE_URL . "assets/uploads/2026/07/" . $base;
        }
        // Check in assets/uploads/pdf/
        if (file_exists(__DIR__ . "/../assets/uploads/pdf/" . $base)) {
            return BASE_URL . "assets/uploads/pdf/" . $base;
        }
        // Check in assets/uploads/2026/updated-docs/
        if (file_exists(__DIR__ . "/../assets/uploads/2026/updated-docs/" . $base)) {
            return BASE_URL . "assets/uploads/2026/updated-docs/" . $base;
        }
        return BASE_URL . (strpos($clean, "assets/") === 0 ? $clean : "assets/" . $clean);
    }
}

// 5. Admission Notices & Important Links with themes
$admissionNoticeItems = [
    [
        'title' => 'Admissions Open 2026-27: UG, PG, Diploma & Ph.D. Programs',
        'badge' => 'ADMISSIONS 2026',
        'theme' => 'crimson',
        'desc' => 'UGC-recognized degrees in Engineering, Pharmacy, Nursing, Law, Medicine & Management.',
        'btn_text' => 'Apply Online',
        'btn_type' => 'modal',
        'btn_target' => '#quickAdmissionModal',
        'icon' => 'fas fa-graduation-cap'
    ],
    [
        'title' => 'Ph.D. Entrance Examination 2026 Guidelines & Online Application',
        'badge' => 'RESEARCH',
        'theme' => 'blue',
        'desc' => 'Doctoral entrance test and fellowship admissions for session 2026-27.',
        'btn_text' => 'View Details',
        'btn_type' => 'link',
        'btn_target' => BASE_URL . 'phd-admission.php',
        'target' => '_blank',
        'icon' => 'fas fa-microscope'
    ],
    [
        'title' => 'Official Fee Structure & Refund Policy for Academic Session 2026-27',
        'badge' => 'FEES & AID',
        'theme' => 'emerald',
        'desc' => 'Approved schedule of course-wise tuition fees and hostel accommodations.',
        'btn_text' => 'View PDF',
        'btn_type' => 'link',
        'btn_target' => BASE_URL . 'assets/uploads/2026/updated-docs/fees-2026-27.pdf',
        'target' => '_blank',
        'icon' => 'fas fa-file-invoice-dollar'
    ],
    [
        'title' => 'University Information Prospectus 2026-27 (Complete Brochure)',
        'badge' => 'PROSPECTUS',
        'theme' => 'amber',
        'desc' => 'Detailed curriculum guide, lab facilities, placement records and faculty directory.',
        'btn_text' => 'Download',
        'btn_type' => 'link',
        'btn_target' => BASE_URL . 'assets/uploads/2026/updated-docs/prospectus.pdf',
        'target' => '_blank',
        'download' => 'SRKU-Prospectus-2026-27.pdf',
        'icon' => 'fas fa-book-open'
    ],
    [
        'title' => 'AICTE Pragati & Saksham Scholarship Scheme for Girls & Divyangjan',
        'badge' => 'SCHOLARSHIP',
        'theme' => 'purple',
        'desc' => 'National scholarship portal guidelines and university student support desk.',
        'btn_text' => 'View Circular',
        'btn_type' => 'link',
        'btn_target' => BASE_URL . 'assets/uploads/2026/updated-docs/meritorious-scheme-policy.pdf',
        'target' => '_blank',
        'icon' => 'fas fa-award'
    ]
];
?>

<!-- ═══════════════════════════════════════════════════════════════════
     RESPONSIVE CAMPUS BULLETIN MODAL (Mobile-Optimized & Desktop-Spacious)
═══════════════════════════════════════════════════════════════════ -->
<div class="modal fade srku-compact-popup" id="campusEventsNotificationsModal" tabindex="-1" aria-labelledby="campusEventsModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable srku-modal-spacious-dialog">
        <div class="modal-content border-0 shadow-2xl rounded-4 overflow-hidden bg-white">
            
            <!-- Sleek Header (Maroon-to-Navy Gradient) -->
            <div class="modal-header text-white px-3 px-sm-4 py-2.5 py-sm-3 border-0 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #7A0B0D 0%, #0F1E3B 100%);">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="popup-mini-badge rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 32px; height: 32px;">
                        <i class="fas fa-bullhorn" style="font-size: 0.9rem;"></i>
                    </div>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-bold text-white mb-0 text-truncate" id="campusEventsModalLabel" style="font-size: 1.05rem; letter-spacing: -0.2px;">
                            <?php echo sanitize($popupHeaderTitle); ?>
                        </h5>
                        <small class="text-white-50 d-block text-truncate" style="font-size: 0.74rem;"><?php echo sanitize($popupHeaderSubtitle); ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white shadow-none flex-shrink-0 ms-2" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>

            <!-- Modal Body with Scrollable Notice List (Separate Dynamic Popup Items) -->
            <div class="modal-body p-2.5 p-sm-3.5 srku-popup-scroll-body" style="max-height: calc(85vh - 110px); overflow-y: auto; background-color: #f8fafc;">
                <div class="d-flex flex-column gap-2.5">
                    <?php if (!empty($popupItems)): ?>
                        <?php foreach ($popupItems as $not): 
                            $timestamp = !empty($not['publish_date']) ? strtotime($not['publish_date']) : time();
                            $notDate = date('d M, Y', $timestamp);
                            $rawFile = trim($not['file_path'] ?? '');
                            $rawLink = trim($not['link_url'] ?? '');
                            $resolvedFile = !empty($rawFile) ? resolvePopupDocLink('', $rawFile) : '';
                            $resolvedLink = !empty($rawLink) ? resolvePopupDocLink($rawLink, '') : '';
                            $targetUrl = !empty($resolvedLink) ? $resolvedLink : $resolvedFile;
                            $isImg = (bool)preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $rawFile);
                            $isPdf = (bool)preg_match('/\.pdf$/i', $rawFile . ' ' . $rawLink);
                            $cat = sanitize($not['category'] ?? 'Notice');
                            $catClass = 'cat-default';
                            if (stripos($cat, 'accred') !== false) $catClass = 'cat-blue';
                            elseif (stripos($cat, 'gov') !== false) $catClass = 'cat-green';
                            elseif (stripos($cat, 'app') !== false || stripos($cat, 'exam') !== false) $catClass = 'cat-amber';
                            elseif (stripos($cat, 'comm') !== false || stripos($cat, 'admis') !== false) $catClass = 'cat-purple';
                        ?>
                        <div class="popup-notice-card">
                            <div class="notice-card-header d-flex align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-1.5 flex-wrap min-w-0">
                                    <span class="notice-date-text">
                                        <?php echo $notDate; ?>
                                    </span>
                                    <span class="notice-cat-pill <?php echo $catClass; ?>">
                                        <?php echo $cat; ?>
                                    </span>
                                    <?php if (!empty($not['is_new'])): ?>
                                        <span class="notice-new-badge">NEW</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($targetUrl) && $targetUrl !== '#'): ?>
                                    <a href="<?php echo sanitize($targetUrl); ?>" target="_blank" class="notice-action-btn flex-shrink-0" title="View Notice">
                                        <span><?php echo $isPdf ? 'View PDF' : 'View'; ?></span>
                                        <i class="fas fa-arrow-up-right-from-square"></i>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($targetUrl) && $targetUrl !== '#'): ?>
                                <a href="<?php echo sanitize($targetUrl); ?>" target="_blank" class="notice-card-title d-block">
                                    <i class="fas <?php echo $isPdf ? 'fa-file-pdf text-danger' : ($isImg ? 'fa-image text-success' : 'fa-bullhorn text-primary'); ?> me-1.5 opacity-75"></i>
                                    <?php echo sanitize($not['title']); ?>
                                </a>
                            <?php else: ?>
                                <div class="notice-card-title d-block" style="cursor: default;">
                                    <i class="fas fa-bullhorn text-primary me-1.5 opacity-75"></i>
                                    <?php echo sanitize($not['title']); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($isImg && !empty($resolvedFile)): ?>
                                <div class="mt-2 rounded-3 overflow-hidden border bg-light">
                                    <a href="<?php echo sanitize(!empty($resolvedLink) ? $resolvedLink : $resolvedFile); ?>" target="_blank" class="d-block">
                                        <img src="<?php echo sanitize($resolvedFile); ?>" alt="<?php echo sanitize($not['title']); ?>" class="w-100 object-fit-cover" style="max-height: 200px; display: block;">
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted small bg-white rounded-3 border">
                            <i class="fas fa-bell-slash fa-2x text-muted mb-2 d-block opacity-50"></i>
                            No active notices available right now.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Responsive Modal Footer -->
            <div class="modal-footer bg-white px-3 px-sm-4 py-2 border-top d-flex align-items-center justify-content-between">
                <?php if ($popupShowOnceDay === '1'): ?>
                <div class="form-check m-0">
                    <input class="form-check-input shadow-none" type="checkbox" id="srkuDismissBulletinToday" style="cursor: pointer; width: 14px; height: 14px;">
                    <label class="form-check-label text-muted small" for="srkuDismissBulletinToday" style="cursor: pointer; font-size: 0.74rem; user-select: none;">
                        Don't show again today
                    </label>
                </div>
                <?php else: ?>
                <div></div>
                <?php endif; ?>
                
                <div class="d-flex align-items-center gap-2">
                    <a href="<?php echo BASE_URL; ?>accreditation.php" class="text-maroon fw-semibold small text-decoration-none d-none d-sm-inline-flex align-items-center gap-1" style="font-size: 0.76rem;">
                        <span>All Circulars</span> <i class="fas fa-arrow-right" style="font-size: 0.68rem;"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-dark rounded-pill px-3.5 py-1 fw-semibold" data-bs-dismiss="modal" style="font-size: 0.78rem;">
                        Close
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════
     HIGH-END RESPONSIVE STYLING (Mobile-Perfect & Desktop-Spacious)
═══════════════════════════════════════════════════════════════════ -->
<style>
.srku-popup-scroll-body { scrollbar-width: none; -ms-overflow-style: none; }
.srku-popup-scroll-body::-webkit-scrollbar { display: none; width: 0; height: 0; }
/* Proportional Dialog Sizing */
.srku-modal-spacious-dialog {
    max-width: 620px !important;
    width: 94% !important;
    margin: 1.5rem auto;
}
@media (max-width: 576px) {
    .srku-modal-spacious-dialog {
        width: 95% !important;
        margin: 0.6rem auto;
    }
}

/* Single-Row Tabs Bar (Never Wraps on Mobile!) */
.popup-tabs-bar .compact-nav-tabs {
    display: flex;
    flex-wrap: nowrap !important;
    gap: 6px;
    width: 100%;
}
.popup-tabs-bar .compact-nav-tabs .nav-item {
    flex: 1 1 0;
    min-width: 0;
}
.popup-tabs-bar .compact-nav-tabs .nav-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 7px 6px;
    font-size: 0.78rem;
    font-weight: 700;
    border-radius: 50px;
    white-space: nowrap;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    transition: all 0.2s ease;
}
.popup-tabs-bar .compact-nav-tabs .nav-link:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.popup-tabs-bar .compact-nav-tabs .nav-link.active {
    background: linear-gradient(135deg, #8B0000 0%, #7A0B0D 100%) !important;
    color: #ffffff !important;
    border-color: #7A0B0D !important;
    box-shadow: 0 3px 10px rgba(122, 11, 13, 0.3);
}

@media (min-width: 576px) {
    .popup-tabs-bar .compact-nav-tabs {
        gap: 8px;
    }
    .popup-tabs-bar .compact-nav-tabs .nav-link {
        padding: 8px 14px;
        font-size: 0.84rem;
    }
}

/* Event Poster Frame */
.featured-poster-frame {
    border: 1px solid #e2e8f0;
}
.date-float-tag {
    border: 1px solid rgba(255, 255, 255, 0.9);
    min-width: 40px;
}

/* ==============================================================
   FULL-WIDTH NOTICES CARDS (Subtle, Clean & Breathable)
   ============================================================== */
.popup-notice-card {
    background: #ffffff;
    border: 1px solid #f1f5f9;
    border-radius: 10px;
    padding: 12px 14px;
    transition: all 0.2s ease;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
}
.popup-notice-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}

/* Subtle Meta Elements */
.notice-date-text {
    font-size: 0.74rem;
    font-weight: 500;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    letter-spacing: 0.1px;
}
.notice-cat-pill {
    font-size: 0.62rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 2px 7px;
    border-radius: 5px;
    border: none !important;
}
.cat-blue { background: #f0f7ff; color: #1d4ed8; }
.cat-green { background: #f0fdf4; color: #166534; }
.cat-amber { background: #fffbeb; color: #92400e; }
.cat-purple { background: #faf5ff; color: #6b21a8; }
.cat-default { background: #f8fafc; color: #64748b; }

.notice-new-badge {
    background: #fee2e2;
    color: #b91c1c;
    font-size: 0.58rem;
    font-weight: 700;
    letter-spacing: 0.4px;
    padding: 2px 6px;
    border-radius: 4px;
    display: inline-block;
    line-height: 1.2;
}

/* Notice Card Title (Clean, Airy & Readable) */
.notice-card-title {
    font-size: 0.88rem;
    font-weight: 600;
    color: #1e293b;
    text-decoration: none;
    line-height: 1.45;
    transition: color 0.15s ease;
}
.notice-card-title:hover {
    color: #7A0B0D;
}
@media (min-width: 576px) {
    .popup-notice-card {
        padding: 13px 16px;
    }
    .notice-card-title {
        font-size: 0.90rem;
    }
    .notice-date-text {
        font-size: 0.76rem;
    }
}

/* Subtle Action Button */
.notice-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    background: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
}
.popup-notice-card:hover .notice-action-btn,
.notice-action-btn:hover {
    background: #7A0B0D;
    color: #ffffff !important;
    border-color: #7A0B0D;
    box-shadow: 0 2px 6px rgba(122, 11, 13, 0.2);
}

/* ==============================================================
   ADMISSIONS TAB CARDS (Mobile-Optimized)
   ============================================================== */
.popup-adm-card {
    background: #ffffff;
    border: 1px solid #edf2f6;
    border-radius: 12px;
    padding: 11px 13px;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
}
.popup-adm-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 5px 14px rgba(15, 30, 59, 0.07);
    transform: translateY(-1.5px);
}

.adm-pill-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
}
.adm-pill-icon.theme-crimson { background: #fee2e2; color: #dc2626; }
.adm-pill-icon.theme-blue { background: #eff6ff; color: #2563eb; }
.adm-pill-icon.theme-emerald { background: #ecfdf5; color: #059669; }
.adm-pill-icon.theme-amber { background: #fffbeb; color: #d97706; }
.adm-pill-icon.theme-purple { background: #f5f3ff; color: #7c3aed; }

.adm-cat-pill {
    font-size: 0.6rem;
    font-weight: 800;
    letter-spacing: 0.3px;
    padding: 2px 7px;
    border-radius: 9999px;
    text-transform: uppercase;
}
.badge-crimson { background: #fee2e2; color: #991b1b; }
.badge-blue { background: #dbeafe; color: #1e40af; }
.badge-emerald { background: #d1fae5; color: #065f46; }
.badge-amber { background: #fef3c7; color: #92400e; }
.badge-purple { background: #ede9fe; color: #5b21b6; }

.adm-card-title {
    font-size: 0.88rem;
    font-weight: 700;
    color: #0f1e3b;
    line-height: 1.35;
}
.adm-card-desc {
    font-size: 0.76rem;
    color: #64748b;
    line-height: 1.4;
}

.adm-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 0.72rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    border: 1px solid transparent;
    transition: all 0.2s ease;
    cursor: pointer;
}
.btn-crimson { background: #7A0B0D; color: #ffffff; }
.btn-crimson:hover { background: #5c080a; color: #ffffff; box-shadow: 0 3px 8px rgba(122, 11, 13, 0.3); }

.btn-blue { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
.btn-blue:hover { background: #1d4ed8; color: #ffffff; }

.btn-emerald { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
.btn-emerald:hover { background: #047857; color: #ffffff; }

.btn-amber { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.btn-amber:hover { background: #b45309; color: #ffffff; }

.btn-purple { background: #f5f3ff; color: #6d28d9; border-color: #ddd6fe; }
.btn-purple:hover { background: #6d28d9; color: #ffffff; }

@media (min-width: 576px) {
    .popup-adm-card {
        padding: 12px 14px;
    }
    .adm-card-title {
        font-size: 0.92rem;
    }
    .adm-card-desc {
        font-size: 0.78rem;
    }
    .adm-pill-icon {
        width: 32px;
        height: 32px;
        font-size: 0.95rem;
    }
    .adm-action-btn {
        padding: 5px 12px;
        font-size: 0.74rem;
    }
}

.hover-maroon:hover {
    color: #7A0B0D !important;
}
.text-maroon {
    color: #7A0B0D !important;
}
.shadow-2xs {
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}
</style>

<!-- ═══════════════════════════════════════════════════════════════════
     EVENT AUTO-POPUP SCRIPT (Configured via CMS Settings)
═══════════════════════════════════════════════════════════════════ -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('campusEventsNotificationsModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const delayMs = <?php echo max(300, (int)($popupDelaySec * 1000)); ?>;
    const showOnceDay = <?php echo $popupShowOnceDay === '1' ? 'true' : 'false'; ?>;
    const dismissCheckbox = document.getElementById('srkuDismissBulletinToday');
    const SESSION_KEY = 'srku_bulletin_session_shown';
    const STORAGE_KEY = 'srku_events_popup_dismissed_until';

    // Allow quick reset for testing via URL parameter: ?reset_popup=1
    if (window.location.search.indexOf('reset_popup=1') !== -1) {
        try {
            sessionStorage.removeItem(SESSION_KEY);
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {}
    }

    function isPopupDismissed() {
        // 1. Visit / Session check: Show only ONCE per visit across any/all pages
        try {
            if (sessionStorage.getItem(SESSION_KEY) === '1') {
                return true;
            }
        } catch (e) {}

        // 2. 24-hour dismissal check (localStorage)
        try {
            const dismissedUntil = localStorage.getItem(STORAGE_KEY);
            if (dismissedUntil) {
                const expiry = parseInt(dismissedUntil, 10);
                if (Date.now() < expiry) {
                    return true;
                } else {
                    localStorage.removeItem(STORAGE_KEY);
                }
            }
        } catch (e) {}

        return false;
    }

    function markPopupShownSession() {
        try {
            sessionStorage.setItem(SESSION_KEY, '1');
        } catch (e) {}
    }

    // Ensure the default tab configured in Admin is activated every time the modal is opened
    modalEl.addEventListener('show.bs.modal', function() {
        const defTab = '<?php echo $popupDefaultTab; ?>';
        const targetBtnId = (defTab === 'notices') ? 'pills-notices-btn' : ((defTab === 'admissions') ? 'pills-admission-btn' : 'pills-event-btn');
        const targetBtn = document.getElementById(targetBtnId);
        if (targetBtn && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
            const tabInstance = bootstrap.Tab.getOrCreateInstance(targetBtn);
            tabInstance.show();
        }
    });

    // When modal closes, ensure session dismissal and save 24-hr dismissal if checked
    modalEl.addEventListener('hidden.bs.modal', function() {
        markPopupShownSession();
        if (dismissCheckbox && dismissCheckbox.checked) {
            const expireAt = Date.now() + (24 * 60 * 60 * 1000);
            try {
                localStorage.setItem(STORAGE_KEY, expireAt.toString());
            } catch (e) {}
        }
    });

    // Dismissal listener (Don't show again today)
    if (dismissCheckbox) {
        try {
            const dismissedUntil = localStorage.getItem(STORAGE_KEY);
            if (dismissedUntil && Date.now() < parseInt(dismissedUntil, 10)) {
                dismissCheckbox.checked = true;
            }
        } catch (e) {}

        dismissCheckbox.addEventListener('change', function() {
            if (this.checked) {
                // Set expiry for 24 hours from now
                const expireAt = Date.now() + (24 * 60 * 60 * 1000);
                try {
                    localStorage.setItem(STORAGE_KEY, expireAt.toString());
                } catch (e) {}
            } else {
                try {
                    localStorage.removeItem(STORAGE_KEY);
                } catch (e) {}
            }
        });
    }

    // Automatically trigger popup with configured delay ONLY ONCE per visit if not dismissed
    setTimeout(function() {
        if (!isPopupDismissed()) {
            markPopupShownSession();
            const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            bsModal.show();
        }
    }, delayMs);
});
</script>

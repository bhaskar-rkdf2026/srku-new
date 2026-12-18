<?php
ob_start();
require_once __DIR__ . '/../includes/functions.php';
checkAdminLogin();

$currentAdminPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Admin CMS Dashboard - <?php echo SITE_NAME; ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/images/favicon.png?v=<?php echo @filemtime(__DIR__ . '/../assets/images/favicon.png') ?: time(); ?>">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <!-- Quill 2 Rich Text Editor & DOMPurify (XSS-Hardened) -->
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/dompurify@3.2.4/dist/purify.min.js"></script>
    <style>
        .ql-container.ql-snow { min-height: 200px; background: #fff; font-family: inherit; font-size: 0.95rem; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px; }
        .ql-toolbar.ql-snow { background: #f8fafc; border-top-left-radius: 8px; border-top-right-radius: 8px; }
    </style>
    <script>
        window.BASE_URL = "<?php echo BASE_URL; ?>";
        window.CSRF_TOKEN = "<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>";
    </script>
    <style>
        .action-btn-group {
            display: inline-flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 6px !important;
            flex-wrap: nowrap !important;
            white-space: nowrap !important;
        }
        .action-btn-group .btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 32px !important;
            height: 32px !important;
            padding: 0 !important;
            border-radius: 6px !important;
            flex-shrink: 0 !important;
            line-height: 1 !important;
        }
        table td.text-nowrap, table th.text-nowrap {
            white-space: nowrap !important;
        }
        /* Section-Wise Form Styling */
        .admin-form-section {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 22px 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
        }
        .admin-form-section-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--srku-blue);
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ck-editor__editable_inline {
            min-height: 240px !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 0.95rem !important;
            line-height: 1.7 !important;
        }
    </style>
</head>
<body class="bg-light">

<!-- Mobile Sidebar Overlay Backdrop -->
<div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>

<div class="d-flex">
    <!-- SIDEBAR (Desktop Fixed, Mobile Off-Canvas Drawer) -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-logo text-center">
            <button class="admin-sidebar-close" id="adminSidebarClose" aria-label="Close Sidebar">
                <i class="fas fa-times"></i>
            </button>
            <a href="index.php" class="brand-badge text-decoration-none">
                <img src="<?php echo BASE_URL; ?>assets/uploads/2026/07/SRK-logo.webp" alt="SRKU Logo" style="max-height: 42px; width: auto; display: block;" onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>assets/images/SRK-logo.webp';">
            </a>
            <h5 class="text-white fw-bold mb-0 mt-2" style="font-size: 0.98rem; letter-spacing: 0.5px;">SRKU Central CMS</h5>
            <small style="color: #ffd700; font-size: 0.72rem; font-weight: 600;"><i class="fas fa-shield-alt text-warning me-1"></i> Admin Portal v2.0</small>
        </div>

        <nav class="nav flex-column my-2">
            <a href="index.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>

            <!-- HOMEPAGE MANAGEMENT SUB-MENU -->
            <?php if (adminCanAccess('manage_homepage.php')): ?>
            <div class="sidebar-heading">Homepage Controls</div>
            <a href="manage_homepage.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_homepage.php' ? 'active' : ''; ?>">
                <i class="fas fa-home text-warning"></i> Homepage Sections
            </a>
            <div class="sidebar-submenu">
                <a href="manage_homepage.php?tab=hero" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? 'hero') == 'hero') ? 'active' : ''; ?>">
                    <i class="fas fa-video"></i> Hero Video
                </a>
                <a href="manage_homepage.php?tab=welcome" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? '') == 'welcome') ? 'active' : ''; ?>">
                    <i class="fas fa-university"></i> Welcome Section
                </a>
                <a href="manage_homepage.php?tab=stats" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? '') == 'stats') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-pie"></i> Key Stats Strip
                </a>
                <a href="manage_homepage.php?tab=chancellor" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? '') == 'chancellor') ? 'active' : ''; ?>">
                    <i class="fas fa-crown"></i> Chancellor Desk
                </a>
                <a href="manage_homepage.php?tab=vc" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? '') == 'vc') ? 'active' : ''; ?>">
                    <i class="fas fa-user-tie"></i> Vice Chancellor Desk
                </a>
                <a href="manage_homepage.php?tab=popup" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? '') == 'popup') ? 'active' : ''; ?>">
                    <i class="fas fa-bullhorn text-danger"></i> Campus Popup &amp; Alerts
                </a>
                <a href="manage_homepage.php?tab=student_life" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_homepage.php' && ($_GET['tab'] ?? '') == 'student_life') ? 'active' : ''; ?>">
                    <i class="fas fa-graduation-cap text-success"></i> Student Life &amp; Video
                </a>
            </div>
            <?php endif; ?>

            <!-- ACADEMICS & DEPARTMENTS -->
            <div class="sidebar-heading">Academics &amp; Content</div>
            <?php 
            try {
                $dbConn = getDBConnection();
                $deptsCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM departments")->fetchColumn();
                $galleryCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM gallery")->fetchColumn();
                $syllabusCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM syllabi")->fetchColumn();
                $boardCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM board_members")->fetchColumn();
                $facultyCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
                $timetablesCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM exam_timetables")->fetchColumn();
                $facilitiesCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM facilities")->fetchColumn();
                $accreditationsCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM accreditations")->fetchColumn();
                $placementsCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM placements")->fetchColumn();
                $incubationCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM incubation_members")->fetchColumn();
                $documentsCountBadge = (int)$dbConn->query("SELECT COUNT(*) FROM documents")->fetchColumn();
                if ($documentsCountBadge === 0 && function_exists('syncDocumentsMasterData')) {
                    $documentsCountBadge = syncDocumentsMasterData($dbConn);
                }
            } catch(Exception $e) { 
                $deptsCountBadge = 26; 
                $galleryCountBadge = 71;
                $syllabusCountBadge = 267;
                $boardCountBadge = 10;
                $facultyCountBadge = 1074;
                $timetablesCountBadge = 20;
                $facilitiesCountBadge = 6;
                $accreditationsCountBadge = 11;
                $placementsCountBadge = 6;
                $incubationCountBadge = 14;
                $documentsCountBadge = 81;
            }
            ?>
            <?php if (adminCanAccess('manage_departments.php')): ?>
            <a href="manage_departments.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_departments.php' ? 'active' : ''; ?>">
                <i class="fas fa-sitemap"></i> Constituent Units (<?php echo $deptsCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_courses.php')): ?>
            <a href="manage_courses.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_courses.php' ? 'active' : ''; ?>">
                <i class="fas fa-graduation-cap"></i> Courses &amp; Programs
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_timetables.php')): ?>
            <a href="manage_timetables.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_timetables.php' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt text-danger"></i> Exam Time Tables (<?php echo $timetablesCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_syllabus.php')): ?>
            <a href="manage_syllabus.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_syllabus.php' ? 'active' : ''; ?>">
                <i class="fas fa-book-reader text-warning"></i> Syllabus &amp; Schemes (<?php echo $syllabusCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_documents.php')): ?>
            <a href="manage_documents.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_documents.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-pdf text-danger"></i> Statutory Documents (<?php echo $documentsCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_board.php')): ?>
            <a href="manage_board.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_board.php' ? 'active' : ''; ?>">
                <i class="fas fa-users-cog text-warning"></i> Board of Management (<?php echo $boardCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_faculty.php')): ?>
            <a href="manage_faculty.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_faculty.php' ? 'active' : ''; ?>">
                <i class="fas fa-chalkboard-teacher"></i> Faculty Directory (<?php echo number_format($facultyCountBadge ?: 1074); ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_facilities.php')): ?>
            <a href="manage_facilities.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_facilities.php' ? 'active' : ''; ?>">
                <i class="fas fa-building text-info"></i> Campus Facilities (<?php echo $facilitiesCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_accreditations.php')): ?>
            <a href="manage_accreditations.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_accreditations.php' ? 'active' : ''; ?>">
                <i class="fas fa-certificate text-danger"></i> Accreditations &amp; Approvals (<?php echo $accreditationsCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_placements.php')): ?>
            <a href="manage_placements.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_placements.php' ? 'active' : ''; ?>">
                <i class="fas fa-handshake text-success"></i> Placement Partners (<?php echo $placementsCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_incubation.php')): ?>
            <a href="manage_incubation.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_incubation.php' ? 'active' : ''; ?>">
                <i class="fas fa-lightbulb text-warning"></i> Incubation Centre (<?php echo $incubationCountBadge; ?>)
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_blogs.php')): ?>
            <a href="manage_blogs.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_blogs.php' ? 'active' : ''; ?>">
                <i class="fas fa-newspaper"></i> Blogs &amp; Articles
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_news.php')): ?>
            <a href="manage_news.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_news.php' ? 'active' : ''; ?>">
                <i class="fas fa-bullhorn"></i> News &amp; Notices
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_gallery.php')): ?>
            <a href="manage_gallery.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_gallery.php' ? 'active' : ''; ?>">
                <i class="fas fa-images text-danger"></i> Photo Gallery (<?php echo $galleryCountBadge; ?>)
            </a>
            <?php endif; ?>

            <!-- ADMISSIONS & SETTINGS -->
            <div class="sidebar-heading">Portal System</div>
            <?php 
            try {
                $dbConn = getDBConnection();
                $newLeadsBadge = (int)$dbConn->query("SELECT COUNT(*) FROM enquiries WHERE status = 'New' OR status IS NULL")->fetchColumn();
            } catch(Exception $e) { $newLeadsBadge = 0; }
            ?>
            <?php if (adminCanAccess('manage_enquiries.php')): ?>
            <a href="manage_enquiries.php" class="sidebar-nav-link d-flex align-items-center justify-content-between <?php echo $currentAdminPage == 'manage_enquiries.php' ? 'active' : ''; ?>">
                <div><i class="fas fa-user-graduate me-2"></i> Admissions &amp; Enquiries</div>
                <?php if ($newLeadsBadge > 0): ?>
                    <span class="badge bg-warning text-dark fw-bold rounded-pill" style="font-size: 0.7rem;"><?php echo $newLeadsBadge; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_pages.php')): ?>
            <a href="manage_pages.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_pages.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt text-info"></i> All Custom Pages
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_page_contents.php')): ?>
            <a href="manage_page_contents.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_page_contents.php' ? 'active' : ''; ?>">
                <i class="fas fa-edit text-success"></i> Institutional Pages Editor
            </a>
            <div class="sidebar-submenu">
                <a href="manage_page_contents.php?tab=vision-mission" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? 'vision-mission') == 'vision-mission') ? 'active' : ''; ?>">
                    <i class="fas fa-bullseye text-danger"></i> Vision &amp; Mission
                </a>
                <a href="manage_page_contents.php?tab=academic-calendar" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? '') == 'academic-calendar') ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt text-warning"></i> Academic Calendar
                </a>
                <a href="manage_page_contents.php?tab=exam-rules" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? '') == 'exam-rules') ? 'active' : ''; ?>">
                    <i class="fas fa-clipboard-check text-info"></i> Exam Rules
                </a>
                <a href="manage_page_contents.php?tab=research-innovation" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? '') == 'research-innovation') ? 'active' : ''; ?>">
                    <i class="fas fa-flask text-primary"></i> Research &amp; Innovation
                </a>
                <a href="manage_page_contents.php?tab=phd-admission" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? '') == 'phd-admission') ? 'active' : ''; ?>">
                    <i class="fas fa-user-graduate text-success"></i> Ph.D. Admissions
                </a>
                <a href="manage_page_contents.php?tab=founder-story" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? '') == 'founder-story') ? 'active' : ''; ?>">
                    <i class="fas fa-award text-warning"></i> Founder's Story
                </a>
                <a href="manage_page_contents.php?tab=hostel" class="sidebar-sub-link <?php echo ($currentAdminPage == 'manage_page_contents.php' && ($_GET['tab'] ?? '') == 'hostel') ? 'active' : ''; ?>">
                    <i class="fas fa-bed text-secondary"></i> Hostels Living
                </a>
            </div>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_seo.php')): ?>
            <a href="manage_seo.php" class="sidebar-nav-link <?php echo ($currentAdminPage == 'manage_seo.php' || $currentAdminPage == 'seo.php') ? 'active' : ''; ?>">
                <i class="fas fa-search-dollar text-warning"></i> SEO &amp; Meta Manager
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_header_footer.php')): ?>
            <a href="manage_header_footer.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_header_footer.php' ? 'active' : ''; ?>">
                <i class="fas fa-heading"></i> Header &amp; Footer
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_media.php')): ?>
            <a href="manage_media.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_media.php' ? 'active' : ''; ?>">
                <i class="fas fa-photo-video"></i> Media Library
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_settings.php')): ?>
            <a href="manage_settings.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Global Settings
            </a>
            <div class="sidebar-submenu">
                <a href="manage_settings.php#alumni-section" class="sidebar-sub-link">
                    <i class="fas fa-user-graduate text-success"></i> Alumni Portal
                </a>
                <a href="manage_settings.php#career-section" class="sidebar-sub-link">
                    <i class="fas fa-briefcase text-primary"></i> Careers &amp; Openings
                </a>
                <a href="manage_settings.php#rkdf-feedback-section" class="sidebar-sub-link">
                    <i class="fas fa-poll text-warning"></i> Feedback Forms
                </a>
            </div>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_users.php')): ?>
            <a href="manage_users.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users-cog text-danger"></i> Users &amp; Roles
            </a>
            <?php endif; ?>
            <?php if (adminCanAccess('manage_dbsync.php')): ?>
            <a href="manage_dbsync.php" class="sidebar-nav-link <?php echo $currentAdminPage == 'manage_dbsync.php' ? 'active' : ''; ?>">
                <i class="fas fa-database text-warning"></i> DB Sync &amp; Health
            </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>" target="_blank" class="sidebar-nav-link">
                <i class="fas fa-external-link-alt"></i> Live Website
            </a>
            <a href="logout.php" class="sidebar-nav-link text-danger mt-3">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="admin-main flex-fill">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="admin-sidebar-toggle-btn" id="adminSidebarToggle" aria-label="Open Navigation">
                    <i class="fas fa-bars"></i>
                </button>
                <?php
                $currRoleKey = getCurrentAdminRole();
                $currRoleMeta = getAdminRolesDefinition()[$currRoleKey] ?? ['label' => 'Admin', 'badge' => 'bg-secondary text-white'];
                ?>
                <div>
                    <h4 class="fw-bold mb-0 text-navy d-flex align-items-center gap-2 flex-wrap">
                        <span>Welcome, <?php echo sanitize($_SESSION['admin_full_name'] ?? $_SESSION['admin_user'] ?? 'Admin'); ?></span>
                        <span class="badge <?php echo $currRoleMeta['badge']; ?> rounded-pill" style="font-size:0.68rem;"><?php echo sanitize($currRoleMeta['label']); ?></span>
                    </h4>
                    <small class="text-muted">Manage university content, courses, admissions &amp; settings dynamically.</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if (adminCanAccess('manage_dbsync.php')): ?>
                <a href="manage_dbsync.php" class="btn btn-sm btn-warning fw-bold text-dark px-2 px-md-3 shadow-sm rounded-pill d-inline-flex align-items-center gap-1">
                    <i class="fas fa-sync-alt fa-spin-hover text-danger"></i> <span>1-Click DB Sync</span>
                </a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>" target="_blank" class="btn btn-sm btn-danger px-2 px-md-3">
                    <i class="fas fa-globe me-1"></i> <span class="d-none d-sm-inline">View Live Site</span>
                </a>
                <a href="logout.php" class="btn btn-sm btn-outline-secondary px-2 px-md-3">
                    <i class="fas fa-sign-out-alt me-1"></i> <span class="d-none d-sm-inline">Logout</span>
                </a>
            </div>
        </div>

        <div class="p-3 p-md-4">
            <?php displayFlashMsg(); ?>

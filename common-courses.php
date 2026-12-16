<?php
require_once __DIR__ . '/includes/functions.php';

$fromSlug = sanitize($_GET['from'] ?? '');
$fromPdf = trim($_GET['pdf'] ?? '');
$fromTitle = sanitize($_GET['title'] ?? '');
$fromBack = sanitize($_GET['back'] ?? '');
if ($fromSlug) {
    $backUrl = BASE_URL . 'allied-course-options.php?slug=' . urlencode($fromSlug);
    $backLabel = 'Back to Course Options';
} elseif ($fromPdf !== '') {
    $backUrl = BASE_URL . 'allied-course-options.php?pdf=' . urlencode($fromPdf) . '&title=' . urlencode($fromTitle) . '&back=' . urlencode($fromBack);
    $backLabel = 'Back to Course Options';
} else {
    $backUrl = BASE_URL . 'allied-sciences';
    $backLabel = 'Back to Allied Sciences';
}

$commonCourses = [
    [
        'num' => '01',
        'title' => 'MD-1 (Multi-disciplinary Courses)',
        'subtitle' => 'Syllabus of Multi/Inter-disciplinary Courses (MD-1) 2025-26 Onwards (As per NEP 2020)',
        'pdf_path' => 'assets/pdf/syllabus/allied-courses/MD-1_compressed.pdf',
        'filename' => 'MD-1-Multi-disciplinary-Courses-2025-26.pdf',
        'badge' => 'NEP 2020 • 2025-26 Onwards',
        'icon' => 'fa-project-diagram',
        'color' => '#7A0B0D'
    ],
    [
        'num' => '02',
        'title' => 'Value Added Courses (VAC)',
        'subtitle' => 'Value Added Courses Syllabus & Scheme 2025-26 Onwards (As per NEP 2020)',
        'pdf_path' => 'assets/pdf/syllabus/allied-courses/Value-Added-Courses-_compressed.pdf',
        'filename' => 'Value-Added-Courses-2025-26.pdf',
        'badge' => 'NEP 2020 • 2025-26 Onwards',
        'icon' => 'fa-award',
        'color' => '#0284c7'
    ],
    [
        'num' => '03',
        'title' => 'Ability Enhancement Courses (AEC)',
        'subtitle' => 'Ability Enhancement Courses Syllabus & Scheme 2025-26 Onwards (As per NEP 2020)',
        'pdf_path' => 'assets/pdf/syllabus/allied-courses/Ability-Enhancement-Courses.pdf',
        'filename' => 'Ability-Enhancement-Courses-2025-26.pdf',
        'badge' => 'NEP 2020 • 2025-26 Onwards',
        'icon' => 'fa-language',
        'color' => '#059669'
    ],
    [
        'num' => '04',
        'title' => 'Skill Enhancement Courses (SEC)',
        'subtitle' => 'Skill Enhancement Courses Syllabus & Scheme 2025-26 Onwards (As per NEP 2020)',
        'pdf_path' => 'assets/pdf/syllabus/allied-courses/Skill-Enhancement-Courses.pdf',
        'filename' => 'Skill-Enhancement-Courses-2025-26.pdf',
        'badge' => 'NEP 2020 • 2025-26 Onwards',
        'icon' => 'fa-tools',
        'color' => '#7c3aed'
    ],
];

$pageTitle = "Common Courses (NEP 2020) | MD-1, VAC, AEC & SEC Syllabus | SRKU";
$pageDesc = "Download official NEP 2020 Common Courses PDFs: MD-1 (Multi-disciplinary), Value Added Courses (VAC), Ability Enhancement Courses (AEC), and Skill Enhancement Courses (SEC) at SRKU Bhopal.";
$activeNav = "departments";
require_once __DIR__ . '/includes/header.php';
?>

<?php renderPageBanner('syllabus', 'Common Courses (NEP 2020)', 'MD-1, Value Added Courses, Ability Enhancement Courses & Skill Enhancement Courses'); ?>

<section class="py-5 bg-light-subtle">
    <div class="container-xl py-3">
        <!-- Breadcrumb & Back -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb bg-white p-3 rounded-4 shadow-sm border mb-0">
                    <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>" class="text-navy text-decoration-none"><i class="fas fa-home me-1"></i> Home</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>allied-sciences" class="text-navy text-decoration-none">Allied Sciences</a></li>
                    <li class="breadcrumb-item active text-danger fw-bold" aria-current="page">Common Courses</li>
                </ol>
            </nav>
            <a href="<?php echo $backUrl; ?>" class="btn btn-outline-navy rounded-pill px-4 py-2 fw-semibold btn-sm">
                <i class="fas fa-arrow-left me-1"></i> <?php echo $backLabel; ?>
            </a>
        </div>

        <!-- Header Card -->
        <div class="text-center mb-4" style="max-width: 780px; margin: auto;">
            <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill fw-bold text-uppercase mb-2">
                <i class="fas fa-file-pdf me-1"></i> Allied Sciences • NEP 2020 Common Curriculum
            </span>
            <h2 class="fw-bold text-navy mb-2">Common Courses Syllabus &amp; Scheme</h2>
            <p class="text-muted mb-0">
                Download official university syllabus PDFs for Multi-disciplinary (MD-1), Value Added (VAC), Ability Enhancement (AEC), and Skill Enhancement (SEC) courses.
            </p>
        </div>

        <!-- 4 Common Course PDF Cards -->
        <div class="row g-4 mt-2">
            <?php foreach ($commonCourses as $cc):
                $pdfUrl = BASE_URL . $cc['pdf_path'];
            ?>
                <div class="col-12 col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 bg-white d-flex flex-column" style="border-left: 5px solid <?php echo $cc['color']; ?> !important;">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background: <?php echo $cc['color']; ?>15; color: <?php echo $cc['color']; ?>; font-size: 1.35rem;">
                                <i class="fas <?php echo $cc['icon']; ?>"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge bg-dark text-white rounded-pill px-2.5 py-1 small fw-bold"><?php echo $cc['num']; ?></span>
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2.5 py-1 small fw-semibold">
                                        <i class="fas fa-calendar-alt text-warning me-1"></i><?php echo $cc['badge']; ?>
                                    </span>
                                </div>
                                <h3 class="h5 fw-bold text-navy mb-1"><?php echo htmlspecialchars($cc['title']); ?></h3>
                                <p class="text-muted small mb-0" style="line-height: 1.55;"><?php echo htmlspecialchars($cc['subtitle']); ?></p>
                            </div>
                        </div>

                        <div class="mt-auto pt-3 border-top d-flex gap-2">
                            <a href="<?php echo $pdfUrl; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-danger flex-grow-1 rounded-pill fw-semibold py-2">
                                <i class="fas fa-eye me-1"></i> View PDF
                            </a>
                            <a href="<?php echo $pdfUrl; ?>" download="<?php echo htmlspecialchars($cc['filename']); ?>" class="btn btn-outline-navy rounded-pill fw-semibold px-4 py-2">
                                <i class="fas fa-download me-1"></i> Download
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

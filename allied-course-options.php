<?php
require_once __DIR__ . '/includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
$pdfParam = trim($_GET['pdf'] ?? '');
$titleParam = sanitize($_GET['title'] ?? '');
$backParam = sanitize($_GET['back'] ?? '');

$course = $slug ? getCourseBySlug($slug) : null;

// Support direct PDF + Title mode from Syllabus Allied Courses NEP cards
if (!$course && $pdfParam !== '') {
    $cleanPdf = ltrim(str_replace(['..', '\\'], ['', '/'], $pdfParam), '/');
    if (strpos($cleanPdf, 'assets/') !== 0 && strpos($cleanPdf, 'uploads/') !== 0) {
        header("Location: " . BASE_URL . "syllabus?course=allied-courses");
        exit;
    }
    $course = [
        'id' => 0,
        'slug' => '',
        'course_name' => $titleParam ?: 'Allied Sciences NEP 2020 Course',
        'level' => 'NEP 2020',
        'duration' => '',
        'dept_slug' => 'allied-sciences',
    ];
    $directSyllabusPdfOverride = $cleanPdf;
}

if (!$course) {
    header("Location: " . BASE_URL . "allied-sciences");
    exit;
}

// Map Allied Sciences course slugs to their primary Syllabus & Scheme PDF(s)
$courseNameLower = strtolower($course['course_name'] ?? '');
$deptSlug = $course['dept_slug'] ?? '';

$syllabusTarget = BASE_URL . 'syllabus.php?course=allied-courses';
$syllabusIsDirectPdf = false;
$syllabusList = [];

$directPdfMap = [
    'bachelor-of-business-administration-bba' => [
        ['title' => 'Faculty of Management Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-faculty-of-management.pdf'],
        ['title' => 'BBA Scheme & Syllabus I, II, & III Year', 'path' => 'assets/pdf/syllabus/allied-courses/BBASchemeSyllabus.pdf'],
    ],
    'b-com-commerce' => [
        ['title' => 'Faculty of Commerce Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus%20of%20faculty%20of%20commerce.pdf'],
        ['title' => 'B.Com. (Plain) Scheme & Syllabus I, II, & III Year', 'path' => 'assets/pdf/syllabus/allied-courses/bcom-I-II-III.pdf'],
    ],
    'm-com-commerce' => [
        ['title' => 'Faculty of Commerce Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus%20of%20faculty%20of%20commerce.pdf'],
    ],
    'b-a-liberal-arts' => [
        ['title' => 'Faculty of Arts Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-faculty-of-arts2025-26.pdf'],
        ['title' => 'B.A. Syllabus & Scheme Ist, IInd & IIIrd Year (2017 Onwards)', 'path' => 'assets/pdf/syllabus/allied-courses/BA-Scheme-and-Syllabus-2017-onwards.pdf'],
        ['title' => 'B.A. 1st Year Ancient Indian History (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-ancient-indian-history.pdf'],
        ['title' => 'B.A. 1st Year Economics (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-economics.pdf'],
        ['title' => 'B.A. 1st Year Education (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-education.pdf'],
        ['title' => 'B.A. 1st Year English Literature (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-english-Literature.pdf'],
        ['title' => 'B.A. 1st Year Hindi Literature (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-hindi-literature.pdf'],
        ['title' => 'B.A. 1st Year Political Science (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-political-sicence.pdf'],
        ['title' => 'B.A. 1st Year Psychology (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-psychology.pdf'],
        ['title' => 'B.A. 1st Year Sociology (2025-26)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-sociology.pdf'],
    ],
    'm-a-humanities' => [
        ['title' => 'Faculty of Arts Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-faculty-of-arts2025-26.pdf'],
    ],
    'b-sc-pure-sciences' => [
        ['title' => 'Faculty of Science (B.Sc.) Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/Final%20Scheme.pdf'],
        ['title' => 'Botany 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-botany.pdf'],
        ['title' => 'Chemistry 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-chemistry.pdf'],
        ['title' => 'Computer Science 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-computer-science.pdf'],
        ['title' => 'Electronics 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-electronics.pdf'],
        ['title' => 'Mathematics 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-maths.pdf'],
        ['title' => 'Microbiology 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-microbiology.pdf'],
        ['title' => 'Physics 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-physics.pdf'],
        ['title' => 'Zoology 1st Year Batch (2025) Major & Minor', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-zoology.pdf'],
    ],
    'm-sc-pure-sciences' => [
        ['title' => 'Faculty of Science (B.Sc.) Scheme & Syllabus 2025-26 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/Final%20Scheme.pdf'],
    ],
    'bca-computer-application' => [
        ['title' => 'BCA Ist Year Syllabus & Scheme 2025 Onwards (NEP 2020)', 'path' => 'assets/pdf/syllabus/allied-courses/BCA-NEP-SYLLABUS.pdf'],
        ['title' => 'BCA Scheme & Syllabus I, II, & III Year (Session 2024-25)', 'path' => 'assets/pdf/syllabus/allied-courses/BcaSchemeSyllabus.pdf'],
    ],
    'dca-computer-application' => [
        ['title' => 'DCA Syllabus & Scheme (w.e.f. July 2011 Session)', 'path' => 'assets/pdf/syllabus/computer-science/DcaSyllabus.pdf'],
    ],
    'pgdca-computer-application' => [
        ['title' => 'PGDCA Syllabus & Scheme (w.e.f. July 2011 Session)', 'path' => 'assets/pdf/syllabus/computer-science/pgdcaSyllabus-Scheme.pdf'],
    ],
    'b-lib-library-science' => [
        ['title' => 'B.Lib. Scheme & Syllabus (Reg. 2023 - 2024 Batch)', 'path' => 'assets/pdf/syllabus/library-course/B.Lib.%20Scheme%20%26%20Syllabus%202023-24.pdf'],
    ],
    'm-lib-library-science' => [
        ['title' => 'M.Lib. Scheme & Syllabus (Reg. 2023 - 2024 Batch)', 'path' => 'assets/pdf/syllabus/library-course/M.%20Lib.%20Scheme%20%26%20Syllabus%202023-24.pdf'],
    ],
    'b-sc-yoga-science' => [
        ['title' => 'Syllabus of Yoga Science 1st Year Batch (2025) Major & Minor Subjects', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-yoga-science.pdf'],
    ],
    'm-sc-yoga-science' => [
        ['title' => 'Syllabus of Yoga Science 1st Year Batch (2025) Major & Minor Subjects', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-yoga-science.pdf'],
    ],
    'pgdyt-yoga-therapy' => [
        ['title' => 'Syllabus of Yoga Science 1st Year Batch (2025) Major & Minor Subjects', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-yoga-science.pdf'],
    ],
    'b-sc-fashion-design' => [
        ['title' => 'Syllabus of Fashion Design 1st Year Batch (2025) Major & Minor Subjects', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-fashion-design.pdf'],
    ],
    'm-sc-fashion-design' => [
        ['title' => 'Syllabus of Fashion Design 1st Year Batch (2025) Major & Minor Subjects', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-fashion-design.pdf'],
    ],
    'diploma-fashion-technology-design' => [
        ['title' => 'Syllabus of Fashion Design 1st Year Batch (2025) Major & Minor Subjects', 'path' => 'assets/pdf/syllabus/allied-courses/syllabus-of-fashion-design.pdf'],
    ],
    'b-journalism' => [
        ['title' => 'BJMC Syllabus & Scheme (2025-26 Onwards, NEP 2020)', 'path' => 'assets/pdf/syllabus/bjmc/Srk-University-BJMC-syllabus-scheme.pdf'],
    ],
    'm-journalism' => [
        ['title' => 'BJMC Syllabus & Scheme (2025-26 Onwards, NEP 2020)', 'path' => 'assets/pdf/syllabus/bjmc/Srk-University-BJMC-syllabus-scheme.pdf'],
    ],
];

if (!empty($directSyllabusPdfOverride)) {
    $syllabusList = [
        ['title' => $course['course_name'], 'path' => $directSyllabusPdfOverride],
    ];
    $syllabusTarget = BASE_URL . $directSyllabusPdfOverride;
    $syllabusIsDirectPdf = true;
} elseif (isset($directPdfMap[$course['slug']])) {
    $syllabusList = $directPdfMap[$course['slug']];
    $syllabusTarget = BASE_URL . $syllabusList[0]['path'];
    $syllabusIsDirectPdf = true;
}

$backHref = ($backParam === 'syllabus')
    ? (BASE_URL . 'syllabus?course=allied-courses')
    : (BASE_URL . 'allied-sciences');
$commonCoursesHref = BASE_URL . 'common-courses.php?' . (!empty($directSyllabusPdfOverride)
    ? ('pdf=' . urlencode($directSyllabusPdfOverride) . '&title=' . urlencode($course['course_name']) . '&back=' . urlencode($backParam))
    : ('from=' . urlencode($course['slug'] ?: $course['id'])));

$pageTitle = sanitize($course['course_name']) . " | Syllabus, Scheme & Common Courses | SRKU";
$pageDesc = "Access Syllabus, Scheme of Examination, and NEP 2020 Common Courses (MD-1, VAC, AEC, SEC) for " . sanitize($course['course_name']) . " at SRKU Bhopal.";
$activeNav = "departments";
require_once __DIR__ . '/includes/header.php';
?>

<?php renderPageBanner('departments', $course['course_name'], 'Select Syllabus / Scheme or NEP 2020 Common Courses'); ?>

<section class="py-5 bg-light-subtle">
    <div class="container-xl py-3">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb bg-white p-3 rounded-4 shadow-sm border mb-0">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>" class="text-navy text-decoration-none"><i class="fas fa-home me-1"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>allied-sciences" class="text-navy text-decoration-none">Allied Sciences</a></li>
                <li class="breadcrumb-item active text-danger fw-bold" aria-current="page"><?php echo sanitize($course['course_name']); ?></li>
            </ol>
        </nav>

        <!-- Course Summary Header -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-navy text-white rounded-pill px-3 py-1 fw-semibold small"><?php echo sanitize($course['level'] ?: 'Programme'); ?></span>
                        <?php if (!empty($course['duration'])): ?>
                            <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold small">
                                <i class="fas fa-clock text-danger me-1"></i> Duration: <?php echo sanitize($course['duration']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h2 class="h3 fw-bold text-navy mb-1"><?php echo sanitize($course['course_name']); ?></h2>
                    <p class="text-muted small mb-0">Choose an option below to view the course-specific Syllabus &amp; Scheme PDF or the NEP 2020 Common Courses.</p>
                </div>
                <div class="d-flex gap-2">
                    <?php if (!empty($course['slug'])): ?>
                        <a href="<?php echo BASE_URL; ?>course-detail.php?slug=<?php echo urlencode($course['slug'] ?: $course['id']); ?>" class="btn btn-outline-navy rounded-pill px-4 py-2 fw-semibold btn-sm">
                            <i class="fas fa-info-circle me-1"></i> Full Course Details
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo $backHref; ?>" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <!-- 2 Main Options Grid -->
        <div class="row g-4">
            <!-- Option 1: Syllabus / Scheme -->
            <div class="col-12 col-md-6">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 p-lg-5 bg-white d-flex flex-column" style="border-top: 5px solid #7A0B0D !important;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-4 mb-4" style="width: 64px; height: 64px; background: rgba(122, 11, 13, 0.1); color: #7A0B0D; font-size: 1.75rem;">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1 fw-bold align-self-start mb-2">Option 1</span>
                    <h3 class="h4 fw-bold text-navy mb-2">Syllabus / Scheme</h3>
                    <p class="text-muted mb-4" style="line-height: 1.7;">
                        Open the official Scheme of Examination and semester/year-wise Syllabus PDF for <strong><?php echo sanitize($course['course_name']); ?></strong>.
                    </p>

                    <?php if (count($syllabusList) > 1): ?>
                        <div class="d-flex flex-column gap-2 mb-4">
                            <?php foreach ($syllabusList as $idx => $sItem): ?>
                                <a href="<?php echo BASE_URL . $sItem['path']; ?>" target="_blank" rel="noopener noreferrer" class="btn <?php echo $idx === 0 ? 'btn-danger' : 'btn-outline-danger'; ?> rounded-pill px-4 py-2 fw-semibold text-start d-flex align-items-center justify-content-between">
                                    <span class="text-truncate me-2"><i class="fas fa-file-pdf me-2"></i><?php echo sanitize($sItem['title']); ?></span>
                                    <i class="fas fa-external-link-alt small flex-shrink-0"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-auto pt-3 border-top">
                        <a href="<?php echo $syllabusTarget; ?>" <?php echo $syllabusIsDirectPdf ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="btn btn-danger w-100 py-3 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-book-open me-2"></i> Open Syllabus / Scheme PDF
                        </a>
                    </div>
                </div>
            </div>

            <!-- Option 2: Common Courses -->
            <div class="col-12 col-md-6">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 p-lg-5 bg-white d-flex flex-column" style="border-top: 5px solid #0e1f45 !important;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-4 mb-4" style="width: 64px; height: 64px; background: rgba(14, 31, 69, 0.1); color: #0e1f45; font-size: 1.75rem;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-bold align-self-start mb-2">Option 2</span>
                    <h3 class="h4 fw-bold text-navy mb-2">Common Courses (NEP 2020)</h3>
                    <p class="text-muted mb-3" style="line-height: 1.7;">
                        View and download the common NEP 2020 curriculum PDFs applicable across Allied Sciences programmes:
                    </p>
                    <ul class="list-unstyled small text-secondary d-flex flex-column gap-2 mb-4">
                        <li><i class="fas fa-check-circle text-success me-2"></i><strong>MD-1</strong> (Multi-disciplinary Courses)</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i><strong>Value Added Courses</strong> (VAC)</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i><strong>Ability Enhancement Courses</strong> (AEC)</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i><strong>Skill Enhancement Courses</strong> (SEC)</li>
                    </ul>

                    <div class="mt-auto pt-3 border-top">
                        <a href="<?php echo $commonCoursesHref; ?>" class="btn btn-navy w-100 py-3 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-folder-open me-2"></i> Open Common Courses
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

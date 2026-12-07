<?php
require_once __DIR__ . '/header.php';
$pdo = getDBConnection();

// Active Tab
$tab = sanitize($_GET['tab'] ?? 'hero');

// Ensure popup_items table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS popup_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        category VARCHAR(100) DEFAULT 'Notice',
        link_url VARCHAR(500) DEFAULT '',
        file_path VARCHAR(500) DEFAULT '',
        publish_date DATE DEFAULT NULL,
        is_new TINYINT(1) DEFAULT 1,
        status ENUM('active','inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

// Handle Popup Item Delete
if ($tab === 'popup' && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM popup_items WHERE id = :id");
        $stmt->execute([':id' => $delId]);
        setFlashMsg('success', 'Popup item deleted successfully.');
    } catch (Exception $e) {
        setFlashMsg('danger', 'Error deleting popup item: ' . $e->getMessage());
    }
    header("Location: manage_homepage.php?tab=popup");
    exit;
}

// Handle Popup Item Status Toggle
if ($tab === 'popup' && isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    $togId = (int)$_GET['id'];
    try {
        $pdo->prepare("UPDATE popup_items SET status = IF(status='active','inactive','active') WHERE id = :id")->execute([':id' => $togId]);
        setFlashMsg('success', 'Popup item status updated.');
    } catch (Exception $e) {
        setFlashMsg('danger', 'Error updating status: ' . $e->getMessage());
    }
    header("Location: manage_homepage.php?tab=popup");
    exit;
}

// Handle Add / Update Popup Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_popup_item'])) {
    $itemId = (int)($_POST['popup_item_id'] ?? 0);
    $itemTitle = sanitize($_POST['item_title'] ?? '');
    $itemCat = sanitize($_POST['item_category'] ?? 'Notice');
    $itemLink = trim($_POST['item_link_url'] ?? '');
    $itemFile = normalizeMediaPath($_POST['item_file_path'] ?? '', '');
    $itemDate = sanitize($_POST['item_publish_date'] ?? date('Y-m-d'));
    $itemIsNew = isset($_POST['item_is_new']) ? 1 : 0;
    $itemStatus = (($_POST['item_status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';

    // Handle PDF or Image upload
    if (isset($_FILES['item_file']) && $_FILES['item_file']['error'] === UPLOAD_ERR_OK) {
        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo($_FILES['item_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExts, true)) {
            $popupUploadDir = __DIR__ . '/../assets/uploads/popup/';
            if (!is_dir($popupUploadDir)) {
                mkdir($popupUploadDir, 0755, true);
            }
            $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($_FILES['item_file']['name'], PATHINFO_FILENAME));
            $fn = 'popup_' . time() . '_' . substr($baseName, 0, 40) . '.' . $ext;
            if (move_uploaded_file($_FILES['item_file']['tmp_name'], $popupUploadDir . $fn)) {
                $itemFile = 'assets/uploads/popup/' . $fn;
            }
        } else {
            setFlashMsg('danger', 'Invalid file format. Allowed: PDF, JPG, PNG, WEBP, GIF.');
            header("Location: manage_homepage.php?tab=popup");
            exit;
        }
    }

    if (empty($itemTitle)) {
        setFlashMsg('danger', 'Popup heading / title is required.');
        header("Location: manage_homepage.php?tab=popup");
        exit;
    }

    try {
        if ($itemId > 0) {
            $stmt = $pdo->prepare("UPDATE popup_items SET title=:t, category=:c, link_url=:l, file_path=:f, publish_date=:d, is_new=:n, status=:s WHERE id=:id");
            $stmt->execute([':t' => $itemTitle, ':c' => $itemCat, ':l' => $itemLink, ':f' => $itemFile, ':d' => $itemDate, ':n' => $itemIsNew, ':s' => $itemStatus, ':id' => $itemId]);
            setFlashMsg('success', 'Popup item updated successfully!');
        } else {
            $stmt = $pdo->prepare("INSERT INTO popup_items (title, category, link_url, file_path, publish_date, is_new, status) VALUES (:t, :c, :l, :f, :d, :n, :s)");
            $stmt->execute([':t' => $itemTitle, ':c' => $itemCat, ':l' => $itemLink, ':f' => $itemFile, ':d' => $itemDate, ':n' => $itemIsNew, ':s' => $itemStatus]);
            setFlashMsg('success', 'New popup item added successfully!');
        }
    } catch (Exception $e) {
        setFlashMsg('danger', 'Database error: ' . $e->getMessage());
    }
    header("Location: manage_homepage.php?tab=popup");
    exit;
}

// Fetch popup items & edit item for Popup tab
$popupItemsList = [];
$editPopupItem = null;
if ($tab === 'popup') {
    try {
        $popupItemsList = $pdo->query("SELECT * FROM popup_items ORDER BY publish_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        if (isset($_GET['edit_item'])) {
            $eid = (int)$_GET['edit_item'];
            $st = $pdo->prepare("SELECT * FROM popup_items WHERE id = :id LIMIT 1");
            $st->execute([':id' => $eid]);
            $editPopupItem = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    } catch (Exception $e) {}
}

// Handle Save Homepage Sections (Tab-scoped so saving one tab never overwrites another)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_homepage_sections'])) {
    $submittedTab = sanitize($_POST['section_tab'] ?? $_GET['tab'] ?? $tab ?? 'hero');
    
    $uploadDir = __DIR__ . '/../assets/uploads/2026/08/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $settingsToSave = [];

    if ($submittedTab === 'hero') {
        $heroVideo = normalizeMediaPath($_POST['hero_video_url'] ?? '', 'https://vimeo.com/1231542657?share=copy&fl=sv&fe=ci');
        $heroFallback = normalizeMediaPath($_POST['hero_fallback_image'] ?? '', 'assets/uploads/2026/08/srku-rkdf-building.jpeg');

        // Video Upload
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['mp4', 'webm', 'ogg', 'mov'];
            $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $fn = 'hero_video_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['video_file']['tmp_name'], $uploadDir . $fn)) {
                    $heroVideo = 'assets/uploads/2026/08/' . $fn;
                }
            }
        }

        // Fallback Image Upload
        if (isset($_FILES['fallback_img_file']) && $_FILES['fallback_img_file']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($_FILES['fallback_img_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $fn = 'hero_fallback_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['fallback_img_file']['tmp_name'], $uploadDir . $fn)) {
                    $heroFallback = 'assets/uploads/2026/08/' . $fn;
                }
            }
        }

        $settingsToSave = [
            'hero_title' => sanitize($_POST['hero_title'] ?? 'SRK University, Bhopal'),
            'hero_subtitle' => sanitize($_POST['hero_subtitle'] ?? 'UGC-Recognized University in MP'),
            'hero_desc' => $_POST['hero_desc'] ?? '',
            'hero_video_url' => $heroVideo,
            'hero_fallback_image' => $heroFallback,
        ];
    } elseif ($submittedTab === 'welcome') {
        $welcomePhoto = normalizeMediaPath($_POST['welcome_photo'] ?? '', 'assets/uploads/2026/08/welcome-srku-campus.jpeg');
        if (isset($_FILES['welcome_photo_file']) && $_FILES['welcome_photo_file']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($_FILES['welcome_photo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $fn = 'welcome_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['welcome_photo_file']['tmp_name'], $uploadDir . $fn)) {
                    $welcomePhoto = 'assets/uploads/2026/08/' . $fn;
                }
            }
        }

        $settingsToSave = [
            'welcome_subtitle' => sanitize($_POST['welcome_subtitle'] ?? 'WELCOME TO SRK UNIVERSITY'),
            'welcome_title' => sanitize($_POST['welcome_title'] ?? 'Committed Towards Your Better Future Through Academic Excellence'),
            'welcome_body_1' => $_POST['welcome_body_1'] ?? '',
            'welcome_body_2' => $_POST['welcome_body_2'] ?? '',
            'welcome_photo' => $welcomePhoto,
        ];
    } elseif ($submittedTab === 'stats') {
        $settingsToSave = [
            'stat_years' => sanitize($_POST['stat_years'] ?? '31st'),
            'stat_placements' => sanitize($_POST['stat_placements'] ?? '35,000+'),
            'stat_alumni' => sanitize($_POST['stat_alumni'] ?? '1,10,000+'),
            'stat_faculty' => sanitize($_POST['stat_faculty'] ?? '1,000+'),
            'recruiting_partners' => sanitize($_POST['recruiting_partners'] ?? '300+'),
            'total_labs' => sanitize($_POST['total_labs'] ?? '42+'),
            'placement_record' => sanitize($_POST['placement_record'] ?? '94%'),
            'total_alumni' => sanitize($_POST['stat_alumni'] ?? '1,10,000+'),
        ];
        if (isset($_POST['ticker_text'])) {
            $settingsToSave['ticker_text'] = sanitize($_POST['ticker_text']);
        }
        if (isset($_POST['highest_package'])) {
            $settingsToSave['highest_package'] = sanitize($_POST['highest_package']);
        }
    } elseif ($submittedTab === 'chancellor') {
        $chancellorPhoto = normalizeMediaPath($_POST['chancellor_photo'] ?? '', 'assets/uploads/2026/08/chancellor.jpeg');
        if (isset($_FILES['chancellor_photo_file']) && $_FILES['chancellor_photo_file']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($_FILES['chancellor_photo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $fn = 'chancellor_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['chancellor_photo_file']['tmp_name'], $uploadDir . $fn)) {
                    $chancellorPhoto = 'assets/uploads/2026/08/' . $fn;
                }
            }
        }

        $settingsToSave = [
            'chancellor_name' => sanitize($_POST['chancellor_name'] ?? 'Mrs. Janak Kapoor'),
            'chancellor_title' => sanitize($_POST['chancellor_title'] ?? 'Chancellor'),
            'chancellor_photo' => $chancellorPhoto,
            'chancellor_heading' => sanitize($_POST['chancellor_heading'] ?? 'A Legacy of Excellence, A Vision for Tomorrow'),
            'chancellor_msg' => $_POST['chancellor_msg'] ?? '',
            'chancellor_msg2' => $_POST['chancellor_msg2'] ?? '',
            'chancellor_msg_hindi' => $_POST['chancellor_msg_hindi'] ?? '',
            'chancellor_full_page_msg' => $_POST['chancellor_full_page_msg'] ?? '',
        ];
    } elseif ($submittedTab === 'vc') {
        $vcPhoto = normalizeMediaPath($_POST['vc_photo'] ?? '', 'assets/uploads/2026/07/ruchichaubey.webp');
        if (isset($_FILES['vc_photo_file']) && $_FILES['vc_photo_file']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($_FILES['vc_photo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $fn = 'vc_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['vc_photo_file']['tmp_name'], $uploadDir . $fn)) {
                    $vcPhoto = 'assets/uploads/2026/08/' . $fn;
                }
            }
        }

        $settingsToSave = [
            'vc_name' => sanitize($_POST['vc_name'] ?? 'Vice Chancellor'),
            'vc_title' => sanitize($_POST['vc_title'] ?? 'Vice Chancellor'),
            'vc_photo' => $vcPhoto,
            'vc_email' => sanitize($_POST['vc_email'] ?? 'vc@srku.edu.in'),
            'vc_goals' => $_POST['vc_goals'] ?? '',
            'vc_heading' => sanitize($_POST['vc_heading'] ?? 'Empowering Minds for a Knowledge Economy'),
            'vc_salutation' => sanitize($_POST['vc_salutation'] ?? 'Dear Students, Scholars, Faculty Colleagues, and Visitors,'),
            'vc_msg' => $_POST['vc_msg'] ?? '',
            'vc_msg2' => $_POST['vc_msg2'] ?? '',
            'vc_msg3' => $_POST['vc_msg3'] ?? '',
            'vc_msg4' => $_POST['vc_msg4'] ?? '',
            'vc_full_page_msg' => $_POST['vc_full_page_msg'] ?? '',
        ];
    } elseif ($submittedTab === 'popup') {
        $settingsToSave = [
            'popup_enabled' => (isset($_POST['popup_enabled']) && $_POST['popup_enabled'] === '1') ? '1' : '0',
            'popup_header_title' => sanitize($_POST['popup_header_title'] ?? 'Notices & Latest Updates'),
            'popup_header_subtitle' => sanitize($_POST['popup_header_subtitle'] ?? 'Sarvepalli Radhakrishnan University (SRKU)'),
            'popup_delay_sec' => sanitize($_POST['popup_delay_sec'] ?? '1.2'),
            'popup_show_once_day' => isset($_POST['popup_show_once_day']) ? '1' : '0'
        ];
    } elseif ($submittedTab === 'student_life') {
        $studentLifeVideo = normalizeMediaPath($_POST['student_life_video_url'] ?? '', 'https://vimeo.com/1235294623?share=copy&fl=sv&fe=ci');
        $settingsToSave = [
            'student_life_eyebrow' => sanitize($_POST['student_life_eyebrow'] ?? 'Student Life at SRK'),
            'student_life_title' => $_POST['student_life_title'] ?? 'Experience <em>an Unmatched University</em><br>Campus Life in Bhopal',
            'student_life_desc' => $_POST['student_life_desc'] ?? 'A campus that thinks, builds, and celebrates together.<br>200 lush acres, 120+ active student clubs, and 18 annual fests create an unforgettable student journey.',
            'student_life_video_url' => $studentLifeVideo,
            'student_life_badge_tag' => sanitize($_POST['student_life_badge_tag'] ?? 'Sports Complex'),
            'student_life_badge_title' => sanitize($_POST['student_life_badge_title'] ?? 'Campus Sports Arena'),
            'student_life_stat1_num' => sanitize($_POST['student_life_stat1_num'] ?? '42+'),
            'student_life_stat1_label' => sanitize($_POST['student_life_stat1_label'] ?? 'Active Clubs'),
            'student_life_stat1_icon' => sanitize($_POST['student_life_stat1_icon'] ?? 'fas fa-star'),
            'student_life_stat2_num' => sanitize($_POST['student_life_stat2_num'] ?? '120+'),
            'student_life_stat2_label' => sanitize($_POST['student_life_stat2_label'] ?? 'Sports'),
            'student_life_stat2_icon' => sanitize($_POST['student_life_stat2_icon'] ?? 'fas fa-trophy'),
            'student_life_stat3_num' => sanitize($_POST['student_life_stat3_num'] ?? '4,500+'),
            'student_life_stat3_label' => sanitize($_POST['student_life_stat3_label'] ?? 'Hostel Beds'),
            'student_life_stat3_icon' => sanitize($_POST['student_life_stat3_icon'] ?? 'fas fa-bed'),
            'student_life_stat4_num' => sanitize($_POST['student_life_stat4_num'] ?? '18'),
            'student_life_stat4_label' => sanitize($_POST['student_life_stat4_label'] ?? 'Annual Fests'),
            'student_life_stat4_icon' => sanitize($_POST['student_life_stat4_icon'] ?? 'fas fa-music'),
        ];
    }

    if (!empty($settingsToSave)) {
        foreach ($settingsToSave as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([':k' => $key, ':v' => $val]);
        }
    }

    setFlashMsg('success', 'Section settings updated successfully.');
    header("Location: manage_homepage.php?tab=" . urlencode($submittedTab));
    exit;
}

// Current Values
$heroTitle = getSetting('hero_title', 'SRK University, Bhopal');
$heroSubtitle = getSetting('hero_subtitle', 'UGC-Recognized University in MP');
$heroDesc = getSetting('hero_desc', 'Welcome to SRK University, a premier technical and academic ecosystem designed for global industry leadership.');
$heroVideo = getSetting('hero_video_url', 'https://vimeo.com/1231542657?share=copy&fl=sv&fe=ci');
$heroFallback = getSetting('hero_fallback_image', 'assets/uploads/2026/08/srku-rkdf-building.jpeg');

$statYears = getSetting('stat_years', '31st');
$statPlacements = getSetting('stat_placements', '35,000+');
$statAlumni = getSetting('stat_alumni', '1,10,000+');
$statFaculty = getSetting('stat_faculty', '1,000+');
$recruitingPartners = getSetting('recruiting_partners', '300+');
$totalLabs = getSetting('total_labs', '42+');
$placementRecord = getSetting('placement_record', '94%');
$totalAlumni = getSetting('total_alumni', '1,10,000+');

$tickerText = getSetting('ticker_text', 'Admissions Open 2026-27 | UGC Recognized Premier University in MP | Apply Now for Engineering, Pharmacy, Nursing, Management & Medicine | 94% Placement Record');
$highestPackage = getSetting('highest_package', '12 LPA');

$welcomeSubtitle = getSetting('welcome_subtitle', 'WELCOME TO SRK UNIVERSITY');
$welcomeTitle = getSetting('welcome_title', 'Committed Towards Your Better Future Through Academic Excellence');
$welcomeBody1 = getSetting('welcome_body_1', 'The SRK University is a multidisciplinary university known for its high standards in teaching and research, and attracts eminent scholars to its faculty across the academic spectrum.');
$welcomeBody2 = getSetting('welcome_body_2', 'The group was established in 1995 under the flagship of the RKDF Group. Ever since its inception, a strong commitment to excellence in teaching and research has made the group a role-model and path-setter for other institutions.');
$welcomePhoto = getSetting('welcome_photo', 'assets/uploads/2026/08/welcome-srku-campus.jpeg');

$chancellorName = getSetting('chancellor_name', 'Mrs. Janak Kapoor');
$chancellorTitle = getSetting('chancellor_title', 'Chancellor');
$chancellorPhoto = getSetting('chancellor_photo', 'assets/uploads/2026/08/chancellor.jpeg');
$chancellorHeading = getSetting('chancellor_heading', 'A Legacy of Excellence, A Vision for Tomorrow');
$chancellorMsg = getSetting('chancellor_msg', 'It is a matter of great joy that the notification for the establishment of Sarvepalli Radhakrishnan University, Bhopal, has been issued by the State Government.');
$chancellorMsg2 = getSetting('chancellor_msg2', "In order to maintain quality in the field of higher education in the state, it is an important responsibility of private universities, alongside government universities, to bring about change in research and exploration. It is hoped that Sarvepalli Radhakrishnan University will, in the future, deliver unprecedented performance on quality standards and establish itself as the state's foremost institution of education.");
$chancellorMsgHindi = getSetting('chancellor_msg_hindi', 'यह अत्यंत हर्ष का विषय है कि सर्वपल्ली राधाकृष्णन विश्वविद्यालय भोपाल की स्थापना की अधिसूचना राज्य शासन द्वारा जारी की गई है। प्रदेश में उच्च शिक्षा के क्षेत्र में गुणवत्ता बनाये रखने हेतु शासकीय विश्वविद्यालय के साथ-साथ निजी विश्वविद्यालय की भी अहम जिम्मेदारी है कि रिसर्च और अन्वेषण में परिवर्तन लावें। आशा है कि सर्वपल्ली राधाकृष्णन विश्वविद्यालय भविष्य में गुणवत्ता के पैमाने पर अभूतपूर्व प्रदर्शन कर, राज्य के सर्वश्रेष्ठ शिक्षा संस्थान के रूप में अपना स्थान बना सकेगा।');
$chancellorFullPage = getSetting('chancellor_full_page_msg', '');

$vcName = getSetting('vc_name', 'Vice Chancellor');
$vcTitle = getSetting('vc_title', 'Vice Chancellor');
$vcPhoto = getSetting('vc_photo', '');
if (strpos($vcPhoto, 'ruchichaubey') !== false) { $vcPhoto = ''; }
$vcEmail = getSetting('vc_email', 'vc@srku.edu.in');
$vcGoals = getSetting('vc_goals', "Choice Based Credit System (CBCS)\nIndustry-Integrated Curriculum & Internships\nInterdisciplinary Research Publications\nGlobal Academic Partnerships & MOUs");
$vcHeading = getSetting('vc_heading', 'Empowering Minds for a Knowledge Economy');
$vcSalutation = getSetting('vc_salutation', 'Dear Students, Scholars, Faculty Colleagues, and Visitors,');
$vcMsg = getSetting('vc_msg', 'It is my distinct honor and privilege to welcome you to Sarvepalli Radhakrishnan University (SRKU), Bhopal. As Vice Chancellor, my primary commitment is to create an inspiring, inclusive, and forward-looking academic ecosystem where intellectual rigor meets societal responsibility.');
$vcMsg2 = getSetting('vc_msg2', 'Higher education today is experiencing unprecedented transformation. The rapid advancements in Artificial Intelligence, medical biotechnology, renewable energy, smart manufacturing, and digital jurisprudence require universities to reinvent their pedagogical frameworks. At SRKU, our curriculum is strictly benchmarked with National Education Policy (NEP) guidelines and continuously updated in consultation with apex academic bodies and Fortune 500 industry leaders.');
$vcMsg3 = getSetting('vc_msg3', 'Our 1,000+ distinguished faculty members—including experienced professors, medical surgeons, scientists, and legal scholars—serve not just as teachers, but as dedicated mentors who nurture the unique talents of each individual student. Through continuous faculty development and active research initiatives, we maintain the highest standards of academic delivery.');
$vcMsg4 = getSetting('vc_msg4', 'To all our learners: SRKU is your canvas. Strive for excellence, question conventional thinking, embrace multidisciplinary perspectives, and lead with empathy. Together, let us contribute meaningfully to the advancement of knowledge, human welfare, and the nation.');
$vcFullPage = getSetting('vc_full_page_msg', '');

// Popup Settings Values
$popupEnabled = getSetting('popup_enabled', '1');
$popupHeaderTitle = getSetting('popup_header_title', 'Campus Bulletin & Alerts');
$popupHeaderSubtitle = getSetting('popup_header_subtitle', 'Sarvepalli Radhakrishnan University (SRKU)');
$popupEventTitle = getSetting('popup_event_title', 'Tarang 2026 - Annual Inter-University Sports & Cultural Fest Announced');
$popupEventImage = getSetting('popup_event_image', 'assets/images/news4.jpg');
$popupEventLink = getSetting('popup_event_link', 'news-detail.php?slug=tarang-annual-fest-2026');
$popupEventDate = getSetting('popup_event_date', '2026-08-15');
$popupEventCategory = getSetting('popup_event_category', 'Campus Life');
$popupDelaySec = getSetting('popup_delay_sec', '1.2');
$popupDefaultTab = getSetting('popup_default_tab', 'events');
$popupShowOnceDay = getSetting('popup_show_once_day', '1');

$recentEventsForPicker = [];
try {
    $stmtPicker = $pdo->query("SELECT id, title, slug, category, publish_date, image_url FROM news ORDER BY publish_date DESC, id DESC LIMIT 25");
    $recentEventsForPicker = $stmtPicker->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
// Student Life Section Values
$studentLifeEyebrow = getSetting('student_life_eyebrow', 'Student Life at SRK');
$studentLifeTitle = getSetting('student_life_title', 'Experience <em>an Unmatched University</em><br>Campus Life in Bhopal');
$studentLifeDesc = getSetting('student_life_desc', 'A campus that thinks, builds, and celebrates together.<br>200 lush acres, 120+ active student clubs, and 18 annual fests create an unforgettable student journey.');
$studentLifeVideoUrl = getSetting('student_life_video_url', 'https://vimeo.com/1235294623?share=copy&fl=sv&fe=ci');
$studentLifeBadgeTag = getSetting('student_life_badge_tag', 'Sports Complex');
$studentLifeBadgeTitle = getSetting('student_life_badge_title', 'Campus Sports Arena');

$studentLifeStat1Num = getSetting('student_life_stat1_num', '42+');
$studentLifeStat1Label = getSetting('student_life_stat1_label', 'Active Clubs');
$studentLifeStat1Icon = getSetting('student_life_stat1_icon', 'fas fa-star');

$studentLifeStat2Num = getSetting('student_life_stat2_num', '120+');
$studentLifeStat2Label = getSetting('student_life_stat2_label', 'Sports');
$studentLifeStat2Icon = getSetting('student_life_stat2_icon', 'fas fa-trophy');

$studentLifeStat3Num = getSetting('student_life_stat3_num', '4,500+');
$studentLifeStat3Label = getSetting('student_life_stat3_label', 'Hostel Beds');
$studentLifeStat3Icon = getSetting('student_life_stat3_icon', 'fas fa-bed');

$studentLifeStat4Num = getSetting('student_life_stat4_num', '18');
$studentLifeStat4Label = getSetting('student_life_stat4_label', 'Annual Fests');
$studentLifeStat4Icon = getSetting('student_life_stat4_icon', 'fas fa-music');
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="h4 fw-bold text-navy mb-1"><i class="fas fa-home text-danger me-2"></i> Homepage &amp; Leadership Manager</h3>
        <p class="text-muted small mb-0">Control Homepage Hero Video, Stats Strip, Welcome Section, Chancellor Desk, VC Messages, and Student Life.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo BASE_URL; ?>" target="_blank" class="btn btn-sm btn-outline-danger px-3 rounded-pill shadow-sm">
            <i class="fas fa-external-link-alt me-1"></i> Preview Homepage
        </a>
        <a href="<?php echo BASE_URL; ?>chancellor-message.php" target="_blank" class="btn btn-sm btn-outline-dark px-3 rounded-pill shadow-sm">
            <i class="fas fa-crown me-1 text-warning"></i> Chancellor Page
        </a>
        <a href="<?php echo BASE_URL; ?>vice-chancellor-message.php" target="_blank" class="btn btn-sm btn-outline-primary px-3 rounded-pill shadow-sm">
            <i class="fas fa-user-tie me-1"></i> VC Page
        </a>
    </div>
</div>

<!-- Section Navigation Tabs (Smooth Scrollable with Controls) -->
<style>
.srku-tabs-nav-container {
    position: relative;
    display: flex;
    align-items: center;
    gap: 8px;
    background: #ffffff;
    border-radius: 16px;
    padding: 8px 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
    border: 1px solid #e2e8f0;
}
.srku-tab-scroll-btn {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06);
    transition: all 0.2s ease;
    z-index: 2;
}
.srku-tab-scroll-btn:hover {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
    transform: scale(1.05);
}
.srku-homepage-tabs-track {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    overflow-x: auto;
    scroll-behavior: smooth;
    gap: 8px;
    padding: 4px 2px 8px 2px;
    width: 100%;
    scrollbar-width: thin;
    scrollbar-color: #94a3b8 #f1f5f9;
    -webkit-overflow-scrolling: touch;
}
.srku-homepage-tabs-track::-webkit-scrollbar {
    height: 6px;
}
.srku-homepage-tabs-track::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 10px;
}
.srku-homepage-tabs-track::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
    border: 1px solid #f1f5f9;
}
.srku-homepage-tabs-track::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.srku-homepage-tabs-track .srku-filter-btn {
    white-space: nowrap !important;
    flex-shrink: 0;
    font-size: 0.86rem;
    font-weight: 600;
    padding: 8px 18px;
    border-radius: 30px;
    transition: all 0.2s ease;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #f8fafc;
    color: #334155;
    border: 1px solid #e2e8f0;
}
.srku-homepage-tabs-track .srku-filter-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
    transform: translateY(-1px);
}
.srku-homepage-tabs-track .srku-filter-btn.active {
    background: var(--srku-red, #c0262d) !important;
    color: #ffffff !important;
    border-color: var(--srku-red, #c0262d) !important;
    box-shadow: 0 4px 12px rgba(192, 38, 45, 0.25);
}
.srku-tab-hint {
    font-size: 0.72rem;
    color: #64748b;
    white-space: nowrap;
    padding: 0 4px;
}
</style>

<div class="srku-tabs-nav-container mb-4">
    <button type="button" class="srku-tab-scroll-btn btn-prev" id="srkuTabPrev" title="Scroll Left">
        <i class="fas fa-chevron-left"></i>
    </button>
    <div class="srku-homepage-tabs-track" id="srkuTabsTrack">
        <a href="manage_homepage.php?tab=hero" class="srku-filter-btn <?php echo $tab === 'hero' ? 'active' : ''; ?>">
            <i class="fas fa-video"></i> 1. Hero Video
        </a>
        <a href="manage_homepage.php?tab=welcome" class="srku-filter-btn <?php echo $tab === 'welcome' ? 'active' : ''; ?>">
            <i class="fas fa-university"></i> 2. Welcome Section
        </a>
        <a href="manage_homepage.php?tab=stats" class="srku-filter-btn <?php echo $tab === 'stats' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i> 3. Stats Strip
        </a>
        <a href="manage_homepage.php?tab=chancellor" class="srku-filter-btn <?php echo $tab === 'chancellor' ? 'active' : ''; ?>">
            <i class="fas fa-crown text-warning"></i> 4. Chancellor Desk
        </a>
        <a href="manage_homepage.php?tab=vc" class="srku-filter-btn <?php echo $tab === 'vc' ? 'active' : ''; ?>">
            <i class="fas fa-user-tie text-primary"></i> 5. Vice Chancellor Desk
        </a>
        <a href="manage_homepage.php?tab=popup" class="srku-filter-btn <?php echo $tab === 'popup' ? 'active' : ''; ?>">
            <i class="fas fa-bullhorn text-danger"></i> 6. Campus Popup &amp; Alerts
        </a>
        <a href="manage_homepage.php?tab=student_life" class="srku-filter-btn <?php echo $tab === 'student_life' ? 'active' : ''; ?>">
            <i class="fas fa-graduation-cap text-success"></i> 7. Student Life &amp; Video
        </a>
    </div>
    <button type="button" class="srku-tab-scroll-btn btn-next" id="srkuTabNext" title="Scroll Right">
        <i class="fas fa-chevron-right"></i>
    </button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const track = document.getElementById('srkuTabsTrack');
    const prevBtn = document.getElementById('srkuTabPrev');
    const nextBtn = document.getElementById('srkuTabNext');
    if (!track) return;

    // Arrow navigation
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            track.scrollBy({ left: -260, behavior: 'smooth' });
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function() {
            track.scrollBy({ left: 260, behavior: 'smooth' });
        });
    }

    // Horizontal scroll on mouse wheel
    track.addEventListener('wheel', function(e) {
        if (e.deltaY !== 0) {
            e.preventDefault();
            track.scrollLeft += e.deltaY;
        }
    }, { passive: false });

    // Auto-scroll to active tab so it is immediately visible
    setTimeout(function() {
        const activeBtn = track.querySelector('.srku-filter-btn.active');
        if (activeBtn) {
            activeBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }
    }, 150);
});
</script>

<form action="manage_homepage.php?tab=<?php echo urlencode($tab); ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="save_homepage_sections" value="1">
    <input type="hidden" name="section_tab" value="<?php echo sanitize($tab); ?>">

    <!-- TAB 1: HERO VIDEO & FALLBACK -->
    <?php if ($tab === 'hero'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-danger-subtle text-danger" style="font-size: 1.3rem;">
                        <i class="fas fa-video"></i>
                    </div>
                    <div>
                        <span class="badge bg-danger text-white px-3 py-1 rounded-pill small fw-bold">Section 1</span>
                        <h4 class="fw-bold text-navy mb-0 mt-1">Homepage Hero Video &amp; Fallback Background</h4>
                    </div>
                </div>
            </div>

            <?php
            $availableVideos = getAvailableVideos();
            $heroVideoParsed = parseVideoUrl($heroVideo);
            $resolvedHeroPoster = resolveMediaUrl($heroFallback, 'assets/uploads/2026/08/srku-rkdf-building.jpeg');
            ?>
            <div class="row g-4 align-items-start">
                <!-- Preview Player -->
                <div class="col-12 col-lg-5">
                    <div class="p-3 rounded-4 bg-dark text-white shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                            <span class="small fw-bold text-warning"><i class="fas fa-play-circle me-1"></i> Live Video Preview</span>
                            <span class="badge bg-danger text-white small" id="videoStatusBadge">
                                <i class="fas fa-video me-1"></i> <?php echo sanitize($heroVideoParsed['provider']); ?>
                            </span>
                        </div>
                        
                        <!-- Dynamic Preview Container -->
                        <div class="position-relative rounded-3 overflow-hidden" id="adminPreviewContainer" style="min-height: 220px; background: #000;">
                            <?php if ($heroVideoParsed['type'] === 'vimeo'): ?>
                                <iframe id="adminHeroIframe" src="<?php echo $heroVideoParsed['preview_url']; ?>" class="w-100" style="height: 220px; border: 0;" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>
                            <?php elseif ($heroVideoParsed['type'] === 'youtube'): ?>
                                <iframe id="adminHeroIframe" src="<?php echo $heroVideoParsed['preview_url']; ?>" class="w-100" style="height: 220px; border: 0;" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope" allowfullscreen></iframe>
                            <?php else: ?>
                                <video id="adminHeroPreview" class="w-100 h-100 object-fit-cover" controls autoplay muted loop playsinline poster="<?php echo $resolvedHeroPoster; ?>">
                                    <source id="adminHeroPreviewSrc" src="<?php echo $heroVideoParsed['src']; ?>" type="video/mp4">
                                </video>
                            <?php endif; ?>
                        </div>

                        <div class="mt-3 pt-2 border-top border-secondary small text-white-50">
                            <div class="text-truncate mb-1"><i class="fas fa-film text-info me-1"></i> <strong>Current Input:</strong> <span id="currentVideoLabel" class="text-white"><?php echo sanitize($heroVideo); ?></span></div>
                            <div class="text-truncate"><i class="fas fa-tag text-success me-1"></i> <strong>Detected Type:</strong> <span id="detectedTypeLabel" class="text-warning small"><?php echo sanitize($heroVideoParsed['provider']); ?></span></div>
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded-4 bg-light border">
                        <span class="small fw-bold text-navy d-block mb-2"><i class="fas fa-shield-alt text-success me-1"></i> Fallback Image Preview</span>
                        <div class="rounded-3 overflow-hidden" style="height: 110px;">
                            <img id="adminPosterPreview" src="<?php echo $resolvedHeroPoster; ?>" 
                                 onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>assets/uploads/2026/08/srku-rkdf-building.jpeg';"
                                 alt="Fallback Poster" class="w-100 h-100 object-fit-cover">
                        </div>
                    </div>
                </div>

                <!-- Inputs -->
                <div class="col-12 col-lg-7">
                    <!-- Video URL/Upload -->
                    <div class="mb-4 p-3 rounded-3 bg-light border">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                            <h6 class="fw-bold text-navy mb-0"><i class="fas fa-film text-danger me-1"></i> 1. Hero Background Video URL</h6>
                            <div class="d-flex gap-1">
                                <span class="badge bg-info text-dark small"><i class="fab fa-vimeo-v me-1"></i> Vimeo</span>
                                <span class="badge bg-danger text-white small"><i class="fab fa-youtube me-1"></i> YouTube</span>
                                <span class="badge bg-secondary text-white small"><i class="fas fa-file-video me-1"></i> MP4 / WebM</span>
                            </div>
                        </div>
                        
                        <!-- Quick Pick Existing Video -->
                        <?php if (!empty($availableVideos)): ?>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-dark mb-1"><i class="fas fa-list text-primary me-1"></i> Quick Select from Server Videos</label>
                            <select id="quickVideoPicker" class="form-select form-select-sm mb-2" onchange="onQuickVideoSelect(this)">
                                <option value="">-- Choose an Existing Campus Video --</option>
                                <?php foreach ($availableVideos as $v): ?>
                                    <option value="<?php echo sanitize($v['path']); ?>" <?php echo ($heroVideo === $v['path'] || $heroVideo === $v['name'] || stripos($heroVideo, $v['name']) !== false) ? 'selected' : ''; ?>>
                                        <?php echo sanitize($v['label']); ?> (<?php echo sanitize($v['size']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small text-muted mb-1">Vimeo Link, YouTube Link, or Video Path</label>
                                <input type="text" id="heroVideoInput" name="hero_video_url" class="form-control form-control-sm" value="<?php echo sanitize($heroVideo); ?>" placeholder="https://vimeo.com/1231542657 or https://youtube.com/watch?v=... or assets/images/hero.mp4" oninput="onVideoInputManual(this.value)">
                                <div class="form-text text-muted" style="font-size: 0.78rem;">
                                    <strong>Supported Formats:</strong>
                                    <ul class="mb-0 ps-3 mt-1 text-secondary">
                                        <li><strong>Vimeo:</strong> <code>https://vimeo.com/1231542657?share=copy</code> or <code>https://vimeo.com/1231542657</code></li>
                                        <li><strong>YouTube:</strong> <code>https://www.youtube.com/watch?v=...</code> or <code>https://youtu.be/...</code></li>
                                        <li><strong>Local MP4:</strong> <code>assets/images/concept2-hero.mp4</code> or upload an MP4 below.</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <label class="form-label small text-muted mb-1">OR Upload New MP4 Video File</label>
                                <input type="file" name="video_file" class="form-control form-control-sm" accept="video/mp4,video/webm">
                            </div>
                        </div>
                    </div>

                    <!-- Fallback Image -->
                    <div class="mb-4 p-3 rounded-3 bg-light border">
                        <h6 class="fw-bold text-navy mb-2"><i class="fas fa-image text-primary me-1"></i> 2. Fallback Poster Image</h6>
                        <div class="row g-2">
                            <div class="col-12 col-md-7">
                                <label class="form-label small text-muted mb-1">Image Relative Path or URL</label>
                                <input type="text" id="heroFallbackInput" name="hero_fallback_image" class="form-control form-control-sm" value="<?php echo sanitize($heroFallback); ?>" oninput="onPosterInputManual(this.value)">
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label small text-muted mb-1">OR Upload Poster</label>
                                <input type="file" name="fallback_img_file" class="form-control form-control-sm" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <!-- Hero Text Overlays -->
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-navy mb-1">Hero Main Title</label>
                            <input type="text" name="hero_title" class="form-control form-control-sm" value="<?php echo sanitize($heroTitle); ?>">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-navy mb-1">Hero Golden Subtitle</label>
                            <input type="text" name="hero_subtitle" class="form-control form-control-sm" value="<?php echo sanitize($heroSubtitle); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy mb-1">Hero Lead Description</label>
                            <textarea name="hero_desc" class="form-control form-control-sm" rows="2"><?php echo sanitize($heroDesc); ?></textarea>
                        </div>
                    </div>

                    <div class="text-end pt-2">
                        <button type="submit" class="btn btn-danger px-4 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i> Save Hero Section
                        </button>
                    </div>
                </div>
            </div>

            <script>
            function onQuickVideoSelect(selectEl) {
                var val = selectEl.value;
                if (!val) return;
                var input = document.getElementById('heroVideoInput');
                input.value = val;
                updateVideoPreview(val);
            }

            function onVideoInputManual(val) {
                updateVideoPreview(val);
            }

            function updateVideoPreview(val) {
                if (!val) return;
                var container = document.getElementById('adminPreviewContainer');
                var statusBadge = document.getElementById('videoStatusBadge');
                var currentLabel = document.getElementById('currentVideoLabel');
                var detectedLabel = document.getElementById('detectedTypeLabel');

                if (currentLabel) currentLabel.textContent = val;

                // Test Vimeo
                var vimeoMatch = val.match(/(?:vimeo\.com\/(?:video\/|channels\/(?:\w+\/)?|groups\/[^\/]+\/videos\/|album\/\d+\/video\/|))(\d+)/i);
                if (vimeoMatch && vimeoMatch[1]) {
                    var vId = vimeoMatch[1];
                    if (statusBadge) statusBadge.innerHTML = '<i class="fab fa-vimeo-v me-1"></i> Vimeo Video';
                    if (detectedLabel) detectedLabel.textContent = 'Vimeo (ID: ' + vId + ')';
                    if (container) {
                        container.innerHTML = '<iframe src="https://player.vimeo.com/video/' + vId + '?autoplay=1&muted=1&loop=1&autopause=0" class="w-100" style="height: 220px; border: 0;" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>';
                    }
                    return;
                }

                // Test YouTube
                var ytMatch = val.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([^"&?\/ ]{11})/i);
                if (ytMatch && ytMatch[1]) {
                    var ytId = ytMatch[1];
                    if (statusBadge) statusBadge.innerHTML = '<i class="fab fa-youtube me-1"></i> YouTube Video';
                    if (detectedLabel) detectedLabel.textContent = 'YouTube (ID: ' + ytId + ')';
                    if (container) {
                        container.innerHTML = '<iframe src="https://www.youtube.com/embed/' + ytId + '?autoplay=1&mute=1&loop=1&controls=1" class="w-100" style="height: 220px; border: 0;" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope" allowfullscreen></iframe>';
                    }
                    return;
                }

                // Local MP4
                if (statusBadge) statusBadge.innerHTML = '<i class="fas fa-file-video me-1"></i> Local Video File';
                if (detectedLabel) detectedLabel.textContent = 'Local MP4 File';
                var baseUrl = '<?php echo BASE_URL; ?>';
                var finalUrl = val;
                if (!val.startsWith('http://') && !val.startsWith('https://')) {
                    var clean = val.replace(/^\/+/, '');
                    if (!clean.startsWith('assets/')) {
                        clean = 'assets/images/' + clean;
                    }
                    finalUrl = baseUrl + clean;
                }
                var poster = document.getElementById('adminPosterPreview') ? document.getElementById('adminPosterPreview').src : '';
                if (container) {
                    container.innerHTML = '<video class="w-100 h-100 object-fit-cover" controls autoplay muted loop playsinline poster="' + poster + '"><source src="' + finalUrl + '" type="video/mp4"></video>';
                }
            }

            function onPosterInputManual(val) {
                if (!val) return;
                var baseUrl = '<?php echo BASE_URL; ?>';
                var finalUrl = (val.startsWith('http://') || val.startsWith('https://')) ? val : baseUrl + val.replace(/^\/+/, '');
                var img = document.getElementById('adminPosterPreview');
                if (img) img.src = finalUrl;
            }
            </script>
        </div>
    <?php endif; ?>

    <!-- TAB 2: WELCOME SECTION -->
    <?php if ($tab === 'welcome'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div class="p-3 rounded-circle bg-danger-subtle text-danger" style="font-size: 1.3rem;">
                    <i class="fas fa-university"></i>
                </div>
                <div>
                    <span class="badge bg-danger text-white px-3 py-1 rounded-pill small fw-bold">Section 2</span>
                    <h4 class="fw-bold text-navy mb-0 mt-1">Homepage Welcome Section (Top Overview)</h4>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-navy mb-1">Section Subtitle / Eyebrow</label>
                            <input type="text" name="welcome_subtitle" class="form-control" value="<?php echo sanitize($welcomeSubtitle); ?>">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-navy mb-1">Main Heading</label>
                            <input type="text" name="welcome_title" class="form-control" value="<?php echo sanitize($welcomeTitle); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy mb-1">Paragraph 1 (Bold Highlight)</label>
                            <textarea name="welcome_body_1" class="form-control" rows="3"><?php echo sanitize($welcomeBody1); ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy mb-1">Paragraph 2 (Historical Context &amp; RKDF Legacy)</label>
                            <textarea name="welcome_body_2" class="form-control" rows="4"><?php echo sanitize($welcomeBody2); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border">
                        <label class="form-label small fw-bold text-navy mb-2"><i class="fas fa-image text-danger me-1"></i> Welcome Campus Image</label>
                        <div class="rounded-3 overflow-hidden mb-2" style="height: 180px;">
                            <img src="<?php echo (strpos($welcomePhoto, 'http') === 0) ? $welcomePhoto : BASE_URL . $welcomePhoto; ?>" 
                                 onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>assets/uploads/2026/08/welcome-srku-campus.jpeg';"
                                 alt="Welcome Image" class="w-100 h-100 object-fit-cover">
                        </div>
                        <input type="text" name="welcome_photo" class="form-control form-control-sm mb-2" value="<?php echo sanitize($welcomePhoto); ?>">
                        <input type="file" name="welcome_photo_file" class="form-control form-control-sm" accept="image/*">
                    </div>
                </div>
            </div>

            <div class="text-end pt-4 mt-3 border-top">
                <button type="submit" class="btn btn-danger px-4 py-2 rounded-pill fw-bold shadow-sm">
                    <i class="fas fa-save me-1"></i> Save Welcome Section
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 3: KEY STATS STRIP -->
    <?php if ($tab === 'stats'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div class="p-3 rounded-circle bg-warning-subtle text-warning" style="font-size: 1.3rem;">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div>
                    <span class="badge bg-warning text-dark px-3 py-1 rounded-pill small fw-bold">Section 3</span>
                    <h4 class="fw-bold text-navy mb-0 mt-1">Homepage Key Stats Strip Numbers</h4>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-award text-warning me-1"></i> Point 1: Year of Excellence</label>
                        <input type="text" name="stat_years" class="form-control text-center fw-bold fs-5 text-warning" value="<?php echo sanitize($statYears); ?>" placeholder="31st">
                        <small class="text-muted">e.g. 31st or 31+</small>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-briefcase text-success me-1"></i> Point 2: Placements</label>
                        <input type="text" name="stat_placements" class="form-control text-center fw-bold fs-5 text-success" value="<?php echo sanitize($statPlacements); ?>" placeholder="35,000+">
                        <small class="text-muted">Total Placements achieved</small>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-user-graduate text-info me-1"></i> Point 3: Alumni</label>
                        <input type="text" name="stat_alumni" class="form-control text-center fw-bold fs-5 text-info" value="<?php echo sanitize($statAlumni); ?>" placeholder="1,10,000+">
                        <small class="text-muted">Global Alumni network</small>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-chalkboard-teacher text-danger me-1"></i> Point 4: Faculty</label>
                        <input type="text" name="stat_faculty" class="form-control text-center fw-bold fs-5 text-danger" value="<?php echo sanitize($statFaculty); ?>" placeholder="1,000+">
                        <small class="text-muted">Expert Faculty members</small>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-handshake text-primary me-1"></i> Point 5: Corporate Recruiters</label>
                        <input type="text" name="recruiting_partners" class="form-control text-center fw-bold fs-5 text-primary" value="<?php echo sanitize($recruitingPartners); ?>" placeholder="300+">
                        <small class="text-muted">Hiring Corporate Partners</small>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold text-navy mb-3"><i class="fas fa-layer-group text-danger me-1"></i> Hero Floating Badges</h5>
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-microscope text-danger me-1"></i> High-Tech Labs (Hero Card)</label>
                        <input type="text" name="total_labs" class="form-control text-center fw-bold fs-5 text-danger" value="<?php echo sanitize($totalLabs); ?>">
                        <small class="text-muted">Floating White Card on Hero</small>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label fw-bold text-navy small mb-1"><i class="fas fa-chart-line text-success me-1"></i> Placement Record (Hero Card)</label>
                        <input type="text" name="placement_record" class="form-control text-center fw-bold fs-5 text-success" value="<?php echo sanitize($placementRecord); ?>">
                        <small class="text-muted">Floating Red Card on Hero</small>
                    </div>
                </div>
            </div>

            <div class="text-end pt-4 mt-3 border-top">
                <button type="submit" class="btn btn-danger px-4 py-2 rounded-pill fw-bold shadow-sm">
                    <i class="fas fa-save me-1"></i> Save Stats Strip
                </button>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 4: CHANCELLOR DESK (HOMEPAGE + FULL PAGE) -->
    <?php if ($tab === 'chancellor'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-danger-subtle text-danger" style="font-size: 1.3rem;">
                        <i class="fas fa-crown text-warning"></i>
                    </div>
                    <div>
                        <span class="badge bg-danger text-white px-3 py-1 rounded-pill small fw-bold">Section 4</span>
                        <h4 class="fw-bold text-navy mb-0 mt-1">Chancellor's Desk (Homepage &amp; Chancellor Message Page)</h4>
                    </div>
                </div>
                <a href="<?php echo BASE_URL; ?>chancellor-message.php" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                    <i class="fas fa-external-link-alt me-1"></i> View Full Chancellor Page
                </a>
            </div>

            <div class="row g-4">
                
                <!-- Left: Photo Uploader & Profile -->
                <div class="col-12 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label small fw-bold text-navy mb-2"><i class="fas fa-portrait text-danger me-1"></i> Chancellor Official Portrait</label>
                        <div class="mx-auto rounded-3 overflow-hidden mb-3 shadow-sm bg-white p-1" style="width: 200px; height: 230px;">
                            <img src="<?php echo (strpos($chancellorPhoto, 'http') === 0) ? $chancellorPhoto : BASE_URL . $chancellorPhoto; ?>" 
                                 onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>assets/uploads/2026/08/chancellor.jpeg';"
                                 alt="Chancellor Photo" class="w-100 h-100 rounded-2" style="object-fit: cover; object-position: top center;">
                        </div>
                        <input type="text" name="chancellor_photo" class="form-control form-control-sm mb-2" value="<?php echo sanitize($chancellorPhoto); ?>">
                        <input type="file" name="chancellor_photo_file" class="form-control form-control-sm" accept="image/*">
                        <small class="text-muted d-block mt-1">Upload high-res portrait (WebP/JPG/PNG).</small>
                    </div>

                    <div class="mt-3 p-3 bg-light rounded-4 border">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-navy mb-1">Chancellor Full Name</label>
                            <input type="text" name="chancellor_name" class="form-control form-control-sm" value="<?php echo sanitize($chancellorName); ?>">
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-navy mb-1">Official Designation</label>
                            <input type="text" name="chancellor_title" class="form-control form-control-sm" value="<?php echo sanitize($chancellorTitle); ?>">
                        </div>
                    </div>
                </div>

                <!-- Right: Homepage Section Content -->
                <div class="col-12 col-lg-8">
                    
                    <!-- 1. Homepage Section Heading -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">Homepage Section Main Title</label>
                        <input type="text" name="chancellor_heading" class="form-control" value="<?php echo sanitize($chancellorHeading); ?>">
                    </div>

                    <!-- 2. Highlight Quote Box -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-quote-left text-danger me-1"></i> Homepage Highlight Box Text (Bold Callout)
                        </label>
                        <textarea name="chancellor_msg" class="form-control" rows="3"><?php echo sanitize($chancellorMsg); ?></textarea>
                        <small class="text-muted">Appears in the bordered highlight card on the homepage.</small>
                    </div>

                    <!-- 3. Main Extended Paragraph -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-paragraph text-primary me-1"></i> Homepage Main Paragraph Body
                        </label>
                        <textarea name="chancellor_msg2" class="form-control" rows="4"><?php echo sanitize($chancellorMsg2); ?></textarea>
                        <small class="text-muted">Appears under the highlight box on the homepage.</small>
                    </div>

                    <!-- 4. Original Hindi Address (मूल संदेश) -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-language text-danger me-1"></i> Original Hindi Message (मूल संदेश - Chancellor's Page)
                        </label>
                        <textarea name="chancellor_msg_hindi" class="form-control" rows="4"><?php echo sanitize($chancellorMsgHindi); ?></textarea>
                        <small class="text-muted">Appears in the &ldquo;Original Address &bull; मूल संदेश&rdquo; card on the Chancellor's Message page.</small>
                    </div>

                    <div class="text-end pt-3 border-top mt-4">
                        <button type="submit" class="btn btn-danger px-4 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i> Save Chancellor Settings
                        </button>
                    </div>

                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 5: VICE CHANCELLOR DESK (HOMEPAGE + FULL PAGE) -->
    <?php if ($tab === 'vc'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-primary-subtle text-primary" style="font-size: 1.3rem;">
                        <i class="fas fa-user-tie text-primary"></i>
                    </div>
                    <div>
                        <span class="badge bg-primary text-white px-3 py-1 rounded-pill small fw-bold">Section 5</span>
                        <h4 class="fw-bold text-navy mb-0 mt-1">Vice Chancellor's Desk (Homepage &amp; VC Message Page)</h4>
                    </div>
                </div>
                <a href="<?php echo BASE_URL; ?>vice-chancellor-message.php" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="fas fa-external-link-alt me-1"></i> View Full VC Page
                </a>
            </div>

            <div class="row g-4">
                
                <!-- Left: Photo Uploader & Profile -->
                <div class="col-12 col-lg-4">
                    <div class="p-3 bg-light rounded-4 border text-center">
                        <label class="form-label small fw-bold text-navy mb-2"><i class="fas fa-portrait text-primary me-1"></i> Vice Chancellor Official Photo</label>
                        <div class="mx-auto rounded-3 overflow-hidden mb-3 shadow-sm bg-white p-1" style="width: 200px; height: 230px;">
                            <?php if (!empty($vcPhoto) && strpos($vcPhoto, 'ruchichaubey') === false): ?>
                                <img src="<?php echo (strpos($vcPhoto, 'http') === 0) ? $vcPhoto : BASE_URL . $vcPhoto; ?>" 
                                     alt="VC Photo" class="w-100 h-100 rounded-2" style="object-fit: cover; object-position: top center;">
                            <?php else: ?>
                                <div class="w-100 h-100 rounded-2 bg-light d-flex flex-column align-items-center justify-content-center text-muted">
                                    <i class="fas fa-user-graduate text-primary mb-2" style="font-size: 3rem;"></i>
                                    <small class="fw-bold text-dark" style="font-size: 0.78rem;">Academic Avatar Active</small>
                                    <span class="text-muted" style="font-size: 0.68rem;">(No photo uploaded)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <input type="text" name="vc_photo" class="form-control form-control-sm mb-2" value="<?php echo sanitize($vcPhoto); ?>" placeholder="Enter photo path or leave empty">
                        <input type="file" name="vc_photo_file" class="form-control form-control-sm" accept="image/*">
                        <small class="text-muted d-block mt-1">Upload portrait image when available (WebP/JPG/PNG).</small>
                    </div>

                    <div class="mt-3 p-3 bg-light rounded-4 border">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-navy mb-1">Vice Chancellor Name</label>
                            <input type="text" name="vc_name" class="form-control form-control-sm" value="<?php echo sanitize($vcName); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-navy mb-1">Official Designation</label>
                            <input type="text" name="vc_title" class="form-control form-control-sm" value="<?php echo sanitize($vcTitle); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-navy mb-1">
                                <i class="fas fa-envelope text-primary me-1"></i> Official Email
                            </label>
                            <input type="text" name="vc_email" class="form-control form-control-sm" value="<?php echo sanitize($vcEmail); ?>" placeholder="vc@srku.edu.in">
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-navy mb-1">
                                <i class="fas fa-check-circle text-primary me-1"></i> Academic Strategic Goals
                            </label>
                            <textarea name="vc_goals" class="form-control form-control-sm" rows="4" placeholder="One goal per line"><?php echo sanitize($vcGoals); ?></textarea>
                            <small class="text-muted" style="font-size:0.75rem;">Enter one goal per line for the left sidebar.</small>
                        </div>
                    </div>
                </div>

                <!-- Right: Section Content -->
                <div class="col-12 col-lg-8">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">VC Section &amp; Page Main Title</label>
                        <input type="text" name="vc_heading" class="form-control" value="<?php echo sanitize($vcHeading); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-handshake text-secondary me-1"></i> Welcome Salutation
                        </label>
                        <input type="text" name="vc_salutation" class="form-control" value="<?php echo sanitize($vcSalutation); ?>" placeholder="Dear Students, Scholars, Faculty Colleagues, and Visitors,">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-quote-left text-primary me-1"></i> Paragraph 1: Welcome &amp; Primary Academic Commitment
                        </label>
                        <textarea name="vc_msg" class="form-control" rows="3"><?php echo sanitize($vcMsg); ?></textarea>
                        <small class="text-muted">Appears in the opening highlight paragraph.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-graduation-cap text-info me-1"></i> Paragraph 2: NEP 2020 &amp; Higher Education Vision
                        </label>
                        <textarea name="vc_msg2" class="form-control" rows="4"><?php echo sanitize($vcMsg2); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-chalkboard-teacher text-success me-1"></i> Paragraph 3: Faculty Mentorship &amp; Research Culture
                        </label>
                        <textarea name="vc_msg3" class="form-control" rows="3"><?php echo sanitize($vcMsg3); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy mb-1">
                            <i class="fas fa-bullhorn text-warning me-1"></i> Paragraph 4: Concluding Call to Learners
                        </label>
                        <textarea name="vc_msg4" class="form-control" rows="3"><?php echo sanitize($vcMsg4); ?></textarea>
                    </div>

                    <div class="text-end pt-3 border-top mt-4">
                        <button type="submit" class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i> Save VC Settings
                        </button>
                    </div>

                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 6: CAMPUS POPUP & NOTIFICATIONS MODAL -->
    <?php if ($tab === 'popup'): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle bg-danger-subtle text-danger" style="font-size: 1.3rem;">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div>
                    <span class="badge bg-danger text-white px-3 py-1 rounded-pill small fw-bold">Section 6</span>
                    <h4 class="fw-bold text-navy mb-0 mt-1">Notices &amp; Latest Updates Popup Manager</h4>
                </div>
            </div>
            <div>
                <?php if ($popupEnabled === '1'): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-3 py-2 rounded-pill fs-6">
                        <i class="fas fa-check-circle me-1"></i> Status: Active on Website
                    </span>
                <?php else: ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-3 py-2 rounded-pill fs-6">
                        <i class="fas fa-eye-slash me-1"></i> Status: Disabled (Hidden)
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left Column: Info & Quick Link to News/Notices -->
            <div class="col-12 col-lg-5">
                <div class="p-4 rounded-4 bg-light border shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="fas fa-bell"></i>
                        </span>
                        <h6 class="fw-bold text-navy mb-0">How This Popup Works</h6>
                    </div>
                    <p class="small text-muted mb-3" style="line-height: 1.65;">
                        Website popup ab sirf <strong>Notices &amp; Latest Updates</strong> list show karta hai (bina extra tabs ke). Jo bhi latest news ya notice aap Admin Panel me add/update karenge, woh automatically date ke hisaab se sabse upar dikhegi.
                    </p>
                    <div class="p-3 rounded-3 bg-white border mb-3">
                        <div class="small fw-bold text-navy mb-1"><i class="fas fa-eye text-danger me-1"></i> Current Header Preview</div>
                        <div class="fw-bold text-dark" id="previewPopupHeaderTitle"><?php echo sanitize($popupHeaderTitle); ?></div>
                        <div class="small text-muted" id="previewPopupHeaderSubtitle"><?php echo sanitize($popupHeaderSubtitle); ?></div>
                        <div class="small text-muted mt-2 pt-2 border-top">
                            <i class="fas fa-clock text-warning me-1"></i> Delay: <strong id="previewDelayText"><?php echo sanitize($popupDelaySec); ?>s</strong>
                        </div>
                    </div>
                    <a href="#popupItemsManagerCard" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold w-100">
                        <i class="fas fa-list-ul me-1"></i> Add / Edit Popup Notices Below
                    </a>
                </div>
            </div>

            <!-- Right Column: Popup Settings Form -->
            <div class="col-12 col-lg-7">
                <!-- 1. Active / Disable Switch -->
                <div class="p-4 mb-4 rounded-4 border <?php echo $popupEnabled === '1' ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger'; ?>">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-navy mb-0" style="font-size: 0.98rem;">
                            <i class="fas fa-power-off me-2 <?php echo $popupEnabled === '1' ? 'text-success' : 'text-danger'; ?>"></i> Popup Status (Enable / Disable)
                        </label>
                        <span class="badge <?php echo $popupEnabled === '1' ? 'bg-success' : 'bg-danger'; ?> px-2.5 py-1">
                            <?php echo $popupEnabled === '1' ? 'Active on Website' : 'Disabled'; ?>
                        </span>
                    </div>
                    <p class="small text-muted mb-3">Control whether the notice popup displays automatically when visitors land on the website.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <label class="px-4 py-2.5 rounded-3 border bg-white d-flex align-items-center gap-2 shadow-xs" for="statusActive" style="cursor: pointer;">
                            <input class="form-check-input m-0" type="radio" name="popup_enabled" id="statusActive" value="1" <?php echo $popupEnabled === '1' ? 'checked' : ''; ?>>
                            <span class="fw-bold text-success small"><i class="fas fa-check-circle me-1"></i> Active (Show on Website)</span>
                        </label>
                        <label class="px-4 py-2.5 rounded-3 border bg-white d-flex align-items-center gap-2 shadow-xs" for="statusDisabled" style="cursor: pointer;">
                            <input class="form-check-input m-0" type="radio" name="popup_enabled" id="statusDisabled" value="0" <?php echo $popupEnabled !== '1' ? 'checked' : ''; ?>>
                            <span class="fw-bold text-danger small"><i class="fas fa-times-circle me-1"></i> Disabled (Hide from Website)</span>
                        </label>
                    </div>
                </div>

                <!-- 2. Modal Settings: Title, Subtitle, Delay -->
                <div class="p-4 mb-3 rounded-4 bg-light border">
                    <h6 class="fw-bold text-navy small mb-3"><i class="fas fa-sliders-h text-secondary me-1"></i> Modal Display &amp; Behavior Settings</h6>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small text-muted mb-1">Modal Header Title</label>
                            <input type="text" name="popup_header_title" class="form-control form-control-sm" value="<?php echo sanitize($popupHeaderTitle); ?>" oninput="document.getElementById('previewPopupHeaderTitle').innerText = this.value || 'Notices & Latest Updates';">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small text-muted mb-1">Modal Header Subtitle</label>
                            <input type="text" name="popup_header_subtitle" class="form-control form-control-sm" value="<?php echo sanitize($popupHeaderSubtitle); ?>" oninput="document.getElementById('previewPopupHeaderSubtitle').innerText = this.value;">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small text-muted mb-1">Popup Delay (Seconds)</label>
                            <input type="number" step="0.1" min="0" max="10" name="popup_delay_sec" class="form-control form-control-sm" value="<?php echo sanitize($popupDelaySec); ?>" oninput="document.getElementById('previewDelayText').innerText = (this.value || '1.2') + 's';">
                        </div>
                        <div class="col-12 col-md-6 d-flex align-items-center pt-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="popup_show_once_day" id="showOnceDayCheck" value="1" <?php echo $popupShowOnceDay === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="showOnceDayCheck">
                                    "Don't show again today" feature
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-end pt-3 border-top mt-4">
                    <button type="submit" class="btn btn-danger px-4 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="fas fa-save me-1"></i> Save Popup Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 7: STUDENT LIFE SECTION & VIDEO SHOWCASE -->
    <?php if ($tab === 'student_life'): ?>
        <?php $slVideoParsed = parseVideoUrl($studentLifeVideoUrl); ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-success-subtle text-success" style="font-size: 1.3rem;">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div>
                        <span class="badge bg-success text-white px-3 py-1 rounded-pill small fw-bold">Section 7</span>
                        <h4 class="fw-bold text-navy mb-0 mt-1">Student Life at SRK — Video &amp; Highlights Section</h4>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?php echo BASE_URL; ?>#student-life-v2" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-external-link-alt me-1"></i> Preview Section
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left: Video Settings -->
                <div class="col-lg-7">
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="fab fa-vimeo-v text-info me-1"></i> Vimeo / YouTube / Local Video URL</h6>
                        <p class="text-muted small mb-2">Paste a Vimeo video URL, YouTube link, or local MP4 path. Plays seamlessly in autoplay loop with controls and edge-to-edge cover.</p>
                        <div class="input-group mb-2">
                            <span class="input-group-text bg-white"><i class="fas fa-link text-muted"></i></span>
                            <input type="text" name="student_life_video_url" id="slVideoInput" class="form-control" 
                                   value="<?php echo sanitize($studentLifeVideoUrl); ?>" 
                                   placeholder="https://vimeo.com/1235294623" oninput="updateSlVideoPreview(this.value)">
                        </div>
                        <div class="d-flex align-items-center justify-content-between small text-muted">
                            <span>Detected: <strong id="slVideoProviderBadge" class="text-primary"><?php echo htmlspecialchars($slVideoParsed['provider']); ?></strong></span>
                            <span>Aspect Ratio: <strong>Cover (1247 / 700)</strong></span>
                        </div>
                    </div>

                    <!-- Video Badge Overlay -->
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-certificate text-warning me-1"></i> Video Floating Badge Overlay</h6>
                        <div class="row g-2">
                            <div class="col-sm-5">
                                <label class="form-label small fw-bold text-muted mb-1">Badge Tag</label>
                                <input type="text" name="student_life_badge_tag" class="form-control form-control-sm" 
                                       value="<?php echo sanitize($studentLifeBadgeTag); ?>" placeholder="Sports Complex">
                            </div>
                            <div class="col-sm-7">
                                <label class="form-label small fw-bold text-muted mb-1">Badge Title</label>
                                <input type="text" name="student_life_badge_title" class="form-control form-control-sm" 
                                       value="<?php echo sanitize($studentLifeBadgeTitle); ?>" placeholder="Campus Sports Arena">
                            </div>
                        </div>
                    </div>

                    <!-- Headings -->
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-heading text-danger me-1"></i> Section Headings &amp; Intro</h6>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1">Eyebrow Tagline</label>
                            <input type="text" name="student_life_eyebrow" class="form-control form-control-sm" 
                                   value="<?php echo sanitize($studentLifeEyebrow); ?>" placeholder="Student Life at SRK">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1">Main Heading (Supports HTML / &lt;em&gt; / &lt;br&gt;)</label>
                            <input type="text" name="student_life_title" class="form-control form-control-sm" 
                                   value="<?php echo htmlspecialchars($studentLifeTitle); ?>" placeholder="Experience <em>an Unmatched University</em><br>Campus Life in Bhopal">
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-muted mb-1">Description Paragraph</label>
                            <textarea name="student_life_desc" class="form-control form-control-sm" rows="3"><?php echo htmlspecialchars($studentLifeDesc); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Right: Live Video Card Preview & Stat Highlights -->
                <div class="col-lg-5">
                    <div class="p-3 bg-white rounded-3 border shadow-xs mb-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-eye text-primary me-1"></i> Live Video Preview</h6>
                        <div id="slVideoPreviewBox" style="position: relative; width: 100%; aspect-ratio: 1247 / 700; border-radius: 12px; overflow: hidden; background: #0b1120;">
                            <?php if ($slVideoParsed['type'] === 'vimeo'): ?>
                                <iframe id="slIframePreview" src="https://player.vimeo.com/video/<?php echo htmlspecialchars($slVideoParsed['id']); ?>?autoplay=1&muted=1&loop=1&autopause=0&controls=1" 
                                        style="position: absolute; top: 50%; left: 50%; width: 100%; height: 100%; transform: translate(-50%, -50%) scale(1.38); border: 0;" allow="autoplay; fullscreen" allowfullscreen></iframe>
                            <?php elseif ($slVideoParsed['type'] === 'youtube'): ?>
                                <iframe id="slIframePreview" src="https://www.youtube.com/embed/<?php echo htmlspecialchars($slVideoParsed['id']); ?>?autoplay=1&mute=1&loop=1" 
                                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" allow="autoplay; fullscreen" allowfullscreen></iframe>
                            <?php else: ?>
                                <div class="text-white d-flex align-items-center justify-content-center h-100 p-3 text-center small">No video configured</div>
                            <?php endif; ?>
                            <div style="position: absolute; top: 10px; left: 10px; background: rgba(11,17,32,0.8); backdrop-filter: blur(6px); color: #fff; padding: 4px 10px; border-radius: 6px; border-left: 2px solid #f59e0b; pointer-events: none; z-index: 2;">
                                <div style="font-size: 0.65rem; color: #f59e0b; font-weight: 700; text-transform: uppercase;">Featured</div>
                                <div style="font-size: 0.8rem; font-weight: bold;"><?php echo htmlspecialchars($studentLifeBadgeTitle); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- 4 Stat Highlights Grid Settings -->
                    <div class="p-3 bg-light rounded-3 border">
                        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-th-large text-navy me-1"></i> 4 Highlight Metric Boxes</h6>
                        <div class="row g-2">
                            <!-- Box 1 -->
                            <div class="col-6">
                                <div class="p-2 bg-white rounded border">
                                    <span class="badge bg-danger-subtle text-danger small mb-1">Box 1 (Maroon)</span>
                                    <input type="text" name="student_life_stat1_num" class="form-control form-control-sm mb-1 fw-bold" value="<?php echo sanitize($studentLifeStat1Num); ?>" placeholder="42+">
                                    <input type="text" name="student_life_stat1_label" class="form-control form-control-sm mb-1" value="<?php echo sanitize($studentLifeStat1Label); ?>" placeholder="Active Clubs">
                                    <input type="text" name="student_life_stat1_icon" class="form-control form-control-sm" value="<?php echo sanitize($studentLifeStat1Icon); ?>" placeholder="fas fa-star">
                                </div>
                            </div>
                            <!-- Box 2 -->
                            <div class="col-6">
                                <div class="p-2 bg-white rounded border">
                                    <span class="badge bg-secondary-subtle text-dark small mb-1">Box 2 (Gray)</span>
                                    <input type="text" name="student_life_stat2_num" class="form-control form-control-sm mb-1 fw-bold" value="<?php echo sanitize($studentLifeStat2Num); ?>" placeholder="120+">
                                    <input type="text" name="student_life_stat2_label" class="form-control form-control-sm mb-1" value="<?php echo sanitize($studentLifeStat2Label); ?>" placeholder="Sports">
                                    <input type="text" name="student_life_stat2_icon" class="form-control form-control-sm" value="<?php echo sanitize($studentLifeStat2Icon); ?>" placeholder="fas fa-trophy">
                                </div>
                            </div>
                            <!-- Box 3 -->
                            <div class="col-6">
                                <div class="p-2 bg-white rounded border">
                                    <span class="badge bg-warning-subtle text-dark small mb-1">Box 3 (Cream)</span>
                                    <input type="text" name="student_life_stat3_num" class="form-control form-control-sm mb-1 fw-bold" value="<?php echo sanitize($studentLifeStat3Num); ?>" placeholder="4,500+">
                                    <input type="text" name="student_life_stat3_label" class="form-control form-control-sm mb-1" value="<?php echo sanitize($studentLifeStat3Label); ?>" placeholder="Hostel Beds">
                                    <input type="text" name="student_life_stat3_icon" class="form-control form-control-sm" value="<?php echo sanitize($studentLifeStat3Icon); ?>" placeholder="fas fa-bed">
                                </div>
                            </div>
                            <!-- Box 4 -->
                            <div class="col-6">
                                <div class="p-2 bg-white rounded border">
                                    <span class="badge bg-danger-subtle text-danger small mb-1">Box 4 (Maroon)</span>
                                    <input type="text" name="student_life_stat4_num" class="form-control form-control-sm mb-1 fw-bold" value="<?php echo sanitize($studentLifeStat4Num); ?>" placeholder="18">
                                    <input type="text" name="student_life_stat4_label" class="form-control form-control-sm mb-1" value="<?php echo sanitize($studentLifeStat4Label); ?>" placeholder="Annual Fests">
                                    <input type="text" name="student_life_stat4_icon" class="form-control form-control-sm" value="<?php echo sanitize($studentLifeStat4Icon); ?>" placeholder="fas fa-music">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end pt-3 border-top mt-4">
                <button type="submit" class="btn btn-danger px-4 py-2 rounded-pill fw-bold shadow-sm">
                    <i class="fas fa-save me-1"></i> Save Student Life Settings
                </button>
            </div>
        </div>

        <script>
        function updateSlVideoPreview(url) {
            const box = document.getElementById('slVideoPreviewBox');
            const badge = document.getElementById('slVideoProviderBadge');
            if (!box || !url) return;
            const vimeoMatch = url.match(/(?:vimeo\.com\/(?:video\/|channels\/(?:\w+\/)?|groups\/[^\/]+\/videos\/|album\/\d+\/video\/|))(\d+)/i);
            const ytMatch = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([^"&?\/ ]{11})/i);
            if (vimeoMatch && vimeoMatch[1]) {
                if (badge) badge.innerText = 'Vimeo (ID: ' + vimeoMatch[1] + ')';
                box.innerHTML = '<iframe src="https://player.vimeo.com/video/' + vimeoMatch[1] + '?autoplay=1&muted=1&loop=1&autopause=0&controls=1" style="position:absolute;top:50%;left:50%;width:100%;height:100%;transform:translate(-50%,-50%) scale(1.38);border:0;" allow="autoplay; fullscreen" allowfullscreen></iframe>';
            } else if (ytMatch && ytMatch[1]) {
                if (badge) badge.innerText = 'YouTube (ID: ' + ytMatch[1] + ')';
                box.innerHTML = '<iframe src="https://www.youtube.com/embed/' + ytMatch[1] + '?autoplay=1&mute=1&loop=1" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allow="autoplay; fullscreen" allowfullscreen></iframe>';
            }
        }
        </script>
    <?php endif; ?>

</form>

<?php if ($tab === 'popup'): ?>
<!-- SEPARATE DYNAMIC POPUP ITEMS MANAGER (Heading, Link, PDF, Image) -->
<div id="popupItemsManagerCard" class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mt-4 mb-5 bg-white">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="p-3 rounded-circle bg-primary-subtle text-primary" style="font-size: 1.2rem;">
                <i class="fas fa-list-check"></i>
            </div>
            <div>
                <span class="badge bg-primary text-white px-3 py-1 rounded-pill small fw-bold">Popup Content</span>
                <h4 class="fw-bold text-navy mb-0 mt-1">Manage Popup Notices (Heading, Link, PDF &amp; Image)</h4>
            </div>
        </div>
        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
            Total Items: <strong><?php echo count($popupItemsList); ?></strong>
        </span>
    </div>

    <!-- Add / Edit Popup Item Form -->
    <form action="manage_homepage.php?tab=popup" method="POST" enctype="multipart/form-data" class="p-4 rounded-4 bg-light border mb-4">
        <?php echo csrfField(); ?>
        <input type="hidden" name="save_popup_item" value="1">
        <input type="hidden" name="popup_item_id" value="<?php echo (int)($editPopupItem['id'] ?? 0); ?>">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-navy mb-0">
                <i class="fas <?php echo $editPopupItem ? 'fa-edit text-warning' : 'fa-plus-circle text-danger'; ?> me-1"></i>
                <?php echo $editPopupItem ? 'Edit Popup Notice #' . (int)$editPopupItem['id'] : 'Add New Popup Notice / Alert'; ?>
            </h6>
            <?php if ($editPopupItem): ?>
                <a href="manage_homepage.php?tab=popup" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-bold text-navy mb-1">Heading / Notice Title <span class="text-danger">*</span></label>
                <input type="text" name="item_title" class="form-control" required placeholder="e.g. Admission Open 2026-27 / Exam Time Table Released" value="<?php echo sanitize($editPopupItem['title'] ?? ''); ?>">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-navy mb-1">Category Badge</label>
                <input type="text" name="item_category" class="form-control" placeholder="Notice / Admission / Exam" value="<?php echo sanitize($editPopupItem['category'] ?? 'Notice'); ?>">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-navy mb-1">Date</label>
                <input type="date" name="item_publish_date" class="form-control" value="<?php echo sanitize($editPopupItem['publish_date'] ?? date('Y-m-d')); ?>">
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label small fw-bold text-navy mb-1">Optional Link URL (External or Page Link)</label>
                <input type="text" name="item_link_url" class="form-control" placeholder="https://... or admission-enquiry.php" value="<?php echo sanitize($editPopupItem['link_url'] ?? ''); ?>">
                <small class="text-muted">Agar link nahi dena ho to khali chhod dein (sirf heading ya PDF/Image bhi chalega).</small>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-bold text-navy mb-1">Upload PDF or Image (Optional)</label>
                <input type="file" name="item_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif">
                <input type="hidden" name="item_file_path" value="<?php echo sanitize($editPopupItem['file_path'] ?? ''); ?>">
                <?php if (!empty($editPopupItem['file_path'])): ?>
                    <small class="text-success d-block mt-1">
                        <i class="fas fa-paperclip me-1"></i> Current file: <code><?php echo sanitize($editPopupItem['file_path']); ?></code>
                    </small>
                <?php else: ?>
                    <small class="text-muted">PDF, JPG, PNG, WEBP, GIF allowed.</small>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-navy mb-1">Status</label>
                <select name="item_status" class="form-select">
                    <option value="active" <?php echo (($editPopupItem['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active (Show in Popup)</option>
                    <option value="inactive" <?php echo (($editPopupItem['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex align-items-end pb-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="item_is_new" id="itemIsNewCheck" value="1" <?php echo (($editPopupItem['is_new'] ?? 1) == 1) ? 'checked' : ''; ?>>
                    <label class="form-check-label small fw-semibold" for="itemIsNewCheck">Show "NEW" Badge</label>
                </div>
            </div>
            <div class="col-12 col-md-4 text-md-end d-flex align-items-end justify-content-md-end">
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                    <i class="fas <?php echo $editPopupItem ? 'fa-save' : 'fa-plus'; ?> me-1"></i>
                    <?php echo $editPopupItem ? 'Update Popup Item' : 'Add to Popup'; ?>
                </button>
            </div>
        </div>
    </form>

    <!-- Popup Items Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Heading &amp; Attachment</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($popupItemsList)): ?>
                    <?php foreach ($popupItemsList as $pi): 
                        $fPath = $pi['file_path'] ?? '';
                        $isImg = preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $fPath);
                        $isPdf = preg_match('/\.pdf$/i', $fPath);
                    ?>
                    <tr>
                        <td class="text-nowrap small text-muted">
                            <?php echo !empty($pi['publish_date']) ? date('d M Y', strtotime($pi['publish_date'])) : '-'; ?>
                        </td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?php echo sanitize($pi['title']); ?>
                                <?php if (!empty($pi['is_new'])): ?>
                                    <span class="badge bg-danger ms-1" style="font-size:0.65rem;">NEW</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted d-flex flex-wrap gap-2 mt-1">
                                <?php if (!empty($pi['link_url'])): 
                                    $rawL = trim($pi['link_url']);
                                    $fullL = preg_match('/^https?:\/\//i', $rawL) ? $rawL : (BASE_URL . ltrim($rawL, '/'));
                                ?>
                                    <a href="<?php echo sanitize($fullL); ?>" target="_blank" class="text-decoration-none"><i class="fas fa-link text-primary me-1"></i>Link</a>
                                <?php endif; ?>
                                <?php if ($isPdf): ?>
                                    <a href="<?php echo BASE_URL . ltrim($fPath, '/'); ?>" target="_blank" class="text-decoration-none text-danger"><i class="fas fa-file-pdf me-1"></i>PDF Attached</a>
                                <?php elseif ($isImg): ?>
                                    <a href="<?php echo BASE_URL . ltrim($fPath, '/'); ?>" target="_blank" class="text-decoration-none text-success"><i class="fas fa-image me-1"></i>Image Attached</a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?php echo sanitize($pi['category']); ?></span></td>
                        <td>
                            <span class="badge <?php echo $pi['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo ucfirst($pi['status']); ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="action-btn-group">
                                <a href="manage_homepage.php?tab=popup&edit_item=<?php echo (int)$pi['id']; ?>#popupItemsManagerCard" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="manage_homepage.php?tab=popup&action=toggle&id=<?php echo (int)$pi['id']; ?>" class="btn btn-sm btn-outline-warning" title="Toggle Active/Inactive">
                                    <i class="fas fa-power-off"></i>
                                </a>
                                <a href="manage_homepage.php?tab=popup&action=delete&id=<?php echo (int)$pi['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this popup item?');" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No popup items yet. Add one above!</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>

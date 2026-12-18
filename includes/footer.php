<?php
$footerAddress = getSetting('footer_address', getSetting('address', 'NH-12 Hoshangabad Road, Misrod, Bhopal, MP - 462026'));
$helpline = getSetting('footer_phone', getSetting('helpline', '0755 - 4911204'));
$email = getSetting('footer_email', getSetting('email', 'exam@srku.edu.in'));
$fbUrl = getSetting('facebook_url', '#');
$instaUrl = getSetting('instagram_url', '#');
$ytUrl = getSetting('youtube_url', '#');
$liUrl = getSetting('linkedin_url', '#');

$footerHeading = getSetting('footer_about_heading', 'Sarvepalli Radhakrishnan University');
$footerAbout = getSetting('footer_about_text', 'SRK University Bhopal is a premier educational ecosystem delivering world-class technical, medical, management, agricultural, and scientific education with state-of-the-art infrastructure and 94% placement record.');
$footerUgc = getSetting('footer_ugc_text', 'Recognized under Section 2(f) of UGC Act 1956');
$footerCopyright = getSetting('footer_copyright_text', '© ' . date('Y') . ' Sarvepalli Radhakrishnan University (SRKU), Bhopal. All Rights Reserved.');
$footerCustomScripts = getSetting('footer_custom_scripts', '');

$enableWhatsapp = getSetting('enable_whatsapp_float', '1');
$whatsappNumber = getSetting('whatsapp_float_number', '917554911204');
$whatsappMsg = getSetting('whatsapp_float_msg', 'Hello SRKU, I am interested in Admission Details.');
$enableEnquiryTab = getSetting('enable_enquiry_tab', '1');
$enquiryTabText = getSetting('enquiry_tab_text', 'Admissions 2026-27');
$enquiryTabLink = getSetting('enquiry_tab_link', '#apply');
$enableBackToTop = getSetting('enable_back_to_top', '1');
?>
<!-- ═══════════════════════════════════════════════════════
     FOOTER SECTION (Bootstrap 5.3 Responsive Grid)
═══════════════════════════════════════════════════════ -->
<footer class="srku-footer pt-5">
    <div class="container-xl pb-4">
        <div class="row g-4">
            
            <!-- Col 1: About & University Logo -->
            <div class="col-12 col-md-6 col-lg-3 footer-col">
                <div class="footer-brand mb-3">
                    <?php
                    $footerLogo = getSetting('header_logo_url', 'assets/images/srku-header-logo.png');
                    $footerLogoSrc = (strpos($footerLogo, 'http') === 0) ? $footerLogo : BASE_URL . ltrim($footerLogo, '/');
                    $footerLogoFs = realpath(__DIR__ . '/../' . ltrim($footerLogo, '/'));
                    $footerLogoVer = ($footerLogoFs && file_exists($footerLogoFs)) ? filemtime($footerLogoFs) : time();
                    ?>
                    <a href="<?php echo BASE_URL; ?>" class="d-inline-block bg-white p-2 px-3 rounded-3 shadow-sm" title="Sarvepalli Radhakrishnan University, Bhopal">
                        <img src="<?php echo sanitize($footerLogoSrc); ?>?v=<?php echo $footerLogoVer; ?>" 
                             onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>assets/images/srku-header-logo.png';" 
                             alt="Sarvepalli Radhakrishnan University, Bhopal" 
                             class="img-fluid" 
                             style="max-height: 46px; width: auto; display: block;">
                    </a>
                </div>
                <h5 class="fw-bold text-white mb-2" style="font-size: 1.05rem;"><?php echo sanitize($footerHeading); ?></h5>
                <div class="mb-3 text-light-50" style="line-height:1.65; font-size: 0.88rem;">
                    <?php echo $footerAbout; ?>
                </div>
                <div class="footer-social d-flex gap-2">
                    <a href="<?php echo sanitize($fbUrl); ?>" target="_blank" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?php echo sanitize($instaUrl); ?>" target="_blank" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="<?php echo sanitize($ytUrl); ?>" target="_blank" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="<?php echo sanitize($liUrl); ?>" target="_blank" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>

            <!-- Col 2: Quick Links -->
            <div class="col-12 col-sm-6 col-lg-2 footer-col">
                <h5 class="fw-bold text-white mb-3">Quick Links</h5>
                <ul class="list-unstyled mb-0 d-flex flex-column">
                    <?php
                    $fQuickLinks = getFooterQuickLinks();
                    foreach ($fQuickLinks as $fql):
                        $fqlUrl = $fql['url'] ?? '';
                        if ($fqlUrl !== '' && strpos($fqlUrl, 'http') !== 0 && strpos($fqlUrl, 'mailto:') !== 0 && strpos($fqlUrl, 'tel:') !== 0 && strpos($fqlUrl, '#') !== 0) {
                            $fqlUrl = BASE_URL . ltrim($fqlUrl, '/');
                        }
                        $fqlTarget = !empty($fql['target']) ? $fql['target'] : '_self';
                    ?>
                    <li><a href="<?php echo sanitize($fqlUrl); ?>" target="<?php echo sanitize($fqlTarget); ?>"><i class="fas fa-angle-right me-1 text-warning"></i> <?php echo sanitize($fql['label'] ?? ''); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 3: Constituent Units (Top 10) -->
            <div class="col-12 col-sm-6 col-lg-2 footer-col">
                <h5 class="fw-bold text-white mb-3">Constituent Units</h5>
                <ul class="list-unstyled mb-0 d-flex flex-column">
                    <?php
                    $fUnitsLinks = getFooterUnitsLinks();
                    foreach ($fUnitsLinks as $ful):
                        $fulUrl = $ful['url'] ?? '';
                        if ($fulUrl !== '' && strpos($fulUrl, 'http') !== 0 && strpos($fulUrl, 'mailto:') !== 0 && strpos($fulUrl, 'tel:') !== 0 && strpos($fulUrl, '#') !== 0) {
                            $fulUrl = BASE_URL . ltrim($fulUrl, '/');
                        }
                        $fulTarget = !empty($ful['target']) ? $ful['target'] : ((strpos($fulUrl, 'http') === 0) ? '_blank' : '_self');
                        $isHighlight = !empty($ful['highlight']) || (strpos($ful['label'] ?? '', 'View All') !== false);
                    ?>
                    <li <?php echo $isHighlight ? 'class="pt-1"' : ''; ?>>
                        <a href="<?php echo sanitize($fulUrl); ?>" target="<?php echo sanitize($fulTarget); ?>" <?php echo $isHighlight ? 'class="text-warning fw-bold"' : ''; ?>>
                            <i class="<?php echo $isHighlight ? 'fas fa-arrow-circle-right' : 'fas fa-angle-right'; ?> me-1 text-warning"></i> <?php echo sanitize($ful['label'] ?? ''); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 4: Contact Info -->
            <div class="col-12 col-md-6 col-lg-2 footer-col">
                <h5 class="fw-bold text-white mb-3">Contact Info</h5>
                <div class="footer-contact-block text-light-50 small" style="line-height: 1.75; font-size: 0.85rem;">
                    <div class="mb-1"><i class="fas fa-map-marker-alt text-warning me-1"></i> NH-12, Hoshangabad Rd,</div>
                    <div>Jatkhedi, Misrod, Bhopal,</div>
                    <div class="mb-2">Madhya Pradesh 462026</div>
                    <div class="mb-1"><i class="fas fa-phone-alt text-warning me-1"></i> <a href="tel:07554700983" class="text-light-50 text-decoration-none hover-gold">0755 - 4700983</a></div>
                    <div class="mb-2"><i class="fas fa-mobile-alt text-warning me-1"></i> <a href="tel:7024144981" class="text-light-50 text-decoration-none hover-gold">+91 7024144981</a></div>
                    <div><i class="fas fa-envelope text-warning me-1"></i> <a href="mailto:info@srku.edu.in" class="text-warning text-decoration-none hover-gold">info@srku.edu.in</a></div>
                </div>
            </div>

            <!-- Col 5: Important No. & Mail ID -->
            <div class="col-12 col-md-6 col-lg-3 footer-col">
                <h5 class="fw-bold text-white mb-3">Important No.</h5>
                <div class="footer-contact-block text-light-50 small" style="line-height: 1.75; font-size: 0.85rem;">
                    <div class="mb-1">Exam Helpline: <a href="tel:07554911204" class="text-light-50 text-decoration-none hover-gold fw-semibold">0755 - 4911204</a></div>
                    <div class="mb-1">Academic Helpline: <a href="tel:07554700982" class="text-light-50 text-decoration-none hover-gold fw-semibold">0755 - 4700982</a></div>
                    <div class="mb-3">Admission Helpline: <a href="tel:7024144981" class="text-light-50 text-decoration-none hover-gold fw-semibold">+91 7024144981</a></div>
                    
                    <h6 class="text-white fw-bold mb-2" style="font-size: 0.85rem; letter-spacing: 0.5px;">Important Mail ID</h6>
                    <div class="mb-1">Verification: <a href="mailto:exam@srku.edu.in" class="text-warning text-decoration-none hover-gold">exam@srku.edu.in</a></div>
                    <div class="mb-1">Registrar: <a href="mailto:registrar@srku.edu.in" class="text-warning text-decoration-none hover-gold">registrar@srku.edu.in</a></div>
                    <div>VC Office: <a href="mailto:vc@srku.edu.in" class="text-warning text-decoration-none hover-gold">vc@srku.edu.in</a></div>
                </div>
            </div>

        </div>
    </div>

    <!-- Copyright Bar -->
    <div class="footer-bottom py-3">
        <div class="container-xl">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center text-md-start">
                <p class="mb-0 text-white-50 small">
                    <?php echo sanitize($footerCopyright); ?>
                </p>
                <p class="mb-0 text-white-50 small">
                    Designed &amp; Developed by <a href="https://wecrescent.com/" target="_blank" rel="noopener noreferrer" class="text-warning text-decoration-none fw-semibold">Crescent Digital Solutions</a>
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- ═══════ FLOATING INTERACTIVE WIDGETS ═══════ -->
<!-- Modern Slide-Out Quick Action Side Bar (Right Edge) -->
<div class="srku-side-actions" role="region" aria-label="Quick Actions">
    <!-- 0. Creative Events & Latest Notifications Popup -->
    <button type="button" class="side-action-tab tab-events" data-bs-toggle="modal" data-bs-target="#campusEventsNotificationsModal" title="Campus Events & Latest Notifications" aria-label="Events and Notifications">
        <span class="tab-icon"><i class="fas fa-bullhorn"></i></span>
        <span class="tab-label">Events &amp; Alerts</span>
    </button>

    <!-- 1. Admission / Apply Online -->
    <button type="button" class="side-action-tab tab-admission" data-bs-toggle="modal" data-bs-target="#quickAdmissionModal" title="Online Admission Form 2026-27" aria-label="Admissions 2026">
        <span class="tab-icon"><i class="fas fa-file-signature"></i></span>
        <span class="tab-label">Admissions 2026</span>
    </button>
    
    <!-- 2. Grievance Redressal -->
    <button type="button" class="side-action-tab tab-grievance" data-bs-toggle="modal" data-bs-target="#quickGrievanceModal" title="Student Grievance &amp; Complaint Cell" aria-label="Grievance Cell">
        <span class="tab-icon"><i class="fas fa-balance-scale"></i></span>
        <span class="tab-label">Grievance Cell</span>
    </button>

    <!-- 3. Direct Phone Helpline Call -->
    <a href="tel:7024144981" class="side-action-tab tab-call" title="Call Direct Helpline: 7024144981" aria-label="Helpline Call">
        <span class="tab-icon"><i class="fas fa-phone-alt"></i></span>
        <span class="tab-label">7024144981</span>
    </a>

    <!-- 4. Contact Us Desk -->
    <a href="<?php echo BASE_URL; ?>contact.php" class="side-action-tab tab-contact" title="Campus Contact &amp; Enquiry Desk" aria-label="Contact Desk">
        <span class="tab-icon"><i class="fas fa-envelope-open-text"></i></span>
        <span class="tab-label">Enquiry Desk</span>
    </a>
</div>

<?php if ($enableWhatsapp === '1'): ?>
    <!-- WhatsApp Direct Helpline Bubble (Bottom Left) -->
    <a href="https://api.whatsapp.com/send?phone=<?php echo preg_replace('/[^0-9]/', '', $whatsappNumber); ?>&text=<?php echo urlencode($whatsappMsg); ?>" target="_blank" class="whatsapp-float-btn" title="Chat on WhatsApp" aria-label="WhatsApp Helpline">
        <i class="fab fa-whatsapp"></i>
    </a>
<?php endif; ?>

<?php if ($enableBackToTop === '1'): ?>
    <!-- Back To Top Rocket Button (Bottom Right) -->
    <a href="#" id="backToTopBtn" class="back-to-top-btn" title="Back to top" aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </a>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     MODAL 1: QUICK ADMISSION POPUP
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="quickAdmissionModal" tabindex="-1" aria-labelledby="quickAdmissionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header bg-maroon text-white p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center p-2" style="width:46px; height:46px;">
                        <i class="fas fa-file-signature fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="quickAdmissionModalLabel">Online Admission Enquiry 2026-27</h5>
                        <small class="text-white-50">Sarvepalli Radhakrishnan University, Bhopal</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-4 p-md-5 bg-light">
                <div id="admissionAlertBox" style="display:none;"></div>

                <form id="quickAdmissionForm" method="POST">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="submit_admission">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Full Name *</label>
                            <input type="text" name="name" class="form-control py-2" placeholder="Candidate's full name" required minlength="2" maxlength="80" pattern="^[A-Za-z\s\.\']{2,80}$" title="Name must contain only alphabets and spaces." autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Father's Name</label>
                            <input type="text" name="father_name" class="form-control py-2" placeholder="Father's / Guardian's name" maxlength="80" pattern="^[A-Za-z\s\.\']{2,80}$" title="Father's Name must contain only alphabets and spaces." autocomplete="off">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">WhatsApp Mobile *</label>
                            <input type="tel" name="phone" class="form-control py-2" placeholder="10-digit mobile number" pattern="[6-9][0-9]{9}" minlength="10" maxlength="10" inputmode="numeric" title="Please enter a valid 10-digit mobile number starting with 6, 7, 8 or 9." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Email Address *</label>
                            <input type="email" name="email" class="form-control py-2" placeholder="yourname@gmail.com" pattern="[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$" title="Please enter a valid email address (e.g. name@domain.com)." required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1">Course of Interest *</label>
                        <select name="course" class="form-select py-2" required>
                            <option value="">-- Select Course (90+ Programs) --</option>
                            <?php 
                            $footerCourses = function_exists('getCourses') ? getCourses() : [];
                            if (!empty($footerCourses)):
                                $fLevels = ['UG' => 'Undergraduate (UG)', 'PG' => 'Postgraduate (PG)', 'Diploma' => 'Diploma & Certificate', 'Doctorate' => 'Ph.D. & Research'];
                                foreach ($fLevels as $flKey => $flLabel):
                                    $fFilt = array_filter($footerCourses, fn($c) => stripos((string)($c['level'] ?? ''), $flKey) !== false || stripos((string)($c['degree_level'] ?? ''), $flKey) !== false);
                                    if (!empty($fFilt)):
                            ?>
                                        <optgroup label="<?php echo $flLabel; ?>">
                                            <?php foreach ($fFilt as $fc): ?>
                                                <option value="<?php echo sanitize($fc['course_name']); ?>"><?php echo sanitize($fc['course_name']); ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                            <?php 
                                    endif;
                                endforeach;
                            else:
                            ?>
                                <option>B.Tech Computer Science &amp; Engineering</option>
                                <option>Bachelor of Pharmacy (B.Pharm)</option>
                                <option>MBA — Master of Business Administration</option>
                                <option>B.Sc. Nursing</option>
                                <option>B.Sc. (Hons) Agriculture</option>
                                <option>BPT — Bachelor of Physiotherapy</option>
                                <option>LL.B — Bachelor of Laws</option>
                            <?php endif; ?>
                            <option value="Other Programme">Other University Programme</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">City</label>
                            <input type="text" name="city" class="form-control py-2" placeholder="e.g. Bhopal, Indore" maxlength="60" pattern="^[A-Za-z\s\.\-]{2,60}$" title="City name must contain only alphabets and spaces.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">State</label>
                            <input type="text" name="state" class="form-control py-2" placeholder="e.g. Madhya Pradesh" maxlength="60" pattern="^[A-Za-z\s\.\-]{2,60}$" title="State name must contain only alphabets and spaces.">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1">Any Query / Note (Optional)</label>
                        <textarea name="message" class="form-control py-2" rows="2" placeholder="Ask about fees, hostel, scholarships, or counseling..."></textarea>
                    </div>

                    <?php echo recaptchaField('mb-3'); ?>

                    <button type="submit" id="btnSubmitAdmission" class="btn btn-srku w-100 py-3 fw-bold text-white shadow d-flex align-items-center justify-content-center gap-2" style="font-size:1rem;">
                        <i class="fas fa-paper-plane"></i> <span>Submit Admission Enquiry</span>
                    </button>
                </form>
            </div>
            
            <div class="modal-footer bg-white p-3 d-flex justify-content-between align-items-center">
                <small class="text-muted"><i class="fas fa-phone-alt text-danger me-1"></i> Helpline: 0755-4700983, 7024144981</small>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     MODAL 2: QUICK GRIEVANCE REDRESSAL POPUP
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="quickGrievanceModal" tabindex="-1" aria-labelledby="quickGrievanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header bg-navy text-white p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center p-2" style="width:46px; height:46px;">
                        <i class="fas fa-balance-scale fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="quickGrievanceModalLabel">Student Grievance &amp; Complaint Redressal</h5>
                        <small class="text-white-50">Confidential Redressal Cell &bull; SRK University</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-4 p-md-5 bg-light">
                <div id="grievanceAlertBox" style="display:none;"></div>

                <form id="quickGrievanceForm" method="POST">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="submit_grievance">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Your Full Name *</label>
                            <input type="text" name="name" class="form-control py-2" placeholder="Enter student full name" required minlength="2" maxlength="80" pattern="^[A-Za-z\s\.\']{2,80}$" title="Name must contain only alphabets and spaces." autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Father's Name</label>
                            <input type="text" name="father_name" class="form-control py-2" placeholder="Father's name" maxlength="80" pattern="^[A-Za-z\s\.\']{2,80}$" title="Father's Name must contain only alphabets and spaces." autocomplete="off">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Enrollment Number</label>
                            <input type="text" name="enrollment_number" class="form-control py-2" placeholder="e.g. SRKU2024CS101" maxlength="40">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Mobile Number *</label>
                            <input type="tel" name="phone" class="form-control py-2" placeholder="10-digit mobile number" pattern="[6-9][0-9]{9}" minlength="10" maxlength="10" inputmode="numeric" title="Please enter a valid 10-digit mobile number starting with 6, 7, 8 or 9." required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Email ID *</label>
                            <input type="email" name="email" class="form-control py-2" placeholder="yourname@gmail.com" pattern="[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$" title="Please enter a valid email address." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Institute / College Name</label>
                            <input type="text" name="institute_name" class="form-control py-2" placeholder="e.g. RKDF IST / College of Pharmacy" maxlength="100">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Course &amp; Semester</label>
                            <input type="text" name="course_name" class="form-control py-2" placeholder="e.g. B.Tech CSE (4th Sem)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small mb-1">Type of Grievance *</label>
                            <select name="complaint_type" class="form-select py-2" required>
                                <option value="">-- Select Grievance Category --</option>
                                <option value="Academic">Academic &amp; Class Queries</option>
                                <option value="Examination">Examination &amp; Results</option>
                                <option value="Administrative">Administrative &amp; Office</option>
                                <option value="Hostel & Accommodation">Hostel &amp; Mess Accommodation</option>
                                <option value="Fee & Finance">Fee &amp; Accounts</option>
                                <option value="Faculty / Staff Behaviour">Faculty / Staff Support</option>
                                <option value="Infrastructure & Facilities">Infrastructure &amp; Labs</option>
                                <option value="Anti-Ragging">Anti-Ragging / Security</option>
                                <option value="Other">Other Issues</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1">Detailed Description of Grievance *</label>
                        <textarea name="complaint_details" class="form-control py-2" rows="4" placeholder="Please describe the issue with relevant context..." minlength="10" required></textarea>
                    </div>

                    <?php echo recaptchaField('mb-3'); ?>

                    <button type="submit" id="btnSubmitGrievance" class="btn btn-dark w-100 py-3 fw-bold text-white shadow d-flex align-items-center justify-content-center gap-2" style="background:#0f172a; border-color:#0f172a; font-size:1rem;">
                        <i class="fas fa-shield-alt"></i> <span>Submit Grievance Securely</span>
                    </button>
                </form>
            </div>
            
            <div class="modal-footer bg-white p-3 d-flex justify-content-between align-items-center">
                <small class="text-muted"><i class="fas fa-lock text-success me-1"></i> Strictly confidential redressal as per UGC norms.</small>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     MODAL: MOBILE QUICK PORTALS & STUDENT LOGIN
═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="mobileQuickPortalsModal" tabindex="-1" aria-labelledby="mobileQuickPortalsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 shadow-lg overflow-hidden" style="border:2px solid #7a0b0d;">
            <div class="modal-header text-white border-0 py-3 px-4" style="background:linear-gradient(135deg, #7a0b0d 0%, #5c0809 100%);">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0" id="mobileQuickPortalsLabel">
                    <i class="fas fa-th" style="color:#e5a93b;"></i>
                    <span>Quick Portals &amp; Links</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-sm-4" style="background:#f8f9fc;">
                <?php
                $mobErpLinks = function_exists('getErpLinks') ? getErpLinks() : [];
                $mobTopLinks = function_exists('getTopbarLinks') ? getTopbarLinks() : [];
                $mobWebmail = function_exists('getSetting') ? getSetting('header_topbar_webmail_link', 'http://email.godaddy.com/') : 'http://email.godaddy.com/';
                $mobResolve = function ($rawUrl) {
                    $u = trim((string)$rawUrl);
                    if ($u !== '' && strpos($u, 'http') !== 0 && strpos($u, 'mailto:') !== 0 && strpos($u, 'tel:') !== 0 && strpos($u, '#') !== 0) {
                        $u = BASE_URL . ltrim($u, '/');
                    }
                    return $u;
                };
                ?>
                <div class="fw-bold small text-uppercase mb-2 d-flex align-items-center gap-2" style="color:#7a0b0d; letter-spacing:0.6px; font-size:0.76rem;">
                    <i class="fas fa-graduation-cap" style="color:#e5a93b;"></i>
                    <span>Student &amp; Staff Logins</span>
                </div>
                <div class="d-flex flex-column gap-2 mb-4">
                    <?php foreach ($mobErpLinks as $erp):
                        $eUrl = $mobResolve($erp['url'] ?? '');
                        $eTarget = !empty($erp['target']) ? $erp['target'] : '_blank';
                        $eIcon = !empty($erp['icon']) ? $erp['icon'] : 'fas fa-user-shield';
                    ?>
                    <a href="<?php echo sanitize($eUrl); ?>" target="<?php echo sanitize($eTarget); ?>" class="d-flex align-items-center justify-content-between px-3 py-2 rounded-3 text-decoration-none fw-semibold small bg-white shadow-sm" style="color:#0e1f45; border:1px solid #e2e8f0;">
                        <span class="d-flex align-items-center gap-2">
                            <i class="<?php echo sanitize($eIcon); ?>" style="color:#7a0b0d; width:18px; text-align:center;"></i>
                            <span><?php echo sanitize($erp['label'] ?? ''); ?></span>
                        </span>
                        <i class="fas fa-chevron-right text-muted" style="font-size:0.7rem;"></i>
                    </a>
                    <?php endforeach; ?>
                    <a href="<?php echo sanitize($mobWebmail); ?>" target="_blank" class="d-flex align-items-center justify-content-between px-3 py-2 rounded-3 text-decoration-none fw-semibold small bg-white shadow-sm" style="color:#0e1f45; border:1px solid #e2e8f0;">
                        <span class="d-flex align-items-center gap-2">
                            <i class="fas fa-envelope-open-text" style="color:#7a0b0d; width:18px; text-align:center;"></i>
                            <span>Official Web Mail</span>
                        </span>
                        <i class="fas fa-chevron-right text-muted" style="font-size:0.7rem;"></i>
                    </a>
                </div>

                <div class="fw-bold small text-uppercase mb-2 d-flex align-items-center gap-2" style="color:#7a0b0d; letter-spacing:0.6px; font-size:0.76rem;">
                    <i class="fas fa-university" style="color:#e5a93b;"></i>
                    <span>Quick University Services</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($mobTopLinks as $tbl):
                        $tbUrl = $mobResolve($tbl['url'] ?? '');
                        $tbTarget = !empty($tbl['target']) ? $tbl['target'] : '_self';
                        $tbIcon = !empty($tbl['icon']) ? $tbl['icon'] : 'fas fa-link';
                    ?>
                    <a href="<?php echo sanitize($tbUrl); ?>" target="<?php echo sanitize($tbTarget); ?>" class="d-flex align-items-center justify-content-between px-3 py-2 rounded-3 text-decoration-none fw-semibold small bg-white shadow-sm" style="color:#0e1f45; border:1px solid #e2e8f0;">
                        <span class="d-flex align-items-center gap-2">
                            <i class="<?php echo sanitize($tbIcon); ?>" style="color:#7a0b0d; width:18px; text-align:center;"></i>
                            <span><?php echo sanitize($tbl['label'] ?? ''); ?></span>
                        </span>
                        <i class="fas fa-chevron-right text-muted" style="font-size:0.7rem;"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <small class="text-muted"><i class="fas fa-university me-1" style="color:#7a0b0d;"></i> SRK University, Bhopal</small>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: CREATIVE CAMPUS EVENTS & LATEST NOTIFICATIONS POPUP -->
<?php require_once __DIR__ . '/popup_notifications_events.php'; ?>

<!-- Bootstrap 5.3 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/main.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/main.js') ?: time(); ?>"></script>

<!-- AJAX Form Handlers for Instant Sticky Popups -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Global client-side anti-link, anti-HTML/code & SQLi validation for all public POST forms
    const urlPattern = /\b(?:https?:\/\/|ftp:\/\/|www\.)\S+|(?<![@.])\b[a-z0-9-]+\.(?:com|net|org|in|info|biz|ru|xyz|top|click|link|io|co|uk|edu|gov)\b(?:\/\S*)?/i;
    const codePattern = /<[^>]*>|<\?php|\?>|\b(?:union\s+(?:all\s+)?select|select\s+.+\s+from|insert\s+into|update\s+.+\s+set|delete\s+from|drop\s+table|alter\s+table|truncate\s+table|information_schema|sleep\s*\(|benchmark\s*\(|exec\s*\(|eval\s*\(|javascript\s*:|vbscript\s*:|on(?:error|load|click|mouseover|focus)\s*=)\b/i;

    document.addEventListener('input', function(e) {
        if (e.target && typeof e.target.setCustomValidity === 'function') {
            e.target.setCustomValidity('');
        }
    });

    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'POST') return;

        const fields = form.querySelectorAll('input[type="text"], input:not([type]), textarea');
        for (let i = 0; i < fields.length; i++) {
            const el = fields[i];
            if (el.disabled || el.readOnly || el.name === 'g-recaptcha-response') continue;
            const val = (el.value || '').trim();
            if (!val) continue;

            if (codePattern.test(val)) {
                e.preventDefault();
                e.stopImmediatePropagation();
                el.setCustomValidity('HTML tags, scripts, or SQL keywords are not allowed in this field.');
                el.reportValidity();
                el.focus();
                return;
            }
            if (urlPattern.test(val)) {
                e.preventDefault();
                e.stopImmediatePropagation();
                el.setCustomValidity('Website links or URLs are not allowed in this field.');
                el.reportValidity();
                el.focus();
                return;
            }
        }
    }, true);

    function checkFormRecaptcha(form, alertBox) {
        const rc = form.querySelector('.g-recaptcha');
        if (rc && typeof grecaptcha !== 'undefined' && rc.dataset.recaptchaWidgetId !== undefined) {
            if (!grecaptcha.getResponse(rc.dataset.recaptchaWidgetId)) {
                alertBox.style.display = 'block';
                alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3';
                alertBox.innerHTML = '<i class="fas fa-exclamation-circle fa-lg"></i> <div>Please complete the "I\'m not a robot" reCAPTCHA verification.</div>';
                return false;
            }
        }
        return true;
    }

    function resetFormRecaptcha(form) {
        const rc = form.querySelector('.g-recaptcha');
        if (rc && typeof grecaptcha !== 'undefined' && rc.dataset.recaptchaWidgetId !== undefined) {
            grecaptcha.reset(rc.dataset.recaptchaWidgetId);
        }
    }

    // 1. Admission Form AJAX
    const admForm = document.getElementById('quickAdmissionForm');
    if (admForm) {
        admForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitAdmission');
            const alertBox = document.getElementById('admissionAlertBox');
            if (!checkFormRecaptcha(admForm, alertBox)) return;
            const origHtml = btn.innerHTML;
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Submitting...';
            alertBox.style.display = 'none';

            const formData = new FormData(admForm);
            fetch('<?php echo BASE_URL; ?>api-submit-lead.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alertBox.style.display = 'block';
                resetFormRecaptcha(admForm);
                if (data.success) {
                    alertBox.className = 'alert alert-success d-flex align-items-center gap-2 mb-3';
                    alertBox.innerHTML = '<i class="fas fa-check-circle fa-lg"></i> <div>' + data.message + '</div>';
                    admForm.reset();
                    setTimeout(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('quickAdmissionModal'));
                        if (modal) modal.hide();
                        alertBox.style.display = 'none';
                    }, 3500);
                } else {
                    alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3';
                    alertBox.innerHTML = '<i class="fas fa-exclamation-circle fa-lg"></i> <div>' + (data.error || 'Submission failed. Please check details.') + '</div>';
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                resetFormRecaptcha(admForm);
                alertBox.style.display = 'block';
                alertBox.className = 'alert alert-danger mb-3';
                alertBox.innerText = 'Network error. Please try again or call our admission desk.';
            });
        });
    }

    // 2. Grievance Form AJAX
    const grvForm = document.getElementById('quickGrievanceForm');
    if (grvForm) {
        grvForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitGrievance');
            const alertBox = document.getElementById('grievanceAlertBox');
            if (!checkFormRecaptcha(grvForm, alertBox)) return;
            const origHtml = btn.innerHTML;

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Registering...';
            alertBox.style.display = 'none';

            const formData = new FormData(grvForm);
            fetch('<?php echo BASE_URL; ?>api-submit-lead.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alertBox.style.display = 'block';
                resetFormRecaptcha(grvForm);
                if (data.success) {
                    alertBox.className = 'alert alert-success d-flex align-items-center gap-2 mb-3';
                    alertBox.innerHTML = '<i class="fas fa-check-circle fa-lg"></i> <div>' + data.message + '</div>';
                    grvForm.reset();
                    setTimeout(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('quickGrievanceModal'));
                        if (modal) modal.hide();
                        alertBox.style.display = 'none';
                    }, 3500);
                } else {
                    alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3';
                    alertBox.innerHTML = '<i class="fas fa-exclamation-circle fa-lg"></i> <div>' + (data.error || 'Registration failed. Please check details.') + '</div>';
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                resetFormRecaptcha(grvForm);
                alertBox.style.display = 'block';
                alertBox.className = 'alert alert-danger mb-3';
                alertBox.innerText = 'Network error. Please try again or contact university office.';
            });
        });
    }
});
</script>

<!-- Window Base URL Definition for Client Scripts -->
<script>window.SRKU_BASE_URL = '<?php echo BASE_URL; ?>';</script>
<!-- Mozilla PDF.js & Responsive Mobile PDF Engine -->
<script src="<?php echo BASE_URL; ?>assets/js/pdf.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/pdf-mobile-viewer.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/pdf-mobile-viewer.js') ?: time(); ?>"></script>

<?php if ($footerCustomScripts): echo $footerCustomScripts; endif; ?>
</body>
</html>

<?php if (!defined('BASE_URL')) { http_response_code(403); exit('Direct access forbidden.'); } ?>
        </div>
    </main>
</div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Mobile Sidebar Drawer & CKEditor Global Initializer -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Mobile Drawer Toggle
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('adminSidebarOverlay');
    const toggleBtn = document.getElementById('adminSidebarToggle');
    const closeBtn = document.getElementById('adminSidebarClose');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (overlay) overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
        setTimeout(syncAdminSidebarPosition, 60);
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (overlay) overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // Auto close sidebar on nav link tap on mobile
    if (window.innerWidth < 992 && sidebar) {
        sidebar.querySelectorAll('.sidebar-nav-link').forEach(link => {
            link.addEventListener('click', closeSidebar);
        });
    }

    // Sticky Auto-Scroll to Active Menu / Tab in Sidebar
    function syncAdminSidebarPosition() {
        if (!sidebar) return;

        // Prioritize active submenu tab (e.g. Ph.D Admissions) before parent nav link
        const activeItem = sidebar.querySelector('.sidebar-sub-link.active') || 
                           sidebar.querySelector('.sidebar-nav-link.active');

        if (activeItem) {
            const sidebarRect = sidebar.getBoundingClientRect();
            const activeRect = activeItem.getBoundingClientRect();
            
            // Target position: upper-middle (~35% of sidebar height) so section title and adjacent items are visible
            const currentScroll = sidebar.scrollTop;
            const targetScroll = currentScroll + (activeRect.top - sidebarRect.top) - (sidebar.clientHeight * 0.35);
            sidebar.scrollTop = Math.max(0, Math.round(targetScroll));
        } else {
            // Restore last manual scroll position if no specific item is active
            const savedScroll = sessionStorage.getItem('admin_sidebar_scroll_top');
            if (savedScroll !== null) {
                sidebar.scrollTop = parseInt(savedScroll, 10);
            }
        }
    }

    // Trigger on load and layout frames to ensure accurate scroll position
    syncAdminSidebarPosition();
    requestAnimationFrame(syncAdminSidebarPosition);
    setTimeout(syncAdminSidebarPosition, 80);
    setTimeout(syncAdminSidebarPosition, 250);

    // Preserve scroll position whenever user scrolls sidebar
    if (sidebar) {
        sidebar.addEventListener('scroll', () => {
            sessionStorage.setItem('admin_sidebar_scroll_top', sidebar.scrollTop);
        }, { passive: true });

        sidebar.querySelectorAll('.sidebar-nav-link, .sidebar-sub-link').forEach(link => {
            link.addEventListener('click', () => {
                sessionStorage.setItem('admin_sidebar_scroll_top', sidebar.scrollTop);
            });
        });
    }

    // Global CSRF Protection Auto-Injector for Admin Forms, Action Links & Fetch
    const csrfToken = window.CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (csrfToken) {
        document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(form => {
            if (!form.querySelector('input[name="csrf_token"]')) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'csrf_token';
                inp.value = csrfToken;
                form.appendChild(inp);
            }
        });
        document.querySelectorAll('a[href*="action=delete"], a[href*="action=toggle"], a[href*="action=toggle_status"]').forEach(a => {
            try {
                const url = new URL(a.href, window.location.origin);
                if (!url.searchParams.has('csrf_token')) {
                    url.searchParams.set('csrf_token', csrfToken);
                    a.href = url.toString();
                }
            } catch (e) {}
        });
        const origFetch = window.fetch;
        window.fetch = function(resource, options = {}) {
            options.headers = options.headers || {};
            if (options.headers instanceof Headers) {
                if (!options.headers.has('X-CSRF-Token')) options.headers.set('X-CSRF-Token', csrfToken);
            } else if (!options.headers['X-CSRF-Token']) {
                options.headers['X-CSRF-Token'] = csrfToken;
            }
            return origFetch(resource, options);
        };
    }

    // Secure Quill + DOMPurify Rich Text Editor Initializer
    window.initSecureQuillEditor = function(el) {
        if (!el || el.dataset.quillInitialized || typeof Quill === 'undefined') return;
        el.dataset.quillInitialized = '1';

        const container = document.createElement('div');
        container.className = 'quill-editor-box mb-2';
        el.parentNode.insertBefore(container, el);
        el.style.display = 'none';

        const quill = new Quill(container, {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ header: [2, 3, 4, false] }],
                    ['bold', 'italic', 'underline', 'blockquote'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            }
        });

        const cleanHtml = (html) => {
            if (typeof DOMPurify !== 'undefined') {
                return DOMPurify.sanitize(html, {
                    ALLOWED_TAGS: ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'span', 'pre', 'code'],
                    ALLOWED_ATTR: ['href', 'title', 'target', 'rel']
                });
            }
            return html;
        };

        if (el.value && el.value.trim() !== '') {
            quill.clipboard.dangerouslyPasteHTML(cleanHtml(el.value));
        }

        const syncToTextarea = () => {
            const raw = quill.root.innerHTML;
            el.value = (raw === '<p><br></p>') ? '' : cleanHtml(raw);
        };

        quill.on('text-change', syncToTextarea);
        if (el.form) {
            el.form.addEventListener('submit', syncToTextarea);
        }
    };

    const richEditors = document.querySelectorAll('textarea.rich-editor, textarea.ckeditor-classic, textarea.ckeditor');
    richEditors.forEach(el => window.initSecureQuillEditor(el));
});
</script>

<!-- Global Site Media Gallery & Asset Picker Modal -->
<?php require_once __DIR__ . '/media_modal.php'; ?>

<!-- Global Media Picker Engine JS -->
<script src="<?php echo BASE_URL; ?>assets/js/admin_media_picker.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/admin_media_picker.js') ?: time(); ?>"></script>

</body>
</html>

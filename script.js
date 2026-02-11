// ==================== HELPER FUNCTIONS ====================

function loadStudentProfile() {
    // This is now handled by PHP directly in the page
    // No need for async loading as data is already in the page
    console.log('Student profile loaded by PHP');
}

function loadStudentPreferencesUI() {
    // Preferences are loaded by PHP in the page
    // This function just ensures the display is correct
    const container = document.querySelector('.preferences-list');
    const currentPrefSection = document.querySelector('.current-preferences');
    
    if (container && container.children.length > 0) {
        // Show current preferences section
        if (currentPrefSection) {
            currentPrefSection.style.display = 'block';
        }
    } else if (currentPrefSection) {
        currentPrefSection.style.display = 'none';
    }
}

function loadAllocationResultUI() {
    // Allocation results are loaded by PHP in the page
    // This function just handles any dynamic updates needed
    const resultsPanel = document.getElementById('results-panel');
    const allocationStatus = document.querySelector('.results-status .status-badge');
    
    if (allocationStatus && allocationStatus.textContent === 'Allocated') {
        // Already allocated, no changes needed
    } else {
        // Not allocated yet, ensure placeholder is shown
        if (resultsPanel && !resultsPanel.querySelector('.allocation-result-card')) {
            // Keep existing placeholder
        }
    }
}

function loadDashboardStatsUI() {
    // Dashboard stats are loaded by PHP in the page
    // No need for async loading
    console.log('Dashboard stats loaded by PHP');
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'logout.php';
    }
}

function checkAuth() {
    // Authentication is now handled by PHP sessions
    // This function is no longer needed
    return true;
}

// ==================== MAIN SCRIPT.JS CODE ====================

document.addEventListener('DOMContentLoaded', function() {
    // Mobile Menu Toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileNav = document.getElementById('mobileNav');
    const mobileMenuClose = document.getElementById('mobileMenuClose');

    // Function to toggle mobile menu
    function toggleMobileMenu() {
        if (mobileNav) {
            mobileNav.classList.toggle('active');
            document.body.style.overflow = mobileNav.classList.contains('active') ? 'hidden' : '';

            // Update button icon
            if (mobileMenuBtn) {
                mobileMenuBtn.innerHTML = mobileNav.classList.contains('active') ?
                    '<i class="fas fa-times"></i>' :
                    '<i class="fas fa-bars"></i>';
            }
        }
    }

    // Open/Close mobile menu
    if (mobileMenuBtn && mobileNav) {
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
    }

    // Close menu with close button
    if (mobileMenuClose) {
        mobileMenuClose.addEventListener('click', toggleMobileMenu);
    }

    // Close mobile menu when clicking a link
    const mobileNavLinks = document.querySelectorAll('.mobile-nav-link');
    mobileNavLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (mobileNav) {
                mobileNav.classList.remove('active');
                document.body.style.overflow = '';
                if (mobileMenuBtn) {
                    mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                }
            }
        });
    });

    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        if (mobileNav && mobileNav.classList.contains('active') &&
            !mobileNav.contains(event.target) &&
            !mobileMenuBtn.contains(event.target)) {
            toggleMobileMenu();
        }
    });

    // Close menu with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && mobileNav && mobileNav.classList.contains('active')) {
            toggleMobileMenu();
        }
    });

    // Dashboard Panel Toggle
    const navButtons = document.querySelectorAll('.student-nav-btn, .admin-nav-btn');
    const panels = document.querySelectorAll('.dashboard-panel');

    navButtons.forEach(button => {
        button.addEventListener('click', function() {
            const panelId = this.getAttribute('data-panel') + '-panel';

            // Update active button
            navButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');

            // Show target panel
            panels.forEach(panel => {
                panel.classList.remove('active');
                if (panel.id === panelId) {
                    panel.classList.add('active');
                }
            });

            // Close mobile menu if open
            if (mobileNav && mobileNav.classList.contains('active')) {
                toggleMobileMenu();
            }
        });
    });

    // FAQ Toggle
    const faqQuestions = document.querySelectorAll('.faq-question');
    faqQuestions.forEach(question => {
        question.addEventListener('click', function() {
            const faqItem = this.parentElement;
            faqItem.classList.toggle('active');

            // Close other FAQ items
            faqQuestions.forEach(otherQuestion => {
                if (otherQuestion !== this) {
                    otherQuestion.parentElement.classList.remove('active');
                }
            });
        });
    });

    // Modal Toggle
    const modalTriggers = document.querySelectorAll('[data-modal]');
    const modals = document.querySelectorAll('.modal');
    const modalCloses = document.querySelectorAll('.modal-close');

    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        });
    });

    modalCloses.forEach(closeBtn => {
        closeBtn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    });

    // Close modal when clicking outside
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    });

    // Add Department Modal
    const addDeptBtn = document.getElementById('addDeptBtn');
    const addDeptModal = document.getElementById('addDeptModal');
    const cancelDeptBtn = document.getElementById('cancelDeptBtn');

    if (addDeptBtn && addDeptModal) {
        addDeptBtn.addEventListener('click', function() {
            addDeptModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
    }

    if (cancelDeptBtn && addDeptModal) {
        cancelDeptBtn.addEventListener('click', function() {
            addDeptModal.style.display = 'none';
            document.body.style.overflow = '';
        });
    }

    // ============ FORM VALIDATION ============
    
    // Contact Form
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            // Validation is handled by PHP, but we can add frontend validation too
            const name = document.getElementById('fullName')?.value;
            const email = document.getElementById('email')?.value;
            const subject = document.getElementById('subject')?.value;
            
            if (!name || !email || !subject) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    }

    // Department Preference Form
    const departmentPreferenceForm = document.getElementById('departmentPreferenceForm');
    if (departmentPreferenceForm) {
        departmentPreferenceForm.addEventListener('submit', function(e) {
            // Validate at least one preference is selected
            const mainPref1 = document.getElementById('mainPref1')?.value;
            const mainPref2 = document.getElementById('mainPref2')?.value;
            const mainPref3 = document.getElementById('mainPref3')?.value;
            const duramePref1 = document.getElementById('duramePref1')?.value;
            const duramePref2 = document.getElementById('duramePref2')?.value;
            const duramePref3 = document.getElementById('duramePref3')?.value;
            
            const hasPreferences = mainPref1 || mainPref2 || mainPref3 || 
                                   duramePref1 || duramePref2 || duramePref3;
            
            if (!hasPreferences) {
                e.preventDefault();
                alert('Please select at least one department preference.');
                return false;
            }
            
            return true;
        });
    }

    // Settings Form
    const scoreSettingsForm = document.getElementById('scoreSettingsForm');
    if (scoreSettingsForm) {
        scoreSettingsForm.addEventListener('submit', function(e) {
            // Add any client-side validation if needed
            const gpaWeight = document.getElementById('gpaWeight')?.value;
            const entranceWeight = document.getElementById('entranceWeight')?.value;
            const cocWeight = document.getElementById('cocWeight')?.value;
            
            const total = parseFloat(gpaWeight) + parseFloat(entranceWeight) + parseFloat(cocWeight);
            
            if (Math.abs(total - 100) > 0.1) {
                e.preventDefault();
                alert('Weight percentages must add up to 100%.');
                return false;
            }
            
            return true;
        });
    }

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#') return;
            e.preventDefault();
            const targetElement = document.querySelector(href);
            if (targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 80,
                    behavior: 'smooth'
                });
            }
        });
    });

    // Quick Actions
    const quickActionBtns = document.querySelectorAll('.quick-action-btn');
    quickActionBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const action = this.getAttribute('data-action');
            console.log('Quick action triggered:', action);

            switch (action) {
                case 'upload':
                    // Scroll to upload section
                    const uploadSection = document.getElementById('upload-panel');
                    if (uploadSection) {
                        uploadSection.scrollIntoView({ behavior: 'smooth' });
                        // Activate upload panel
                        document.querySelector('[data-panel="upload"]')?.click();
                    }
                    break;
                case 'run-allocation':
                    if (confirm('Run allocation process? This will assign departments based on scores and preferences.')) {
                        // Submit the allocation form
                        const allocationForm = document.querySelector('form [name="run_allocation"]');
                        if (allocationForm) {
                            allocationForm.closest('form').submit();
                        }
                    }
                    break;
                case 'generate-report':
                    alert('Report generation would open here');
                    break;
                case 'backup':
                    alert('Database backup functionality would run here');
                    break;
                case 'view-stats':
                    // Scroll to overview section
                    const overviewSection = document.getElementById('overview-panel');
                    if (overviewSection) {
                        overviewSection.scrollIntoView({ behavior: 'smooth' });
                    }
                    break;
            }
        });
    });

    // Logout buttons
    const logoutBtns = document.querySelectorAll('.btn-logout');
    logoutBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            logout();
        });
    });

    // Table Actions
    const viewBtns = document.querySelectorAll('.view-btn');
    viewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('tr');
            const studentId = row.querySelector('td:first-child')?.textContent;
            const studentName = row.querySelector('td:nth-child(2)')?.textContent;
            
            alert(`View student details:\nID: ${studentId}\nName: ${studentName}`);
        });
    });

    const editBtns = document.querySelectorAll('.edit-btn');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('tr');
            const studentId = row.querySelector('td:first-child')?.textContent;
            
            alert(`Edit student information for ID: ${studentId}`);
        });
    });

    const deleteBtns = document.querySelectorAll('.delete-btn');
    deleteBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const row = this.closest('tr');
            const studentId = row.querySelector('td:first-child')?.textContent;
            
            if (confirm(`Are you sure you want to delete student ${studentId}?`)) {
                alert(`Student ${studentId} deleted (simulated)`);
            }
        });
    });

    // Form Validation Helper
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            // Check required fields
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = 'var(--danger-color)';
                    isValid = false;
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });

    // Auto-hide mobile menu on scroll
    let lastScrollTop = 0;
    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        if (scrollTop > lastScrollTop && mobileNav && mobileNav.classList.contains('active')) {
            // Scrolling down, hide mobile menu if open
            toggleMobileMenu();
        }
        lastScrollTop = scrollTop;
    });

    // Initialize active state based on current page
    function setActiveNav() {
        const currentPage = window.location.pathname.split('/').pop();
        const desktopLinks = document.querySelectorAll('.nav-link');
        const mobileLinks = document.querySelectorAll('.mobile-nav-link');

        desktopLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === currentPage || 
                (currentPage === '' && link.getAttribute('href') === 'index.php')) {
                link.classList.add('active');
            }
        });

        mobileLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === currentPage ||
                (currentPage === '' && link.getAttribute('href') === 'index.php')) {
                link.classList.add('active');
            }
        });
    }

    setActiveNav();

    // Handle CSV file upload display
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0]?.name;
            const label = this.nextElementSibling;
            if (fileName && label) {
                label.querySelector('span').textContent = fileName;
            }
        });
    });

    // Department filter functionality
    const departmentFilters = document.querySelectorAll('.filter-select');
    departmentFilters.forEach(filter => {
        filter.addEventListener('change', function() {
            // This would typically filter a table or grid
            const filterValue = this.value;
            const table = this.closest('.dashboard-panel')?.querySelector('.data-table');
            
            if (table && filterValue) {
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const campus = row.querySelector('td:nth-child(9)')?.textContent;
                    if (campus && filterValue && campus.toLowerCase().includes(filterValue.toLowerCase())) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    });

    // Search functionality
    const searchBox = document.querySelector('.search-box input');
    if (searchBox) {
        searchBox.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const table = this.closest('.dashboard-panel')?.querySelector('.data-table');
            
            if (table) {
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const rowText = row.textContent.toLowerCase();
                    if (rowText.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    }

    // Handle page load animations
    setTimeout(() => {
        document.body.classList.add('loaded');
    }, 100);

    // Initialize any dynamic content
    loadStudentPreferencesUI();
    loadAllocationResultUI();
});

// Add responsive behavior for window resize
window.addEventListener('resize', function() {
    const mobileNav = document.getElementById('mobileNav');
    if (window.innerWidth > 768 && mobileNav && mobileNav.classList.contains('active')) {
        mobileNav.classList.remove('active');
        document.body.style.overflow = '';
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        if (mobileMenuBtn) {
            mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        }
    }
});

// Notification system
function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        padding: 15px 25px;
        border-radius: 5px;
        color: white;
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;
    
    // Add styles for notification types
    if (!document.querySelector('#notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            .notification.success { background: #4CAF50; }
            .notification.error { background: #f44336; }
            .notification.info { background: #2196F3; }
            .notification.warning { background: #ff9800; }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideIn 0.3s ease reverse';
        setTimeout(() => notification.remove(), 300);
    }, duration);
}

// CSV template download
function downloadCSVTemplate(type) {
    let content = '';
    let filename = '';
    
    switch(type) {
        case 'gpa':
            content = 'student_id,gpa\nWCU180001,3.7\nWCU180002,3.9\nWCU180003,3.5';
            filename = 'gpa_template.csv';
            break;
        case 'entrance':
            content = 'student_id,entrance_score\nWCU180001,540\nWCU180002,560\nWCU180003,520';
            filename = 'entrance_exam_template.csv';
            break;
        case 'coc':
            content = 'student_id,coc_score\nWCU180001,28\nWCU180002,29\nWCU180003,27';
            filename = 'coc_exam_template.csv';
            break;
        default:
            return;
    }
    
    const blob = new Blob([content], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Department management functions
function showAddDepartmentModal() {
    const modal = document.getElementById('addDeptModal');
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

function closeAddDepartmentModal() {
    const modal = document.getElementById('addDeptModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        // Reset form
        const form = modal.querySelector('form');
        if (form) form.reset();
    }
}

// Student search and filter
function filterStudents() {
    const campusFilter = document.querySelector('.campus-filter')?.value;
    const collegeFilter = document.querySelector('.college-filter')?.value;
    const searchTerm = document.querySelector('.student-search')?.value.toLowerCase();
    
    const table = document.querySelector('.students-table');
    if (!table) return;
    
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const campus = row.querySelector('td:nth-child(9)')?.textContent.toLowerCase();
        const department = row.querySelector('td:nth-child(8)')?.textContent.toLowerCase();
        const rowText = row.textContent.toLowerCase();
        
        let showRow = true;
        
        if (campusFilter && campus !== campusFilter.toLowerCase()) {
            showRow = false;
        }
        
        if (collegeFilter && !department.includes(collegeFilter.toLowerCase())) {
            showRow = false;
        }
        
        if (searchTerm && !rowText.includes(searchTerm)) {
            showRow = false;
        }
        
        row.style.display = showRow ? '' : 'none';
    });
}

// Calculate GPA percentage
function calculateGPAPercentage(gpa) {
    return (gpa / 4.0) * 100;
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Export table to CSV
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const rowData = [];
        const cols = row.querySelectorAll('td, th');
        
        cols.forEach(col => {
            // Remove action buttons
            if (!col.querySelector('.action-btn')) {
                rowData.push(`"${col.textContent.replace(/"/g, '""')}"`);
            }
        });
        
        csv.push(rowData.join(','));
    });
    
    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || 'export.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Auto-save preferences (optional feature)
let autoSaveTimer;
function setupAutoSave(formId, interval = 30000) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    form.addEventListener('input', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(() => {
            if (confirm('Save changes?')) {
                form.submit();
            }
        }, interval);
    });
}

// Initialize tooltips
function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[title]');
    tooltipElements.forEach(el => {
        el.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.title;
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                z-index: 1000;
                white-space: nowrap;
            `;
            
            const rect = this.getBoundingClientRect();
            tooltip.style.top = (rect.top - 30) + 'px';
            tooltip.style.left = (rect.left + rect.width / 2) + 'px';
            tooltip.style.transform = 'translateX(-50%)';
            
            this.appendChild(tooltip);
        });
        
        el.addEventListener('mouseleave', function() {
            const tooltip = this.querySelector('.tooltip');
            if (tooltip) tooltip.remove();
        });
    });
}

// Call initialization functions
document.addEventListener('DOMContentLoaded', function() {
    initializeTooltips();
    
    // Setup auto-save for preferences form
    if (document.getElementById('departmentPreferenceForm')) {
        setupAutoSave('departmentPreferenceForm', 60000); // Auto-save every minute
    }
});

// Make functions available globally
window.showNotification = showNotification;
window.downloadCSVTemplate = downloadCSVTemplate;
window.exportTableToCSV = exportTableToCSV;
window.showAddDepartmentModal = showAddDepartmentModal;
window.closeAddDepartmentModal = closeAddDepartmentModal;
window.filterStudents = filterStudents;
/**
 * Hostel Management System (HMS) - JavaScript Utilities
 * Offline-ready client-side behaviors
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('show');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 900) {
                if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    }

    // 2. Client-side Live Table Search Filter
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(input => {
        const targetTableId = input.getAttribute('data-table-search');
        const targetTable = document.getElementById(targetTableId);
        
        if (targetTable) {
            input.addEventListener('input', () => {
                const query = input.value.toLowerCase().trim();
                const rows = targetTable.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    // Skip empty state row
                    if (row.classList.contains('no-filter')) return;
                    
                    const text = row.textContent.toLowerCase();
                    if (text.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    });

    // 3. Dropdown Filter for Tables (e.g. status, gender, floor)
    const filterSelects = document.querySelectorAll('[data-table-filter]');
    filterSelects.forEach(select => {
        const targetTableId = select.getAttribute('data-table-filter');
        const colIndex = parseInt(select.getAttribute('data-col-index'), 10);
        const targetTable = document.getElementById(targetTableId);

        if (targetTable && !isNaN(colIndex)) {
            select.addEventListener('change', () => {
                const selectedVal = select.value.toLowerCase().trim();
                const rows = targetTable.querySelectorAll('tbody tr');

                rows.forEach(row => {
                    if (row.classList.contains('no-filter')) return;
                    const cell = row.cells[colIndex];
                    if (!cell) return;

                    const cellText = cell.textContent.toLowerCase().trim();
                    if (selectedVal === '' || cellText.includes(selectedVal)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    });

    // 4. Modal Triggers
    const modalOpenButtons = document.querySelectorAll('[data-open-modal]');
    modalOpenButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const modalId = btn.getAttribute('data-open-modal');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
                
                // Populate dynamic fields if any dataset attributes are present
                const dataId = btn.getAttribute('data-id');
                const dataTitle = btn.getAttribute('data-title');
                const dataStatus = btn.getAttribute('data-status');
                const dataNotes = btn.getAttribute('data-notes');
                
                if (dataId) {
                    const idInput = modal.querySelector('input[name="id"], input[name="record_id"], input[name="complaint_id"], input[name="leave_id"]');
                    if (idInput) idInput.value = dataId;
                }
                if (dataTitle) {
                    const titleEl = modal.querySelector('.modal-dynamic-title');
                    if (titleEl) titleEl.textContent = dataTitle;
                }
                if (dataStatus) {
                    const statusSelect = modal.querySelector('select[name="status"], select[name="decision"]');
                    if (statusSelect) statusSelect.value = dataStatus;
                }
                if (dataNotes !== null && dataNotes !== undefined) {
                    const notesEl = modal.querySelector('textarea[name="resolution_notes"], textarea[name="admin_remarks"]');
                    if (notesEl) notesEl.value = dataNotes;
                }
            }
        });
    });

    const modalCloseButtons = document.querySelectorAll('[data-close-modal]');
    modalCloseButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.modal-overlay');
            if (modal) modal.classList.remove('active');
        });
    });

    // Close modal when clicking backdrop
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
            }
        });
    });

    // 5. Confirmation for Deletions and Dangerous Actions
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const message = btn.getAttribute('data-confirm') || 'Are you sure you want to perform this action?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 6. Auto-dismiss flash alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 250);
            });
        }
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 6000);
    });

    // 7. Dynamic Room Fee Autocomplete on Allocation / Fee Form
    const studentSelect = document.getElementById('student_select');
    const roomSelect = document.getElementById('room_select');
    const amountInput = document.getElementById('amount_input');
    
    if (roomSelect && amountInput) {
        roomSelect.addEventListener('change', () => {
            const selectedOpt = roomSelect.options[roomSelect.selectedIndex];
            const fee = selectedOpt.getAttribute('data-fee');
            if (fee && (!amountInput.value || amountInput.dataset.manual !== 'true')) {
                amountInput.value = fee;
            }
        });
    }

    if (amountInput) {
        amountInput.addEventListener('input', () => {
            amountInput.dataset.manual = 'true';
        });
    }
});

// Helper: Fill Demo Login Credentials
function fillDemo(role, username, password) {
    const roleInput = document.getElementById('user_role');
    const userInput = document.getElementById('username');
    const passInput = document.getElementById('password');

    if (roleInput) roleInput.value = role;
    if (userInput) userInput.value = username;
    if (passInput) passInput.value = password;

    // Toggle active tab visually
    const adminTab = document.getElementById('tab-admin');
    const studentTab = document.getElementById('tab-student');
    const loginRoleTitle = document.getElementById('login-role-title');

    if (role === 'admin') {
        if (adminTab) adminTab.classList.add('active');
        if (studentTab) studentTab.classList.remove('active');
        if (loginRoleTitle) loginRoleTitle.textContent = 'Admin Login';
    } else {
        if (studentTab) studentTab.classList.add('active');
        if (adminTab) adminTab.classList.remove('active');
        if (loginRoleTitle) loginRoleTitle.textContent = 'Student Login';
    }
}

// Switch Login Tab
function switchLoginRole(role) {
    const roleInput = document.getElementById('user_role');
    const userInput = document.getElementById('username');
    const passInput = document.getElementById('password');
    const adminTab = document.getElementById('tab-admin');
    const studentTab = document.getElementById('tab-student');
    const loginRoleTitle = document.getElementById('login-role-title');
    const userInputLabel = document.getElementById('user-input-label');

    if (roleInput) roleInput.value = role;

    if (role === 'admin') {
        if (adminTab) adminTab.classList.add('active');
        if (studentTab) studentTab.classList.remove('active');
        if (loginRoleTitle) loginRoleTitle.textContent = 'Admin Login';
        if (userInputLabel) userInputLabel.textContent = 'Username or Email';
        if (userInput) userInput.placeholder = 'e.g. admin or admin@hostel.com';
    } else {
        if (studentTab) studentTab.classList.add('active');
        if (adminTab) adminTab.classList.remove('active');
        if (loginRoleTitle) loginRoleTitle.textContent = 'Student Login';
        if (userInputLabel) userInputLabel.textContent = 'Student ID or Email';
        if (userInput) userInput.placeholder = 'e.g. STU-2024-001 or rahul@hostel.com';
    }
}

// Print Current Page
function printPage() {
    window.print();
}

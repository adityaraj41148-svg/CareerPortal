/**
 * Smart Student Career & Internship Management System
 * Client-Side JavaScript Enhancements
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Initialize Bootstrap Tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // 2. Toggle Password Visibility
    const togglePasswordBtns = document.querySelectorAll('.toggle-password');
    togglePasswordBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input) {
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }
        });
    });

    // 3. Client-side Registration Password Match Validation
    const regForm = document.getElementById('registrationForm');
    if (regForm) {
        regForm.addEventListener('submit', function (e) {
            const pwd = document.getElementById('password');
            const confirmPwd = document.getElementById('confirm_password');
            const phone = document.getElementById('phone');
            
            if (pwd && confirmPwd && pwd.value !== confirmPwd.value) {
                e.preventDefault();
                alert('Passwords do not match! Please verify your password entry.');
                confirmPwd.focus();
                return false;
            }

            if (phone && phone.value.trim() !== '') {
                const phoneRegex = /^[0-9]{10}$/;
                if (!phoneRegex.test(phone.value.trim())) {
                    e.preventDefault();
                    alert('Please enter a valid 10-digit phone number.');
                    phone.focus();
                    return false;
                }
            }
        });
    }

    // 4. File Upload Validation (PDF / Document Format Check)
    const resumeUploadInput = document.getElementById('resume_file') || document.getElementById('resume');
    if (resumeUploadInput) {
        resumeUploadInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const fileName = file.name.toLowerCase();
                const fileSizeMB = file.size / (1024 * 1024);

                if (!fileName.endsWith('.pdf') && !fileName.endsWith('.doc') && !fileName.endsWith('.docx')) {
                    alert('Invalid file format! Please upload a PDF, DOC, or DOCX file only.');
                    this.value = '';
                    return false;
                }

                if (fileSizeMB > 5) {
                    alert('File size exceeds maximum 5MB limit!');
                    this.value = '';
                    return false;
                }
            }
        });
    }
});

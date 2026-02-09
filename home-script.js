/**
 * VerifyChain - Enhanced Login and Signup Functionality
 */

// Load API configuration
const API_URL = window.API_CONFIG ? window.API_CONFIG.getBaseURL() : 'http://localhost:3001';

// Toggle between login and signup forms
function showLogin() {
    const loginForm = document.getElementById('login-form');
    const signupForm = document.getElementById('signup-form');
    
    loginForm.classList.add('active');
    signupForm.classList.remove('active');
    
    // Clear signup form when switching
    document.getElementById('signup-form-element').reset();
    clearAllErrors();
    resetPasswordStrength();
}

function showSignup() {
    const signupForm = document.getElementById('signup-form');
    const loginForm = document.getElementById('login-form');
    
    signupForm.classList.add('active');
    loginForm.classList.remove('active');
    
    // Clear login form when switching
    document.getElementById('login-form-element').reset();
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.closest('.input-wrapper').querySelector('.toggle-password');
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
        button.setAttribute('aria-label', 'Hide password');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
        button.setAttribute('aria-label', 'Show password');
    }
}

// Password strength checker
function checkPasswordStrength(password) {
    let strength = 0;
    let strengthText = 'Weak';
    let strengthClass = 'weak';
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    
    if (strength <= 2) {
        strengthText = 'Weak';
        strengthClass = 'weak';
    } else if (strength <= 3) {
        strengthText = 'Medium';
        strengthClass = 'medium';
    } else {
        strengthText = 'Strong';
        strengthClass = 'strong';
    }
    
    return { strengthText, strengthClass };
}

// Reset password strength indicator
function resetPasswordStrength() {
    const strengthFill = document.getElementById('strength-fill');
    const strengthText = document.getElementById('strength-text');
    
    if (strengthFill && strengthText) {
        strengthFill.className = 'strength-fill';
        strengthText.textContent = 'Password strength';
    }
}

// Clear all error messages
function clearAllErrors() {
    document.querySelectorAll('.error-message').forEach(el => el.textContent = '');
}

// Update password strength indicator
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('signup-password');
    const confirmPasswordInput = document.getElementById('signup-confirm-password');
    const strengthFill = document.getElementById('strength-fill');
    const strengthText = document.getElementById('strength-text');
    
    // Password strength indicator
    if (passwordInput && strengthFill && strengthText) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            if (password.length > 0) {
                const { strengthText: text, strengthClass } = checkPasswordStrength(password);
                strengthFill.className = 'strength-fill ' + strengthClass;
                strengthText.textContent = text;
            } else {
                strengthFill.className = 'strength-fill';
                strengthText.textContent = 'Password strength';
            }
        });
    }
    
    // Validate password match in real-time
    if (confirmPasswordInput && passwordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            validatePasswordMatch();
        });
        
        passwordInput.addEventListener('input', function() {
            if (confirmPasswordInput.value.length > 0) {
                validatePasswordMatch();
            }
        });
    }
    
    // Add enter key support for toggle password buttons
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
    });
});

// Validate password match
function validatePasswordMatch() {
    const password = document.getElementById('signup-password').value;
    const confirmPassword = document.getElementById('signup-confirm-password').value;
    const errorEl = document.getElementById('confirmpassword-error');
    
    if (confirmPassword.length > 0 && password !== confirmPassword) {
        errorEl.textContent = 'Passwords do not match';
        return false;
    } else {
        errorEl.textContent = '';
        return true;
    }
}

// Validate signup form
function validateSignupForm() {
    let isValid = true;
    
    // Clear previous errors
    clearAllErrors();
    
    // First Name
    const firstname = document.getElementById('signup-firstname').value.trim();
    if (!firstname) {
        document.getElementById('firstname-error').textContent = 'First name is required';
        isValid = false;
    } else if (firstname.length < 2) {
        document.getElementById('firstname-error').textContent = 'First name must be at least 2 characters';
        isValid = false;
    }
    
    // Last Name
    const lastname = document.getElementById('signup-lastname').value.trim();
    if (!lastname) {
        document.getElementById('lastname-error').textContent = 'Last name is required';
        isValid = false;
    } else if (lastname.length < 2) {
        document.getElementById('lastname-error').textContent = 'Last name must be at least 2 characters';
        isValid = false;
    }
    
    // Age
    const age = parseInt(document.getElementById('signup-age').value);
    if (!age || age < 15 || age > 100) {
        document.getElementById('age-error').textContent = 'Age must be between 15 and 100';
        isValid = false;
    }
    
    // Year Level
    const yearlevel = document.getElementById('signup-yearlevel').value;
    if (!yearlevel) {
        document.getElementById('yearlevel-error').textContent = 'Please select a year level';
        isValid = false;
    }
    
    // Section
    const section = document.getElementById('signup-section').value;
    if (!section) {
        document.getElementById('section-error').textContent = 'Please select a section';
        isValid = false;
    }
    
    // Email
    const email = document.getElementById('signup-email').value.trim();
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email) {
        document.getElementById('email-error').textContent = 'Email is required';
        isValid = false;
    } else if (!emailRegex.test(email)) {
        document.getElementById('email-error').textContent = 'Invalid email format';
        isValid = false;
    }
    
    // Username
    const username = document.getElementById('signup-username').value.trim();
    if (!username || username.length < 3) {
        document.getElementById('username-error').textContent = 'Username must be at least 3 characters';
        isValid = false;
    } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
        document.getElementById('username-error').textContent = 'Username can only contain letters, numbers, and underscores';
        isValid = false;
    }
    
    // Password
    const password = document.getElementById('signup-password').value;
    if (!password || password.length < 8) {
        document.getElementById('password-error').textContent = 'Password must be at least 8 characters';
        isValid = false;
    }
    
    // Confirm Password
    if (!validatePasswordMatch()) {
        isValid = false;
    }
    
    return isValid;
}

// Handle Signup
async function handleSignup(event) {
    event.preventDefault();
    
    if (!validateSignupForm()) {
        return;
    }
    
    const submitBtn = document.getElementById('signup-submit');
    const originalContent = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Creating Account...</span>';
    
    const formData = {
        firstname: document.getElementById('signup-firstname').value.trim(),
        lastname: document.getElementById('signup-lastname').value.trim(),
        age: parseInt(document.getElementById('signup-age').value),
        yearlevel: document.getElementById('signup-yearlevel').value,
        section: document.getElementById('signup-section').value,
        email: document.getElementById('signup-email').value.trim(),
        username: document.getElementById('signup-username').value.trim(),
        password: document.getElementById('signup-password').value
    };
    
    try {
        const response = await fetch(`${API_URL}/api/auth/signup`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        // Check if response is ok
        if (!response.ok) {
            let errorMessage = 'Signup failed';
            try {
                const errorData = await response.json();
                errorMessage = errorData.error || errorMessage;
            } catch (e) {
                errorMessage = `Server error: ${response.status} ${response.statusText}`;
            }
            throw new Error(errorMessage);
        }
        
        // Check content type
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server returned invalid response. Please ensure the backend server is running on port 3001.');
        }
        
        // Get response text
        const responseText = await response.text();
        if (!responseText || responseText.trim() === '') {
            throw new Error('Server returned empty response. Please check if the backend server is running.');
        }
        
        // Parse JSON
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (e) {
            throw new Error('Server returned invalid JSON. Please check if the backend server is running correctly.');
        }
        
        // Show success modal with email verification message
        const successModal = document.getElementById('success-modal');
        const modalMessage = document.getElementById('success-message');
        if (result.emailSent) {
            modalMessage.innerHTML = `
                <div style="text-align: center;">
                    <i class="fas fa-envelope-circle-check" style="font-size: 48px; color: #4CAF50; margin-bottom: 20px;"></i>
                    <h3>Account Created Successfully!</h3>
                    <p>${result.message}</p>
                    <p style="margin-top: 15px; color: #666;">Please check your email inbox (and spam folder) for the verification link.</p>
                    <p style="color: #666; font-size: 14px;">The verification link will expire in 24 hours.</p>
                </div>
            `;
        } else {
            modalMessage.innerHTML = `
                <div style="text-align: center;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #ff9800; margin-bottom: 20px;"></i>
                    <h3>Account Created</h3>
                    <p>${result.message}</p>
                </div>
            `;
        }
        successModal.classList.add('active');
        
    } catch (error) {
        const errorMsg = window.CICSUtils ? window.CICSUtils.getUserFriendlyError(error) : error.message;
        showErrorAlert(errorMsg);
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
    }
}

// Show email verification alert with resend option
function showEmailVerificationAlert(message, email) {
    const alertHTML = `
        <div style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; padding: 15px; margin: 15px 0;">
            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                <i class="fas fa-exclamation-triangle" style="color: #ff9800; font-size: 24px; margin-right: 10px;"></i>
                <strong style="color: #856404;">Email Not Verified</strong>
            </div>
            <p style="color: #856404; margin: 10px 0;">${message}</p>
            <button onclick="resendVerificationEmail('${email}')" style="background: #ff9800; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; margin-top: 10px;">
                <i class="fas fa-paper-plane"></i> Resend Verification Email
            </button>
        </div>
    `;
    showErrorAlert(alertHTML);
}

// Resend verification email
async function resendVerificationEmail(email) {
    if (!email) {
        showErrorAlert('Email address is required');
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}/api/auth/resend-verification`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email })
        });
        
        const result = await response.json();
        
        if (response.ok && result.success) {
            showSuccessAlert('Verification email sent! Please check your inbox.');
        } else {
            showErrorAlert(result.error || 'Failed to resend verification email');
        }
    } catch (error) {
        showErrorAlert('Error sending verification email. Please try again later.');
    }
}

// Show success alert
function showSuccessAlert(message) {
    // Simple implementation - you can enhance this with a proper modal
    alert(message);
}

// Handle Login
async function handleLogin(event) {
    event.preventDefault();
    
    const submitBtn = document.getElementById('login-submit');
    const originalContent = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Signing In...</span>';
    
    const formData = {
        username: document.getElementById('login-username').value.trim(),
        password: document.getElementById('login-password').value
    };
    
    try {
        const response = await fetch(`${API_URL}/api/auth/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        // Check if response is ok and has content
        if (!response.ok) {
            let errorMessage = 'Login failed';
            let errorData = {};
            try {
                errorData = await response.json();
                errorMessage = errorData.error || errorMessage;
                
                // If email not verified, show special message with resend option
                if (response.status === 403 && errorData.emailVerified === false) {
                    const email = errorData.email || '';
                    showEmailVerificationAlert(errorMessage, email);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalContent;
                    return;
                }
            } catch (e) {
                errorMessage = `Server error: ${response.status} ${response.statusText}`;
            }
            throw new Error(errorMessage);
        }
        
        // Check if response has content before parsing JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Server returned invalid response. Please ensure the backend server is running on port 3001.');
        }
        
        // Get response text first to check if it's empty
        const responseText = await response.text();
        if (!responseText || responseText.trim() === '') {
            throw new Error('Server returned empty response. Please check if the backend server is running.');
        }
        
        // Parse JSON
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (e) {
            throw new Error('Server returned invalid JSON. Please check if the backend server is running correctly.');
        }
        
        // Validate result structure
        if (!result || !result.user) {
            throw new Error('Invalid response from server. Please try again.');
        }
        
        // Store user data in sessionStorage
        sessionStorage.setItem('user', JSON.stringify(result.user));
        sessionStorage.setItem('token', result.token || 'authenticated');
        
        // Redirect based on role
        if (result.user.role === 'admin') {
            window.location.href = 'admin-dashboard.html';
        } else {
            window.location.href = 'student-dashboard.html';
        }
        
    } catch (error) {
        const errorMsg = window.CICSUtils ? window.CICSUtils.getUserFriendlyError(error) : error.message;
        showErrorAlert(errorMsg);
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
    }
}

// Show error alert
function showErrorAlert(message) {
    // Improve network-related messages so mobile users can see the attempted API URL
    try {
        const msg = (typeof message === 'string') ? message : JSON.stringify(message);
        const lower = msg.toLowerCase();

        if (lower.includes('failed to fetch') || lower.includes('networkerror') || lower.includes('network error')) {
            const attempted = `${API_URL}/api/auth/signup`;
            const hint = `Network error: Unable to reach server at ${attempted}.\n\nPossible causes:\n- Backend server not running on your PC\n- Windows Firewall blocking port 3001\n- Frontend is using localhost while phone needs the PC IP\n\nOpen this URL on your phone to test connectivity:\n${attempted}`;
            alert(hint + `\n\nDetails: ${msg}`);
            return;
        }
    } catch (e) {
        // fallthrough to generic alert
    }

    // Fallback generic message
    alert('Error: ' + message);
}

// Close success modal and go to login
function closeSuccessModal() {
    document.getElementById('success-modal').classList.remove('active');
    showLogin();
}

// Keyboard accessibility for modal
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('success-modal');
    if (modal && modal.classList.contains('active') && e.key === 'Escape') {
        closeSuccessModal();
    }
});

// Display detected API URL on the signup form for troubleshooting mobile/network issues
document.addEventListener('DOMContentLoaded', function() {
    try {
        const apiInfo = document.getElementById('api-url-info');
        const apiValue = document.getElementById('api-url-value');
        if (apiValue && apiInfo) {
            apiValue.textContent = `${API_URL}/api/auth/signup`;
            apiInfo.style.display = 'block';
        }
    } catch (e) {
        // ignore errors here
    }
});
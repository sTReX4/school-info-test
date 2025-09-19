document.addEventListener('DOMContentLoaded', function() {
    // Get elements
    const registerForm = document.getElementById('registerForm');
    const signInBtn = document.getElementById('signInBtn');
    const socialBtns = document.querySelectorAll('.social-btn');
    
    // Auto-hide messages after 5 seconds
    const messages = document.querySelectorAll('.message');
    messages.forEach(message => {
        setTimeout(() => {
            message.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => message.remove(), 300);
        }, 5000);
    });
    
    // Registration Form validation
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const studentname = registerForm.querySelector('input[name="studentname"]').value;
            const email = registerForm.querySelector('input[name="email"]').value;
            const password = registerForm.querySelector('input[name="password"]').value;
            const confirmPassword = registerForm.querySelector('input[name="confirm_password"]').value;
            
            // Basic validation
            if (!studentname || !email || !password || !confirmPassword) {
                e.preventDefault();
                showMessage('Please fill in all fields', 'error');
                return;
            }
            
            if (studentname.length < 2) {
                e.preventDefault();
                showMessage('Student name must be at least 2 characters long', 'error');
                return;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                showMessage('Please enter a valid email address', 'error');
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                showMessage('Password must be at least 6 characters long', 'error');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                showMessage('Passwords do not match', 'error');
                return;
            }
        });
    }
    
    // Sign In Button functionality
    if (signInBtn) {
        signInBtn.addEventListener('click', function() {
            showLoginModal();
        });
    }
    
    // Social Login Buttons
    socialBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const platform = this.classList.contains('facebook') ? 'Facebook' :
                           this.classList.contains('google') ? 'Google' : 'LinkedIn';
            
            showMessage(`${platform} login clicked!`, 'info');
            
            // Example: Redirect to social login
            // if (platform === 'Facebook') {
            //     window.location.href = 'facebook-login.php';
            // }
        });
    });
    
    // Add smooth animations to buttons
    const allButtons = document.querySelectorAll('.btn, .social-btn');
    
    allButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Add focus effects to input fields
    const inputs = document.querySelectorAll('input');
    
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });
    
    // Add input validation feedback
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            if (this.value.length > 0) {
                this.style.borderColor = '#20bf6b';
            } else {
                this.style.borderColor = '#ddd';
            }
            
            // Real-time password matching validation
            if (this.name === 'password' || this.name === 'confirm_password') {
                const password = registerForm.querySelector('input[name="password"]').value;
                const confirmPassword = registerForm.querySelector('input[name="confirm_password"]').value;
                
                if (confirmPassword && password !== confirmPassword) {
                    registerForm.querySelector('input[name="confirm_password"]').style.borderColor = '#ff6b6b';
                } else if (confirmPassword && password === confirmPassword) {
                    registerForm.querySelector('input[name="confirm_password"]').style.borderColor = '#20bf6b';
                }
            }
        });
    });
});

// Helper functions
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function showMessage(text, type) {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.message');
    existingMessages.forEach(msg => msg.remove());
    
    // Create new message
    const message = document.createElement('div');
    message.className = `message ${type}`;
    message.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        ${text}
    `;
    
    document.body.appendChild(message);
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        message.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => message.remove(), 300);
    }, 5000);
}

function showLoginModal() {
    // Remove existing modal if any
    const existingModal = document.querySelector('.login-modal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Create modal overlay
    const modal = document.createElement('div');
    modal.className = 'login-modal';
    modal.innerHTML = `
        <div class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Sign In</h3>
                    <button class="close-btn">&times;</button>
                </div>
                <form method="POST" action="" class="login-form">
                    <input type="hidden" name="action" value="login">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="login_studentname" placeholder="Student Name" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="login_password" placeholder="Password" required>
                    </div>
                    <button type="submit" class="btn btn-filled">SIGN IN</button>
                </form>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Add event listeners
    const closeBtn = modal.querySelector('.close-btn');
    const overlay = modal.querySelector('.modal-overlay');
    const loginForm = modal.querySelector('.login-form');
    
    closeBtn.addEventListener('click', () => modal.remove());
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) modal.remove();
    });
    
    // Form validation
    loginForm.addEventListener('submit', function(e) {
        const studentname = loginForm.querySelector('input[name="login_studentname"]').value;
        const password = loginForm.querySelector('input[name="login_password"]').value;
        
        if (!studentname || !password) {
            e.preventDefault();
            showMessage('Please fill in all fields', 'error');
            return;
        }
        
        if (studentname.length < 2) {
            e.preventDefault();
            showMessage('Please enter a valid student name', 'error');
            return;
        }
    });
    
    // Focus on first input
    setTimeout(() => {
        modal.querySelector('input[name="login_studentname"]').focus();
    }, 100);
}

// SalesBets - Main JavaScript File

// Confetti Animation for Wins
function showConfetti() {
    const colors = ['#6366f1', '#ec4899', '#10b981', '#f59e0b', '#3b82f6'];
    const confettiCount = 50;
    
    for (let i = 0; i < confettiCount; i++) {
        const confetti = document.createElement('div');
        confetti.className = 'confetti';
        confetti.style.left = Math.random() * 100 + 'vw';
        confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
        confetti.style.animationDelay = Math.random() * 3 + 's';
        confetti.style.animationDuration = (Math.random() * 2 + 2) + 's';
        document.body.appendChild(confetti);
        
        setTimeout(() => {
            confetti.remove();
        }, 5000);
    }
}

// Win Celebration Modal
function showWinModal(amount, reward) {
    const modal = document.createElement('div');
    modal.className = 'modal active';
    modal.innerHTML = `
        <div class="modal-content" style="text-align: center; max-width: 400px;">
            <div style="font-size: 80px; margin-bottom: 20px;">🎉</div>
            <h2 style="font-size: 32px; margin-bottom: 10px;">Congratulations!</h2>
            <p style="font-size: 18px; color: var(--text-secondary); margin-bottom: 20px;">
                You won your bet!
            </p>
            <div style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(236, 72, 153, 0.2)); 
                        padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                <div style="font-size: 14px; color: var(--text-secondary); margin-bottom: 5px;">You staked</div>
                <div style="font-size: 24px; font-weight: 600; margin-bottom: 15px;">$${amount.toFixed(2)}</div>
                <div style="font-size: 14px; color: var(--text-secondary); margin-bottom: 5px;">You won</div>
                <div style="font-size: 36px; font-weight: 700; color: var(--success-color);">
                    +$${reward.toFixed(2)}
                </div>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="btn btn-primary btn-block">
                Awesome!
            </button>
        </div>
    `;
    document.body.appendChild(modal);
    showConfetti();
    
    // Auto-remove after 10 seconds
    setTimeout(() => {
        modal.remove();
    }, 10000);
}

// Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    const colors = {
        success: '#10b981',
        error: '#ef4444',
        warning: '#f59e0b',
        info: '#3b82f6'
    };
    
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${colors[type]};
        color: white;
        padding: 16px 24px;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        z-index: 9999;
        animation: slideInRight 0.3s ease-out;
        max-width: 300px;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Add animations to CSS if not present
if (!document.querySelector('#toast-animations')) {
    const style = document.createElement('style');
    style.id = 'toast-animations';
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
}

// Confirm Dialog
function confirmAction(message, callback) {
    const modal = document.createElement('div');
    modal.className = 'modal active';
    modal.innerHTML = `
        <div class="modal-content" style="max-width: 400px; text-align: center;">
            <div style="font-size: 48px; margin-bottom: 15px;">⚠️</div>
            <h3 style="margin-bottom: 15px;">Confirm Action</h3>
            <p style="color: var(--text-secondary); margin-bottom: 20px;">${message}</p>
            <div style="display: flex; gap: 10px;">
                <button onclick="this.parentElement.parentElement.parentElement.remove()" 
                        class="btn btn-outline" style="flex: 1;">
                    Cancel
                </button>
                <button onclick="confirmCallback(); this.parentElement.parentElement.parentElement.remove()" 
                        class="btn btn-danger" style="flex: 1;">
                    Confirm
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    window.confirmCallback = callback;
}

// Number Counter Animation
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        const value = Math.floor(progress * (end - start) + start);
        element.textContent = '$' + value.toFixed(2);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Initialize counter animations on page load
document.addEventListener('DOMContentLoaded', function() {
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(el => {
        if (el.textContent.includes('$')) {
            const value = parseFloat(el.textContent.replace(/[$,]/g, ''));
            if (!isNaN(value)) {
                animateValue(el, 0, value, 1000);
            }
        }
    });
});

// Live Balance Update
function updateBalance(newBalance) {
    const balanceElements = document.querySelectorAll('.balance-display .amount, .stat-value');
    balanceElements.forEach(el => {
        if (el.classList.contains('amount') || el.parentElement.querySelector('.stat-label')?.textContent.includes('Balance')) {
            const oldBalance = parseFloat(el.textContent.replace(/[$,]/g, ''));
            if (!isNaN(oldBalance)) {
                animateValue(el, oldBalance, newBalance, 1000);
                
                // Flash green for increase
                if (newBalance > oldBalance) {
                    el.style.color = 'var(--success-color)';
                    setTimeout(() => {
                        el.style.color = '';
                    }, 2000);
                }
            }
        }
    });
}

// Copy to Clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!', 'success');
    }).catch(() => {
        showToast('Failed to copy', 'error');
    });
}

// Format Currency
function formatCurrency(amount) {
    return '$' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// Validate Form
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'var(--danger-color)';
            isValid = false;
        } else {
            input.style.borderColor = 'var(--border-color)';
        }
    });
    
    return isValid;
}

// Auto-dismiss alerts
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Sidebar Toggle for Mobile
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}

// Add mobile menu button if not exists
if (window.innerWidth <= 768) {
    const topBar = document.querySelector('.top-bar');
    if (topBar && !document.querySelector('.mobile-menu-btn')) {
        const menuBtn = document.createElement('button');
        menuBtn.className = 'mobile-menu-btn btn btn-primary btn-sm';
        menuBtn.innerHTML = '☰ Menu';
        menuBtn.onclick = toggleSidebar;
        topBar.insertBefore(menuBtn, topBar.firstChild);
    }
}

// Smooth Scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Loading Spinner
function showLoading() {
    const spinner = document.createElement('div');
    spinner.id = 'loading-spinner';
    spinner.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
    `;
    spinner.innerHTML = `
        <div style="
            width: 50px;
            height: 50px;
            border: 5px solid rgba(99, 102, 241, 0.3);
            border-top-color: #6366f1;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        "></div>
    `;
    
    if (!document.querySelector('#spin-animation')) {
        const style = document.createElement('style');
        style.id = 'spin-animation';
        style.textContent = `
            @keyframes spin {
                to { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(spinner);
}

function hideLoading() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
        spinner.remove();
    }
}

// Export functions for use in other scripts
window.SalesBets = {
    showConfetti,
    showWinModal,
    showToast,
    confirmAction,
    animateValue,
    updateBalance,
    copyToClipboard,
    formatCurrency,
    validateForm,
    showLoading,
    hideLoading
};

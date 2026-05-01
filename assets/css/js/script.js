// assets/js/script.js
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if(hamburger) {
        hamburger.addEventListener('click', () => {
            navMenu.classList.toggle('show');
            if(navMenu.style.display === 'flex') {
                navMenu.style.display = 'none';
            } else {
                navMenu.style.display = 'flex';
                navMenu.style.flexDirection = 'column';
                navMenu.style.position = 'absolute';
                navMenu.style.top = '70px';
                navMenu.style.left = '0';
                navMenu.style.width = '100%';
                navMenu.style.backgroundColor = 'white';
                navMenu.style.padding = '20px';
                navMenu.style.boxShadow = 'var(--shadow)';
            }
        });
    }

    // Demo Subscribe Form
    const subForm = document.getElementById('demoSubscribe');
    if(subForm) {
        subForm.addEventListener('submit', (e) => {
            e.preventDefault();
            alert('📧 Demo: Thank you for subscribing! Wildlife alerts will be sent.');
            subForm.reset();
        });
    }

    // Simulate login/logout active state
    const loginLinks = document.querySelectorAll('a[href*="login"]');
    console.log('WildGuard Platform Ready — Tracking habitats');
});

// Shared function to show toast (for all pages)
function showMessage(msg, type = 'info') {
    let toast = document.createElement('div');
    toast.innerText = msg;
    toast.style.position = 'fixed';
    toast.style.bottom = '20px';
    toast.style.right = '20px';
    toast.style.padding = '12px 24px';
    toast.style.backgroundColor = type === 'error' ? '#E76F51' : '#2D6A4F';
    toast.style.color = 'white';
    toast.style.borderRadius = '30px';
    toast.style.zIndex = '9999';
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
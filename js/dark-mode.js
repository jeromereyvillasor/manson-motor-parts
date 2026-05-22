// Dark Mode Toggle
const darkModeToggle = document.getElementById('darkModeToggle');
const htmlElement = document.documentElement;
const bodyElement = document.body;

// Check for saved dark mode preference or default to system preference
function initDarkMode() {
    const savedMode = localStorage.getItem('darkMode');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if (savedMode !== null) {
        setDarkMode(savedMode === 'true');
    } else if (prefersDark) {
        setDarkMode(true);
    }
}

function setDarkMode(isDark) {
    if (isDark) {
        htmlElement.classList.add('dark');
        bodyElement.classList.add('dark-mode');
        if (darkModeToggle) {
            darkModeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            darkModeToggle.setAttribute('title', 'Switch to Light Mode');
            darkModeToggle.setAttribute('aria-label', 'Switch to Light Mode');
        }
        localStorage.setItem('darkMode', 'true');
    } else {
        htmlElement.classList.remove('dark');
        bodyElement.classList.remove('dark-mode');
        if (darkModeToggle) {
            darkModeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            darkModeToggle.setAttribute('title', 'Switch to Dark Mode');
            darkModeToggle.setAttribute('aria-label', 'Switch to Dark Mode');
        }
        localStorage.setItem('darkMode', 'false');
    }
}

if (darkModeToggle) {
    darkModeToggle.addEventListener('click', () => {
        const isDark = htmlElement.classList.contains('dark');
        setDarkMode(!isDark);
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    initDarkMode();
});

// Listen for system preference changes
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
    if (localStorage.getItem('darkMode') === null) {
        setDarkMode(e.matches);
    }
});

// theme.js
// Applies saved theme on page load and updates toggle button text if present.

document.addEventListener('DOMContentLoaded', function() {
  try {
    const body = document.body;
    const saved = localStorage.getItem('theme') || 'light-mode';
    body.classList.remove('light-mode', 'dark-mode');
    body.classList.add(saved);

    // Update any toggle button text if present
    const toggle = document.getElementById('toggle-theme');
    if (toggle) {
      toggle.textContent = saved === 'dark-mode' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
    }
  } catch (e) {
    // fail silently in older browsers
    console.warn('theme init failed', e);
  }
});
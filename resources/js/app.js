import './bootstrap';
import '@hotwired/turbo';

// Configure Turbo for smooth navigation (both tenant and super admin)
Turbo.session.drive = true;
Turbo.setProgressBarDelay(100); // Show progress bar after 100ms

// Add smooth page transitions
document.addEventListener('turbo:before-render', (event) => {
    // Add fade-out effect before page transition
    document.body.style.opacity = '0.8';
    document.body.style.transition = 'opacity 0.2s ease';
});

document.addEventListener('turbo:render', (event) => {
    // Restore opacity after page render
    document.body.style.opacity = '1';
});

document.addEventListener('turbo:visit', (event) => {
    // Show loading state during navigation
    document.body.classList.add('page-loading');
});

document.addEventListener('turbo:load', (event) => {
    // Remove loading state after page load
    document.body.classList.remove('page-loading');
});

/**
 * Application JS bootstrap.
 * Alpine.js is provided by Livewire.
 */

document.addEventListener('alpine:init', () => {
    Alpine.data('diklatConfirm', (message = 'Lanjutkan tindakan ini?') => ({
        message,
        confirm(callback) {
            if (window.confirm(this.message) && typeof callback === 'function') {
                callback();
            }
        },
    }));
});

/**
 * SweetAlert2 Global Integration
 * This script provides helpers and overrides for standard alerts.
 */

// Override window.alert
window.alert = function (message) {
    Swal.fire({
        text: message,
        icon: 'info',
        confirmButtonColor: '#3085d6',
        customClass: {
            popup: 'rounded-4 border-0 shadow'
        }
    });
};

// Helper for Confirmation (Since native confirm is blocking and SWAL is not)
// This can be used as:
// swalConfirm('Are you sure?', 'This action cannot be undone', 'warning', 'Yes, delete it!', () => { ... });
window.swalConfirm = function (title, text, icon, confirmButtonText, callback) {
    Swal.fire({
        title: title || 'Are you sure?',
        text: text || "You won't be able to revert this!",
        icon: icon || 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: confirmButtonText || 'Yes, proceed!',
        customClass: {
            popup: 'rounded-4 border-0 shadow',
            confirmButton: 'rounded-3 px-4',
            cancelButton: 'rounded-3 px-4'
        }
    }).then((result) => {
        if (result.isConfirmed && typeof callback === 'function') {
            callback();
        }
    });
};

// Helper for Success/Error feedback
window.swalSuccess = function (message) {
    Swal.fire({
        icon: 'success',
        title: 'Success!',
        text: message,
        timer: 3000,
        showConfirmButton: false,
        customClass: {
            popup: 'rounded-4 border-0 shadow'
        }
    });
};

window.swalError = function (message) {
    Swal.fire({
        icon: 'error',
        title: 'Oops!',
        text: message,
        confirmButtonColor: '#dc3545',
        customClass: {
            popup: 'rounded-4 border-0 shadow'
        }
    });
};

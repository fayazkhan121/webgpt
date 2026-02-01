/**
 * Toast Notification System
 * AdminLTE-style toast notifications
 */

function showToast(message, type = 'info', duration = 3000) {
    const toastContainer = $('.toast-container').length ? $('.toast-container') : $('<div>').addClass('toast-container').appendTo('body');
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    const colors = {
        success: 'bg-success',
        error: 'bg-danger',
        warning: 'bg-warning',
        info: 'bg-info'
    };
    
    const toast = $(`
        <div class="toast" role="alert" aria-live="assertive" aria-atomic="true" data-delay="${duration}">
            <div class="toast-header ${colors[type]} text-white">
                <i class="fas ${icons[type]} mr-2"></i>
                <strong class="mr-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
                <button type="button" class="ml-2 mb-1 close text-white" data-dismiss="toast">
                    <span>&times;</span>
                </button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `);
    
    toastContainer.append(toast);
    toast.toast('show');
    
    toast.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}

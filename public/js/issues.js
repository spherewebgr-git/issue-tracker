// Flash messages: success/info hide after 30 s; errors stay 2 min or until the user closes them.
document.addEventListener('DOMContentLoaded', function () {
    if (window.toastr && window.flashMessages) {
        var flash = window.flashMessages;

        if (flash.status) {
            toastr.options = { closeButton: true, progressBar: true, timeOut: 30000, extendedTimeOut: 30000 };
            toastr.success(flash.status);
        }

        if (flash.errors && flash.errors.length) {
            toastr.options = { closeButton: true, progressBar: true, timeOut: 120000, extendedTimeOut: 120000 };
            flash.errors.forEach(function (message) {
                toastr.error(message);
            });
        }
    }
});

// Sidebar toggle: collapses to icons on desktop, slides in/out on small screens.
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('vertical-menu-btn');
    if (!btn) {
        return;
    }

    var storageKey = 'issues.sidebarCollapsed';
    var desktopQuery = window.matchMedia('(min-width: 992px)');

    function applyCollapsed(collapsed) {
        if (collapsed) {
            document.body.setAttribute('data-sidebar-size', 'sm');
        } else {
            document.body.removeAttribute('data-sidebar-size');
        }
    }

    if (desktopQuery.matches) {
        applyCollapsed(localStorage.getItem(storageKey) === '1');
    }

    btn.addEventListener('click', function () {
        if (desktopQuery.matches) {
            var collapsed = document.body.getAttribute('data-sidebar-size') !== 'sm';
            applyCollapsed(collapsed);
            localStorage.setItem(storageKey, collapsed ? '1' : '0');
        } else {
            document.body.classList.toggle('sidebar-enable');
        }
    });
});

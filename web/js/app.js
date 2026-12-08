document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('adminSidebar');

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            var isMobile = window.matchMedia('(max-width: 991.98px)').matches;
            sidebar.classList.toggle(isMobile ? 'open' : 'collapsed');
        });
    }
});
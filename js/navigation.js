
document.addEventListener('DOMContentLoaded', function () {

    const sidebar = document.getElementById('sidebar');
    const toggleButton = document.getElementById('sidebarToggle');
    const sidebarLogo = document.getElementById('sidebarLogo');

    if (!sidebar || !toggleButton || !sidebarLogo) return;

    // Default sidebar tertutup
    let isPinnedOpen = localStorage.getItem('vieb​​ooSidebarOpen') === 'true';

    const iconClosed = '/book-tracker/assets/icons/sidebar1.svg';
    const iconOpen = '/book-tracker/assets/icons/sidebar2.svg';

    function updateSidebar() {
        sidebar.classList.toggle('is-collapsed', !isPinnedOpen);

        document.body.classList.toggle(
            'sidebar-is-collapsed',
            !isPinnedOpen
        );

        sidebarLogo.src = isPinnedOpen ? iconOpen : iconClosed;
    }

    // Hover hanya mengganti icon
    toggleButton.addEventListener('mouseenter', function () {
        if (!isPinnedOpen) {
            sidebarLogo.src = iconOpen;
        }
    });

    toggleButton.addEventListener('mouseleave', function () {
        if (!isPinnedOpen) {
            sidebarLogo.src = iconClosed;
        }
    });

    // Sidebar hanya berubah ketika diklik
    toggleButton.addEventListener('click', function () {
        isPinnedOpen = !isPinnedOpen;

        localStorage.setItem(
            'vieb​​ooSidebarOpen',
            isPinnedOpen ? 'true' : 'false'
        );

        updateSidebar();
    });

    updateSidebar();

});
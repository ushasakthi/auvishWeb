    </div>
</div>

<footer>
    <div class="footer-bottom">
        <p>&copy; 2026 Powered by <strong>Auvish Closet</strong>. All Rights Reserved.</p>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            var sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
            }
        });
    }

    var adminUserMenu = document.getElementById('adminUserMenu');
    var adminUserMenuBtn = document.getElementById('adminUserMenuBtn');
    if (adminUserMenu && adminUserMenuBtn) {
        adminUserMenuBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            adminUserMenu.classList.toggle('open');
        });

        document.addEventListener('click', function (event) {
            if (!adminUserMenu.contains(event.target)) {
                adminUserMenu.classList.remove('open');
            }
        });
    }

    var navToggles = document.querySelectorAll('[data-nav-toggle]');
    navToggles.forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            var parentItem = toggle.closest('.nav-item');
            var submenuId = toggle.getAttribute('data-nav-toggle');
            var submenu = submenuId ? document.getElementById(submenuId) : null;
            if (!parentItem || !submenu) {
                return;
            }

            var isOpen = parentItem.classList.toggle('open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });
});
</script>
</body>
</html>

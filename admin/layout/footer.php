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
});
</script>
</body>
</html>

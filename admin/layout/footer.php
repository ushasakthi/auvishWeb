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

    if (window.jQuery) {
        var activeLink = localStorage.getItem('activeNavLink');
        if (activeLink) {
            $('.nav-link').removeClass('active-btn');
            $('.nav-link[href="' + activeLink + '"]').addClass('active-btn');
        }

        $('.nav-link').on('click', function () {
            $('.nav-link').removeClass('active-btn');
            $(this).addClass('active-btn');
            localStorage.setItem('activeNavLink', $(this).attr('href'));
        });
    }
});
</script>
</body>
</html>

<?php include("../layout/header.php"); ?>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap');

    :root {
        --bg: #f8f4ef;
        --ink: #1e1a17;
        --brand: #9f3d2a;
        --brand-soft: #f3ddd4;
        --card: #ffffff;
        --muted: #6b625b;
        --line: #e8ddd4;
        --shadow: 0 18px 40px rgba(30, 26, 23, 0.08);
    }

    body {
        font-family: "Manrope", sans-serif !important;
        background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%) !important;
        color: var(--ink) !important;
    }

    .active-btn,
    .nav-link:hover,
    .nav-link.active {
        background-color: var(--brand-soft) !important;
        color: var(--brand) !important;
    }

    .sidebar {
        background: #f4eee8 !important;
        border-right: 1px solid var(--line) !important;
        box-shadow: none !important;
    }

    .sidebar-header {
        background: transparent !important;
        border-bottom: 1px solid var(--line);
    }

    .sidebar .logo {
        font-family: "Prata", serif;
        color: var(--brand);
        letter-spacing: 0.03em;
    }

    .nav-link {
        color: #3f342d !important;
        border-radius: 999px;
        font-weight: 700;
    }

    #sidebarToggle {
        border: 1px solid var(--line);
        background: #fff;
        color: var(--brand);
        border-radius: 10px;
    }

    .welcome {
        margin: 2.8rem auto 0;
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 18px;
        box-shadow: var(--shadow);
        padding: 1.4rem;
        max-width: 840px;
        text-align: center;
    }

    .welcome h1 {
        font-family: "Prata", serif;
        font-size: clamp(1.5rem, 2.8vw, 2.1rem);
        margin-bottom: 0.6rem;
        color: var(--ink);
    }

    .welcome h1 span {
        color: var(--brand);
    }

    .welcome p {
        margin: 0;
        color: #463a33;
        line-height: 1.6;
        font-size: 0.98rem;
    }

    .footer-bottom {
        background: #171311;
        color: #bcae9f;
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        padding: 1rem 5vw 1.25rem;
        text-align: center;
    }

    .footer-bottom strong {
        color: #f5ece6;
    }
</style>

<section class="welcome">
    <h1>Welcome <span>Admin</span></h1>
    <p>
        Manage your store operations from this dashboard. Add products, handle support/inquiry requests,
        and keep your storefront content updated in one place.
    </p>
</section>

<?php include("../layout/footer.php"); ?>



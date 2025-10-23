<?php
require_once 'config.php';
require_once 'functions.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Pawcket - Take Control of Your Finances</title>
    <style>
        body.landing {
            padding-top: 59px;
            background-image: none;
            background-color: var(--md-background, #f8f9fa);
        }
        .navbar-landing {
            background-color: #07257a !important;
        }
        .hero-section {
            background-color: var(--md-primary, #6200ee);
            color: var(--md-on-primary, #ffffff);
            padding: 6rem 0;
            text-align: center;
        }
        .hero-section h1 {
            font-size: 3rem;
            font-weight: bold;
        }
        .hero-section p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
        }
        .features-section {
            padding: 4rem 0;
        }
        .feature-icon {
            font-size: 3rem;
            color: var(--md-primary,rgb(26, 95, 224));
            margin-bottom: 1rem;
        }
        .cta-section {
            background-color: var(--md-surface, #ffffff);
            padding: 4rem 0;
            text-align: center;
        }
        .footer-landing {
            background-color: var(--md-surface, #ffffff);
            color: var(--md-on-surface, #000000);
            padding: 2rem 0;
            border-top: 1px solid #e9ecef;
        }
    </style>
</head>
<body class="landing">

    <style>
    .navbar {
        background: linear-gradient(135deg, rgba(106, 17, 203, 0.85) 0%, rgba(37, 117, 252, 0.85) 100%);
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
    }

    .navbar-brand {
        color: white;
        font-weight: 700;
        letter-spacing: 0.5px;
        transition: transform 0.3s ease;
    }

    .navbar-brand:hover {
        transform: translateY(-2px);
        color: white;
    }

    .nav-link {
        position: relative;
        color: rgba(255, 255, 255, 0.9) !important;
        font-weight: 500;
        padding: 0.5rem 1rem;
        transition: all 0.3s ease;
    }

    .nav-link:hover {
        color: white !important;
        transform: translateY(-2px);
    }

    .nav-link::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: 0;
        left: 50%;
        background-color: white;
        transition: all 0.3s ease;
        transform: translateX(-50%);
        opacity: 0;
    }

    .nav-link:hover::after {
        width: 70%;
        opacity: 1;
    }

    .btn {
        transition: all 0.3s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
    .navbar-brand img {
    height: 60px;           /* Adjust size */
    display: inline-block;
    vertical-align: middle; /* Align with text if any */
    mix-blend-mode: lighten; /* Optional for blending with colored navbar */
}
.navbar {
    background: linear-gradient(135deg, rgba(106, 17, 203, 0.85) 0%, rgba(37, 117, 252, 0.85) 100%);
}
.navbar-brand img {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    border-radius: 4px; /* optional for rounded edges */
}

    </style>

    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="assets/logo.png" alt="Logo">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-outline-light btn-sm" href="login.php" style="border-radius: 8px;">Log In</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-light btn-sm" href="register.php" style="border-radius: 8px; color: #6A11CB; font-weight: 600;">Sign Up</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    

    <section class="hero-section">
        <div class="container">
            <h1>Take Control of Your Finances with Pawcket</h1>
            <p class="lead">Sniff out spending, stash your savings, and watch your finances grow.</p>
            <a href="register.php" class="btn btn-light btn-lg" style="color: var(--md-primary, #6200ee);">Get Started for Free</a>
            <a href="login.php" class="btn btn-outline-light btn-lg ms-2">Log In</a>
        </div>
    </section>

    <section id="features" class="features-section">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Pawcket?</h2>
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <i class="bi bi-journal-check feature-icon"></i>
                    <h4>Effortless Tracking</h4>
                    <p>Quickly log your expenses and income sources. Stay organized and see where your money goes.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <i class="bi bi-piggy-bank feature-icon"></i>
                    <h4>Smart Budgeting</h4>
                    <p>Set monthly budgets for different categories and easily monitor your spending against them.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <i class="bi bi-graph-up-arrow feature-icon"></i>
                    <h4>Insightful Analytics</h4>
                    <p>Visualize your financial habits with charts showing spending trends and category breakdowns.</p>
                </div>
                 <div class="col-md-4 mb-4">
                    <i class="bi bi-bullseye feature-icon"></i>
                    <h4>Goal Achievement</h4>
                    <p>Define your financial goals, track your progress, and stay motivated to reach your targets.</p>
                </div>
                 <div class="col-md-4 mb-4">
                    <i class="bi bi-calendar-check feature-icon"></i>
                    <h4>Recurring Payments</h4>
                    <p>Manage subscriptions and regular bills automatically so you never miss a payment.</p>
                </div>
                 <div class="col-md-4 mb-4">
                    <i class="bi bi-tags feature-icon"></i>
                    <h4>Custom Categories</h4>
                    <p>Organize your spending your way by creating and managing personalized expense categories.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container">
            <h2>Ready to manage your money better?</h2>
            <p class="lead mb-4">Sign up now and start your journey towards financial clarity.</p>
            <a href="register.php" class="btn btn-primary btn-lg">Sign Up for Free</a>
        </div>
    </section>

    <footer class="footer-landing">
        <div class="container text-center">
             <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?>  Pawcket – Less Stress, More Paw-sperity 🐾</p>
             </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ora | Project Management System</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body>

<header class="border-bottom bg-white sticky-top">
  <nav class="py-3">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-3 d-flex align-items-center">
          <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold brand-title mb-0" href="#home">
            <span class="brand-box"></span>
            <span>Ora</span>
          </a>
        </div>

        <div class="col-6">
          <ul class="nav justify-content-center">
            <li class="nav-item">
              <a class="nav-link fw-medium" href="#home">Home</a>
            </li>
            <li class="nav-item">
              <a class="nav-link fw-medium" href="#features">Features</a>
            </li>
            <li class="nav-item">
              <a class="nav-link fw-medium" href="#about">About</a>
            </li>
          </ul>
        </div>

        <div class="col-3 d-flex justify-content-end align-items-center gap-2">
          <a href="login.php" class="btn btn-outline-primary px-4">Login</a>
          <a href="register.php" class="btn btn-primary px-4">Get Started</a>
        </div>
      </div>
    </div>
  </nav>
</header>

  <main>
    <section class="hero-section py-5 py-lg-6" id="home">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-9">
            <span class="hero-badge">Built for focused teams</span>
            <h1 class="hero-title mt-3 mb-3">Plan better. Ship faster. Stay on top of every deadline.</h1>
            <p class="hero-text mb-4">
              Ora is your all-in-one task and planning workspace. Organize priorities, track progress, and keep everyone aligned without the noise.
            </p>
            <div class="hero-actions d-flex flex-wrap gap-3 justify-content-center">
              <a href="register.php" class="btn btn-primary btn-lg px-4">Start For Free</a>
              <a href="#features" class="btn btn-outline-primary btn-lg px-4">See Features</a>
            </div>
            <div class="hero-metrics mt-4">
              <div class="metric-item">
                <strong>10x</strong>
                <span>clearer task visibility</span>
              </div>
              <div class="metric-item">
                <strong>99%</strong>
                <span>deadline tracking accuracy</span>
              </div>
              <div class="metric-item">
                <strong>24/7</strong>
                <span>access to your workspace</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-5" id="features">
      <div class="container">
        <div class="text-center mb-5">
          <h2 class="section-title mb-3">Everything you need to run work smoothly</h2>
          <p class="section-text mx-auto mb-0">
            From daily to-dos to high-priority milestones, Ora gives you a clean system to keep momentum every day.
          </p>
        </div>

        <div class="row g-4">
          <div class="col-md-6 col-lg-4">
            <article class="saas-card h-100">
              <span class="saas-icon">01</span>
              <h3>Smart Task Lists</h3>
              <p>Create, organize, and filter tasks by status and priority so your team always knows what to do next.</p>
            </article>
          </div>
          <div class="col-md-6 col-lg-4">
            <article class="saas-card h-100">
              <span class="saas-icon">02</span>
              <h3>Calendar View</h3>
              <p>Visualize deadlines in one timeline and catch schedule conflicts before they become blockers.</p>
            </article>
          </div>
          <div class="col-md-6 col-lg-4">
            <article class="saas-card h-100">
              <span class="saas-icon">03</span>
              <h3>Focused Notes</h3>
              <p>Capture ideas and meeting notes beside your tasks so context is never lost during execution.</p>
            </article>
          </div>
        </div>

        <div class="row align-items-center g-4 g-lg-5 mt-2">
          <div class="col-lg-6">
            <img src="images/im2.png" alt="Ora tasks board preview" class="feature-box" />
          </div>
          <div class="col-lg-6">
            <img src="images/im3.png" alt="Ora calendar preview" class="feature-box" />
          </div>
        </div>
      </div>
    </section>

    <section class="py-5" id="about">
      <div class="container">
        <div class="cta-panel text-center">
          <h2 class="section-title mb-3">Ready to simplify your workflow?</h2>
          <p class="section-text mx-auto mb-4">
            Join Ora and manage tasks, deadlines, and notes in one modern productivity hub.
          </p>
          <a href="register.php" class="btn btn-primary btn-lg px-5">Create Your Workspace</a>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer-wrap mt-5">
    <div class="container">
      <div class="footer-card">
        <div class="row g-4 g-lg-5">
          <div class="col-lg-5">
            <div class="d-flex align-items-center gap-2 mb-3 footer-brand">
              <span class="footer-logo-box"></span>
              <span>Ora</span>
            </div>
            <p class="footer-text">
              Ora helps you organize tasks, manage deadlines, and stay focused with a clean and simple productivity system.
            </p>
            <div class="d-flex gap-2">
              <a href="#" class="social-link">Fb</a>
              <a href="#" class="social-link">Ig</a>
              <a href="#" class="social-link">Ln</a>
              <a href="#" class="social-link">Gh</a>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="row g-4">
              <div class="col-6 col-md-4">
                <h3 class="footer-heading">Product</h3>
                <ul class="list-unstyled footer-links">
                  <li><a href="#features">Features</a></li>
                  <li><a href="#">Dashboard</a></li>
                  <li><a href="#">Calendar</a></li>
                  <li><a href="#">Notes</a></li>
                </ul>
              </div>

              <div class="col-6 col-md-4">
                <h3 class="footer-heading">Resources</h3>
                <ul class="list-unstyled footer-links">
                  <li><a href="#">Documentation</a></li>
                  <li><a href="#">Guide</a></li>
                  <li><a href="#">Support</a></li>
                  <li><a href="#">Updates</a></li>
                </ul>
              </div>

              <div class="col-12 col-md-4">
                <h3 class="footer-heading">Company</h3>
                <ul class="list-unstyled footer-links">
                  <li><a href="#about">About</a></li>
                  <li><a href="#">Contact</a></li>
                  <li><a href="#">Privacy</a></li>
                  <li><a href="#">Terms</a></li>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mt-4 pt-3 border-top">
          <p class="mb-0">© 2026 Ora. All rights reserved.</p>
          <div class="d-flex flex-wrap gap-3">
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Cookies</a>
          </div>
        </div>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/script.js"></script>
</body>
</html>
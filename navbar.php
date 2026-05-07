<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar-wrapper">
  <button
    class="btn sidebar-toggle d-lg-none"
    type="button"
    data-bs-toggle="offcanvas"
    data-bs-target="#sidebarOffcanvas"
    aria-controls="sidebarOffcanvas"
  >
    ☰
  </button>

  <div
    class="offcanvas-lg offcanvas-start sidebar-offcanvas"
    tabindex="-1"
    id="sidebarOffcanvas"
    aria-labelledby="sidebarOffcanvasLabel"
  >
    <div class="offcanvas-header d-lg-none">
      <a
        href="dashboard.php"
        class="brand-sidebar d-flex align-items-center gap-2 text-decoration-none"
        id="sidebarOffcanvasLabel"
      >
        <span class="brand-box"></span>
        <span>Ora</span>
      </a>

      <button
        type="button"
        class="btn-close"
        data-bs-dismiss="offcanvas"
        aria-label="Close"
      ></button>
    </div>

    <div class="offcanvas-body p-0">
      <aside class="sidebar d-flex flex-column">
        <div>
          <a
            href="dashboard.php"
            class="brand-sidebar d-none d-lg-flex align-items-center gap-2 text-decoration-none"
          >
            <span class="brand-box"></span>
            <span>Ora</span>
          </a>

          <nav class="sidebar-nav">
            <a
              href="dashboard.php"
              class="sidebar-link d-flex align-items-center gap-3 text-decoration-none <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"
            >
              <span class="sidebar-icon">⌘</span>
              <span>Dashboard</span>
            </a>

            <a
              href="tasks.php"
              class="sidebar-link d-flex align-items-center gap-3 text-decoration-none <?php echo ($current_page == 'tasks.php') ? 'active' : ''; ?>"
            >
              <span class="sidebar-icon">☰</span>
              <span>Tasks</span>
            </a>

            <a
              href="calendar.php"
              class="sidebar-link d-flex align-items-center gap-3 text-decoration-none <?php echo ($current_page == 'calendar.php') ? 'active' : ''; ?>"
            >
              <span class="sidebar-icon">▣</span>
              <span>Calendar</span>
            </a>

            <a
              href="notes.php"
              class="sidebar-link d-flex align-items-center gap-3 text-decoration-none <?php echo ($current_page == 'notes.php') ? 'active' : ''; ?>"
            >
              <span class="sidebar-icon">▤</span>
              <span>Notes</span>
            </a>
          </nav>
        </div>

        <div class="mt-auto">
          <nav class="sidebar-nav mb-3">
            <a
              href="profile.php"
              class="sidebar-link d-flex align-items-center gap-3 text-decoration-none <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>"
            >
              <span class="sidebar-icon">◉</span>
              <span>Profile</span>
            </a>

            <a
              href="logout.php"
              class="sidebar-link d-flex align-items-center gap-3 text-decoration-none"
            >
              <span class="sidebar-icon">⇦</span>
              <span>Logout</span>
            </a>
          </nav>

          <div class="sidebar-card">
            <h4>Stay Productive</h4>
            <p>Track your tasks and hit your goals.</p>
          </div>
        </div>
      </aside>
    </div>
  </div>
</div>
<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_authentication();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ora | Dashboard</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/navbar.css" />
  <link rel="stylesheet" href="css/dashboard.css" />
</head>
<body>
  <div class=" d-flex">
    <?php include 'navbar.php'; ?>

    <main class="dashboard-main flex-grow-1 p-4">
      <section class="page-head">
        <h1>Good day!</h1>
        <p>Here's what's on your plate today.</p>
      </section>

      <section class="stats-grid">
        <div class="stat-card">
          <p>Total Tasks</p>
          <h2 id="totalTasksCount">0</h2>
        </div>

        <div class="stat-card">
          <p>Completed</p>
          <h2 id="completedTasksCount">0</h2>
        </div>

        <div class="stat-card">
          <p>In Progress</p>
          <h2 id="inProgressTasksCount">0</h2>
        </div>

        <div class="stat-card">
          <p>Overdue</p>
          <h2 id="overdueTasksCount">0</h2>
        </div>
      </section>

      <section class="content-grid">
        <div class="progress-card">
          <div class="progress-title">OVERALL PROGRESS</div>

          <div class="progress-ring-wrap">
            <div class="progress-ring" id="overallProgressRing">
              <div class="progress-inner">
                <h3 id="overallProgressPercent">0%</h3>
                <span>complete</span>
              </div>
            </div>
          </div>

          <div class="progress-stats">
            <div class="mini-box">
              <h4 id="doneTasksCount">0</h4>
              <p>Done</p>
            </div>

            <div class="mini-box">
              <h4 id="remainingTasksCount">0</h4>
              <p>Remaining</p>
            </div>
          </div>
        </div>

        <div class="tasks-card">
          <div class="card-head">
            <div class="card-head-text">
              <h3>Priority Tasks</h3>
              <p>High-priority and due-soon tasks at a glance.</p>
            </div>
            <a href="tasks.php">See all →</a>
          </div>

          <div id="urgentTasksList"></div>
        </div>
      </section>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const TASKS_API = "tasks_api.php";

    const totalTasksCount = document.getElementById("totalTasksCount");
    const completedTasksCount = document.getElementById("completedTasksCount");
    const inProgressTasksCount = document.getElementById("inProgressTasksCount");
    const overdueTasksCount = document.getElementById("overdueTasksCount");
    const overallProgressPercent = document.getElementById("overallProgressPercent");
    const overallProgressRing = document.getElementById("overallProgressRing");
    const doneTasksCount = document.getElementById("doneTasksCount");
    const remainingTasksCount = document.getElementById("remainingTasksCount");
    const urgentTasksList = document.getElementById("urgentTasksList");
    let currentProgressValue = 0;

    document.addEventListener("DOMContentLoaded", refreshDashboard);

    // Keep dashboard fresh when returning to this tab/page.
    window.addEventListener("focus", refreshDashboard);
    document.addEventListener("visibilitychange", () => {
      if (!document.hidden) {
        refreshDashboard();
      }
    });

    async function getTasksFromApi() {
      const response = await fetch(`${TASKS_API}?action=list`, {
        method: "GET",
        credentials: "same-origin"
      });
      const data = await response.json();
      if (!data.ok) {
        throw new Error(data.error || "Unable to load tasks");
      }
      return Array.isArray(data.tasks) ? data.tasks : [];
    }

    function updateDashboardStats(tasks) {
      const completedTasks = tasks.filter((task) => isCompleted(task.status));
      const inProgressTasks = tasks.filter((task) => isInProgress(task.status));
      const overdueTasks = calculateOverdueTasks(tasks);

      totalTasksCount.textContent = String(tasks.length);
      completedTasksCount.textContent = String(completedTasks.length);
      inProgressTasksCount.textContent = String(inProgressTasks.length);
      overdueTasksCount.textContent = String(overdueTasks.length);

      calculateProgress(completedTasks.length, tasks.length);
    }

    function calculateOverdueTasks(tasks) {
      const today = getStartOfToday();

      return tasks.filter((task) => {
        if (isCompleted(task.status) || !task.date) {
          return false;
        }

        const dueDate = parseTaskDate(task.date);
        return Boolean(dueDate) && dueDate < today;
      });
    }

    function calculateProgress(completedCount, totalCount) {
      const percentage = totalCount > 0
        ? Math.round((completedCount / totalCount) * 100)
        : 0;
      const remainingCount = Math.max(totalCount - completedCount, 0);

      doneTasksCount.textContent = String(completedCount);
      remainingTasksCount.textContent = String(remainingCount);
      animateProgressRing(percentage);
    }

    function renderUrgentTasks(tasks) {
      const urgentTasks = tasks
        .filter((task) => !isCompleted(task.status))
        .filter((task) => {
          const highPriority = String(task.priority || "").toLowerCase() === "high";
          const daysUntilDue = getDaysUntilDue(task.date);
          const nearDueDate = daysUntilDue !== null && daysUntilDue >= 0 && daysUntilDue <= 2;

          return highPriority || nearDueDate;
        })
        .sort((firstTask, secondTask) => {
          const firstDate = parseTaskDate(firstTask.date);
          const secondDate = parseTaskDate(secondTask.date);

          if (!firstDate && !secondDate) {
            return 0;
          }
          if (!firstDate) {
            return 1;
          }
          if (!secondDate) {
            return -1;
          }
          return firstDate - secondDate;
        })
        .slice(0, 3);

      const cardsHtml = urgentTasks
        .map((task) => {
          const dueDateLabel = formatDate(task.date);
          const iconClass = String(task.priority || "").toLowerCase() === "high" ? "task-icon blue" : "task-icon";
          const safeTitle = escapeHtml(task.title || "Untitled task");
          const fullDescription = task.description || "No description";
          const safeDescription = escapeHtml(truncateText(fullDescription, 160));
          const safeFullDescription = escapeHtml(fullDescription);

          return `
            <div class="task-item">
              <div class="${iconClass}">◔</div>
              <div class="task-info">
                <h4>${safeTitle}</h4>
                <p title="${safeFullDescription}">${safeDescription}</p>
                <div class="task-tags">
                  <span class="tag urgent">${escapeHtml(task.priority || "Urgent")}</span>
                  <span class="tag date">${dueDateLabel}</span>
                </div>
              </div>
            </div>
          `;
        })
      ;
      urgentTasksList.innerHTML = cardsHtml.length
        ? cardsHtml.join("")
        : `
          <div class="task-item">
            <div class="task-icon">○</div>
            <div class="task-info">
              <h4>No priority tasks</h4>
              <p>Add tasks with high priority or near due dates.</p>
              <div class="task-tags">
                <span class="tag date">Empty</span>
              </div>
            </div>
          </div>
        `;
    }

    async function refreshDashboard() {
      try {
        const tasks = await getTasksFromApi();
        updateDashboardStats(tasks);
        renderUrgentTasks(tasks);
      } catch (error) {
        console.error(error);
        updateDashboardStats([]);
        renderUrgentTasks([]);
      }
    }

    function getStartOfToday() {
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      return today;
    }

    function parseTaskDate(dateString) {
      if (!dateString) {
        return null;
      }

      const parsedDate = new Date(`${dateString}T00:00:00`);
      return Number.isNaN(parsedDate.getTime()) ? null : parsedDate;
    }

    function getDaysUntilDue(dateString) {
      const dueDate = parseTaskDate(dateString);
      if (!dueDate) {
        return null;
      }

      const today = getStartOfToday();
      const millisecondsPerDay = 1000 * 60 * 60 * 24;
      return Math.ceil((dueDate - today) / millisecondsPerDay);
    }

    function isCompleted(status) {
      const normalizedStatus = String(status || "").trim().toLowerCase();
      return normalizedStatus === "completed" || normalizedStatus === "done";
    }

    function isInProgress(status) {
      const normalizedStatus = String(status || "").trim().toLowerCase();
      return normalizedStatus === "in-progress"
        || normalizedStatus === "in progress"
        || normalizedStatus === "pending";
    }

    function formatDate(dateString) {
      const date = parseTaskDate(dateString);
      if (!date) {
        return "No date";
      }

      return date.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
    }

    function escapeHtml(value) {
      return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
    }

    function truncateText(value, maxLength) {
      const normalizedValue = String(value || "");
      if (normalizedValue.length <= maxLength) {
        return normalizedValue;
      }
      return `${normalizedValue.slice(0, maxLength - 1)}…`;
    }

    function animateProgressRing(targetValue) {
      const animationDuration = 550;
      const animationStart = performance.now();
      const startValue = currentProgressValue;
      const valueDelta = targetValue - startValue;

      function step(now) {
        const elapsed = now - animationStart;
        const progress = Math.min(elapsed / animationDuration, 1);
        // Ease-out for a softer finish.
        const easedProgress = 1 - ((1 - progress) ** 3);
        const nextValue = Math.round(startValue + (valueDelta * easedProgress));

        updateProgressVisual(nextValue);

        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          currentProgressValue = targetValue;
          updateProgressVisual(targetValue);
        }
      }

      requestAnimationFrame(step);
    }

    function updateProgressVisual(value) {
      const safeValue = Math.max(0, Math.min(100, value));
      overallProgressPercent.textContent = `${safeValue}%`;
      overallProgressRing.style.background = `conic-gradient(#4a4fd3 0 ${safeValue}%, #e7e8ee ${safeValue}% 100%)`;
    }
  </script>
</body>
</html>
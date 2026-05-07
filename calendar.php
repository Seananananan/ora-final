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
  <title>Ora | Calendar</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/navbar.css" />
  <link rel="stylesheet" href="css/calendar.css" />
</head>
<body>
  <div class="dashboard-layout d-flex">
    <?php include 'navbar.php'; ?>

    <main class="calendar-main flex-grow-1 p-4">
      

      <section class="calendar-content">
        <div class="calendar-page-head">
          <h1>Calendar</h1>
          <p>View your tasks by deadline</p>
        </div>

        <div class="calendar-layout">
          <div class="calendar-main-column">
            <section class="calendar-board">
              <div class="calendar-board-head">
                <h2 id="calendarMonthLabel">April 2026</h2>
                <div class="calendar-nav">
                  <button type="button" class="calendar-nav-btn" id="prevMonthBtn">&#8249;</button>
                  <button type="button" class="calendar-nav-btn" id="nextMonthBtn">&#8250;</button>
                </div>
              </div>

              <div class="calendar-weekdays">
                <span>Sun</span>
                <span>Mon</span>
                <span>Tue</span>
                <span>Wed</span>
                <span>Thu</span>
                <span>Fri</span>
                <span>Sat</span>
              </div>

              <div class="calendar-grid" id="calendarGrid"></div>
            </section>

            <section class="calendar-notes-panel day-notes-section">
              <div class="day-notes-head">
                <h4>Notes</h4>
                <span class="day-notes-count" id="dayNotesCount">0</span>
              </div>
              <div class="day-notes-empty" id="dayNotesEmptyState">
                <p>There are no notes for this day.</p>
              </div>
              <div class="day-notes-list" id="dayNotesList"></div>
            </section>
          </div>

          <aside class="calendar-sidepanel">
            <div class="sidepanel-head">
              <h3 id="selectedDateLabel">Monday, April 27</h3>
              <p id="selectedDateTaskCount">0 tasks</p>
            </div>

            <div class="sidepanel-empty" id="sidepanelEmptyState">
              <p>No tasks due on this day</p>
            </div>

            <div class="day-task-list" id="dayTaskList"></div>

            <div class="priority-legend">
              <h4>Priority</h4>

              <div class="legend-item">
                <span class="legend-dot low"></span>
                <span>Low</span>
              </div>

              <div class="legend-item">
                <span class="legend-dot medium"></span>
                <span>Medium</span>
              </div>

              <div class="legend-item">
                <span class="legend-dot high"></span>
                <span>High</span>
              </div>
            </div>
          </aside>
        </div>
      </section>
    </main>
  </div>

  <div class="modal fade" id="calendarTaskModal" tabindex="-1" aria-labelledby="calendarTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 shadow">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold fs-4" id="calendarTaskModalLabel">Task Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-2">
          <h6 class="mb-2" id="modalTaskTitle">-</h6>
          <p class="text-muted small mb-3" id="modalTaskDescription">No description</p>
          <div class="d-flex gap-2 align-items-center mb-3">
            <span class="badge text-bg-light" id="modalTaskDate">-</span>
            <span class="badge text-bg-light" id="modalTaskPriority">-</span>
            <span class="badge text-bg-light" id="modalTaskStatus">-</span>
          </div>
          <a href="tasks.php" class="btn btn-primary btn-sm">Open full task manager</a>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    const TASKS_API = "tasks_api.php";
    const NOTES_API = "notes_api.php";
    const monthLabel = document.getElementById("calendarMonthLabel");
    const calendarGrid = document.getElementById("calendarGrid");
    const prevMonthBtn = document.getElementById("prevMonthBtn");
    const nextMonthBtn = document.getElementById("nextMonthBtn");
    const selectedDateLabel = document.getElementById("selectedDateLabel");
    const selectedDateTaskCount = document.getElementById("selectedDateTaskCount");
    const sidepanelEmptyState = document.getElementById("sidepanelEmptyState");
    const dayTaskList = document.getElementById("dayTaskList");
    const dayNotesList = document.getElementById("dayNotesList");
    const dayNotesEmptyState = document.getElementById("dayNotesEmptyState");
    const dayNotesCount = document.getElementById("dayNotesCount");

    const calendarTaskModalElement = document.getElementById("calendarTaskModal");
    const calendarTaskModal = new bootstrap.Modal(calendarTaskModalElement);

    let allTasks = [];
    let allNotes = [];
    let viewedMonthDate = new Date();
    let selectedDate = toDateKey(new Date());

    function toDateKey(date) {
      const year = date.getFullYear();
      const month = String(date.getMonth() + 1).padStart(2, "0");
      const day = String(date.getDate()).padStart(2, "0");
      return `${year}-${month}-${day}`;
    }

    async function fetchTasks() {
      const response = await fetch(`${TASKS_API}?action=list`, {
        method: "GET",
        credentials: "same-origin"
      });
      const data = await response.json();
      if (!data.ok) {
        throw new Error(data.error || "Unable to load tasks");
      }
      allTasks = Array.isArray(data.tasks) ? data.tasks.filter((task) => Boolean(task.date)) : [];
    }

    async function fetchNotes() {
      const response = await fetch(`${NOTES_API}?action=list`, {
        method: "GET",
        credentials: "same-origin"
      });
      const data = await response.json();
      if (!data.ok) {
        throw new Error(data.error || "Unable to load notes");
      }
      allNotes = Array.isArray(data.notes) ? data.notes : [];
    }

    function escapeHtml(value) {
      return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
    }

    function normalizePriority(priority) {
      const map = {
        low: "low",
        medium: "medium",
        high: "high",
        urgent: "high",
        critical: "high"
      };
      return map[String(priority || "").toLowerCase()] || "low";
    }

    function formatPrettyDate(dateKey) {
      if (!dateKey) {
        return "No date";
      }
      const parsedDate = new Date(`${dateKey}T00:00:00`);
      return parsedDate.toLocaleDateString("en-US", {
        weekday: "long",
        month: "long",
        day: "numeric"
      });
    }

    function renderCalendar(date) {
      const year = date.getFullYear();
      const month = date.getMonth();
      const firstDay = new Date(year, month, 1).getDay();
      const daysInMonth = new Date(year, month + 1, 0).getDate();

      monthLabel.textContent = date.toLocaleString("en-US", {
        month: "long",
        year: "numeric"
      });

      calendarGrid.innerHTML = "";

      for (let i = 0; i < firstDay; i++) {
        const emptyCell = document.createElement("div");
        emptyCell.className = "calendar-day empty";
        calendarGrid.appendChild(emptyCell);
      }

      for (let day = 1; day <= daysInMonth; day++) {
        const cellDate = new Date(year, month, day);
        const cellDateKey = toDateKey(cellDate);
        const cell = document.createElement("div");
        const number = document.createElement("span");
        const dotContainer = document.createElement("div");

        cell.className = "calendar-day";
        cell.dataset.date = cellDateKey;
        number.className = "day-number";
        number.textContent = day;
        dotContainer.className = "day-dots";

        if (cellDateKey === selectedDate) {
          cell.classList.add("active");
        }

        cell.appendChild(number);
        cell.appendChild(dotContainer);
        calendarGrid.appendChild(cell);
      }

      renderCalendarTasks();
      displayDayDetails(selectedDate);
    }

    // Reads loaded DB tasks and injects priority dots in matching calendar cells.
    function renderCalendarTasks() {
      const datePriorityMap = {};

      allTasks.forEach((task) => {
        if (!task || !task.date) {
          return;
        }

        const priorityClass = normalizePriority(task.priority);
        if (!datePriorityMap[task.date]) {
          datePriorityMap[task.date] = [];
        }
        datePriorityMap[task.date].push(priorityClass);
      });

      const dayCells = calendarGrid.querySelectorAll(".calendar-day[data-date]");
      dayCells.forEach((cell) => {
        const dotContainer = cell.querySelector(".day-dots");
        const priorities = datePriorityMap[cell.dataset.date] || [];

        dotContainer.innerHTML = "";
        priorities.slice(0, 4).forEach((priority) => {
          const dot = document.createElement("span");
          dot.className = `dot ${priority}`;
          dotContainer.appendChild(dot);
        });
      });
    }

    // Uses YYYY-MM-DD comparison so selected calendar date matches task.date exactly.
    function displayDayDetails(dateKey) {
      selectedDate = dateKey;
      selectedDateLabel.textContent = formatPrettyDate(dateKey);

      const matchingTasks = allTasks.filter((task) => task.date === dateKey);
      const matchingTaskIds = new Set(
        matchingTasks.map((task) => Number(task.id)).filter((id) => Number.isFinite(id))
      );
      const matchingNotes = allNotes
        .filter((note) => note.task_id !== null && matchingTaskIds.has(Number(note.task_id)))
        .sort((first, second) => second.timestamp - first.timestamp);
      selectedDateTaskCount.textContent = `${matchingTasks.length} task${matchingTasks.length === 1 ? "" : "s"}`;

      if (!matchingTasks.length) {
        sidepanelEmptyState.style.display = "flex";
        dayTaskList.style.display = "none";
        dayTaskList.innerHTML = "";
      } else {
        sidepanelEmptyState.style.display = "none";
        dayTaskList.style.display = "grid";
        dayTaskList.innerHTML = matchingTasks
          .map((task) => {
            const badgeClass = normalizePriority(task.priority);
            const statusLabel = String(task.status || "Pending");
            const statusClass = statusLabel.toLowerCase() === "completed" ? "completed" : "pending";
            return `
              <button
                type="button"
                class="day-task-item ${statusClass}"
                data-task-id="${task.id}"
              >
                <span class="day-task-dot ${badgeClass}"></span>
                <div class="day-task-copy">
                  <strong class="${statusClass === "completed" ? "task-title-completed" : ""}">${escapeHtml(task.title || "Untitled task")}</strong>
                  <span class="day-task-status-badge ${statusClass}">${escapeHtml(statusLabel.toLowerCase())}</span>
                </div>
              </button>
            `;
          })
          .join("");
      }

      if (!matchingNotes.length) {
        dayNotesCount.textContent = "0";
        dayNotesEmptyState.style.display = "flex";
        dayNotesList.style.display = "none";
        dayNotesList.innerHTML = "";
      } else {
        dayNotesCount.textContent = String(matchingNotes.length);
        dayNotesEmptyState.style.display = "none";
        dayNotesList.style.display = "grid";
        dayNotesList.innerHTML = matchingNotes
          .map((note) => `
            <article class="day-note-item">
              <div class="day-note-head">
                <strong>${escapeHtml(note.title)}</strong>
                <span class="day-note-link">${escapeHtml(note.task_title || "")}</span>
              </div>
              <p>${escapeHtml(note.content || "No note content")}</p>
            </article>
          `)
          .join("");
      }
    }

    function markSelectedCell() {
      const allDayCells = calendarGrid.querySelectorAll(".calendar-day[data-date]");
      allDayCells.forEach((cell) => {
        cell.classList.toggle("active", cell.dataset.date === selectedDate);
      });
    }

    function showTaskModal(taskId) {
      const task = allTasks.find((item) => Number(item.id) === Number(taskId));
      if (!task) {
        return;
      }

      document.getElementById("modalTaskTitle").textContent = task.title || "Untitled task";
      document.getElementById("modalTaskDescription").textContent = task.description || "No description";
      document.getElementById("modalTaskDate").textContent = formatPrettyDate(task.date);
      document.getElementById("modalTaskPriority").textContent = task.priority || "Low";
      document.getElementById("modalTaskStatus").textContent = task.status || "Pending";
      calendarTaskModal.show();
    }

    prevMonthBtn.addEventListener("click", () => {
      viewedMonthDate = new Date(viewedMonthDate.getFullYear(), viewedMonthDate.getMonth() - 1, 1);
      renderCalendar(viewedMonthDate);
      markSelectedCell();
    });

    nextMonthBtn.addEventListener("click", () => {
      viewedMonthDate = new Date(viewedMonthDate.getFullYear(), viewedMonthDate.getMonth() + 1, 1);
      renderCalendar(viewedMonthDate);
      markSelectedCell();
    });

    calendarGrid.addEventListener("click", (event) => {
      const clickedCell = event.target.closest(".calendar-day[data-date]");
      if (!clickedCell) {
        return;
      }

      selectedDate = clickedCell.dataset.date;
      markSelectedCell();
      displayDayDetails(selectedDate);
    });

    dayTaskList.addEventListener("click", (event) => {
      const taskButton = event.target.closest(".day-task-item");
      if (!taskButton) {
        return;
      }
      showTaskModal(taskButton.dataset.taskId);
    });

    async function refreshCalendarData() {
      await Promise.all([fetchTasks(), fetchNotes()]);
      renderCalendar(viewedMonthDate);
      markSelectedCell();
    }

    window.addEventListener("focus", () => {
      refreshCalendarData().catch((error) => {
        console.error(error);
      });
    });

    refreshCalendarData().catch((error) => {
      console.error(error);
      dayTaskList.innerHTML = '<div class="sidepanel-empty"><p>Unable to load calendar data.</p></div>';
    });
  </script>
</body>
</html>
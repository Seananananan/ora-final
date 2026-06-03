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
  <title>Ora | Tasks</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/navbar.css" />
  <link rel="stylesheet" href="css/tasks.css" />
</head>
<body>
  <div class="d-flex">
    <?php include 'navbar.php'; ?>

    <main class="tasks-main flex-grow-1 p-4">
     

      <section class="tasks-content">
        <div class="tasks-header">
          <div>
            <h1>Tasks</h1>
            <p id="totalTasksText">0 total tasks</p>
          </div>
          <a href="#" class="new-task-btn">+ New Task</a>
        </div>

        <div class="tasks-toolbar">
          <div class="search-box">
            <span class="search-icon">⌕</span>
            <input type="text" id="taskSearchInput" placeholder="Search tasks..." />
          </div>

          <select class="status-filter" id="priorityFilter">
            <option value="All">All Status</option>
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
            <option value="Completed">Completed</option>
          </select>
        </div>

        <div class="tasks-empty-state" id="tasksEmptyState">
          <p>No tasks to display yet. Create one to get started.</p>
        </div>

        <div class="task-section" id="highSection">
          <h2 class="task-section-heading">
            <span class="status-label status-high">High</span>
            <span class="status-count" id="highCount">0</span>
          </h2>
          <div class="task-grid" id="highTaskGrid"></div>
        </div>

        <div class="task-section" id="mediumSection">
          <h2 class="task-section-heading">
            <span class="status-label status-medium">Medium</span>
            <span class="status-count" id="mediumCount">0</span>
          </h2>
          <div class="task-grid" id="mediumTaskGrid"></div>
        </div>

        <div class="task-section" id="lowSection">
          <h2 class="task-section-heading">
            <span class="status-label status-low">Low</span>
            <span class="status-count" id="lowCount">0</span>
          </h2>
          <div class="task-grid" id="lowTaskGrid"></div>
        </div>

        <div class="task-section" id="completedSection">
          <h2 class="task-section-heading">
            <span class="status-label status-completed">Completed</span>
            <span class="status-count" id="completedCount">0</span>
          </h2>
          <div class="task-grid" id="completedTaskGrid"></div>
        </div>
      </section>
    </main>
  </div>

  <div class="modal fade" id="newTaskModal" tabindex="-1" aria-labelledby="newTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered new-task-modal-dialog">
      <div class="modal-content border-0 rounded-4 shadow new-task-modal-content">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold fs-3" id="newTaskModalLabel">New Task</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-3">
          <form id="taskForm">
            <div class="mb-3">
              <label for="taskTitle" class="form-label">Title</label>
              <input type="text" class="form-control" id="taskTitle" placeholder="Task title..." maxlength="120" required />
            </div>

            <div class="mb-3">
              <label for="taskDescription" class="form-label">Description</label>
              <textarea class="form-control task-description-field" id="taskDescription" rows="4" maxlength="400" placeholder="What needs to be done?" style="resize:none;height:140px;min-height:140px;max-height:140px;overflow-y:auto;overflow-x:hidden;"></textarea>
              <div class="task-description-meta">
                <small class="text-body-secondary">Keep it clear and actionable.</small>
                <small class="text-body-secondary"><span id="taskDescriptionCount">0</span>/400</small>
              </div>
            </div>

            <div class="mb-3">
              <label for="taskPriority" class="form-label">Priority</label>
              <select class="form-select" id="taskPriority" required>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
              </select>
            </div>

            <div class="mb-4">
              <label for="taskDate" class="form-label">Due Date</label>
              <input type="date" class="form-control" id="taskDate" required />
            </div>

            <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
              <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary px-4" id="taskSubmitButton">Create Task</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    /**
     * Task shape:
     * {
     *   id: number,
     *   title: string,
     *   description: string,
     *   priority: "High" | "Medium" | "Low",
     *   date: string (YYYY-MM-DD),
     *   status: "Pending" | "Completed"
     * }
     */
    const API_ENDPOINT = "tasks_api.php";
    // Keep legacy pages (dashboard/calendar/notes) working during migration.
    const LEGACY_TASKS_STORAGE_KEY = "ora_tasks";
    let tasks = [];
    let editingTaskId = null;

    async function fetchTasks() {
      const response = await fetch(`${API_ENDPOINT}?action=list`, {
        method: "GET",
        credentials: "same-origin",
      });
      const data = await response.json();
      if (!data.ok) {
        throw new Error(data.error || "Unable to load tasks");
      }
      tasks = Array.isArray(data.tasks) ? data.tasks : [];
      localStorage.setItem(LEGACY_TASKS_STORAGE_KEY, JSON.stringify(tasks));
      return tasks;
    }

    async function apiRequest(action, payload) {
      const body = new URLSearchParams({
        action,
        ...payload,
      });

      const response = await fetch(API_ENDPOINT, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
        },
        body,
        credentials: "same-origin",
      });

      const data = await response.json();
      if (!data.ok) {
        throw new Error(data.error || "Request failed");
      }
      return data;
    }

    const newTaskButton = document.querySelector(".new-task-btn");
    const newTaskModalElement = document.getElementById("newTaskModal");
    const newTaskModal = new bootstrap.Modal(newTaskModalElement);
    const taskForm = document.getElementById("taskForm");
    const taskTitleInput = document.getElementById("taskTitle");
    const taskDescriptionInput = document.getElementById("taskDescription");
    const taskPriorityInput = document.getElementById("taskPriority");
    const taskDateInput = document.getElementById("taskDate");
    const taskSubmitButton = document.getElementById("taskSubmitButton");
    const taskDescriptionCount = document.getElementById("taskDescriptionCount");
    const taskSearchInput = document.getElementById("taskSearchInput");
    const priorityFilter = document.getElementById("priorityFilter");
    const totalTasksText = document.getElementById("totalTasksText");

    const highTaskGrid = document.getElementById("highTaskGrid");
    const mediumTaskGrid = document.getElementById("mediumTaskGrid");
    const lowTaskGrid = document.getElementById("lowTaskGrid");
    const completedTaskGrid = document.getElementById("completedTaskGrid");
    const highSection = document.getElementById("highSection");
    const mediumSection = document.getElementById("mediumSection");
    const lowSection = document.getElementById("lowSection");
    const completedSection = document.getElementById("completedSection");
    const tasksEmptyState = document.getElementById("tasksEmptyState");
    const highCount = document.getElementById("highCount");
    const mediumCount = document.getElementById("mediumCount");
    const lowCount = document.getElementById("lowCount");
    const completedCount = document.getElementById("completedCount");

    newTaskButton.addEventListener("click", (event) => {
      event.preventDefault();
      openCreateTaskModal();
    });

    taskForm.addEventListener("submit", (event) => {
      event.preventDefault();
      upsertTask();
    });

    taskSearchInput.addEventListener("input", () => {
      renderTasks();
    });

    taskDescriptionInput.addEventListener("input", updateDescriptionCount);

    priorityFilter.addEventListener("change", () => {
      renderTasks();
    });

    document.addEventListener("click", (event) => {
      const actionButton = event.target.closest("[data-action]");
      if (!actionButton) {
        return;
      }

      const taskId = Number(actionButton.dataset.id);
      const action = actionButton.dataset.action;

      if (action === "edit") {
        editTask(taskId);
      } else if (action === "delete") {
        deleteTask(taskId);
      } else if (action === "complete") {
        markTaskAsCompleted(taskId);
      }
    });

    fetchTasks()
      .then(() => renderTasks())
      .catch((error) => {
        console.error(error);
        alert("Unable to load tasks from the database.");
      });

    function openCreateTaskModal() {
      editingTaskId = null;
      taskForm.reset();
      taskPriorityInput.value = "Low";
      setTaskDateMinimum();
      updateDescriptionCount();
      taskSubmitButton.textContent = "Create Task";
      document.getElementById("newTaskModalLabel").textContent = "New Task";
      newTaskModal.show();
    }

    async function upsertTask() {
      const taskPayload = {
        title: taskTitleInput.value.trim(),
        description: taskDescriptionInput.value.trim(),
        priority: taskPriorityInput.value,
        date: taskDateInput.value,
      };

      if (!taskPayload.title || !taskPayload.date) {
        return;
      }

      try {
        if (editingTaskId === null) {
          await apiRequest("create", taskPayload);
        } else {
          await apiRequest("update", {
            task_id: editingTaskId,
            ...taskPayload,
          });
        }

        await fetchTasks();
        renderTasks();
        newTaskModal.hide();
      } catch (error) {
        console.error(error);
        alert("Unable to save task.");
      }
    }

    function editTask(taskId) {
      const taskToEdit = tasks.find((task) => task.id === taskId);
      if (!taskToEdit) {
        return;
      }

      editingTaskId = taskToEdit.id;
      taskTitleInput.value = taskToEdit.title;
      taskDescriptionInput.value = taskToEdit.description;
      taskPriorityInput.value = taskToEdit.priority;
      setTaskDateMinimum(taskToEdit.date);
      taskDateInput.value = taskToEdit.date;
      updateDescriptionCount();
      taskSubmitButton.textContent = "Update Task";
      document.getElementById("newTaskModalLabel").textContent = "Edit Task";
      newTaskModal.show();
    }

    function updateDescriptionCount() {
      taskDescriptionCount.textContent = taskDescriptionInput.value.length;
    }

    function setTaskDateMinimum(referenceDate = "") {
      const today = new Date().toISOString().split("T")[0];
      taskDateInput.min = referenceDate && referenceDate < today ? referenceDate : today;
    }

    async function deleteTask(taskId) {
      try {
        await apiRequest("delete", { task_id: taskId });
        await fetchTasks();
        renderTasks();
      } catch (error) {
        console.error(error);
        alert("Unable to delete task.");
      }
    }

    async function markTaskAsCompleted(taskId) {
      try {
        await apiRequest("complete", { task_id: taskId });
        await fetchTasks();
        renderTasks();
      } catch (error) {
        console.error(error);
        alert("Unable to mark task as completed.");
      }
    }

    function renderTasks() {
      const groupedTasks = {
        High: [],
        Medium: [],
        Low: [],
        Completed: [],
      };

      const searchValue = taskSearchInput.value.trim().toLowerCase();
      const selectedFilter = priorityFilter.value;

      const visibleTasks = tasks.filter((task) => {
        const taskSection = task.status === "Completed" ? "Completed" : task.priority;
        const passesFilter = selectedFilter === "All" || selectedFilter === taskSection;
        const passesSearch = !searchValue
          || task.title.toLowerCase().includes(searchValue)
          || task.description.toLowerCase().includes(searchValue);
        return passesFilter && passesSearch;
      });

      visibleTasks.forEach((task) => {
        if (task.status === "Completed") {
          groupedTasks.Completed.push(task);
        } else {
          groupedTasks[task.priority].push(task);
        }
      });

      highTaskGrid.innerHTML = renderTaskCards(groupedTasks.High);
      mediumTaskGrid.innerHTML = renderTaskCards(groupedTasks.Medium);
      lowTaskGrid.innerHTML = renderTaskCards(groupedTasks.Low);
      completedTaskGrid.innerHTML = renderTaskCards(groupedTasks.Completed);

      highCount.textContent = groupedTasks.High.length;
      mediumCount.textContent = groupedTasks.Medium.length;
      lowCount.textContent = groupedTasks.Low.length;
      completedCount.textContent = groupedTasks.Completed.length;
      totalTasksText.textContent = `${tasks.length} total tasks`;

      // Keep "All" view clean by hiding empty status sections.
      const sectionMeta = [
        { name: "High", element: highSection, count: groupedTasks.High.length },
        { name: "Medium", element: mediumSection, count: groupedTasks.Medium.length },
        { name: "Low", element: lowSection, count: groupedTasks.Low.length },
        { name: "Completed", element: completedSection, count: groupedTasks.Completed.length },
      ];

      let visibleSectionCount = 0;
      sectionMeta.forEach((section) => {
        const shouldShow = selectedFilter === "All"
          ? section.count > 0
          : section.name === selectedFilter;
        section.element.style.display = shouldShow ? "" : "none";
        if (shouldShow) {
          visibleSectionCount += 1;
        }
      });

      tasksEmptyState.style.display = visibleSectionCount === 0 ? "flex" : "none";
    }

    function renderTaskCards(taskList) {
      if (!taskList.length) {
        return "";
      }

      return taskList
        .map((task) => {
          const badgeClass = task.status === "Completed"
            ? "done"
            : task.priority.toLowerCase();
          const badgeLabel = task.status === "Completed"
            ? "Done"
            : task.priority;
          const cardClass = task.status === "Completed" ? "task-card completed" : "task-card";
          const descriptionPreview = truncateText(task.description || "No description", 160);

          return `
            <div class="${cardClass}">
              <div class="task-card-icon">◉</div>
              <div class="task-card-info">
                <div class="task-card-top">
                  <h3>${escapeHtml(task.title)}</h3>
                  <div class="task-card-actions">
                    <button
                      type="button"
                      class="task-action-btn complete ${task.status === "Completed" ? "is-completed" : ""}"
                      data-action="complete"
                      data-id="${task.id}"
                      ${task.status === "Completed" ? "disabled" : ""}
                    >
                      ${task.status === "Completed" ? "Done" : "Done"}
                    </button>
                    ${task.status === "Completed"
    ? ""
    : `<button type="button" class="task-action-btn edit" data-action="edit" data-id="${task.id}">Edit</button>`}
                    <button type="button" class="task-action-btn delete" data-action="delete" data-id="${task.id}">Delete</button>
                  </div>
                </div>
                <p title="${escapeHtml(task.description || "No description")}">${escapeHtml(descriptionPreview)}</p>
                <div class="task-badges">
                  <span class="badge ${badgeClass}">${badgeLabel}</span>
                  <span class="badge date">${formatDate(task.date)}</span>
                </div>
              </div>
            </div>
          `;
        })
        .join("");
    }

    function formatDate(dateString) {
      if (!dateString) {
        return "No date";
      }

      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
    }

    function escapeHtml(value) {
      return value
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
    }

    function truncateText(value, maxLength) {
      if (value.length <= maxLength) {
        return value;
      }
      return `${value.slice(0, maxLength - 1)}…`;
    }
  </script>
</body>
</html>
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
  <title>Ora | Notes</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/navbar.css" />
  <link rel="stylesheet" href="css/notes.css" />
</head>
<body>
  <div class="dashboard-layout d-flex">
    <?php include 'navbar.php'; ?>

    <main class="notes-main flex-grow-1 p-4">

      <section class="notes-content">
        <div class="notes-header">
          <div>
            <h1>Notes</h1>
            <p id="notesCount">0 notes</p>
          </div>

          <a href="#" class="new-note-btn" id="openNoteModalBtn">+ New Note</a>
        </div>

        <div class="notes-grid" id="notesGrid"></div>
      </section>
    </main>
  </div>

  <div class="modal fade note-modal" id="newNoteModal" tabindex="-1" aria-labelledby="newNoteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="newNoteModalLabel">New Note</h2>
          <button type="button" class="btn-close note-close-btn" id="closeNoteModalBtn" aria-label="Close"></button>
        </div>
        <form id="newNoteForm">
          <div class="modal-body">
            <div class="note-title-row">
              <input type="text" id="noteTitleInput" class="note-input" placeholder="Note Title" maxlength="100" required />
              <select id="noteTaskSelect" class="note-input note-task-select"></select>
            </div>
            <textarea id="noteContentInput" class="note-input note-textarea" placeholder="Write your note" required></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="note-action-btn note-cancel-btn" id="cancelNoteBtn">Cancel</button>
            <button type="button" class="note-action-btn note-delete-btn" id="noteDeleteBtn">Delete Note</button>
            <button type="submit" class="note-action-btn note-submit-btn" id="noteSubmitBtn">Create Note</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      const NOTES_API = "notes_api.php";
      const TASKS_API = "tasks_api.php";
      const COLOR_CLASSES = ["note-yellow", "note-green", "note-purple", "note-blue"];

      const notesGrid = document.getElementById("notesGrid");
      const notesCount = document.getElementById("notesCount");
      const noteForm = document.getElementById("newNoteForm");
      const noteTitleInput = document.getElementById("noteTitleInput");
      const noteContentInput = document.getElementById("noteContentInput");
      const noteTaskSelect = document.getElementById("noteTaskSelect");
      const openNoteModalBtn = document.getElementById("openNoteModalBtn");
      const closeNoteModalBtn = document.getElementById("closeNoteModalBtn");
      const cancelNoteBtn = document.getElementById("cancelNoteBtn");
      const noteDeleteBtn = document.getElementById("noteDeleteBtn");
      const noteSubmitBtn = document.getElementById("noteSubmitBtn");
      const noteModalTitle = document.getElementById("newNoteModalLabel");
      const newNoteModalElement = document.getElementById("newNoteModal");
      const newNoteModal = new bootstrap.Modal(newNoteModalElement);

      let editingNoteId = null;
      let notes = [];
      let tasks = [];

      function escapeHtml(value) {
        const container = document.createElement("div");
        container.textContent = value;
        return container.innerHTML;
      }

      function colorClassForId(id) {
        const num = Number(id || 0);
        return COLOR_CLASSES[num % COLOR_CLASSES.length] || COLOR_CLASSES[0];
      }

      function formatTimestamp(timestampMs) {
        if (!timestampMs) return "-";
        return new Date(timestampMs).toLocaleDateString("en-US", {
          month: "short",
          day: "numeric",
          year: "numeric"
        });
      }

      async function apiGet(url) {
        const response = await fetch(url, { method: "GET", credentials: "same-origin" });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) {
          throw new Error(data.error || "GET request failed");
        }
        return data;
      }

      async function apiPost(url, body) {
        const response = await fetch(url, {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
          },
          body: new URLSearchParams(body),
          credentials: "same-origin"
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) {
          const msg = data.error || "POST request failed";
          const detail = data.detail ? `\n${data.detail}` : "";
          throw new Error(msg + detail);
        }
        return data;
      }

      async function fetchTasksForDropdown() {
        const data = await apiGet(`${TASKS_API}?action=list`);
        tasks = Array.isArray(data.tasks) ? data.tasks : [];
        return tasks;
      }

      async function fetchNotes() {
        const data = await apiGet(`${NOTES_API}?action=list`);
        notes = Array.isArray(data.notes) ? data.notes : [];
        return notes;
      }

      function renderTaskDropdown(selectedTaskId, selectedTaskTitle) {
        const selectedId = selectedTaskId ? String(selectedTaskId) : "";
        const options = ['<option value="">Select Task</option>'];

        tasks.forEach((task) => {
          const taskId = String(task.id);
          const selected = selectedId && taskId === selectedId ? " selected" : "";
          options.push(
            '<option value="' + taskId + '"' + selected + ">" + escapeHtml(task.title) + "</option>"
          );
        });

        const taskExistsInDropdown = selectedId && tasks.some((t) => String(t.id) === selectedId);
        if (selectedId && !taskExistsInDropdown) {
          options.push(
            '<option value="' +
              escapeHtml(selectedId) +
              '" selected>' +
              escapeHtml(selectedTaskTitle || "Unknown Task") +
              " (Archived)</option>"
          );
        }

        noteTaskSelect.innerHTML = options.join("");
      }

      function renderNotes() {
        notesCount.textContent = notes.length + (notes.length === 1 ? " note" : " notes");

        if (!notes.length) {
          notesGrid.innerHTML =
            '<div class="notes-empty-state">No notes yet. Click "+ New Note" to create your first note.</div>';
          return;
        }

        const cardsHtml = notes
          .slice()
          .sort((a, b) => (b.timestamp || 0) - (a.timestamp || 0))
          .map((note) => {
            const taskChipHtml = note.task_title
              ? '<span class="note-task-chip">' + escapeHtml(note.task_title) + "</span>"
              : "";

            return (
              '<article class="note-card ' +
              colorClassForId(note.id) +
              '">' +
              '<div class="note-card-top">' +
              '<div class="note-card-heading">' +
              "<h3>" +
              escapeHtml(note.title || "Untitled") +
              "</h3>" +
              taskChipHtml +
              "</div>" +
              '<div class="note-card-actions">' +
              '<button type="button" class="note-card-action-btn edit" data-action="edit" data-id="' +
              note.id +
              '">Edit</button>' +
              "</div>" +
              "</div>" +
              "<div>" +
              "<p>" +
              escapeHtml(note.content || "").replace(/\n/g, "<br>") +
              "</p>" +
              "</div>" +
              '<span class="note-date">' +
              formatTimestamp(note.timestamp) +
              "</span>" +
              "</article>"
            );
          })
          .join("");

        notesGrid.innerHTML = cardsHtml;
      }

      function resetNoteForm() {
        noteForm.reset();
        editingNoteId = null;
        noteModalTitle.textContent = "New Note";
        noteSubmitBtn.textContent = "Create Note";
        noteDeleteBtn.style.display = "none";
        renderTaskDropdown("", "");
      }

      function openCreateModal() {
        editingNoteId = null;
        noteModalTitle.textContent = "New Note";
        noteSubmitBtn.textContent = "Create Note";
        noteDeleteBtn.style.display = "none";

        noteTitleInput.value = "";
        noteContentInput.value = "";
        renderTaskDropdown("", "");
        newNoteModal.show();
      }

      function openEditModal(note) {
        editingNoteId = note.id;
        noteTitleInput.value = note.title || "";
        noteContentInput.value = note.content || "";

        renderTaskDropdown(note.task_id || "", note.task_title || "");
        noteModalTitle.textContent = "Edit Note";
        noteSubmitBtn.textContent = "Update Note";
        noteDeleteBtn.style.display = "inline-flex";
        newNoteModal.show();
      }

      async function createOrUpdateNote() {
        const title = noteTitleInput.value.trim();
        const content = noteContentInput.value.trim();
        const taskId = noteTaskSelect.value.trim();

        if (!title || !content) return;

        if (editingNoteId === null) {
          await apiPost(NOTES_API, {
            action: "create",
            title,
            content,
            task_id: taskId
          });
        } else {
          await apiPost(NOTES_API, {
            action: "update",
            note_id: editingNoteId,
            title,
            content,
            task_id: taskId
          });
        }

        await fetchNotes();
        renderNotes();
        resetNoteForm();
        newNoteModal.hide();
      }

      async function deleteNoteById(noteId) {
        await apiPost(NOTES_API, { action: "delete", note_id: noteId });
        await fetchNotes();
        renderNotes();
      }

      openNoteModalBtn.addEventListener("click", function (event) {
        event.preventDefault();
        openCreateModal();
      });

      closeNoteModalBtn.addEventListener("click", function () {
        newNoteModal.hide();
      });

      cancelNoteBtn.addEventListener("click", function () {
        newNoteModal.hide();
      });

      noteDeleteBtn.addEventListener("click", async function () {
        if (!editingNoteId) return;
        try {
          await deleteNoteById(editingNoteId);
          newNoteModal.hide();
          resetNoteForm();
        } catch (error) {
          console.error(error);
          alert(error instanceof Error ? error.message : "Unable to delete note.");
        }
      });

      notesGrid.addEventListener("click", function (event) {
        const actionButton = event.target.closest("[data-action]");
        if (!actionButton) return;

        const action = actionButton.dataset.action;
        const noteId = actionButton.dataset.id;
        if (!noteId) return;

        if (action === "edit") {
          const noteToEdit = notes.find((n) => String(n.id) === String(noteId));
          if (noteToEdit) openEditModal(noteToEdit);
        }
      });

      noteForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        try {
          await createOrUpdateNote();
        } catch (error) {
          console.error(error);
          alert(error instanceof Error ? error.message : "Unable to save note.");
        }
      });

      newNoteModalElement.addEventListener("hidden.bs.modal", function () {
        resetNoteForm();
      });

      (async function init() {
        try {
          await Promise.all([fetchTasksForDropdown(), fetchNotes()]);
          renderNotes();
          renderTaskDropdown("", "");
        } catch (error) {
          console.error(error);
          notesGrid.innerHTML =
            '<div class="notes-empty-state">Unable to load notes. Check your database connection.</div>';
        }
      })();
    })();
  </script>
</body>
</html>
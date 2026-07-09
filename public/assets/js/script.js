/* ==========================================================================
   Pioneer Dental College & Hospital — Admin Panel
   Shared, generic UI behaviors used across pages.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initThemeToggle();
    initSidebarToggle();
    initSidebarActiveAutoScroll();
    initPasswordToggle();
    initModalAutofill();
    initDeleteConfirm();
    initTableSearch();
    initViewToggle();
    // Dropzone and image preview are handled by admin-ajax.js to avoid duplicate file dialogs.
    initChoicesSelects();
    initAutoDismissAlerts();
    initClearCacheConfirm();
    initDependentSelects();
  });

  /* ------------------------------------------------------------------ *
   * Dark mode toggle. Theme is applied pre-paint by an inline script in
   * <head> (reads localStorage / prefers-color-scheme); this just flips it.
   * Dispatches "pdc:themechange" so page-specific scripts (e.g. Chart.js
   * instances on the dashboard) can restyle themselves.
   * ------------------------------------------------------------------ */
  function initThemeToggle() {
    var btn = document.getElementById("themeToggle");
    if (!btn) return;

    btn.addEventListener("click", function () {
      var root = document.documentElement;
      var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
      root.setAttribute("data-theme", next);
      localStorage.setItem("pdc_theme", next);
      document.dispatchEvent(new CustomEvent("pdc:themechange", { detail: { theme: next } }));
    });
  }

  /* ------------------------------------------------------------------ *
   * Sidebar: desktop collapse + mobile slide-in
   * ------------------------------------------------------------------ */
  function initSidebarToggle() {
    var toggleBtn = document.getElementById("sidebarToggle");
    var backdrop = document.getElementById("sidebarBackdrop");
    if (!toggleBtn) return;

    function isMobile() {
      return window.innerWidth < 992;
    }

    toggleBtn.addEventListener("click", function () {
      if (isMobile()) {
        document.body.classList.toggle("sidebar-open");
      } else {
        document.body.classList.toggle("sidebar-collapsed");
      }
    });

    if (backdrop) {
      backdrop.addEventListener("click", function () {
        document.body.classList.remove("sidebar-open");
      });
    }
  }


  /* ------------------------------------------------------------------ *
   * Keep active sidebar item visible after page load / tab navigation.
   * ------------------------------------------------------------------ */
  function initSidebarActiveAutoScroll() {
    var sidebarNav = document.getElementById("sidebarNav") || document.querySelector(".sidebar-nav");
    var activeLink = sidebarNav ? sidebarNav.querySelector(".nav-link.active") : null;
    if (!sidebarNav || !activeLink) return;

    window.setTimeout(function () {
      activeLink.scrollIntoView({ block: "center", inline: "nearest", behavior: "smooth" });
    }, 120);
  }

  /* ------------------------------------------------------------------ *
   * Password visibility toggle: <i class="toggle-password" data-target="#id">
   * ------------------------------------------------------------------ */
  function initPasswordToggle() {
    document.querySelectorAll(".toggle-password").forEach(function (el) {
      el.addEventListener("click", function () {
        var targetSel = el.getAttribute("data-target");
        var input = document.querySelector(targetSel);
        if (!input) return;
        var isHidden = input.type === "password";
        input.type = isHidden ? "text" : "password";
        el.classList.toggle("bi-eye");
        el.classList.toggle("bi-eye-slash");
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Generic "edit" modal autofill.
   * Trigger button:  data-bs-toggle="modal" data-bs-target="#editModal"
   *                  data-fill='{"name":"BDS 1st Year","session":"2024-2025"}'
   * Modal fields:    <input data-field="name"> <select data-field="session">
   * ------------------------------------------------------------------ */
  function initModalAutofill() {
    document.querySelectorAll("[data-fill]").forEach(function (trigger) {
      trigger.addEventListener("click", function () {
        var targetSel = trigger.getAttribute("data-bs-target");
        var modal = document.querySelector(targetSel);
        if (!modal) return;

        var payload = {};
        try {
          payload = JSON.parse(trigger.getAttribute("data-fill"));
        } catch (e) {
          return;
        }

        // "year" is applied last so a change event can be fired after every other
        // field is set — that lets any dependent Year -> Class select repopulate
        // before we try to select its saved class value.
        var keys = Object.keys(payload).sort(function (a) { return a === "year" ? 1 : -1; });

        keys.forEach(function (key) {
          var field = modal.querySelector('[data-field="' + key + '"]');
          if (!field) return;
          if (field.type === "checkbox") {
            field.checked = !!payload[key];
          } else {
            field.value = payload[key];
            if (key === "year" && field.hasAttribute("data-year-select")) {
              field.dispatchEvent(new Event("change"));
              var classField = modal.querySelector('[data-field="class"]');
              if (classField && payload.class) classField.value = payload.class;
            }
          }
        });

        var titleEl = modal.querySelector("[data-modal-title-edit]");
        if (titleEl) {
          titleEl.textContent = titleEl.getAttribute("data-modal-title-edit");
        }
        var idField = modal.querySelector('[data-field="_mode"]');
        if (idField) idField.value = "edit";
      });
    });

    // Reset modal to "add" mode whenever it's opened via an "Add" trigger (no data-fill)
    document.querySelectorAll('[data-bs-toggle="modal"]:not([data-fill])').forEach(function (trigger) {
      trigger.addEventListener("click", function () {
        var targetSel = trigger.getAttribute("data-bs-target");
        var modal = targetSel ? document.querySelector(targetSel) : null;
        if (!modal || !modal.querySelector("[data-field]")) return;
        var form = modal.querySelector("form");
        if (form) form.reset();
        var titleEl = modal.querySelector("[data-modal-title-add]");
        if (titleEl) titleEl.textContent = titleEl.getAttribute("data-modal-title-add");
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Delete confirmation modal (#confirmDeleteModal shared per page).
   * Trigger: data-delete-name="BDS 1st Year" data-bs-target="#confirmDeleteModal"
   * ------------------------------------------------------------------ */
  function initDeleteConfirm() {
    document.querySelectorAll("[data-delete-name]").forEach(function (trigger) {
      trigger.addEventListener("click", function () {
        var targetSel = trigger.getAttribute("data-bs-target") || "#confirmDeleteModal";
        var modal = document.querySelector(targetSel);
        if (!modal) return;
        var nameEl = modal.querySelector("[data-delete-target-name]");
        if (nameEl) nameEl.textContent = trigger.getAttribute("data-delete-name");
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Client-side table search: <input data-table-search="#tableId">
   * ------------------------------------------------------------------ */
  function initTableSearch() {
    document.querySelectorAll("[data-table-search]").forEach(function (input) {
      var table = document.querySelector(input.getAttribute("data-table-search"));
      if (!table) return;
      input.addEventListener("keyup", function () {
        var q = input.value.trim().toLowerCase();
        table.querySelectorAll("tbody tr").forEach(function (row) {
          row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? "" : "none";
        });
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * List / Grid view toggle for the Files module.
   * Buttons: [data-view-btn="list"] [data-view-btn="grid"]
   * Panels:  [data-view-panel="list"] [data-view-panel="grid"]
   * ------------------------------------------------------------------ */
  function initViewToggle() {
    var buttons = document.querySelectorAll("[data-view-btn]");
    if (!buttons.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var view = btn.getAttribute("data-view-btn");
        buttons.forEach(function (b) { b.classList.toggle("active", b === btn); });
        document.querySelectorAll("[data-view-panel]").forEach(function (panel) {
          panel.classList.toggle("d-none", panel.getAttribute("data-view-panel") !== view);
        });
        localStorage.setItem("pdc_files_view", view);
      });
    });

    var saved = localStorage.getItem("pdc_files_view");
    if (saved) {
      var savedBtn = document.querySelector('[data-view-btn="' + saved + '"]');
      if (savedBtn) savedBtn.click();
    }
  }

  /* ------------------------------------------------------------------ *
   * Dropzone: click-to-browse + drag styling + filename preview.
   * Markup: <div class="dropzone" data-dropzone>
   *           <input type="file" hidden>
   *           <div class="file-picked"><span data-file-name></span></div>
   *         </div>
   * ------------------------------------------------------------------ */
  function initDropzones() {
    document.querySelectorAll("[data-dropzone]").forEach(function (zone) {
      var input = zone.querySelector('input[type="file"]');
      var picked = zone.querySelector(".file-picked");
      var nameEl = zone.querySelector("[data-file-name]");
      if (!input) return;

      zone.addEventListener("click", function (e) {
        if (e.target !== input) input.click();
      });

      ["dragover", "dragenter"].forEach(function (evt) {
        zone.addEventListener(evt, function (e) {
          e.preventDefault();
          zone.classList.add("is-dragover");
        });
      });
      ["dragleave", "drop"].forEach(function (evt) {
        zone.addEventListener(evt, function (e) {
          e.preventDefault();
          zone.classList.remove("is-dragover");
        });
      });
      zone.addEventListener("drop", function (e) {
        if (e.dataTransfer.files.length) {
          input.files = e.dataTransfer.files;
          showPicked();
        }
      });
      input.addEventListener("change", showPicked);

      function showPicked() {
        if (!input.files.length) return;
        var names = Array.prototype.map.call(input.files, function (f) { return f.name; }).join(", ");
        if (nameEl) nameEl.textContent = names;
        if (picked) picked.style.display = "flex";
      }
    });
  }

  /* ------------------------------------------------------------------ *
   * Image preview before upload.
   * Markup: <input type="file" data-image-preview="#previewId">
   * ------------------------------------------------------------------ */
  function initImagePreview() {
    document.querySelectorAll('[data-image-preview]').forEach(function (input) {
      var target = document.querySelector(input.getAttribute('data-image-preview'));
      if (!target) return;

      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;

        var allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
        if (allowedTypes.indexOf(file.type) === -1) {
          input.value = '';
          if (window.Swal) {
            Swal.fire('Invalid Image', 'Only PNG, JPG, JPEG or WEBP image is allowed.', 'warning');
          } else {
            alert('Only PNG, JPG, JPEG or WEBP image is allowed.');
          }
          return;
        }

        var reader = new FileReader();
        reader.onload = function (event) {
          target.src = event.target.result;
        };
        reader.readAsDataURL(file);
      });
    });
  }


  /* ------------------------------------------------------------------ *
   * Choices.js: consistent searchable selects in light/dark mode.
   * Markup: <select data-choices> or <select class="choices-select">
   * ------------------------------------------------------------------ */
  function initChoicesSelects() {
    if (typeof window.Choices === "undefined") return;

    document.querySelectorAll('select[data-choices], select.choices-select').forEach(function (select) {
      if (select.dataset.choicesInitialized === "1") return;
      select.dataset.choicesInitialized = "1";

      select._pdcChoices = new Choices(select, {
        allowHTML: false,
        shouldSort: false,
        searchEnabled: true,
        itemSelectText: "",
        removeItemButton: select.multiple,
        placeholder: true,
        placeholderValue: select.getAttribute("data-placeholder") || "Select option",
        searchPlaceholderValue: "Search...",
        closeDropdownOnSelect: true,
      });
      bindChoicesAutoClose(select, select._pdcChoices);
      select.dataset.choicesReady = "1";
    });
  }

  function bindChoicesAutoClose(select, choices) {
    if (!select || !choices || select.dataset.choicesAutoCloseBound === "1") return;
    select.dataset.choicesAutoCloseBound = "1";

    function closeChoicesDropdown() {
      window.setTimeout(function () {
        try {
          if (choices && typeof choices.hideDropdown === "function") {
            choices.hideDropdown(true);
          }
        } catch (e) {}

        var outer = choices && choices.containerOuter && choices.containerOuter.element
          ? choices.containerOuter.element
          : null;
        var dropdown = choices && choices.dropdown && choices.dropdown.element
          ? choices.dropdown.element
          : null;

        if (outer) outer.classList.remove("is-open", "is-focused");
        if (dropdown) dropdown.classList.remove("is-active");
      }, 40);
    }

    select.addEventListener("addItem", closeChoicesDropdown);
    select.addEventListener("choice", closeChoicesDropdown);
  }

  /* ------------------------------------------------------------------ *
   * Auto-hide Bootstrap alerts after 3 seconds.
   * ------------------------------------------------------------------ */
  function initAutoDismissAlerts() {
    document.querySelectorAll("[data-auto-dismiss-alert]").forEach(function (alertEl) {
      window.setTimeout(function () {
        if (!document.body.contains(alertEl)) return;

        if (window.bootstrap && window.bootstrap.Alert) {
          window.bootstrap.Alert.getOrCreateInstance(alertEl).close();
        } else {
          alertEl.classList.remove("show");
          window.setTimeout(function () { alertEl.remove(); }, 180);
        }
      }, 3000);
    });
  }

  /* ------------------------------------------------------------------ *
   * Header clear-cache button confirmation.
   * ------------------------------------------------------------------ */
  function initClearCacheConfirm() {
    document.querySelectorAll("[data-clear-cache-form]").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        if (form.dataset.confirmed === "1") return;
        event.preventDefault();

        if (!window.Swal) {
          form.dataset.confirmed = "1";
          form.submit();
          return;
        }

        Swal.fire({
          title: "Clear cache?",
          text: "Config, route, view and application cache will be cleared.",
          icon: "question",
          showCancelButton: true,
          confirmButtonText: "Yes, clear",
          cancelButtonText: "Cancel",
          customClass: {
            popup: "pdc-swal-popup",
            confirmButton: "btn btn-brand",
            cancelButton: "btn btn-light ms-2"
          },
          buttonsStyling: false
        }).then(function (result) {
          if (result.isConfirmed) {
            form.dataset.confirmed = "1";
            form.submit();
          }
        });
      });
    });
  }

  /* ------------------------------------------------------------------ *
   * Dependent selects: Year -> Class filtering, driven by a JSON map
   * declared inline per-page as window.PDC_CLASS_MAP = { "1": [{id,name}], ... }
   * Markup: <select data-year-select> <select data-class-select>
   * ------------------------------------------------------------------ */
  function initDependentSelects() {
    var yearSelect = document.querySelector("[data-year-select]");
    var classSelect = document.querySelector("[data-class-select]");
    if (!yearSelect || !classSelect || !window.PDC_CLASS_MAP) return;

    var placeholder = classSelect.getAttribute("data-placeholder") || "All Classes";

    function populate(yearId) {
      var classes = window.PDC_CLASS_MAP[yearId] || [];
      classSelect.innerHTML = '<option value="">' + placeholder + "</option>";
      classes.forEach(function (c) {
        var opt = document.createElement("option");
        opt.value = c.id;
        opt.textContent = c.name;
        classSelect.appendChild(opt);
      });
    }

    yearSelect.addEventListener("change", function () {
      populate(yearSelect.value);
    });

    if (yearSelect.value) populate(yearSelect.value);
  }
})();

(function () {
  'use strict';

  var csrf = document.querySelector('meta[name="csrf-token"]');

  document.addEventListener('DOMContentLoaded', function () {
    initChoices();
    initFlatpickr();
    initAjaxTables();
    initAjaxForms();
    initAjaxDeleteForms();
    initPermissionSelectors();
  });

  function initChoices() {
    if (!window.Choices) return;
    document.querySelectorAll('[data-choices]').forEach(function (select) {
      if (select.dataset.choicesReady) return;
      new Choices(select, { removeItemButton: true, shouldSort: false, searchEnabled: true });
      select.dataset.choicesReady = '1';
    });
  }

  function initFlatpickr() {
    if (!window.flatpickr) return;
    document.querySelectorAll('[data-flatpickr]').forEach(function (input) {
      if (input.dataset.flatpickrReady) return;
      flatpickr(input, { dateFormat: 'Y-m-d' });
      input.dataset.flatpickrReady = '1';
    });
  }

  function initAjaxTables() {
    document.querySelectorAll('[data-ajax-table]').forEach(function (wrap) {
      var search = document.querySelector(wrap.dataset.searchInput || '');
      var timer = null;

      if (search) {
        search.addEventListener('input', function () {
          clearTimeout(timer);
          timer = setTimeout(function () {
            var url = new URL(wrap.dataset.url || window.location.href, window.location.origin);
            url.searchParams.set('search', search.value);
            loadTable(wrap, url.toString());
          }, 350);
        });
      }

      wrap.addEventListener('click', function (event) {
        var link = event.target.closest('[data-page-link]');
        if (!link || link.closest('.disabled')) return;
        event.preventDefault();
        loadTable(wrap, link.href);
      });
    });
  }

  function loadTable(wrap, url) {
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(handleJson)
      .then(function (data) {
        var tableTarget = wrap.querySelector('[data-table-target]');
        var paginationTarget = wrap.querySelector('[data-pagination-target]');
        if (tableTarget) tableTarget.innerHTML = data.table || '';
        if (paginationTarget) paginationTarget.innerHTML = data.pagination || '';
        history.replaceState({}, '', url);
      })
      .catch(showError);
  }

  function initAjaxForms() {
    document.addEventListener('submit', function (event) {
      var form = event.target.closest('[data-ajax-form]');
      if (!form) return;
      event.preventDefault();

      var methodField = form.querySelector('input[name="_method"]');
      var httpMethod = methodField ? methodField.value : form.method;
      var data = new FormData(form);

      fetch(form.action, {
        method: form.method || 'POST',
        headers: { 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: data
      })
        .then(handleJson)
        .then(function (payload) {
          closeModal(form);
          form.reset();
          refreshVisibleTable();
          success(payload.message || 'Saved successfully.');
        })
        .catch(showError);
    });
  }

  function initAjaxDeleteForms() {
    document.addEventListener('submit', function (event) {
      var form = event.target.closest('[data-delete-form]');
      if (!form) return;
      event.preventDefault();

      var name = form.dataset.name || 'this record';
      Swal.fire({
        title: 'Are you sure?',
        text: 'Delete ' + name + '?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        cancelButtonText: 'Cancel'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        fetch(form.action, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
          body: new FormData(form)
        })
          .then(handleJson)
          .then(function (payload) {
            refreshVisibleTable();
            success(payload.message || 'Deleted successfully.');
          })
          .catch(showError);
      });
    });
  }

  function initPermissionSelectors() {
    document.addEventListener('change', function (event) {
      if (event.target.matches('[data-permission-all]')) {
        document.querySelectorAll('[data-permission-checkbox]').forEach(function (checkbox) {
          checkbox.checked = event.target.checked;
        });
      }
      if (event.target.matches('[data-permission-group]')) {
        var group = event.target.dataset.permissionGroup;
        document.querySelectorAll('[data-permission-checkbox][data-group="' + group + '"]').forEach(function (checkbox) {
          checkbox.checked = event.target.checked;
        });
      }
    });
  }

  window.fillModalForm = function (modalId, payload, action, method) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    var form = modal.querySelector('form');
    if (!form) return;
    form.reset();
    form.action = action;
    var methodField = form.querySelector('input[name="_method"]');
    if (methodField) methodField.value = method || 'POST';

    Object.keys(payload || {}).forEach(function (key) {
      var field = form.querySelector('[name="' + key + '"]');
      if (!field) return;
      if (field.type === 'checkbox') {
        field.checked = !!payload[key];
      } else if (field.type !== 'file') {
        field.value = payload[key] === null ? '' : payload[key];
      }
    });

    if (payload.roles) {
      form.querySelectorAll('select[name="roles[]"] option').forEach(function (option) {
        option.selected = payload.roles.indexOf(option.value) !== -1;
      });
    }

    if (payload.permissions) {
      form.querySelectorAll('[data-permission-checkbox]').forEach(function (checkbox) {
        checkbox.checked = payload.permissions.indexOf(parseInt(checkbox.value, 10)) !== -1;
      });
    }

    bootstrap.Modal.getOrCreateInstance(modal).show();
  };

  window.prepareAddModal = function (modalId, action) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    var form = modal.querySelector('form');
    if (!form) return;
    form.reset();
    form.action = action;
    var methodField = form.querySelector('input[name="_method"]');
    if (methodField) methodField.value = 'POST';
    form.querySelectorAll('[data-permission-checkbox], [data-permission-all], [data-permission-group]').forEach(function (el) { el.checked = false; });
  };

  function refreshVisibleTable() {
    document.querySelectorAll('[data-ajax-table]').forEach(function (wrap) {
      loadTable(wrap, window.location.href);
    });
  }

  function closeModal(form) {
    var modal = form.closest('.modal');
    if (!modal) return;
    bootstrap.Modal.getOrCreateInstance(modal).hide();
  }

  function handleJson(response) {
    return response.json().then(function (data) {
      if (!response.ok) throw data;
      return data;
    });
  }

  function success(message) {
    if (!window.Swal) return alert(message);
    Swal.fire({ icon: 'success', title: 'Success', text: message, timer: 1600, showConfirmButton: false });
  }

  function showError(error) {
    var message = 'Something went wrong.';
    if (error && error.message) message = error.message;
    if (error && error.errors) {
      message = Object.values(error.errors).flat().join('\n');
    }
    if (!window.Swal) return alert(message);
    Swal.fire({ icon: 'error', title: 'Error', text: message });
  }
})();

(function () {
  'use strict';

  var csrf = document.querySelector('meta[name="csrf-token"]');
  var activeActionLoader = false;

  function showActionLoader(title, message) {
    if (!window.Swal) return;
    activeActionLoader = true;
    Swal.fire({
      title: title || 'Processing...',
      html: '<div class="pdc-loader-text">' + escapeHtml(message || 'Please wait. Your request is being processed.') + '</div>',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      backdrop: true,
      customClass: { popup: 'pdc-swal-popup pdc-swal-loading-popup' },
      didOpen: function () {
        Swal.showLoading();
      }
    });
  }

  function hideActionLoader() {
    if (!window.Swal || !activeActionLoader) return;
    activeActionLoader = false;
    Swal.close();
  }

  function ajaxActionText(form) {
    var methodField = form ? form.querySelector('input[name="_method"]') : null;
    var method = methodField ? String(methodField.value || '').toUpperCase() : 'POST';
    if (method === 'PUT' || method === 'PATCH') {
      return { title: 'Updating...', message: 'Please wait while the record is being updated.' };
    }
    return { title: 'Saving...', message: 'Please wait while the record is being saved.' };
  }

  function setFormBusy(form, busy) {
    if (!form) return;
    form.querySelectorAll('button, input[type="submit"]').forEach(function (button) {
      if (busy) {
        if (!button.dataset.originalDisabled) button.dataset.originalDisabled = button.disabled ? '1' : '0';
        button.disabled = true;
      } else if (button.dataset.originalDisabled) {
        button.disabled = button.dataset.originalDisabled === '1';
        delete button.dataset.originalDisabled;
      }
    });
  }


  function validateFileSizes(form) {
    if (!form) return '';
    var message = '';
    form.querySelectorAll('input[type="file"][data-max-file-mb]').forEach(function (input) {
      if (message || !input.files || !input.files.length) return;
      var maxMb = parseFloat(input.getAttribute('data-max-file-mb') || '0');
      if (!maxMb) return;
      var maxBytes = maxMb * 1024 * 1024;
      Array.prototype.forEach.call(input.files, function (file) {
        if (message) return;
        if (file.size > maxBytes) {
          message = 'Selected file "' + file.name + '" is larger than ' + maxMb + ' MB. Please choose a smaller file.';
        }
      });
    });
    return message;
  }

  document.addEventListener('DOMContentLoaded', function () {
    initChoices();
    initFlatpickr();
    initAjaxTables();
    initAjaxForms();
    initAjaxDeleteForms();
    initPermissionSelectors();
    initPermissionNameRepeater();
    initImagePreviews();
    initFileDropzones();
    initYearWiseClassSelects();
  });

  function initChoices() {
    if (!window.Choices) return;
    document.querySelectorAll('[data-choices]').forEach(function (select) {
      if (select.dataset.choicesReady || select.dataset.choicesInitialized) return;
      select._pdcChoices = new Choices(select, {
        allowHTML: false,
        removeItemButton: select.multiple,
        shouldSort: false,
        searchEnabled: true,
        itemSelectText: '',
        placeholder: true,
        placeholderValue: select.getAttribute('data-placeholder') || 'Select option',
        searchPlaceholderValue: 'Search...',
        closeDropdownOnSelect: true,
      });
      bindChoicesAutoClose(select, select._pdcChoices);
      select.dataset.choicesReady = '1';
      select.dataset.choicesInitialized = '1';
    });
  }

  function bindChoicesAutoClose(select, choices) {
    if (!select || !choices || select.dataset.choicesAutoCloseBound === '1') return;
    select.dataset.choicesAutoCloseBound = '1';

    function closeChoicesDropdown() {
      window.setTimeout(function () {
        try {
          if (choices && typeof choices.hideDropdown === 'function') {
            choices.hideDropdown(true);
          }
        } catch (e) {}

        var outer = choices && choices.containerOuter && choices.containerOuter.element
          ? choices.containerOuter.element
          : null;
        var dropdown = choices && choices.dropdown && choices.dropdown.element
          ? choices.dropdown.element
          : null;

        if (outer) outer.classList.remove('is-open', 'is-focused');
        if (dropdown) dropdown.classList.remove('is-active');
      }, 40);
    }

    select.addEventListener('addItem', closeChoicesDropdown);
    select.addEventListener('choice', closeChoicesDropdown);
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
      var filterInputs = getTableFilterInputs(wrap);
      var timer = null;

      if (search) {
        search.addEventListener('input', function () {
          clearTimeout(timer);
          timer = setTimeout(function () {
            loadTable(wrap, buildTableUrl(wrap));
          }, 350);
        });
      }

      filterInputs.forEach(function (input) {
        input.addEventListener('change', function () {
          loadTable(wrap, buildTableUrl(wrap));
        });
      });

      wrap.addEventListener('click', function (event) {
        var link = event.target.closest('[data-page-link]');
        if (!link || link.closest('.disabled')) return;
        event.preventDefault();
        loadTable(wrap, link.href);
      });
    });
  }

  function getTableFilterInputs(wrap) {
    var selectors = (wrap.dataset.filterInputs || '').split(',').map(function (selector) {
      return selector.trim();
    }).filter(Boolean);

    var inputs = [];
    selectors.forEach(function (selector) {
      document.querySelectorAll(selector).forEach(function (input) {
        inputs.push(input);
      });
    });

    return inputs;
  }

  function buildTableUrl(wrap) {
    var url = new URL(wrap.dataset.url || window.location.href, window.location.origin);
    var search = document.querySelector(wrap.dataset.searchInput || '');

    if (search && search.value) {
      url.searchParams.set('search', search.value);
    } else {
      url.searchParams.delete('search');
    }

    getTableFilterInputs(wrap).forEach(function (input) {
      var key = input.name || input.id;
      if (!key) return;

      if (input.value) {
        url.searchParams.set(key, input.value);
      } else {
        url.searchParams.delete(key);
      }
    });

    url.searchParams.delete('page');

    return url.toString();
  }

  function loadTable(wrap, url) {
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(handleJson)
      .then(function (data) {
        var tableTarget = wrap.querySelector('[data-table-target]');
        var gridTarget = wrap.querySelector('[data-grid-target]');
        var paginationTarget = wrap.querySelector('[data-pagination-target]');
        if (tableTarget) tableTarget.innerHTML = data.table || '';
        if (gridTarget && data.grid !== undefined) gridTarget.innerHTML = data.grid || '';
        if (paginationTarget) paginationTarget.innerHTML = data.pagination || '';
        if (data.stats) updateStatCounters(data.stats);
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
      var actionText = ajaxActionText(form);
      var fileSizeError = validateFileSizes(form);
      if (fileSizeError) {
        showError({ message: fileSizeError });
        return;
      }

      setFormBusy(form, true);
      showActionLoader(actionText.title, actionText.message);

      fetch(form.action, {
        method: form.method || 'POST',
        headers: { 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: data
      })
        .then(handleJson)
        .then(function (payload) {
          hideActionLoader();
          closeModal(form);
          form.reset();
          resetImagePreviews(form);
          resetFilePickers(form);
          clearChoices(form);
          if (payload.stats) updateStatCounters(payload.stats);
          refreshVisibleTable();
          success(payload.message || 'Saved successfully.');
        })
        .catch(function (error) {
          hideActionLoader();
          showError(error);
        })
        .finally(function () {
          setFormBusy(form, false);
        });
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
        cancelButtonText: 'Cancel',
        customClass: {
          popup: 'pdc-swal-popup',
          confirmButton: 'btn btn-danger',
          cancelButton: 'btn btn-light ms-2'
        },
        buttonsStyling: false
      }).then(function (result) {
        if (!result.isConfirmed) return;
        setFormBusy(form, true);
        showActionLoader('Deleting...', 'Please wait while the record is being deleted.');
        fetch(form.action, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
          body: new FormData(form)
        })
          .then(handleJson)
          .then(function (payload) {
            hideActionLoader();
            if (payload.stats) updateStatCounters(payload.stats);
            refreshVisibleTable();
            success(payload.message || 'Deleted successfully.');
          })
          .catch(function (error) {
            hideActionLoader();
            showError(error);
          })
          .finally(function () {
            setFormBusy(form, false);
          });
      });
    });
  }



  function updateStatCounters(stats) {
    if (!stats || typeof stats !== 'object') return;

    Object.keys(stats).forEach(function (key) {
      if (key === 'year_counts') return;
      if (stats[key] !== null && typeof stats[key] === 'object') return;
      document.querySelectorAll('[data-stat-key="' + key + '"]').forEach(function (element) {
        element.textContent = stats[key];
      });
    });

    if (stats.year_counts && typeof stats.year_counts === 'object') {
      Object.keys(stats.year_counts).forEach(function (yearKey) {
        document.querySelectorAll('[data-year-count="' + yearKey + '"]').forEach(function (element) {
          element.textContent = stats.year_counts[yearKey];
        });
      });
    }

    if (stats.storage_percent !== undefined) {
      document.querySelectorAll('[data-storage-bar]').forEach(function (bar) {
        bar.style.width = Math.max(0, Math.min(100, parseInt(stats.storage_percent, 10) || 0)) + '%';
      });
    }
  }

  function initPermissionNameRepeater() {
    document.addEventListener('click', function (event) {
      var addButton = event.target.closest('[data-add-permission-name]');
      if (addButton) {
        event.preventDefault();
        var wrapper = addButton.closest('form').querySelector('[data-permission-name-wrapper]');
        appendPermissionNameRow(wrapper, '');
        return;
      }

      var removeButton = event.target.closest('[data-remove-permission-name]');
      if (removeButton) {
        event.preventDefault();
        var row = removeButton.closest('[data-permission-name-row]');
        var wrapper = removeButton.closest('[data-permission-name-wrapper]');
        if (row) row.remove();
        ensurePermissionNameRow(wrapper);
      }
    });
  }

  function permissionNameRowHtml(value, removable) {
    var safeValue = String(value || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    var button = removable
      ? '<button type="button" class="btn btn-outline-danger flex-shrink-0" data-remove-permission-name title="Remove"><i class="bi bi-dash-lg"></i></button>'
      : '<button type="button" class="btn btn-brand flex-shrink-0" data-add-permission-name title="Add another permission"><i class="bi bi-plus-lg"></i></button>';

    return '<div class="permission-name-row d-flex gap-2 mb-2" data-permission-name-row>' +
      '<input type="text" name="permission_names[]" class="form-control" placeholder="teacher_add" value="' + safeValue + '" required>' +
      button +
      '</div>';
  }

  function resetPermissionNameRows(form, names) {
    if (!form) return;
    var wrapper = form.querySelector('[data-permission-name-wrapper]');
    if (!wrapper) return;

    var values = Array.isArray(names) && names.length ? names : [''];
    wrapper.innerHTML = '';

    values.forEach(function (value, index) {
      wrapper.insertAdjacentHTML('beforeend', permissionNameRowHtml(value, index > 0));
    });
  }

  function appendPermissionNameRow(wrapper, value) {
    if (!wrapper) return;
    wrapper.insertAdjacentHTML('beforeend', permissionNameRowHtml(value, true));
    var rows = wrapper.querySelectorAll('[data-permission-name-row]');
    var lastInput = rows.length ? rows[rows.length - 1].querySelector('input') : null;
    if (lastInput) lastInput.focus();
  }

  function ensurePermissionNameRow(wrapper) {
    if (!wrapper) return;
    if (!wrapper.querySelector('[data-permission-name-row]')) {
      wrapper.insertAdjacentHTML('beforeend', permissionNameRowHtml('', false));
    }
  }


  function initImagePreviews() {
    document.querySelectorAll('[data-image-preview]').forEach(function (input) {
      if (input.dataset.previewReady) return;
      input.dataset.previewReady = '1';

      input.addEventListener('change', function () {
        var file = input.files && input.files[0] ? input.files[0] : null;
        if (!file) return;

        var allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
        if (allowedTypes.indexOf(file.type) === -1) {
          input.value = '';
          resetSingleImagePreview(input);
          if (window.Swal) {
            Swal.fire({
              icon: 'warning',
              title: 'Invalid image',
              text: 'Only PNG, JPG, JPEG or WEBP image is allowed.',
              timer: 3000,
              showConfirmButton: false,
              customClass: { popup: 'pdc-swal-popup' }
            });
          } else {
            alert('Only PNG, JPG, JPEG or WEBP image is allowed.');
          }
          return;
        }

        var reader = new FileReader();
        reader.onload = function (event) {
          var preview = getImagePreviewElement(input);
          if (preview) preview.src = event.target.result;
        };
        reader.readAsDataURL(file);
      });
    });
  }

  function getImagePreviewElement(input) {
    var selector = input.getAttribute('data-image-preview');
    if (!selector) return null;
    return document.querySelector(selector);
  }

  function resetSingleImagePreview(input) {
    var preview = getImagePreviewElement(input);
    if (!preview) return;
    var defaultSrc = preview.getAttribute('data-default-src') || input.getAttribute('data-preview-default');
    if (defaultSrc) preview.src = defaultSrc;
  }

  function resetImagePreviews(form) {
    if (!form) return;
    form.querySelectorAll('[data-image-preview]').forEach(function (input) {
      input.value = '';
      resetSingleImagePreview(input);
    });
  }


  function initFileDropzones() {
    document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
      if (zone.dataset.dropzoneReady) return;
      zone.dataset.dropzoneReady = '1';
      var input = zone.querySelector('input[type="file"]');
      if (!input) return;

      zone.addEventListener('click', function (event) {
        if (event.target === input) return;
        if (event.target.closest('a, button, input, select, textarea, label')) return;
        event.preventDefault();
        event.stopPropagation();
        openFileDialogOnce(zone, input);
      });

      zone.addEventListener('dragover', function (event) {
        event.preventDefault();
        zone.classList.add('is-dragover');
      });

      zone.addEventListener('dragleave', function () {
        zone.classList.remove('is-dragover');
      });

      zone.addEventListener('drop', function (event) {
        event.preventDefault();
        zone.classList.remove('is-dragover');
        if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files.length) {
          input.files = event.dataTransfer.files;
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });

      input.addEventListener('change', function () {
        updateFilePickerLabel(input);
        renderUploadFilePreview(input);
      });
    });

    document.addEventListener('click', function (event) {
      var clearButton = event.target.closest('[data-clear-selected-file]');
      if (!clearButton) return;
      var preview = clearButton.closest('[data-upload-file-preview]');
      var form = clearButton.closest('form');
      var input = form ? form.querySelector('[data-dropzone] input[type="file"]') : null;
      if (input) input.value = '';
      if (input) updateFilePickerLabel(input);
      hideUploadFilePreview(preview);
    });
  }

  function openFileDialogOnce(zone, input) {
    if (!zone || !input) return;
    if (zone.dataset.fileDialogOpening === '1') return;
    zone.dataset.fileDialogOpening = '1';
    input.click();
    window.setTimeout(function () {
      zone.dataset.fileDialogOpening = '0';
    }, 900);
  }

  function updateFilePickerLabel(input) {
    var zone = input.closest('[data-dropzone]');
    if (!zone) return;
    var picked = zone.querySelector('.file-picked');
    var nameEl = zone.querySelector('[data-file-name]');
    var file = input.files && input.files.length ? input.files[0] : null;
    if (nameEl) {
      nameEl.textContent = file ? file.name + ' (' + formatFileSize(file.size || 0) + ')' : '';
    }
    if (picked) {
      picked.style.display = file ? 'inline-flex' : 'none';
    }
  }

  function renderUploadFilePreview(input) {
    var zone = input ? input.closest('[data-dropzone]') : null;
    var form = input ? input.closest('form') : null;
    var preview = form ? form.querySelector('[data-upload-file-preview]') : null;
    if (!preview) return;

    revokeUploadPreviewUrl(preview);

    var file = input.files && input.files.length ? input.files[0] : null;
    if (!file) {
      hideUploadFilePreview(preview);
      return;
    }

    var maxMb = parseFloat(input.getAttribute('data-max-file-mb') || '0');
    if (maxMb > 0 && file.size > maxMb * 1024 * 1024) {
      input.value = '';
      updateFilePickerLabel(input);
      hideUploadFilePreview(preview);
      showError({ message: 'Selected file "' + file.name + '" is larger than ' + maxMb + ' MB. Please choose a smaller file.' });
      return;
    }

    var title = preview.querySelector('[data-upload-preview-title]');
    var meta = preview.querySelector('[data-upload-preview-meta]');
    var body = preview.querySelector('[data-upload-preview-body]');
    if (!body) return;

    if (title) title.textContent = file.name;
    if (meta) meta.textContent = formatFileSize(file.size || 0) + ' · ' + (file.type || getFileExtension(file.name).toUpperCase() || 'Unknown type');
    preview.classList.remove('d-none');
    body.innerHTML = '';

    var objectUrl = '';
    var type = file.type || '';
    var extension = getFileExtension(file.name).toLowerCase();

    if (window.URL && window.URL.createObjectURL) {
      objectUrl = URL.createObjectURL(file);
      preview._pdcObjectUrl = objectUrl;
    }

    if (type.indexOf('image/') === 0 && objectUrl) {
      body.innerHTML = '<img class="upload-preview-media" alt="Selected image preview">';
      body.querySelector('img').src = objectUrl;
      return;
    }

    if (type.indexOf('video/') === 0 && objectUrl) {
      body.innerHTML = '<video class="upload-preview-media" controls preload="metadata"></video>';
      body.querySelector('video').src = objectUrl;
      return;
    }

    if (type.indexOf('audio/') === 0 && objectUrl) {
      body.innerHTML = '<div class="upload-preview-generic"><i class="bi bi-file-earmark-music"></i><strong>Audio preview</strong><span>Play this audio before upload.</span></div><audio class="upload-preview-audio" controls preload="metadata"></audio>';
      body.querySelector('audio').src = objectUrl;
      return;
    }

    if ((type === 'application/pdf' || extension === 'pdf') && objectUrl) {
      body.innerHTML = '<iframe class="upload-preview-frame" title="PDF preview"></iframe>';
      body.querySelector('iframe').src = objectUrl;
      return;
    }

    if (isTextPreviewable(type, extension) && file.size <= 1024 * 1024) {
      var reader = new FileReader();
      body.innerHTML = '<pre class="upload-preview-text">Loading text preview...</pre>';
      reader.onload = function (event) {
        var pre = body.querySelector('pre');
        if (pre) pre.textContent = String(event.target.result || '').substring(0, 12000);
      };
      reader.onerror = function () {
        renderGenericUploadPreview(body, file, 'Text preview could not be loaded.');
      };
      reader.readAsText(file);
      return;
    }

    renderGenericUploadPreview(body, file, 'Browser preview is not available for this file type before upload. The file is selected and ready to upload.');
  }

  function renderGenericUploadPreview(body, file, message) {
    if (!body) return;
    var icon = getGenericFileIcon(file ? file.name : '');
    body.innerHTML = '<div class="upload-preview-generic"><i class="bi ' + icon + '"></i><strong>' + escapeHtml(file ? file.name : 'Selected file') + '</strong><span>' + escapeHtml(message || 'File selected.') + '</span></div>';
  }

  function hideUploadFilePreview(preview) {
    if (!preview) return;
    revokeUploadPreviewUrl(preview);
    preview.classList.add('d-none');
    var title = preview.querySelector('[data-upload-preview-title]');
    var meta = preview.querySelector('[data-upload-preview-meta]');
    var body = preview.querySelector('[data-upload-preview-body]');
    if (title) title.textContent = 'Selected file preview';
    if (meta) meta.textContent = '—';
    if (body) body.innerHTML = '<div class="upload-file-preview-empty">Choose a file to preview before upload.</div>';
  }

  function revokeUploadPreviewUrl(preview) {
    if (preview && preview._pdcObjectUrl && window.URL && window.URL.revokeObjectURL) {
      URL.revokeObjectURL(preview._pdcObjectUrl);
      preview._pdcObjectUrl = null;
    }
  }

  function getFileExtension(name) {
    var parts = String(name || '').split('.');
    return parts.length > 1 ? parts.pop() : '';
  }

  function isTextPreviewable(type, extension) {
    var textExt = ['txt', 'csv', 'json', 'xml', 'html', 'htm', 'md', 'log', 'css', 'js', 'php', 'sql'];
    return type.indexOf('text/') === 0 || type === 'application/json' || type === 'application/xml' || textExt.indexOf(extension) !== -1;
  }

  function getGenericFileIcon(name) {
    var ext = getFileExtension(name).toLowerCase();
    if (['doc', 'docx'].indexOf(ext) !== -1) return 'bi-file-earmark-word';
    if (['ppt', 'pptx'].indexOf(ext) !== -1) return 'bi-file-earmark-slides';
    if (['xls', 'xlsx'].indexOf(ext) !== -1) return 'bi-file-earmark-spreadsheet';
    if (['zip', 'rar', '7z', 'tar', 'gz'].indexOf(ext) !== -1) return 'bi-file-earmark-zip';
    if (['mp3', 'wav', 'aac', 'ogg'].indexOf(ext) !== -1) return 'bi-file-earmark-music';
    if (['mp4', 'mov', 'mkv', 'webm'].indexOf(ext) !== -1) return 'bi-file-earmark-play';
    if (['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'].indexOf(ext) !== -1) return 'bi-file-earmark-image';
    if (ext === 'pdf') return 'bi-file-earmark-pdf';
    return 'bi-file-earmark';
  }

  function formatFileSize(bytes) {
    bytes = parseInt(bytes, 10) || 0;
    if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2) + ' GB';
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    return Math.max(0, Math.round(bytes / 1024)) + ' KB';
  }

  function initYearWiseClassSelects() {
    document.addEventListener('change', function (event) {
      var yearSelect = event.target.closest('[data-year-source]');
      if (!yearSelect) return;
      syncDependentClassSelects(yearSelect.closest('form'));
    });
  }

  function syncDependentClassSelects(scope, selectedClassId) {
    if (!scope) return;
    var yearSelect = scope.querySelector('[data-year-source]');
    var classSelect = scope.querySelector('[data-year-class-select]');
    if (!yearSelect || !classSelect) return;

    var classMap = window.PDC_CLASS_MAP || {};
    var yearId = yearSelect.value ? String(yearSelect.value) : '';
    var classes = [];

    if (yearId && classMap[yearId]) {
      classes = classMap[yearId];
    } else if (!yearId) {
      Object.keys(classMap).forEach(function (key) {
        classes = classes.concat(classMap[key] || []);
      });
    }

    if (classSelect._pdcChoices) {
      classSelect._pdcChoices.destroy();
      classSelect._pdcChoices = null;
      classSelect.dataset.choicesReady = '';
      classSelect.dataset.choicesInitialized = '';
    }

    var placeholder = classSelect.getAttribute('data-placeholder') || 'Select class';
    classSelect.innerHTML = '<option value="">' + escapeHtml(placeholder) + '</option>';
    classes.forEach(function (item) {
      var option = document.createElement('option');
      option.value = String(item.id);
      option.textContent = item.name;
      if (selectedClassId && String(selectedClassId) === String(item.id)) {
        option.selected = true;
      }
      classSelect.appendChild(option);
    });

    if (!selectedClassId) {
      classSelect.value = '';
    }

    if (window.Choices) {
      classSelect._pdcChoices = new Choices(classSelect, {
        allowHTML: false,
        removeItemButton: false,
        shouldSort: false,
        searchEnabled: true,
        itemSelectText: '',
        placeholder: true,
        placeholderValue: placeholder,
        searchPlaceholderValue: 'Search...',
        closeDropdownOnSelect: true,
      });
      bindChoicesAutoClose(classSelect, classSelect._pdcChoices);
      classSelect.dataset.choicesReady = '1';
      classSelect.dataset.choicesInitialized = '1';
    }
  }


  function resetFilePickers(form) {
    if (!form) return;
    form.querySelectorAll('[data-dropzone]').forEach(function (zone) {
      var input = zone.querySelector('input[type="file"]');
      var picked = zone.querySelector('.file-picked');
      var nameEl = zone.querySelector('[data-file-name]');
      if (input) input.value = '';
      if (nameEl) nameEl.textContent = '';
      if (picked) picked.style.display = 'none';
    });
    form.querySelectorAll('[data-upload-file-preview]').forEach(function (preview) {
      hideUploadFilePreview(preview);
    });
  }

  function setImagePreviews(form, payload) {
    if (!form) return;
    form.querySelectorAll('[data-image-preview]').forEach(function (input) {
      var preview = getImagePreviewElement(input);
      if (!preview) return;
      var key = input.getAttribute('data-preview-key') || (input.name ? input.name + '_url' : '');
      var imageUrl = payload && key ? payload[key] : null;
      if (imageUrl) {
        preview.src = imageUrl;
        return;
      }
      resetSingleImagePreview(input);
    });
  }

  function syncChoices(form) {
    if (!form || !window.Choices) return;

    form.querySelectorAll('[data-choices]').forEach(function (select) {
      if (!select._pdcChoices) return;

      var selectedValues = Array.prototype.filter.call(select.options, function (option) {
        return option.selected;
      }).map(function (option) {
        return option.value;
      });

      select._pdcChoices.removeActiveItems();

      if (select.multiple) {
        if (selectedValues.length) {
          select._pdcChoices.setChoiceByValue(selectedValues);
        }
        return;
      }

      var value = selectedValues.length ? selectedValues[0] : (select.value || '');
      if (value !== '') {
        select._pdcChoices.setChoiceByValue(String(value));
      }
    });
  }

  function clearChoices(form) {
    if (!form || !window.Choices) return;
    form.querySelectorAll('[data-choices]').forEach(function (select) {
      if (!select._pdcChoices) return;
      select._pdcChoices.removeActiveItems();
      if (!select.multiple && select.value) {
        select._pdcChoices.setChoiceByValue(String(select.value));
      }
    });
  }

  function initPermissionSelectors() {
    document.addEventListener('change', function (event) {
      var target = event.target;
      if (!target.matches('[data-permission-all], [data-permission-group], [data-permission-checkbox]')) return;

      var scope = getPermissionScope(target);

      if (target.matches('[data-permission-all]')) {
        scope.querySelectorAll('[data-permission-checkbox], [data-permission-group]').forEach(function (checkbox) {
          checkbox.checked = target.checked;
          checkbox.indeterminate = false;
        });
        updateAllPermissionState(scope);
        return;
      }

      if (target.matches('[data-permission-group]')) {
        var group = target.dataset.permissionGroup || '';
        scope.querySelectorAll('[data-permission-checkbox]').forEach(function (checkbox) {
          if ((checkbox.dataset.group || '') === group) {
            checkbox.checked = target.checked;
          }
        });
        target.indeterminate = false;
        updateAllPermissionState(scope);
        return;
      }

      if (target.matches('[data-permission-checkbox]')) {
        updatePermissionGroupState(scope, target.dataset.group || '');
        updateAllPermissionState(scope);
      }
    });
  }

  function getPermissionScope(element) {
    return element.closest('form') || element.closest('.modal') || document;
  }

  function updatePermissionGroupState(scope, group) {
    var groupControl = null;
    scope.querySelectorAll('[data-permission-group]').forEach(function (control) {
      if ((control.dataset.permissionGroup || '') === group) {
        groupControl = control;
      }
    });

    if (!groupControl) return;

    var groupPermissions = [];
    scope.querySelectorAll('[data-permission-checkbox]').forEach(function (checkbox) {
      if ((checkbox.dataset.group || '') === group) {
        groupPermissions.push(checkbox);
      }
    });

    var checkedCount = groupPermissions.filter(function (checkbox) {
      return checkbox.checked;
    }).length;

    groupControl.checked = groupPermissions.length > 0 && checkedCount === groupPermissions.length;
    groupControl.indeterminate = checkedCount > 0 && checkedCount < groupPermissions.length;
  }

  function updateAllPermissionState(scope) {
    scope.querySelectorAll('[data-permission-group]').forEach(function (groupControl) {
      updatePermissionGroupState(scope, groupControl.dataset.permissionGroup || '');
    });

    var selectAll = scope.querySelector('[data-permission-all]');
    if (!selectAll) return;

    var permissions = Array.prototype.slice.call(scope.querySelectorAll('[data-permission-checkbox]'));
    var checkedCount = permissions.filter(function (checkbox) {
      return checkbox.checked;
    }).length;

    selectAll.checked = permissions.length > 0 && checkedCount === permissions.length;
    selectAll.indeterminate = checkedCount > 0 && checkedCount < permissions.length;
  }

  function updateAllPermissionStates(scope) {
    updateAllPermissionState(scope || document);
  }

  window.fillModalForm = function (modalId, payload, action, method) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    var form = modal.querySelector('form');
    if (!form) return;
    form.reset();
    resetImagePreviews(form);
    resetFilePickers(form);
    resetPermissionNameRows(form, payload && (payload.permission_names || (payload.name ? [payload.name] : [])));
    form.action = action;
    var titleEl = modal.querySelector('[data-modal-title-edit]');
    if (titleEl) titleEl.textContent = titleEl.getAttribute('data-modal-title-edit');
    var methodField = form.querySelector('input[name="_method"]');
    if (methodField) methodField.value = method || 'POST';

    Object.keys(payload || {}).forEach(function (key) {
      var field = form.querySelector('[name="' + key + '"]');
      if (!field) return;
      if (field.type === 'checkbox') {
        field.checked = !!payload[key];
      } else if (field.type === 'radio') {
        form.querySelectorAll('[name="' + key + '"]').forEach(function (radio) {
          radio.checked = String(radio.value) === String(payload[key]);
        });
      } else if (field.type !== 'file') {
        field.value = payload[key] === null ? '' : payload[key];
      }
    });

    if (payload.roles) {
      var roleSelect = form.querySelector('select[name="roles[]"]');
      if (roleSelect) {
        Array.prototype.forEach.call(roleSelect.options, function (option) {
          option.selected = payload.roles.indexOf(option.value) !== -1;
        });
        if (roleSelect._pdcChoices) {
          roleSelect._pdcChoices.removeActiveItems();
          roleSelect._pdcChoices.setChoiceByValue(payload.roles);
        }
      }
    }

    if (payload.permissions) {
      form.querySelectorAll('[data-permission-checkbox]').forEach(function (checkbox) {
        checkbox.checked = payload.permissions.indexOf(parseInt(checkbox.value, 10)) !== -1;
      });
    }

    syncDependentClassSelects(form, payload && payload.academic_class_id);
    syncChoices(form);
    setImagePreviews(form, payload || {});
    updateAllPermissionStates(form);
    bootstrap.Modal.getOrCreateInstance(modal).show();
  };

  window.prepareAddModal = function (modalId, action) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    var form = modal.querySelector('form');
    if (!form) return;
    form.reset();
    resetImagePreviews(form);
    resetFilePickers(form);
    resetPermissionNameRows(form, ['']);
    var titleEl = modal.querySelector('[data-modal-title-add]');
    if (titleEl) titleEl.textContent = titleEl.getAttribute('data-modal-title-add');
    form.action = action;
    var methodField = form.querySelector('input[name="_method"]');
    if (methodField) methodField.value = 'POST';
    form.querySelectorAll('[data-permission-checkbox], [data-permission-all], [data-permission-group]').forEach(function (el) {
      el.checked = false;
      el.indeterminate = false;
    });
    updateAllPermissionStates(form);
    syncDependentClassSelects(form);
    clearChoices(form);
    bootstrap.Modal.getOrCreateInstance(modal).show();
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
    return response.text().then(function (text) {
      var data = {};

      try {
        data = text ? JSON.parse(text) : {};
      } catch (parseError) {
        data = {
          message: 'Non-JSON server response received.',
          raw_response: text ? text.substring(0, 3000) : '',
          parse_error: parseError.message
        };
      }

      if (!response.ok) {
        data.status = response.status;
        data.status_text = response.statusText;
        throw data;
      }

      return data;
    });
  }

  function success(message) {
    if (!window.Swal) return alert(message);
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: message,
      timer: 3000,
      showConfirmButton: false,
      customClass: { popup: 'pdc-swal-popup' }
    });
  }

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function errorHtml(error) {
    var lines = [];
    var message = 'Something went wrong.';

    if (error && error.message) message = error.message;
    if (error && error.errors) {
      message = Object.values(error.errors).flat().join('\n');
    }

    lines.push('<div class="mb-2"><strong>Message</strong><pre class="pdc-error-pre">' + escapeHtml(message) + '</pre></div>');

    if (error && error.status) {
      lines.push('<div><strong>HTTP</strong>: ' + escapeHtml(error.status + ' ' + (error.status_text || '')) + '</div>');
    }
    if (error && error.error_id) {
      lines.push('<div><strong>Error ID</strong>: ' + escapeHtml(error.error_id) + '</div>');
    }
    if (error && error.exception) {
      lines.push('<div><strong>Exception</strong>: ' + escapeHtml(error.exception) + '</div>');
    }
    if (error && error.exception_file) {
      lines.push('<div><strong>File</strong>: <code>' + escapeHtml(error.exception_file) + '</code></div>');
    }
    if (error && error.exception_line) {
      lines.push('<div><strong>Line</strong>: ' + escapeHtml(error.exception_line) + '</div>');
    }
    if (error && error.log_file) {
      lines.push('<div><strong>Laravel Log</strong>: <code>' + escapeHtml(error.log_file) + '</code></div>');
    }
    if (error && error.raw_response) {
      lines.push('<div class="mt-2"><strong>Raw Response</strong><pre class="pdc-error-pre">' + escapeHtml(error.raw_response) + '</pre></div>');
    }

    return '<div class="text-start pdc-error-details">' + lines.join('') + '</div>';
  }

  function showError(error) {
    console.error('PDC Ajax Error:', error);

    if (!window.Swal) {
      var fallback = error && error.message ? error.message : 'Something went wrong.';
      return alert(fallback);
    }

    Swal.fire({
      icon: 'error',
      title: 'Exact Error',
      html: errorHtml(error),
      showConfirmButton: true,
      confirmButtonText: 'Close',
      width: 760,
      customClass: {
        popup: 'pdc-swal-popup',
        confirmButton: 'btn btn-brand'
      },
      buttonsStyling: false
    });
  }
})();

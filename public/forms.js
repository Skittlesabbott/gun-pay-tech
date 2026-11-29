/*
 * Gun Pay Tech website forms: validation, Turnstile, sending and messages.
 * Used by contact.html and payroll-quote.html on any <form data-gpt-form>.
 *
 * - Checks fields in the browser first (the server checks them again).
 * - Errors: a summary at the top of the form linking to each field, plus an
 *   inline message tied to the field with aria-describedby / aria-invalid.
 * - While sending, the button reads "Sending…" and further submits are ignored.
 * - On success the form is replaced by a message that receives focus; on
 *   failure an error is shown and everything the visitor typed is kept.
 */
(function () {
  'use strict';

  var MAX_FILE_BYTES = 10 * 1024 * 1024;
  var FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'heic'];
  var SUCCESS_TEXT = 'Thanks — we’ll be in touch within 1 business day.';
  var SEND_FAILED = 'Sorry, we couldn’t send your request. Your entries are still here, so please try again in a minute, or call us at 877-448-6729.';

  var turnstileReady = null; // Promise resolving to the site key (or null)

  function loadTurnstile() {
    if (turnstileReady) return turnstileReady;
    turnstileReady = fetch('/forms/config', { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : {}; })
      .catch(function () { return {}; })
      .then(function (cfg) {
        var key = cfg && cfg.turnstileSiteKey;
        if (!key) return null;
        return new Promise(function (resolve) {
          window.gptTurnstileLoaded = function () { resolve(key); };
          var s = document.createElement('script');
          s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=gptTurnstileLoaded';
          s.async = true;
          s.defer = true;
          s.onerror = function () { resolve(null); };
          document.head.appendChild(s);
        });
      });
    return turnstileReady;
  }

  function labelText(form, field) {
    if (field.type === 'checkbox') return 'Consent';
    var label = field.id && form.querySelector('label[for="' + field.id + '"]');
    return label ? label.textContent.replace(/\s*\*\s*$/, '').trim() : field.name;
  }

  function lower(label) {
    if (label === 'Phone') return 'phone number';
    if (label === 'Email') return 'email address';
    return /^[A-Z][a-z]/.test(label) ? label.charAt(0).toLowerCase() + label.slice(1) : label;
  }

  function fileProblem(file) {
    var ext = (file.name.split('.').pop() || '').toLowerCase();
    if (FILE_EXTENSIONS.indexOf(ext) === -1) {
      return 'Upload your statement as a PDF, JPG, PNG or HEIC file.';
    }
    if (file.size > MAX_FILE_BYTES) {
      return 'Your statement file is ' + (file.size / 1048576).toFixed(1) + ' MB. The limit is 10 MB. Upload a smaller file or a photo of the statement.';
    }
    return null;
  }

  function checkField(form, field) {
    var label = labelText(form, field);
    var value = (field.value || '').trim();

    if (field.type === 'checkbox') {
      return field.required && !field.checked ? 'Check the box to agree to be contacted about this request.' : null;
    }
    if (field.type === 'file') {
      return field.files && field.files[0] ? fileProblem(field.files[0]) : null;
    }
    if (field.required && !value) {
      return field.tagName === 'SELECT' ? 'Select ' + lower(label) + '.' : 'Enter your ' + lower(label) + '.';
    }
    if (!value) return null;
    if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      return 'Enter a valid email address, like name@example.com.';
    }
    if (field.type === 'tel') {
      var digits = value.replace(/\D/g, '').length;
      if (digits < 10 || digits > 15) return 'Enter a phone number with area code.';
    }
    if (field.name === 'zip' && !/^\d{5}(-\d{4})?$/.test(value)) {
      return 'Enter a 5-digit ZIP code.';
    }
    return null;
  }

  function init(form) {
    var endpoint = form.getAttribute('action');
    var button = form.querySelector('button[type="submit"]');
    var buttonText = button.textContent;
    var alertBox = form.querySelector('[data-form-alert]');
    var slot = form.querySelector('[data-turnstile]');
    var widgetId = null;
    var sending = false;

    form.setAttribute('novalidate', '');

    loadTurnstile().then(function (key) {
      if (!key || !slot || !window.turnstile) return;
      widgetId = window.turnstile.render(slot, {
        sitekey: key,
        appearance: 'interaction-only', // invisible unless Cloudflare needs a click
        size: 'flexible',
        'refresh-expired': 'auto',
        'response-field-name': 'cf-turnstile-response'
      });
    });

    function fieldsToCheck() {
      return Array.prototype.filter.call(form.elements, function (el) {
        return el.name && el.name !== 'website' && el.name !== 'cf-turnstile-response' &&
          /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName) && el.type !== 'radio' && el.type !== 'hidden';
      });
    }

    function errorId(field) {
      return (field.id || field.name) + '-error';
    }

    function clearFieldError(field) {
      var existing = document.getElementById(errorId(field));
      if (existing) existing.parentNode.removeChild(existing);
      field.removeAttribute('aria-invalid');
      var described = (field.getAttribute('aria-describedby') || '').split(' ').filter(function (id) {
        return id && id !== errorId(field);
      });
      if (described.length) field.setAttribute('aria-describedby', described.join(' '));
      else field.removeAttribute('aria-describedby');
    }

    function setFieldError(field, message) {
      clearFieldError(field);
      var p = document.createElement('p');
      p.id = errorId(field);
      p.className = 'field-error';
      p.textContent = message;
      // Checkbox: put the message after its label; others: right after the field.
      var anchor = field.type === 'checkbox' ? field.closest('label') : field;
      anchor.parentNode.insertBefore(p, anchor.nextSibling);
      field.setAttribute('aria-invalid', 'true');
      field.setAttribute('aria-describedby', ((field.getAttribute('aria-describedby') || '') + ' ' + p.id).trim());
    }

    function showAlert(kind, title, items) {
      alertBox.className = 'form-alert form-alert--' + kind;
      alertBox.innerHTML = '';
      var h = document.createElement('p');
      h.className = 'form-alert__title';
      h.textContent = title;
      alertBox.appendChild(h);
      if (items && items.length) {
        var ul = document.createElement('ul');
        items.forEach(function (item) {
          var li = document.createElement('li');
          var a = document.createElement('a');
          a.href = '#' + item.field.id;
          a.textContent = item.message;
          a.addEventListener('click', function (e) {
            e.preventDefault();
            item.field.focus();
          });
          li.appendChild(a);
          ul.appendChild(li);
        });
        alertBox.appendChild(ul);
      }
      alertBox.hidden = false;
      alertBox.focus();
    }

    function hideAlert() {
      alertBox.hidden = true;
      alertBox.innerHTML = '';
    }

    function showErrors(list) {
      list.forEach(function (item) { setFieldError(item.field, item.message); });
      var title = list.length === 1 ? 'There is 1 problem with your entries:' : 'There are ' + list.length + ' problems with your entries:';
      showAlert('error', title, list);
    }

    function setSending(on) {
      sending = on;
      button.disabled = on;
      button.textContent = on ? 'Sending…' : buttonText;
      form.setAttribute('aria-busy', on ? 'true' : 'false');
    }

    function resetTurnstile() {
      if (widgetId !== null && window.turnstile) window.turnstile.reset(widgetId);
    }

    function showSuccess(message) {
      var box = document.createElement('div');
      box.className = 'form-success';
      box.setAttribute('role', 'status');
      box.setAttribute('tabindex', '-1');
      var h = document.createElement('h2');
      h.textContent = message || SUCCESS_TEXT;
      var p = document.createElement('p');
      p.innerHTML = 'Need us sooner? Call <a href="tel:+18774486729">877-4GUNPAY (877-448-6729)</a>.';
      box.appendChild(h);
      box.appendChild(p);
      box.style.flex = form.style.flex;
      form.parentNode.replaceChild(box, form);
      box.focus();
    }

    // Clear a field's error as soon as it is fixed.
    form.addEventListener('change', function (e) {
      var f = e.target;
      if (f.getAttribute && f.getAttribute('aria-invalid') === 'true' && !checkField(form, f)) clearFieldError(f);
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending) return;

      hideAlert();
      var problems = [];
      fieldsToCheck().forEach(function (field) {
        clearFieldError(field);
        var msg = checkField(form, field);
        if (msg) problems.push({ field: field, message: msg });
      });
      if (problems.length) {
        showErrors(problems);
        return;
      }

      setSending(true);
      var body = new FormData(form);

      fetch(endpoint, { method: 'POST', body: body, headers: { Accept: 'application/json' } })
        .then(function (res) {
          return res.json().catch(function () { return {}; }).then(function (json) {
            return { status: res.status, json: json };
          });
        })
        .then(function (r) {
          if (r.status === 200 && r.json.ok) {
            showSuccess(r.json.message);
            return;
          }
          setSending(false);
          resetTurnstile();
          if (r.status === 422 && r.json.errors) {
            var list = [];
            Object.keys(r.json.errors).forEach(function (name) {
              var field = form.elements[name];
              if (field && field.id) list.push({ field: field, message: r.json.errors[name][0] });
            });
            if (list.length) showErrors(list);
            else showAlert('error', r.json.message || SEND_FAILED);
            return;
          }
          showAlert('error', (r.json && r.json.message) || SEND_FAILED);
        })
        .catch(function () {
          setSending(false);
          resetTurnstile();
          showAlert('error', SEND_FAILED);
        });
    });
  }

  function start() {
    Array.prototype.forEach.call(document.querySelectorAll('form[data-gpt-form]'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();

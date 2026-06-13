(function () {
  function ensureStyles() {
    if (document.getElementById('sis-inline-validation-style')) return;

    var style = document.createElement('style');
    style.id = 'sis-inline-validation-style';
    style.textContent = [
      '.inline-validation-message{color:#dc2626;font-size:0.8rem;line-height:1.35;min-height:18px;margin-top:6px;}',
      '.inline-validation-message.is-hidden{display:none;}',
      'input.is-required-invalid,select.is-required-invalid,textarea.is-required-invalid,.input-wrapper.is-required-invalid{border-color:#dc2626 !important;box-shadow:0 0 0 3px rgba(220,38,38,0.12) !important;}'
    ].join('');
    document.head.appendChild(style);
  }

  function isSupportedField(field) {
    return field instanceof HTMLInputElement ||
      field instanceof HTMLSelectElement ||
      field instanceof HTMLTextAreaElement;
  }

  function getFieldContainer(field) {
    return field.closest('.form-group, .field, .input-wrapper') || field.parentElement || field;
  }

  function getMessageElement(field) {
    if (field.id) {
      var byId = document.getElementById(field.id + '-error');
      if (byId) return byId;
    }

    var container = getFieldContainer(field);
    var existing = container.querySelector('.validation-message, .error-message, .inline-validation-message');
    if (existing) return existing;

    var host = field.closest('.input-wrapper') || field;
    var message = document.createElement('div');
    message.className = 'inline-validation-message is-hidden';
    host.insertAdjacentElement('afterend', message);
    return message;
  }

  function getDecoratedTarget(field) {
    return field.closest('.input-wrapper') || field;
  }

  function getValidationMessage(field) {
    var validity = field.validity;

    if (validity.valueMissing) {
      return field.tagName === 'SELECT' ? 'Please select this field.' : 'This field is required.';
    }
    if (validity.typeMismatch) {
      if (field.type === 'email') return 'Please enter a valid email address.';
      return 'Please enter a valid value.';
    }
    if (validity.patternMismatch) {
      return field.getAttribute('title') || 'Please follow the required format.';
    }
    if (validity.tooShort) {
      return 'Please enter at least ' + field.minLength + ' characters.';
    }
    if (validity.rangeUnderflow) {
      return 'Value must be at least ' + field.min + '.';
    }
    if (validity.rangeOverflow) {
      return 'Value must be at most ' + field.max + '.';
    }
    if (validity.badInput) {
      return 'Please enter a valid number.';
    }

    return field.validationMessage || 'Please complete this field correctly.';
  }

  function showFieldError(field, message) {
    var target = getDecoratedTarget(field);
    var node = getMessageElement(field);

    field.classList.add('is-required-invalid');
    target.classList.add('is-required-invalid');
    field.setAttribute('aria-invalid', 'true');

    node.textContent = message;
    node.classList.remove('is-hidden');
    if (node.classList.contains('error-message')) node.classList.add('show');
  }

  function clearFieldError(field) {
    var target = getDecoratedTarget(field);
    var node = getMessageElement(field);

    field.classList.remove('is-required-invalid');
    target.classList.remove('is-required-invalid');
    field.removeAttribute('aria-invalid');

    node.textContent = '';
    if (node.classList.contains('error-message')) node.classList.remove('show');
    else node.classList.add('is-hidden');
  }

  function handleInvalid(event) {
    var field = event.target;
    if (!isSupportedField(field)) return;
    event.preventDefault();
    showFieldError(field, getValidationMessage(field));
  }

  function handleFieldUpdate(event) {
    var field = event.target;
    if (!isSupportedField(field)) return;

    if (field.validity.valid) {
      clearFieldError(field);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    ensureStyles();
    document.addEventListener('invalid', handleInvalid, true);
    document.addEventListener('input', handleFieldUpdate, true);
    document.addEventListener('change', handleFieldUpdate, true);

    window.SISInlineValidation = {
      showFieldError: showFieldError,
      clearFieldError: clearFieldError
    };
  });
})();

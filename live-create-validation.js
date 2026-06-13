(function () {
  function create(options) {
    const endpoint = (options && options.endpoint) || 'live_validate.php';
    const configs = [];
    const timers = new Map();
    const pending = new Map();
    const tokens = new Map();

    function getKey(config) {
      return config.key || config.input?.id || `${config.context}:${config.field}:${configs.indexOf(config)}`;
    }

    function setFieldState(config, message, isError) {
      const input = config.input;
      const errorElement = config.errorElement;
      if (!input || !input.isConnected) return;

      if (errorElement) {
        errorElement.textContent = message || '';
      }

      input.classList.toggle('error', !!isError);

      if (isError) {
        input.classList.remove('success');
        return;
      }

      if ((input.value || '').trim() !== '') {
        input.classList.add('success');
      } else {
        input.classList.remove('success');
      }
    }

    async function runCheck(config) {
      const input = config.input;
      if (!input || !input.isConnected) return true;

      const key = getKey(config);
      const token = Symbol(key);
      tokens.set(key, token);

      if (timers.has(key)) {
        clearTimeout(timers.get(key));
        timers.delete(key);
      }

      let value = String(input.value || '');
      if (typeof config.normalize === 'function') {
        const normalized = config.normalize(value, input);
        if (normalized !== value) {
          input.value = normalized;
        }
        value = normalized;
      }

      if (typeof config.prepare === 'function') {
        config.prepare(value, input);
      }

      if (value.trim() === '') {
        setFieldState(config, '', false);
        return true;
      }

      if (typeof config.localGuard === 'function' && !config.localGuard(value, input)) {
        return true;
      }

      const params = new URLSearchParams({
        context: config.context,
        field: config.field,
        value: value
      });

      const extraParams = typeof config.getParams === 'function'
        ? (config.getParams(value, input) || {})
        : (config.params || {});

      Object.entries(extraParams).forEach(([paramKey, paramValue]) => {
        if (paramValue !== undefined && paramValue !== null && String(paramValue) !== '') {
          params.set(paramKey, String(paramValue));
        }
      });

      const request = fetch(`${endpoint}?${params.toString()}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      })
        .then((response) => response.json())
        .then((data) => {
          if (tokens.get(key) !== token) {
            return true;
          }

          if (!data || data.success === false) {
            return true;
          }

          if (data.ok === false) {
            setFieldState(config, data.message || config.errorMessage || 'Already exists.', true);
            return false;
          }

          setFieldState(config, config.successMessage || '', false);
          return true;
        })
        .catch(() => true)
        .finally(() => {
          pending.delete(key);
        });

      pending.set(key, request);
      return request;
    }

    function schedule(config) {
      const key = getKey(config);
      if (timers.has(key)) {
        clearTimeout(timers.get(key));
      }

      const delay = typeof config.debounceMs === 'number' ? config.debounceMs : 350;
      timers.set(key, setTimeout(() => {
        runCheck(config);
      }, delay));
    }

    function bind(config) {
      configs.push(config);

      if (!config.input) {
        return config;
      }

      config.input.addEventListener('input', function () {
        schedule(config);
      });

      config.input.addEventListener('blur', function () {
        runCheck(config);
      });

      return config;
    }

    async function validateAll() {
      const results = await Promise.all(configs.map((config) => runCheck(config)));
      return results.every(Boolean);
    }

    return {
      bind,
      runCheck,
      validateAll
    };
  }

  window.SISLiveValidation = {
    create
  };
})();

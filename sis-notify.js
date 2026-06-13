(function () {
  var hostId = 'sis-notice-host';
  var styleId = 'sis-notice-style';

  function ensureStyles() {
    if (document.getElementById(styleId)) return;

    var style = document.createElement('style');
    style.id = styleId;
    style.textContent = [
      '#' + hostId + '{position:fixed;top:18px;left:50%;transform:translateX(-50%);width:min(92vw,720px);display:flex;flex-direction:column;gap:12px;z-index:10000;pointer-events:none;}',
      '.sis-notice{display:flex;align-items:flex-start;gap:14px;padding:14px 18px;border-radius:18px;background:rgba(15,23,42,0.96);color:#f8fafc;box-shadow:0 18px 45px rgba(15,23,42,0.22);border:1px solid rgba(148,163,184,0.18);transform:translateY(-12px) scale(0.98);opacity:0;transition:transform .22s ease,opacity .22s ease;pointer-events:auto;backdrop-filter:blur(14px);}',
      '.sis-notice.is-visible{transform:translateY(0) scale(1);opacity:1;}',
      '.sis-notice.is-leaving{transform:translateY(-10px) scale(0.98);opacity:0;}',
      '.sis-notice__badge{flex:0 0 auto;min-width:82px;padding:6px 10px;border-radius:999px;font-size:11px;font-weight:800;letter-spacing:.08em;text-align:center;background:rgba(255,255,255,0.12);}',
      '.sis-notice__content{flex:1 1 auto;font-size:14px;line-height:1.5;font-weight:600;padding-top:2px;}',
      '.sis-notice__close{flex:0 0 auto;border:none;background:transparent;color:inherit;font-size:18px;line-height:1;cursor:pointer;padding:2px 0 0;opacity:.72;}',
      '.sis-notice__close:hover{opacity:1;}',
      '.sis-notice--success{background:linear-gradient(135deg,rgba(8,145,178,0.96),rgba(13,148,136,0.96));}',
      '.sis-notice--success .sis-notice__badge{background:rgba(236,253,245,0.18);}',
      '.sis-notice--error{background:linear-gradient(135deg,rgba(185,28,28,0.96),rgba(153,27,27,0.96));}',
      '.sis-notice--error .sis-notice__badge{background:rgba(254,242,242,0.16);}',
      '.sis-notice--info{background:linear-gradient(135deg,rgba(30,41,59,0.96),rgba(15,23,42,0.96));}',
      '.sis-notice--info .sis-notice__badge{background:rgba(226,232,240,0.14);}',
      '@media (max-width:640px){#' + hostId + '{top:12px;width:calc(100vw - 20px);} .sis-notice{padding:12px 14px;border-radius:16px;gap:10px;} .sis-notice__badge{min-width:74px;font-size:10px;padding:5px 8px;} .sis-notice__content{font-size:13px;}}'
    ].join('');

    document.head.appendChild(style);
  }

  function ensureHost() {
    var host = document.getElementById(hostId);
    if (host) return host;

    host = document.createElement('div');
    host.id = hostId;
    document.body.appendChild(host);
    return host;
  }

  function normalizeType(type) {
    return type === 'success' || type === 'error' ? type : 'info';
  }

  function getBadge(type) {
    if (type === 'success') return 'SUCCESS';
    if (type === 'error') return 'ERROR';
    return 'NOTICE';
  }

  function removeNotice(node) {
    if (!node || node.dataset.removing === '1') return;
    node.dataset.removing = '1';
    node.classList.remove('is-visible');
    node.classList.add('is-leaving');
    setTimeout(function () {
      node.remove();
    }, 220);
  }

  function show(message, type, options) {
    if (!message) return;

    ensureStyles();
    var host = ensureHost();
    var safeType = normalizeType(type);
    var opts = options || {};

    var notice = document.createElement('div');
    notice.className = 'sis-notice sis-notice--' + safeType;

    var badge = document.createElement('div');
    badge.className = 'sis-notice__badge';
    badge.textContent = getBadge(safeType);

    var content = document.createElement('div');
    content.className = 'sis-notice__content';
    content.textContent = String(message);

    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'sis-notice__close';
    close.textContent = 'x';
    close.setAttribute('aria-label', 'Dismiss notification');
    close.addEventListener('click', function () {
      removeNotice(notice);
    });

    notice.appendChild(badge);
    notice.appendChild(content);
    notice.appendChild(close);
    host.appendChild(notice);

    requestAnimationFrame(function () {
      notice.classList.add('is-visible');
    });

    var duration = typeof opts.duration === 'number'
      ? opts.duration
      : (safeType === 'error' ? 5200 : 3200);

    if (duration > 0) {
      setTimeout(function () {
        removeNotice(notice);
      }, duration);
    }
  }

  function flash(message, type) {
    if (!message) return;
    try {
      sessionStorage.setItem('sis_notice', JSON.stringify({
        message: String(message),
        type: normalizeType(type)
      }));
    } catch (e) {
      // ignore storage failures
    }
  }

  function consumeFlash() {
    try {
      var raw = sessionStorage.getItem('sis_notice');
      if (!raw) return;
      sessionStorage.removeItem('sis_notice');

      var parsed = JSON.parse(raw);
      if (parsed && parsed.message) {
        show(parsed.message, parsed.type || 'info');
      }
    } catch (e) {
      try {
        sessionStorage.removeItem('sis_notice');
      } catch (ignored) {
        // ignore storage failures
      }
    }
  }

  function consumeQueryFlash() {
    try {
      var url = new URL(window.location.href);
      var message = url.searchParams.get('sis_notice_message');
      if (!message) return;

      var type = url.searchParams.get('sis_notice_type') || 'info';
      url.searchParams.delete('sis_notice_message');
      url.searchParams.delete('sis_notice_type');
      history.replaceState(null, '', url.toString());

      show(message, type);
    } catch (e) {
      // ignore URL parsing failures
    }
  }

  window.SISNotify = {
    show: show,
    flash: flash,
    consumeFlash: consumeFlash
  };

  document.addEventListener('DOMContentLoaded', function () {
    consumeQueryFlash();
    consumeFlash();
  });
  window.addEventListener('pageshow', function () {
    consumeQueryFlash();
    consumeFlash();
  });
})();

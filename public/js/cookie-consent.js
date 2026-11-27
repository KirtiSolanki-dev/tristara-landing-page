/* ==========================================================================
   TRISTARA IT SOLUTIONS - cookie-consent.js
   Consent-based cookie acceptance & preference management
   ========================================================================== */
(function () {
  var STORAGE_KEY = 'tristara_cookie_consent';
  var COOKIE_NAME = 'tristara_cookie_consent';

  function getStoredConsent() {
    try {
      var raw = localStorage.getItem(STORAGE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function saveConsent(consentObj) {
    consentObj.updated_at = new Date().toISOString();
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(consentObj));
    } catch (e) {}

    var encoded = encodeURIComponent(JSON.stringify(consentObj));
    document.cookie = COOKIE_NAME + '=' + encoded + '; path=/; max-age=15552000; SameSite=Lax';
  }

  function hideBanner() {
    var banner = document.getElementById('cookieConsentBanner');
    if (banner) {
      banner.classList.remove('is-visible');
      setTimeout(function () {
        banner.style.display = 'none';
      }, 250);
    }
  }

  function showBanner() {
    var banner = document.getElementById('cookieConsentBanner');
    if (banner) {
      banner.style.display = 'block';
      requestAnimationFrame(function () {
        banner.classList.add('is-visible');
      });
    }
  }

  window.acceptAllCookies = function () {
    saveConsent({ essential: true, analytics: true, status: 'accepted_all' });
    hideBanner();
    window.closeCookiePreferences();
  };

  window.rejectNonEssentialCookies = function () {
    saveConsent({ essential: true, analytics: false, status: 'essential_only' });
    hideBanner();
    window.closeCookiePreferences();
  };

  window.openCookiePreferences = function (e) {
    if (e) e.preventDefault();
    var modal = document.getElementById('cookiePreferencesModal');
    var analyticsToggle = document.getElementById('cookieAnalyticsToggle');
    var current = getStoredConsent();
    if (analyticsToggle) {
      analyticsToggle.checked = !!(current && current.analytics);
    }
    if (modal) {
      modal.style.display = 'flex';
      requestAnimationFrame(function () {
        modal.classList.add('is-open');
      });
    }
  };

  window.closeCookiePreferences = function () {
    var modal = document.getElementById('cookiePreferencesModal');
    if (modal) {
      modal.classList.remove('is-open');
      setTimeout(function () {
        modal.style.display = 'none';
      }, 200);
    }
  };

  window.saveCookiePreferences = function () {
    var analyticsToggle = document.getElementById('cookieAnalyticsToggle');
    var analyticsEnabled = !!(analyticsToggle && analyticsToggle.checked);
    saveConsent({
      essential: true,
      analytics: analyticsEnabled,
      status: analyticsEnabled ? 'custom_all' : 'custom_essential'
    });
    hideBanner();
    window.closeCookiePreferences();
  };

  document.addEventListener('DOMContentLoaded', function () {
    var existing = getStoredConsent();
    if (!existing) {
      setTimeout(showBanner, 450);
    }

    var modal = document.getElementById('cookiePreferencesModal');
    if (modal) {
      modal.addEventListener('click', function (evt) {
        if (evt.target === modal) {
          window.closeCookiePreferences();
        }
      });
    }
  });
})();

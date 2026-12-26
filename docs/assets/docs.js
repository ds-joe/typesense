(function () {
  'use strict';

  var root = document.documentElement;

  /* Theme toggle */
  var themeBtn = document.getElementById('theme-toggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try {
        localStorage.setItem('yb-docs-theme', next);
      } catch (e) {}
    });
  }

  /* Mobile sidebar drawer */
  var menuBtn = document.getElementById('mobile-menu-btn');
  var sidebar = document.getElementById('docs-sidebar');
  var backdrop = document.getElementById('sidebar-backdrop');

  function setSidebar(open) {
    if (!sidebar || !backdrop) return;
    sidebar.classList.toggle('is-open', open);
    backdrop.classList.toggle('is-open', open);
  }

  if (menuBtn) {
    menuBtn.addEventListener('click', function () {
      setSidebar(!sidebar.classList.contains('is-open'));
    });
  }
  if (backdrop) {
    backdrop.addEventListener('click', function () {
      setSidebar(false);
    });
  }

  /* Sidebar quick search */
  var searchInput = document.getElementById('sidebar-search');
  var navGroups = document.querySelectorAll('.nav-group');
  var emptyState = document.getElementById('nav-empty');

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      var q = searchInput.value.trim().toLowerCase();
      var totalVisible = 0;

      navGroups.forEach(function (group) {
        var links = group.querySelectorAll('.nav-link');
        var groupVisible = 0;
        links.forEach(function (link) {
          var text = (link.textContent || '').toLowerCase();
          var match = q === '' || text.indexOf(q) !== -1;
          link.parentElement.style.display = match ? '' : 'none';
          if (match) groupVisible++;
        });
        group.style.display = groupVisible > 0 ? '' : 'none';
        totalVisible += groupVisible;
      });

      if (emptyState) {
        emptyState.style.display = totalVisible === 0 ? 'block' : 'none';
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === '/' && document.activeElement !== searchInput && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
        event.preventDefault();
        searchInput.focus();
      } else if (event.key === 'Escape' && document.activeElement === searchInput) {
        searchInput.value = '';
        searchInput.dispatchEvent(new Event('input'));
        searchInput.blur();
      }
    });
  }

  /* Copy buttons for code editor viewers */
  document.querySelectorAll('.code-copy-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var viewer = btn.closest('.code-viewer');
      var code = viewer ? viewer.querySelector('pre code') : null;
      if (!code) return;

      var text = code.innerText;
      var label = btn.querySelector('.copy-label');

      function markCopied() {
        btn.classList.add('is-copied');
        if (label) label.textContent = 'Copied!';
        setTimeout(function () {
          btn.classList.remove('is-copied');
          if (label) label.textContent = 'Copy';
        }, 1600);
      }

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(markCopied, function () {
          fallbackCopy(text, markCopied);
        });
      } else {
        fallbackCopy(text, markCopied);
      }
    });
  });

  function fallbackCopy(text, onSuccess) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      onSuccess();
    } catch (e) {}
    document.body.removeChild(ta);
  }

  /* Scrollspy for "On this page" TOC */
  var tocLinks = Array.prototype.slice.call(document.querySelectorAll('.toc-link'));
  if (tocLinks.length > 0 && 'IntersectionObserver' in window) {
    var headingMap = {};
    tocLinks.forEach(function (link) {
      var id = (link.getAttribute('href') || '').replace(/^#/, '');
      var heading = document.getElementById(id);
      if (heading) headingMap[id] = link;
    });

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var id = entry.target.id;
          tocLinks.forEach(function (l) { l.classList.remove('is-active'); });
          if (headingMap[id]) headingMap[id].classList.add('is-active');
        }
      });
    }, { rootMargin: '-76px 0px -70% 0px', threshold: 0 });

    Object.keys(headingMap).forEach(function (id) {
      observer.observe(document.getElementById(id));
    });
  }

  /* Scroll active sidebar link into view */
  var activeNav = document.querySelector('.sidebar .nav-link.is-active');
  if (activeNav && sidebar) {
    var rect = activeNav.getBoundingClientRect();
    var sRect = sidebar.getBoundingClientRect();
    if (rect.top < sRect.top + 40 || rect.bottom > sRect.bottom - 40) {
      activeNav.scrollIntoView({ block: 'center' });
    }
  }
})();

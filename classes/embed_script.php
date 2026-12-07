<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * The script that draws LearnBoard charts for a course (1.1.29).
 *
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_learnboard;

/**
 * Loads the LearnBoard chart script once per page and mounts the course view.
 *
 * For the panel it also moves the panel to the top of the page's main
 * content, whatever the theme, remembers whether the person closed it (a
 * Moodle user preference), and
 * mounts the charts only while it is open.
 */
class embed_script {
    /**
     * The inline script for one course view.
     *
     * @param array $config see course_view::render()
     * @return string
     */
    public static function render(array $config): string {
        $json = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $js = <<<JS
(function(){
  var cfg = {$json};
  window.__learnboardLoad = window.__learnboardLoad || function(url){
    if (window.__learnboardLoadPromise) { return window.__learnboardLoadPromise; }
    window.__learnboardLoadPromise = new Promise(function(resolve, reject){
      if (window.LearnBoard && window.LearnBoard.mountDashboard) { resolve(); return; }
      var s = document.createElement('script');
      s.src = url; s.async = true;
      s.onload = function(){
        if (window.LearnBoard && window.LearnBoard.mountDashboard) { resolve(); }
        else { reject(new Error('SDK loaded but the LearnBoard global is unavailable')); }
      };
      s.onerror = function(){ reject(new Error('Failed to load the LearnBoard SDK')); };
      document.head.appendChild(s);
    });
    return window.__learnboardLoadPromise;
  };
  function detectLmsTheme(){
    var b = document.body, h = document.documentElement;
    var cls = ['theme-dark', 'darkmode', 'dark-mode', 'dark'];
    for (var i = 0; i < cls.length; i++) {
      if ((b && b.classList.contains(cls[i])) || h.classList.contains(cls[i])) { return 'dark'; }
    }
    if (h.getAttribute('data-bs-theme') === 'dark' || (b && b.getAttribute('data-bs-theme') === 'dark')) { return 'dark'; }
    return 'light';
  }
  function resolveTheme(){ return cfg.theme === 'moodle' ? detectLmsTheme() : cfg.theme; }
  function fail(el, msg){ if (el) { el.innerHTML = '<div style="padding:1rem;color:#b91c1c;font:14px system-ui,sans-serif">'+msg+'</div>'; } }
  var mounted = false;
  function mount(){
    if (mounted) { return; }
    mounted = true;
    window.__learnboardLoad(cfg.bundleUrl).then(function(){
      return fetch(cfg.cssUrl).then(function(r){ return r.ok ? r.text() : ''; });
    }).then(function(css){
      var el = document.getElementById(cfg.elementId);
      if (!el) { return; }
      window.LearnBoard.mountDashboard(el, {
        dashboardId: cfg.dashboardId || undefined,
        view: cfg.view || undefined,
        preview: !!cfg.preview,
        apiBase: cfg.apiBase,
        token: cfg.token,
        tokenExpiresAt: cfg.tokenExpiresAt,
        tokenRefreshService: cfg.tokenRefreshService,
        tenantSlug: cfg.tenantSlug,
        theme: resolveTheme(),
        locale: cfg.locale,
        courseId: cfg.courseId,
        courseName: cfg.courseName,
        ssoUrl: cfg.ssoUrl || undefined,
        styles: { css: css, tokens: '' }
      });
      if (cfg.theme === 'moodle' && window.MutationObserver && !window.__learnboardThemeObserver) {
        window.__learnboardThemeObserver = new MutationObserver(function(){
          if (window.LearnBoard && window.LearnBoard.setTheme) { window.LearnBoard.setTheme(detectLmsTheme()); }
        });
        window.__learnboardThemeObserver.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-bs-theme'] });
        window.__learnboardThemeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-bs-theme'] });
      }
    }).catch(function(e){ fail(document.getElementById(cfg.elementId), cfg.failText+' '+((e && e.message) || e)); });
  }
  if (!cfg.panel) { mount(); return; }

  // The panel is printed at the foot of the page; it belongs at the top of
  // the main content, above the course sections, in any theme.
  var panel = document.getElementById(cfg.elementId + '-panel');
  if (!panel) { return; }
  var main = document.querySelector('#region-main [role="main"]') || document.querySelector('[role="main"]')
    || document.getElementById('region-main');
  if (main) { main.insertBefore(panel, main.firstChild); }
  // Open or closed is the person's Moodle preference (1.1.30), so it follows
  // them to any browser and never carries over to someone else on this one.
  panel.open = !cfg.panelClosed;
  panel.style.display = '';
  if (panel.open) { mount(); }
  panel.addEventListener('toggle', function(){
    if (panel.open) { mount(); }
    if (typeof window.require !== 'function') { return; }
    window.require(['core/ajax'], function(ajax){
      ajax.call([{
        methodname: 'core_user_update_user_preferences',
        args: { preferences: [{ type: 'block_learnboard_panel_closed', value: panel.open ? '0' : '1' }] }
      }])[0].catch(function(){ /* not saved: it opens again next time */ });
    });
  });
})();
JS;

        return \html_writer::script($js);
    }
}

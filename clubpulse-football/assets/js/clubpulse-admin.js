/* ClubPulse Football Admin UI — Live search, team loader, browser sync, shortcode builder */
(function () {
  'use strict';

  var cfgEl = document.getElementById('cp-admin-config');
  if (!cfgEl) return;
  var cfg = {};
  try {
    cfg = JSON.parse(cfgEl.textContent || '{}');
  } catch (e) {
    return;
  }

  function qs(id) {
    return document.getElementById(id);
  }

  // Copy buttons
  document.querySelectorAll('.cp-copy-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = qs(btn.getAttribute('data-target'));
      if (!target) return;
      var text = target.textContent || target.value || '';
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
          var prev = btn.textContent;
          btn.textContent = (cfg.i18n && cfg.i18n.copied) || 'Copied!';
          setTimeout(function () { btn.textContent = prev; }, 1600);
        });
      }
    });
  });

  // Color presets
  document.querySelectorAll('.cp-preset-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var a = qs('cp-accent-color');
      var d = qs('cp-dark-surface');
      if (a) a.value = btn.getAttribute('data-accent');
      if (d) d.value = btn.getAttribute('data-dark');
    });
  });

  // Sync curated competition select -> competition ID inputs
  var compSelect = qs('cp-comp-select');
  var compIdInput = qs('cp-comp-id');
  var compNameInput = qs('cp-comp-name');
  var compPreview = qs('cp-comp-label-preview');
  var teamSelect = qs('cp-team-select');
  var teamIdInput = qs('cp-team-id');
  var teamNameInput = qs('cp-team-name');
  var teamPreview = qs('cp-team-label-preview');

  function applyCompetition(id, name) {
    if (compIdInput) compIdInput.value = String(id);
    if (compNameInput) compNameInput.value = name || '';
    if (compPreview) compPreview.textContent = name || '';
  }

  function applyTeam(id, name) {
    if (teamIdInput) teamIdInput.value = String(id || 0);
    if (teamNameInput) teamNameInput.value = id > 0 ? (name || '') : '';
    if (teamPreview) teamPreview.textContent = id > 0 ? (name || '') : '';
  }

  if (compSelect) {
    compSelect.addEventListener('change', function () {
      var opt = compSelect.options[compSelect.selectedIndex];
      if (!opt || !opt.value) return;
      applyCompetition(parseInt(opt.value, 10), opt.getAttribute('data-name') || '');
      loadTeamsForCompetition(parseInt(opt.value, 10));
    });
  }

  if (teamSelect) {
    teamSelect.addEventListener('change', function () {
      var opt = teamSelect.options[teamSelect.selectedIndex];
      var tid = parseInt(teamSelect.value, 10) || 0;
      applyTeam(tid, tid > 0 && opt ? (opt.getAttribute('data-name') || opt.textContent) : '');
    });
  }

  function populateTeamSelect(teams) {
    if (!teamSelect) return;
    var current = parseInt(teamIdInput ? teamIdInput.value : '0', 10) || 0;
    teamSelect.innerHTML = '';
    var emptyOpt = document.createElement('option');
    emptyOpt.value = '0';
    emptyOpt.textContent = (cfg.i18n && cfg.i18n.entireLeague) || '— Entire League —';
    teamSelect.appendChild(emptyOpt);

    teams.forEach(function (t) {
      var opt = document.createElement('option');
      opt.value = String(t.id);
      opt.setAttribute('data-name', t.name);
      opt.textContent = t.name + ' (#' + t.id + ')';
      if (parseInt(t.id, 10) === current) opt.selected = true;
      teamSelect.appendChild(opt);
    });
  }

  async function loadTeamsForCompetition(compId) {
    var status = qs('cp-team-load-status');
    if (!compId) return;
    if (status) status.textContent = '…';
    try {
      var res = await fetch(
        cfg.teamsUrl + '?competition_id=' + encodeURIComponent(compId) + '&lang=' + encodeURIComponent(cfg.lang || 'en'),
        { headers: { 'X-WP-Nonce': cfg.nonce } }
      );
      var data = await res.json();
      if (res.ok && data && data.ok && Array.isArray(data.teams)) {
        populateTeamSelect(data.teams);
        if (data.competition_name) applyCompetition(compId, data.competition_name);
        if (status) status.textContent = data.teams.length + ' ✓';
        return;
      }
      throw new Error('Server lookup failed');
    } catch (e) {
      // Fallback: try direct browser request to 365Scores
      try {
        var r2 = await fetch(cfg.apiBase + '/standings/?appTypeId=5&langId=' + encodeURIComponent(cfg.apiLangId || 1) + '&competitions=' + encodeURIComponent(compId));
        var j2 = await r2.json();
        var rows = (j2 && j2.standings && j2.standings[0] && j2.standings[0].rows) || [];
        var teams = rows.map(function (r) {
          return { id: r.competitor.id, name: r.competitor.name };
        }).sort(function (a, b) { return a.name.localeCompare(b.name); });
        populateTeamSelect(teams);
        if (j2 && j2.competitions && j2.competitions[0] && j2.competitions[0].name) {
          applyCompetition(compId, j2.competitions[0].name);
        }
        if (status) status.textContent = teams.length + ' ✓';
      } catch (e2) {
        if (status) status.textContent = 'Error loading teams';
      }
    }
  }

  var loadBtn = qs('cp-load-teams-btn');
  if (loadBtn) {
    loadBtn.addEventListener('click', function () {
      var cid = parseInt(compIdInput ? compIdInput.value : '0', 10) || 0;
      loadTeamsForCompetition(cid);
    });
  }

  // Live global search
  var searchBtn = qs('cp-live-search-btn');
  var searchInput = qs('cp-live-search-input');
  var searchResults = qs('cp-live-search-results');

  async function runSearch() {
    if (!searchInput || !searchResults) return;
    var q = searchInput.value.trim();
    if (q.length < 2) return;
    searchResults.hidden = false;
    searchResults.innerHTML = '<div class="cp-search-loading">…</div>';

    var data = null;
    try {
      var r = await fetch(
        cfg.searchUrl + '?q=' + encodeURIComponent(q) + '&lang=' + encodeURIComponent(cfg.lang || 'en'),
        { headers: { 'X-WP-Nonce': cfg.nonce } }
      );
      if (r.ok) {
        var json = await r.json();
        if (json && json.ok) data = json;
      }
    } catch (e) {}

    if (!data) {
      try {
        var r2 = await fetch(cfg.apiBase + '/search/?appTypeId=5&langId=' + encodeURIComponent(cfg.apiLangId || 1) + '&query=' + encodeURIComponent(q));
        var j2 = await r2.json();
        data = {
          competitions: (j2.competitions || []).slice(0, 10).map(function (c) {
            return { id: c.id, name: c.name, country: c.countryName || '' };
          }),
          teams: (j2.competitors || []).slice(0, 12).map(function (t) {
            return { id: t.id, name: t.name, main_competition_id: t.mainCompetitionId || 0 };
          })
        };
      } catch (e2) {
        searchResults.innerHTML = '<div class="cp-search-loading">Search unavailable</div>';
        return;
      }
    }

    searchResults.innerHTML = '';
    if ((!data.competitions || !data.competitions.length) && (!data.teams || !data.teams.length)) {
      searchResults.innerHTML = '<div class="cp-search-loading">—</div>';
      return;
    }

    (data.competitions || []).forEach(function (c) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cp-search-pill is-comp';
      btn.textContent = '🏆 ' + c.name + (c.country ? ' (' + c.country + ')' : '') + ' #' + c.id;
      btn.addEventListener('click', function () {
        applyCompetition(c.id, c.name);
        applyTeam(0, '');
        loadTeamsForCompetition(c.id);
        searchResults.hidden = true;
      });
      searchResults.appendChild(btn);
    });

    (data.teams || []).forEach(function (t) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cp-search-pill is-team';
      btn.textContent = '⚽ ' + t.name + ' #' + t.id + (t.main_competition_id ? ' (Ligue #' + t.main_competition_id + ')' : '');
      btn.addEventListener('click', function () {
        if (t.main_competition_id) {
          applyCompetition(t.main_competition_id, '');
          loadTeamsForCompetition(t.main_competition_id);
        }
        applyTeam(t.id, t.name);
        searchResults.hidden = true;
      });
      searchResults.appendChild(btn);
    });
  }

  if (searchBtn) searchBtn.addEventListener('click', runSearch);
  if (searchInput) {
    searchInput.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') {
        ev.preventDefault();
        runSearch();
      }
    });
  }

  // Browser Sync Fallback (bypasses server IP blocks)
  var browserSyncBtn = qs('cp-browser-sync-btn');
  var browserStatus = qs('cp-browser-sync-status');
  if (browserSyncBtn) {
    browserSyncBtn.addEventListener('click', async function () {
      browserSyncBtn.disabled = true;
      if (browserStatus) browserStatus.textContent = 'Fetching…';
      try {
        var payload = { competition_id: cfg.compId, team_id: cfg.teamId, lang: cfg.lang };
        var eps = cfg.endpoints || {};
        var keys = Object.keys(eps);
        for (var i = 0; i < keys.length; i++) {
          var k = keys[i];
          var r = await fetch(eps[k]);
          if (r.ok) payload[k] = await r.json();
        }
        if (browserStatus) browserStatus.textContent = 'Saving to MySQL…';
        var saveRes = await fetch(cfg.importUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
          body: JSON.stringify(payload)
        });
        var saveJson = await saveRes.json();
        if (browserStatus) browserStatus.textContent = saveJson.message || (saveRes.ok ? 'Saved!' : 'Error');
        if (saveRes.ok) {
          setTimeout(function () { window.location.reload(); }, 900);
        }
      } catch (e) {
        if (browserStatus) browserStatus.textContent = 'Fetch failed: ' + (e.message || e);
      } finally {
        browserSyncBtn.disabled = false;
      }
    });
  }

  // Shortcode Builder
  var scType = qs('cp-sc-type');
  var scMode = qs('cp-sc-mode');
  var scLimit = qs('cp-sc-limit');
  var scTheme = qs('cp-sc-theme');
  var scLang = qs('cp-sc-lang');
  var scTeam = qs('cp-sc-teamonly');
  var scOut = qs('cp-sc-output');

  function updateShortcode() {
    if (!scType || !scOut) return;
    var type = scType.value;
    var parts = [type];
    if (type === 'clubpulse_hub') {
      parts.push('standings_limit="' + (scLimit ? scLimit.value : '8') + '"');
      parts.push('matches_limit="5"');
      parts.push('team_only="' + (scTeam && scTeam.checked ? '1' : '0') + '"');
    } else if (type === 'clubpulse_standings') {
      parts.push('mode="' + (scMode ? scMode.value : 'compact') + '"');
      parts.push('limit="' + (scLimit ? scLimit.value : '8') + '"');
      parts.push('show_summary="1"');
      if (scMode && scMode.value === 'full') parts.push('show_legend="1"');
    } else {
      parts.push('team_only="' + (scTeam && scTeam.checked ? '1' : '0') + '"');
      parts.push('limit="' + (scLimit ? scLimit.value : '5') + '"');
    }
    if (scTheme && scTheme.value && scTheme.value !== 'auto') parts.push('theme="' + scTheme.value + '"');
    if (scLang && scLang.value) parts.push('lang="' + scLang.value + '"');
    scOut.textContent = '[' + parts.join(' ') + ']';
  }

  [scType, scMode, scLimit, scTheme, scLang, scTeam].forEach(function (el) {
    if (el) el.addEventListener('change', updateShortcode);
    if (el && el.tagName === 'INPUT') el.addEventListener('input', updateShortcode);
  });
})();

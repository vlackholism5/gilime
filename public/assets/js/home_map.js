(function() {
  'use strict';

  // [G1-HOME-STABILITY] Phase 2: Initialization Guard & Debug
  window.__G1_HOME_MAP_JS_LOADED = true;
  const urlParams = new URLSearchParams(window.location.search);
  const isDebug = urlParams.get('debug') === '1';

  if (isDebug) {
    console.log('[G1-DEBUG] home_map.js loaded');
  }

  // 4) Prevent duplicate event binding
  if (window.__G1_HOME_MAP_INIT_DONE) return;
  window.__G1_HOME_MAP_INIT_DONE = true;

  let map = null; // Shared map instance

  /**
   * Initializes the search overlay functionality.
   * Handles opening and closing the overlay.
   */
  function initSearchOverlay() {
    const overlay = document.getElementById('g-search-overlay');
    const trigger = document.getElementById('g-home-search-trigger');
    const closeBtn = document.getElementById('g-search-close');
    const input = document.getElementById('g-search-input');

    if (!overlay || !trigger || !closeBtn) {
      // Silently fail if elements are not on the page.
      return;
    }

    // LOCK-OV-04: State Machine SINGLE SOURCE
    const UI_STATES = { HOME_MAP: 'HOME_MAP', SEARCH_OVERLAY: 'SEARCH_OVERLAY' };
    let uiState = UI_STATES.HOME_MAP;

    function setUiState(next) {
      if (uiState === next) return;
      uiState = next;

      if (next === UI_STATES.SEARCH_OVERLAY) {
        overlay.style.display = 'flex'; // LOCK-OV-01
        overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('is-overlay-open');
        if (input) input.focus();
      } else {
        overlay.style.display = 'none'; // LOCK-OV-02
        overlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('is-overlay-open');
        if (trigger) trigger.focus();
      }
    }

    trigger.addEventListener('click', function() {
      setUiState(UI_STATES.SEARCH_OVERLAY);
    });

    closeBtn.addEventListener('click', function() {
      setUiState(UI_STATES.HOME_MAP);
    });
  }

  /**
   * Initializes the bottom sheet functionality.
   * Handles state changes (collapsed, half, full) and tab switching.
   */
  function initBottomSheet() {
    const sheet = document.getElementById('g-home-bottom-sheet');
    const sheetHandle = document.getElementById('g-home-sheet-toggle');
    const mapCanvas = document.getElementById('g-home-map');
    const tabs = document.querySelectorAll('[data-home-tab]');
    const panels = document.querySelectorAll('[data-home-panel]');

    if (!sheet || !sheetHandle) {
      // Silently fail if elements are not on the page.
      return;
    }

    // Initial State Lock: Always start at half
    sheet.classList.remove('is-collapsed', 'is-full');
    sheet.classList.add('is-half');

    // State Machine
    function getCurrentState() {
      if (sheet.classList.contains('is-full')) return 'is-full';
      if (sheet.classList.contains('is-half')) return 'is-half';
      return 'is-collapsed';
    }

    function setSheetState(next) {
      const prev = getCurrentState();
      if (prev === next) return;

      sheet.classList.remove('is-collapsed', 'is-half', 'is-full');
      sheet.classList.add(next);

      // invalidate ONLY for half <-> full
      if (
        (prev === 'is-half' && next === 'is-full') ||
        (prev === 'is-full' && next === 'is-half')
      ) {
        if (map) map.invalidateSize();
      }
    }

    // Drag Logic
    let startY = 0;
    let isSwiping = false;
    const DRAG_THRESHOLD = 60;

    sheetHandle.addEventListener('touchstart', function(e) {
      startY = e.touches[0].clientY;
      isSwiping = false;
    }, {passive: true});

    sheetHandle.addEventListener('touchend', function(e) {
      const endY = e.changedTouches[0].clientY;
      const deltaY = endY - startY;

      if (Math.abs(deltaY) > DRAG_THRESHOLD) {
        isSwiping = true;
        const current = getCurrentState();
        if (deltaY < 0) { // Drag up (deltaY negative)
          if (current === 'is-collapsed') setSheetState('is-half');
          else if (current === 'is-half') setSheetState('is-full');
        } else { // Drag down
          if (current === 'is-full') setSheetState('is-half');
          else if (current === 'is-half') setSheetState('is-collapsed');
        }
      }
    });

    sheetHandle.addEventListener('click', function(e) {
      if (isSwiping) return;
      const current = getCurrentState();
      if (current === 'is-full') setSheetState('is-half');
      else if (current === 'is-collapsed') setSheetState('is-half');
      else setSheetState('is-full');
    });

    if (mapCanvas) {
      mapCanvas.addEventListener('click', function(e) {
        if (e.target.closest('.leaflet-control')) return;
        setSheetState('is-collapsed');
      });
    }

    tabs.forEach(function(tab) {
      tab.addEventListener('click', function() {
        const targetPanelId = tab.getAttribute('data-home-tab');

        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');

        panels.forEach(p => {
          p.classList.toggle('active', p.getAttribute('data-home-panel') === targetPanelId);
        });

        if (getCurrentState() === 'is-collapsed') {
          setSheetState('is-half');
        }
      });
    });
  }

  /**
   * Initializes the Leaflet map.
   * [G1-HOME-STABILITY] Phase 2
   */
  function initHomeMap() {
    const mapEl = document.getElementById('g-home-map');
    if (!mapEl) {
      if (isDebug) console.warn('[G1-DEBUG] #g-home-map missing, aborting init');
      return;
    }

    try {
      if (isDebug) console.log('[G1-DEBUG] initHomeMap() starting...');

      // Default center (Seoul) or from PHP injection
      let center = [37.5665, 126.9780];
      if (window.GILAIME_HOME_MAP && window.GILAIME_HOME_MAP.lat && window.GILAIME_HOME_MAP.lng) {
        center = [window.GILAIME_HOME_MAP.lat, window.GILAIME_HOME_MAP.lng];
      }

      // Assign to shared variable
      map = L.map('g-home-map', {
        center: center,
        zoom: 14,
        zoomControl: false, // Custom controls if needed, or default false for mobile
        attributionControl: false
      });

      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(map);

      if (isDebug) {
        const container = document.querySelector('.leaflet-container');
        const pane = document.querySelector('.leaflet-tile-pane');
        const tileCount = document.querySelectorAll('.leaflet-tile').length;
        console.log('[G1-DEBUG] Map initialized.', {
          'leaflet-container': !!container,
          'tile-pane': !!pane,
          'tile-count': tileCount
        });
      }
    } catch (e) {
      console.error('[G1-ERROR] Map init failed:', e);
    }
  }

  function init() {
    initSearchOverlay();
    initBottomSheet();
    initHomeMap();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
/**
 * MOTOR GEOESPACIAL — LEAFLET + GEOJSON (32 ENTIDADES FEDERATIVAS)
 * NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)
 */

window.NSICMapEngine = (function () {
  const LAYER_PALETTES = {
    operations: ['#0c223f', '#0f3d6e', '#0284c7', '#06b6d4', '#22d3ee'],
    detentions: ['#131f42', '#1d3b7a', '#2563eb', '#3b82f6', '#60a5fa'],
    firearms_seized: ['#2b121b', '#5c1926', '#991b1b', '#dc2626', '#f87171'],
    vehicles_seized: ['#2d1d0c', '#5e380e', '#b45309', '#d97706', '#fbbf24'],
    narcotics_kg: ['#221338', '#441f73', '#7e22ce', '#9333ea', '#c084fc'],
    fuel_liters_seized: ['#2e180c', '#692d0d', '#c2410c', '#ea580c', '#fb923c'],
    property_seizures: ['#0a2829', '#114d4f', '#0f766e', '#14b8a6', '#2dd4bf'],
    rescued_people: ['#09291f', '#0d503a', '#047857', '#10b981', '#34d399']
  };

  let geoJsonCache = null;
  const instances = {};

  async function loadGeoJson() {
    if (geoJsonCache) return geoJsonCache;
    const res = await fetch('assets/data/mexico_states.geojson', { cache: 'force-cache' });
    if (!res.ok) throw new Error('No se pudo cargar assets/data/mexico_states.geojson');
    geoJsonCache = await res.json();
    return geoJsonCache;
  }

  function computeBreaks(values) {
    const sorted = values.map((v) => Number(v) || 0).sort((a, b) => a - b);
    const min = sorted[0] ?? 0;
    const max = sorted[sorted.length - 1] ?? 1;
    if (max <= min) {
      return [min, min + 1, min + 2, min + 3, min + 4, max];
    }
    const step = (max - min) / 5;
    return [min, min + step, min + step * 2, min + step * 3, min + step * 4, max];
  }

  function getColorForValue(val, breaks, layerKey) {
    const palette = LAYER_PALETTES[layerKey] || LAYER_PALETTES.operations;
    const v = Number(val) || 0;
    if (v <= breaks[1]) return palette[0];
    if (v <= breaks[2]) return palette[1];
    if (v <= breaks[3]) return palette[2];
    if (v <= breaks[4]) return palette[3];
    return palette[4];
  }

  function buildFeatureStyle(inst, feature) {
    const code = feature.properties.state_code;
    const st = inst.stateLookup[code];
    const val = st ? st[inst.layerKey] : 0;
    const isSelected = Boolean(inst.selectedStateCode && inst.selectedStateCode === code);
    return {
      fillColor: getColorForValue(val, inst.breaks, inst.layerKey),
      weight: isSelected ? 2.8 : 1,
      opacity: 1,
      color: isSelected ? '#22d3ee' : 'rgba(148, 163, 184, 0.38)',
      fillOpacity: isSelected ? 0.92 : 0.78
    };
  }

  function buildPopupHtml(st, layerDef) {
    const fInt = (v) => window.NSICDataEngine.formatNumber(v, 'int');
    const fDec = (v) => window.NSICDataEngine.formatNumber(v, 'decimal1');
    const fLayer = (v) => window.NSICDataEngine.formatNumber(v, layerDef.format);
    return `
      <div style="min-width:240px;font-family:'Inter',sans-serif;">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(56,189,248,0.25);padding-bottom:6px;margin-bottom:8px;">
          <div>
            <div style="font-size:14px;font-weight:800;color:#f8fafc;">${st.state}</div>
            <div style="font-size:10px;color:#fbbf24;font-weight:600;">DATOS FICTICIOS · DEMO</div>
          </div>
          <span style="font-size:11px;color:#22d3ee;font-family:monospace;font-weight:700;background:rgba(34,211,238,0.14);border:1px solid rgba(34,211,238,0.4);padding:2px 6px;border-radius:4px;">${st.state_code}</span>
        </div>
        <div style="background:rgba(34,211,238,0.1);border:1px solid rgba(34,211,238,0.3);border-radius:6px;padding:6px 8px;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;">
          <span style="font-size:11px;color:#cbd5e1;">${layerDef.label}</span>
          <strong style="font-size:13px;color:#22d3ee;font-family:monospace;">${fLayer(st[layerDef.key])} ${layerDef.unit}</strong>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:5px;font-size:11px;color:#cbd5e1;">
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Operativos</span><b style="color:#22d3ee;font-family:monospace;">${fInt(st.operations)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Detenciones</span><b style="color:#60a5fa;font-family:monospace;">${fInt(st.detentions)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Armas (pzas)</span><b style="color:#f87171;font-family:monospace;">${fInt(st.firearms_seized)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Vehículos</span><b style="color:#fbbf24;font-family:monospace;">${fInt(st.vehicles_seized)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Drogas (kg)</span><b style="color:#c084fc;font-family:monospace;">${fDec(st.narcotics_kg)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Hidrocarburos (L)</span><b style="color:#fb923c;font-family:monospace;">${fInt(st.fuel_liters_seized)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Inmuebles</span><b style="color:#2dd4bf;font-family:monospace;">${fInt(st.property_seizures)}</b></div>
          <div style="background:rgba(15,23,42,0.8);padding:4px 6px;border-radius:4px;"><span style="color:#94a3b8;font-size:9.5px;display:block;">Rescatadas</span><b style="color:#34d399;font-family:monospace;">${fInt(st.rescued_people)}</b></div>
        </div>
      </div>
    `;
  }

  function highlightState(containerId, stateCode, opts = {}) {
    const inst = instances[containerId];
    if (!inst || !inst.geoLayer) return;

    inst.selectedStateCode = stateCode;
    inst.geoLayer.setStyle((feature) => buildFeatureStyle(inst, feature));

    let targetLayer = null;
    inst.geoLayer.eachLayer((layer) => {
      if (layer.feature?.properties?.state_code === stateCode) {
        targetLayer = layer;
      }
    });

    if (targetLayer) {
      if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
        targetLayer.bringToFront();
      }
      targetLayer.closeTooltip();

      if (opts.openPopup !== false) {
        const anchor = opts.latlng || targetLayer.getBounds().getCenter();
        targetLayer.openPopup(anchor);
      }

      if (opts.fitBounds) {
        inst.map.fitBounds(targetLayer.getBounds(), { padding: [48, 48], maxZoom: 6.75, animate: true });
      }
    }
  }

  async function mountOrUpdate(containerId, options) {
    const el = document.getElementById(containerId);
    if (!el || typeof L === 'undefined') return null;

    const geo = await loadGeoJson();
    const {
      states = [],
      layerKey = 'operations',
      selectedStateCode = '',
      onSelectState = () => {},
      compact = false,
      openPopupOnMount = false
    } = options;

    const stateLookup = {};
    states.forEach((s) => {
      stateLookup[s.state_code] = s;
    });

    const layerDef = (window.NSICDataEngine?.KPI_DEFINITIONS || []).find((k) => k.key === layerKey) || {
      key: 'operations',
      label: 'Operativos',
      unit: 'operativos',
      format: 'int'
    };

    const values = states.map((s) => Number(s[layerKey]) || 0);
    const breaks = computeBreaks(values);
    const palette = LAYER_PALETTES[layerKey] || LAYER_PALETTES.operations;

    let inst = instances[containerId];
    if (!inst) {
      const map = L.map(containerId, {
        center: [23.6345, -102.5528],
        zoom: compact ? 4.4 : 5,
        minZoom: 4,
        maxZoom: 9,
        zoomSnap: 0.25,
        zoomControl: true,
        attributionControl: false
      });

      L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_nolabels/{z}/{x}/{y}{r}.png', {
        subdomains: 'abcd',
        maxZoom: 10,
        opacity: 0.35
      }).addTo(map);

      inst = {
        map,
        geoLayer: null,
        containerId,
        compact,
        selectedStateCode,
        stateLookup,
        breaks,
        layerKey,
        layerDef,
        onSelectState
      };
      instances[containerId] = inst;
    } else {
      inst.compact = compact;
      inst.selectedStateCode = selectedStateCode;
      inst.stateLookup = stateLookup;
      inst.breaks = breaks;
      inst.layerKey = layerKey;
      inst.layerDef = layerDef;
      inst.onSelectState = onSelectState;
    }

    if (inst.geoLayer) {
      inst.map.removeLayer(inst.geoLayer);
    }

    const fmt = (v) => window.NSICDataEngine.formatNumber(v, layerDef.format);

    inst.geoLayer = L.geoJSON(geo, {
      style: (feature) => buildFeatureStyle(inst, feature),
      onEachFeature: (feature, layer) => {
        const code = feature.properties.state_code;
        const st = stateLookup[code] || {
          state_code: code,
          state: feature.properties.state,
          operations: 0,
          detentions: 0,
          firearms_seized: 0,
          vehicles_seized: 0,
          narcotics_kg: 0,
          fuel_liters_seized: 0,
          property_seizures: 0,
          rescued_people: 0
        };

        const tooltipHtml = `
          <div style="min-width:175px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px;">
              <strong style="color:#f8fafc;font-size:12.5px;">${st.state}</strong>
              <span style="font-size:10px;color:#22d3ee;font-family:monospace;">${code}</span>
            </div>
            <div style="font-size:11.5px;color:#94a3b8;">
              ${layerDef.label}: <strong style="color:#22d3ee;">${fmt(st[layerKey])} ${layerDef.unit}</strong>
            </div>
            <div style="margin-top:3px;font-size:9.5px;color:#fbbf24;">Clic para fijar datos del estado</div>
          </div>
        `;

        layer.bindTooltip(tooltipHtml, {
          sticky: true,
          className: 'intel-map-tooltip',
          direction: 'top'
        });

        layer.bindPopup(buildPopupHtml(st, layerDef), {
          className: 'intel-map-popup',
          maxWidth: 300,
          minWidth: 250,
          autoPan: true,
          closeButton: true
        });

        layer.on({
          mouseover: (e) => {
            const target = e.target;
            if (inst.selectedStateCode !== code) {
              target.setStyle({
                weight: 2.2,
                color: '#38bdf8',
                fillOpacity: 0.9
              });
            }
            if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
              target.bringToFront();
            }
          },
          mouseout: (e) => {
            if (inst.selectedStateCode !== code) {
              inst.geoLayer.resetStyle(e.target);
            }
          },
          click: (e) => {
            L.DomEvent.stopPropagation(e);
            highlightState(containerId, code, {
              openPopup: true,
              fitBounds: !inst.compact,
              latlng: e.latlng
            });
            inst.onSelectState(code);
          }
        });
      }
    }).addTo(inst.map);

    if (openPopupOnMount && selectedStateCode) {
      highlightState(containerId, selectedStateCode, {
        openPopup: true,
        fitBounds: !compact
      });
    }

    setTimeout(() => {
      inst.map.invalidateSize();
    }, 80);

    return {
      breaks,
      palette,
      layerDef
    };
  }

  function resetView(containerId, compact = false) {
    const inst = instances[containerId];
    if (!inst) return;
    inst.map.closePopup();
    inst.map.setView([23.6345, -102.5528], compact ? 4.4 : 5, { animate: true });
  }

  function invalidate(containerId) {
    const inst = instances[containerId];
    if (inst) {
      setTimeout(() => inst.map.invalidateSize(), 100);
    }
  }

  return {
    mountOrUpdate,
    highlightState,
    resetView,
    invalidate,
    LAYER_PALETTES
  };
})();

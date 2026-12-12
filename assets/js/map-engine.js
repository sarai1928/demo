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
      return [min, min + 1, min + 2, min + 3, min + 4];
    }
    const step = (max - min) / 5;
    return [
      min,
      min + step,
      min + step * 2,
      min + step * 3,
      min + step * 4,
      max
    ];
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

  async function mountOrUpdate(containerId, options) {
    const el = document.getElementById(containerId);
    if (!el || typeof L === 'undefined') return null;

    const geo = await loadGeoJson();
    const {
      states = [],
      layerKey = 'operations',
      selectedStateCode = '',
      onSelectState = () => {},
      compact = false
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

      // Capa base oscura sutil (opcional; si no hay red, el fondo Dark Intelligence queda impecable)
      L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_nolabels/{z}/{x}/{y}{r}.png', {
        subdomains: 'abcd',
        maxZoom: 10,
        opacity: 0.35
      }).addTo(map);

      inst = { map, geoLayer: null, containerId };
      instances[containerId] = inst;
    }

    if (inst.geoLayer) {
      inst.map.removeLayer(inst.geoLayer);
    }

    const fmt = (v) => window.NSICDataEngine.formatNumber(v, layerDef.format);

    inst.geoLayer = L.geoJSON(geo, {
      style: (feature) => {
        const code = feature.properties.state_code;
        const st = stateLookup[code];
        const val = st ? st[layerKey] : 0;
        const isSelected = selectedStateCode && selectedStateCode === code;
        return {
          fillColor: getColorForValue(val, breaks, layerKey),
          weight: isSelected ? 2.6 : 1,
          opacity: 1,
          color: isSelected ? '#22d3ee' : 'rgba(148, 163, 184, 0.38)',
          fillOpacity: isSelected ? 0.92 : 0.78
        };
      },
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
          <div style="min-width:190px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
              <strong style="color:#f8fafc;font-size:13px;">${st.state}</strong>
              <span style="font-size:10px;color:#22d3ee;font-family:monospace;border:1px solid rgba(34,211,238,0.4);padding:1px 5px;border-radius:4px;">${code}</span>
            </div>
            <div style="font-size:12px;color:#94a3b8;margin-bottom:6px;">
              ${layerDef.label}: <strong style="color:#22d3ee;">${fmt(st[layerKey])} ${layerDef.unit}</strong>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;font-size:10.5px;border-top:1px solid rgba(148,163,184,0.2);padding-top:5px;color:#cbd5e1;">
              <div>Operativos: <b>${window.NSICDataEngine.formatNumber(st.operations)}</b></div>
              <div>Detenidos: <b>${window.NSICDataEngine.formatNumber(st.detentions)}</b></div>
              <div>Armas: <b>${window.NSICDataEngine.formatNumber(st.firearms_seized)}</b></div>
              <div>Drogas: <b>${window.NSICDataEngine.formatNumber(st.narcotics_kg, 'decimal1')} kg</b></div>
            </div>
            <div style="margin-top:5px;font-size:9.5px;color:#fbbf24;">DEMO — Clic para inspeccionar entidad</div>
          </div>
        `;

        layer.bindTooltip(tooltipHtml, {
          sticky: true,
          className: 'intel-map-tooltip',
          direction: 'top'
        });

        layer.on({
          mouseover: (e) => {
            const target = e.target;
            if (selectedStateCode !== code) {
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
            if (selectedStateCode !== code) {
              inst.geoLayer.resetStyle(e.target);
            }
          },
          click: () => {
            onSelectState(code);
          }
        });
      }
    }).addTo(inst.map);

    // Si hay un estado seleccionado, enfocarlo suavemente (solo en vista completa)
    if (selectedStateCode && !compact) {
      inst.geoLayer.eachLayer((layer) => {
        if (layer.feature?.properties?.state_code === selectedStateCode) {
          inst.map.fitBounds(layer.getBounds(), { padding: [36, 36], maxZoom: 7.2 });
        }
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
    resetView,
    invalidate,
    LAYER_PALETTES
  };
})();

/**
 * MOTOR DE DATOS — FUENTE ÚNICA DE VERDAD (Single Source of Truth)
 * NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)
 *
 * Responsabilidades:
 * 1. Cargar seguridad_mexico_demo.json (vía api/dataset.php o respaldo estático + localStorage).
 * 2. Calcular todos los KPIs nacionales, estatales, institucionales y temporales dinámicamente.
 * 3. Aplicar reglas de calidad de datos:
 *    - Excluir registros no validados/no publicados de indicadores ejecutivos.
 *    - No sumar unidades incompatibles.
 *    - Evitar doble contabilización en operativos interinstitucionales.
 *    - Calcular variaciones únicamente cuando exista base de comparación válida.
 */

window.NSICDataEngine = (function () {
  const STORAGE_KEY = 'nsic_mexico_demo_store_v1';
  const EXECUTIVE_STATUSES = new Set(['validado', 'publicado', 'rectificado']);

  const KPI_DEFINITIONS = [
    { key: 'operations', label: 'Total de Operativos', shortLabel: 'Operativos', unit: 'operativos', icon: 'shield-alert', accent: '#22d3ee', targetModule: 'operations', format: 'int' },
    { key: 'detentions', label: 'Personas Detenidas', shortLabel: 'Detenciones', unit: 'personas', icon: 'users', accent: '#3b82f6', targetModule: 'detentions', format: 'int' },
    { key: 'firearms_seized', label: 'Armas Aseguradas', shortLabel: 'Armas', unit: 'piezas', icon: 'crosshair', accent: '#ef4444', targetModule: 'seizures', format: 'int' },
    { key: 'vehicles_seized', label: 'Vehículos Asegurados', shortLabel: 'Vehículos', unit: 'unidades', icon: 'truck', accent: '#f59e0b', targetModule: 'seizures', format: 'int' },
    { key: 'narcotics_kg', label: 'Drogas Aseguradas', shortLabel: 'Drogas (kg)', unit: 'kg', icon: 'flask-conical', accent: '#a855f7', targetModule: 'seizures', format: 'decimal1' },
    { key: 'fuel_liters_seized', label: 'Hidrocarburos Asegurados', shortLabel: 'Hidrocarburos (L)', unit: 'litros', icon: 'fuel', accent: '#f97316', targetModule: 'seizures', format: 'int' },
    { key: 'property_seizures', label: 'Inmuebles Asegurados', shortLabel: 'Inmuebles', unit: 'inmuebles', icon: 'building-2', accent: '#14b8a6', targetModule: 'seizures', format: 'int' },
    { key: 'rescued_people', label: 'Personas Rescatadas', shortLabel: 'Rescatadas', unit: 'personas', icon: 'heart-handshake', accent: '#10b981', targetModule: 'detentions', format: 'int' }
  ];

  const SEIZURE_SUBCATEGORIES = {
    narcotics: {
      group: 'drogas',
      label: 'Estupefacientes',
      unit: 'kg',
      subtypes: ['Cannabis', 'Cocaína', 'Metanfetaminas', 'Fentanilo', 'Heroína', 'Otras sustancias']
    },
    firearms: {
      group: 'armas',
      label: 'Armas de fuego',
      unit: 'piezas',
      subtypes: ['Armas cortas', 'Armas largas', 'Otros elementos']
    },
    ammunition: {
      group: 'armas',
      label: 'Municiones',
      unit: 'cartuchos',
      subtypes: ['Municiones']
    },
    vehicles: {
      group: 'vehiculos',
      label: 'Vehículos',
      unit: 'unidades',
      subtypes: ['Automóviles', 'Camionetas', 'Motocicletas', 'Vehículos de carga', 'Otros']
    },
    fuel: {
      group: 'hidrocarburos',
      label: 'Hidrocarburos',
      unit: 'litros',
      subtypes: ['Gasolina', 'Diésel', 'Gas LP', 'Otros']
    },
    cash: {
      group: 'otros',
      label: 'Dinero asegurado',
      unit: 'MXN',
      subtypes: ['Dinero']
    },
    properties: {
      group: 'otros',
      label: 'Inmuebles',
      unit: 'inmuebles',
      subtypes: ['Inmuebles', 'Maquinaria', 'Mercancía', 'Equipos de comunicación']
    }
  };

  const PERIOD_OPTIONS = [
    { id: 'all', label: 'Año completo 2026 (Ene - Dic)', months: ['2026-01','2026-02','2026-03','2026-04','2026-05','2026-06','2026-07','2026-08','2026-09','2026-10','2026-11','2026-12'], prevMonths: null },
    { id: 'Q1', label: '1er Trimestre 2026 (Ene - Mar)', months: ['2026-01','2026-02','2026-03'], prevMonths: null },
    { id: 'Q2', label: '2do Trimestre 2026 (Abr - Jun)', months: ['2026-04','2026-05','2026-06'], prevMonths: ['2026-01','2026-02','2026-03'] },
    { id: 'Q3', label: '3er Trimestre 2026 (Jul - Sep)', months: ['2026-07','2026-08','2026-09'], prevMonths: ['2026-04','2026-05','2026-06'] },
    { id: 'Q4', label: '4to Trimestre 2026 (Oct - Dic)', months: ['2026-10','2026-11','2026-12'], prevMonths: ['2026-07','2026-08','2026-09'] },
    { id: '2026-12', label: 'Diciembre 2026', months: ['2026-12'], prevMonths: ['2026-11'] },
    { id: '2026-11', label: 'Noviembre 2026', months: ['2026-11'], prevMonths: ['2026-10'] },
    { id: '2026-10', label: 'Octubre 2026', months: ['2026-10'], prevMonths: ['2026-09'] },
    { id: '2026-09', label: 'Septiembre 2026', months: ['2026-09'], prevMonths: ['2026-08'] },
    { id: '2026-08', label: 'Agosto 2026', months: ['2026-08'], prevMonths: ['2026-07'] },
    { id: '2026-07', label: 'Julio 2026', months: ['2026-07'], prevMonths: ['2026-06'] },
    { id: '2026-06', label: 'Junio 2026', months: ['2026-06'], prevMonths: ['2026-05'] },
    { id: '2026-05', label: 'Mayo 2026', months: ['2026-05'], prevMonths: ['2026-04'] },
    { id: '2026-04', label: 'Abril 2026', months: ['2026-04'], prevMonths: ['2026-03'] },
    { id: '2026-03', label: 'Marzo 2026', months: ['2026-03'], prevMonths: ['2026-02'] },
    { id: '2026-02', label: 'Febrero 2026', months: ['2026-02'], prevMonths: ['2026-01'] },
    { id: '2026-01', label: 'Enero 2026', months: ['2026-01'], prevMonths: null }
  ];

  let apiAvailable = false;
  let persistenceMode = 'Cargando...';

  function clone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function isExecutiveStatus(status) {
    return EXECUTIVE_STATUSES.has(status);
  }

  function formatNumber(value, fmt = 'int') {
    const n = Number(value) || 0;
    if (fmt === 'decimal1') {
      return n.toLocaleString('es-MX', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    }
    if (fmt === 'currency') {
      return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';
    }
    return Math.round(n).toLocaleString('es-MX');
  }

  function normalizeDataset(raw) {
    const ds = clone(raw);
    ds.metadata = ds.metadata || {};
    ds.metadata.is_real_data = false;
    ds.metadata.classification = ds.metadata.classification || 'DATOS FICTICIOS PARA DEMOSTRACIÓN';
    ds.events = (ds.events || []).map((ev) => ({
      ...ev,
      participants: Array.isArray(ev.participants) && ev.participants.length
        ? ev.participants
        : [ev.institution],
      detainees_list: Array.isArray(ev.detainees_list) ? ev.detainees_list : [],
      seizures: Array.isArray(ev.seizures) ? ev.seizures : [],
      _baseExecutive: ev._baseExecutive !== undefined ? ev._baseExecutive : (!ev.is_user_created && isExecutiveStatus(ev.status))
    }));
    return ds;
  }

  async function loadInitialDataset() {
    // 1. Intentar API PHP primero
    try {
      const res = await fetch('api/dataset.php', { cache: 'no-store' });
      const contentType = res.headers.get('content-type') || '';
      if (res.ok && contentType.includes('application/json')) {
        const payload = await res.json();
        if (payload && payload.ok && payload.dataset) {
          apiAvailable = true;
          persistenceMode = payload.persistence || 'PHP JSON Store (DEMO)';
          const ds = normalizeDataset(payload.dataset);
          saveLocalMirror(ds);
          return { dataset: ds, persistenceMode, apiAvailable };
        }
      }
    } catch (_) {
      // Fallback silencioso a modo estático / localStorage
    }

    apiAvailable = false;
    // 2. Revisar localStorage si existen cambios DEMO guardados
    try {
      const cached = localStorage.getItem(STORAGE_KEY);
      if (cached) {
        const parsed = JSON.parse(cached);
        if (parsed && Array.isArray(parsed.states) && parsed.states.length === 32) {
          persistenceMode = 'Almacén Local DEMO (JSON + LocalStorage)';
          return { dataset: normalizeDataset(parsed), persistenceMode, apiAvailable };
        }
      }
    } catch (_) {}

    // 3. Cargar seguridad_mexico_demo.json directamente
    const res = await fetch('seguridad_mexico_demo.json', { cache: 'no-store' });
    if (!res.ok) {
      throw new Error('No se pudo cargar seguridad_mexico_demo.json');
    }
    const raw = await res.json();
    const ds = normalizeDataset(raw);
    saveLocalMirror(ds);
    persistenceMode = 'JSON DEMO + Persistencia Local';
    return { dataset: ds, persistenceMode, apiAvailable };
  }

  function saveLocalMirror(dataset) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(dataset));
    } catch (_) {}
  }

  async function persistNewEvent(dataset, eventObj) {
    if (apiAvailable) {
      try {
        const res = await fetch('api/events.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(eventObj)
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error((data.errors && data.errors.join(' ')) || data.error || 'Error API');
        }
      } catch (err) {
        throw err;
      }
    }
    saveLocalMirror(dataset);
  }

  async function persistUpdateEvent(dataset, eventObj) {
    if (apiAvailable) {
      await fetch('api/events.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(eventObj)
      });
    }
    saveLocalMirror(dataset);
  }

  async function persistStatusChange(dataset, eventId, status) {
    if (apiAvailable) {
      await fetch('api/events.php', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ event_id: eventId, status })
      });
    }
    saveLocalMirror(dataset);
  }

  async function resetToOriginalDemo() {
    localStorage.removeItem(STORAGE_KEY);
    if (apiAvailable) {
      const res = await fetch('api/dataset.php?action=reset', { method: 'POST' });
      const data = await res.json();
      if (data && data.ok && data.dataset) {
        const ds = normalizeDataset(data.dataset);
        saveLocalMirror(ds);
        return ds;
      }
    }
    const res = await fetch('seguridad_mexico_demo.json', { cache: 'no-store' });
    const ds = normalizeDataset(await res.json());
    saveLocalMirror(ds);
    return ds;
  }

  /**
   * Calcula el impacto incremental (delta) de un evento respecto al consolidado base del JSON.
   * - Si un evento es nuevo (is_user_created) y ahora es ejecutivo -> +1
   * - Si un evento base era pendiente_revision (_baseExecutive === false) y el usuario lo aprobó -> +1
   * - Si un evento base era ejecutivo (_baseExecutive === true) y el usuario lo rechazó/cambió a borrador -> -1
   */
  function getEventExecutiveDeltaSign(ev) {
    const nowExec = isExecutiveStatus(ev.status);
    const wasBaseExec = Boolean(ev._baseExecutive);
    if (nowExec && !wasBaseExec) return 1;
    if (!nowExec && wasBaseExec) return -1;
    return 0;
  }

  function extractEventSeizureTotals(ev) {
    const totals = {
      firearms_seized: 0,
      vehicles_seized: 0,
      narcotics_kg: 0,
      fuel_liters_seized: 0,
      property_seizures: 0,
      ammunition_cartuchos: 0,
      cash_mxn: 0
    };
    (ev.seizures || []).forEach((s) => {
      const qty = Number(s.quantity) || 0;
      if (s.category === 'firearms' && s.unit === 'piezas') totals.firearms_seized += qty;
      else if (s.category === 'vehicles' && s.unit === 'unidades') totals.vehicles_seized += qty;
      else if (s.category === 'narcotics' && s.unit === 'kg') totals.narcotics_kg += qty;
      else if (s.category === 'narcotics' && s.unit === 'g') totals.narcotics_kg += qty / 1000;
      else if (s.category === 'fuel' && s.unit === 'litros') totals.fuel_liters_seized += qty;
      else if (s.category === 'properties' && s.unit === 'inmuebles') totals.property_seizures += qty;
      else if (s.category === 'ammunition' && s.unit === 'cartuchos') totals.ammunition_cartuchos += qty;
      else if (s.category === 'cash' && s.unit === 'MXN') totals.cash_mxn += qty;
    });
    return totals;
  }

  /**
   * Construye el estado analítico completo y consistente para los filtros globales activos.
   * Garantiza una única fuente de verdad entre Dashboard, Mapa y todos los módulos.
   */
  function computeAnalytics(dataset, filters = {}) {
    const periodId = filters.period || 'all';
    const stateFilter = filters.stateCode || '';
    const institutionFilter = filters.institution || '';
    const periodDef = PERIOD_OPTIONS.find((p) => p.id === periodId) || PERIOD_OPTIONS[0];
    const allowedMonths = new Set(periodDef.months);

    // 1. Tendencia mensual actualizada con deltas de eventos ejecutivos
    const monthlyMap = {};
    (dataset.monthly_trends || []).forEach((m) => {
      monthlyMap[m.month] = { ...m };
    });

    (dataset.events || []).forEach((ev) => {
      const sign = getEventExecutiveDeltaSign(ev);
      if (sign === 0) return;
      const monthKey = (ev.date || '').slice(0, 7);
      if (monthlyMap[monthKey]) {
        monthlyMap[monthKey].operations = Math.max(0, monthlyMap[monthKey].operations + sign);
        monthlyMap[monthKey].detentions = Math.max(0, monthlyMap[monthKey].detentions + sign * (Number(ev.detentions) || 0));
        if ((ev.seizures || []).length > 0) {
          monthlyMap[monthKey].seizure_events = Math.max(0, monthlyMap[monthKey].seizure_events + sign);
        }
      }
    });

    const allMonthly = Object.values(monthlyMap).sort((a, b) => a.month.localeCompare(b.month));
    const filteredMonthly = allMonthly.filter((m) => allowedMonths.has(m.month));

    // Ratio temporal exacto basado en monthly_trends cuando se filtra por sub-periodo
    const totalYearOps = allMonthly.reduce((acc, m) => acc + m.operations, 0) || 1;
    const periodOps = filteredMonthly.reduce((acc, m) => acc + m.operations, 0);
    const totalYearDet = allMonthly.reduce((acc, m) => acc + m.detentions, 0) || 1;
    const periodDet = filteredMonthly.reduce((acc, m) => acc + m.detentions, 0);
    const opsRatio = periodId === 'all' ? 1 : (periodOps / totalYearOps);
    const detRatio = periodId === 'all' ? 1 : (periodDet / totalYearDet);

    // 2. Instituciones actualizadas con deltas (sin doble conteo interinstitucional)
    const instMap = {};
    (dataset.institutions || []).forEach((ins) => {
      instMap[ins.institution] = {
        ...ins,
        participations_interinstitutional: 0
      };
    });

    (dataset.events || []).forEach((ev) => {
      const sign = getEventExecutiveDeltaSign(ev);
      if (sign !== 0 && instMap[ev.institution]) {
        instMap[ev.institution].operations = Math.max(0, instMap[ev.institution].operations + sign);
        instMap[ev.institution].detentions = Math.max(0, instMap[ev.institution].detentions + sign * (Number(ev.detentions) || 0));
        if ((ev.seizures || []).length > 0) {
          instMap[ev.institution].seizure_events = Math.max(0, instMap[ev.institution].seizure_events + sign);
        }
      }
      // Contar co-participaciones sin duplicar totales nacionales
      if (isExecutiveStatus(ev.status) && Array.isArray(ev.participants)) {
        ev.participants.forEach((p) => {
          if (p !== ev.institution && instMap[p]) {
            instMap[p].participations_interinstitutional += 1;
          }
        });
      }
    });

    const institutions = Object.values(instMap).map((ins) => ({
      ...ins,
      operations: Math.round(ins.operations * opsRatio),
      detentions: Math.round(ins.detentions * detRatio),
      seizure_events: Math.round(ins.seizure_events * opsRatio)
    }));

    // Factor institucional cuando se filtra globalmente por institución
    const totalInstOps = institutions.reduce((a, i) => a + i.operations, 0) || 1;
    const totalInstDet = institutions.reduce((a, i) => a + i.detentions, 0) || 1;
    const activeInstObj = institutionFilter ? institutions.find((i) => i.institution === institutionFilter) : null;
    const instOpsFactor = activeInstObj ? (activeInstObj.operations / totalInstOps) : 1;
    const instDetFactor = activeInstObj ? (activeInstObj.detentions / totalInstDet) : 1;

    // 3. Estados actualizados con deltas de eventos ejecutivos (base 32 entidades)
    const statesMap = {};
    (dataset.states || []).forEach((st) => {
      statesMap[st.state_code] = { ...st };
    });

    (dataset.events || []).forEach((ev) => {
      const sign = getEventExecutiveDeltaSign(ev);
      if (sign === 0) return;
      const st = statesMap[ev.state_code];
      if (!st) return;
      const sz = extractEventSeizureTotals(ev);
      st.operations = Math.max(0, st.operations + sign);
      st.detentions = Math.max(0, st.detentions + sign * (Number(ev.detentions) || 0));
      st.firearms_seized = Math.max(0, Math.round((st.firearms_seized + sign * sz.firearms_seized) * 10) / 10);
      st.vehicles_seized = Math.max(0, Math.round((st.vehicles_seized + sign * sz.vehicles_seized) * 10) / 10);
      st.narcotics_kg = Math.max(0, Math.round((st.narcotics_kg + sign * sz.narcotics_kg) * 10) / 10);
      st.fuel_liters_seized = Math.max(0, Math.round(st.fuel_liters_seized + sign * sz.fuel_liters_seized));
      st.property_seizures = Math.max(0, Math.round(st.property_seizures + sign * sz.property_seizures));
      st.rescued_people = Math.max(0, st.rescued_people + sign * (Number(ev.rescued_people) || 0));
    });

    const states = Object.values(statesMap).map((st) => {
      if (periodId === 'all' && !institutionFilter) {
        return st;
      }
      const fOps = opsRatio * instOpsFactor;
      const fDet = detRatio * instDetFactor;
      return {
        ...st,
        operations: Math.round(st.operations * fOps),
        detentions: Math.round(st.detentions * fDet),
        firearms_seized: Math.round(st.firearms_seized * fOps),
        vehicles_seized: Math.round(st.vehicles_seized * fOps),
        narcotics_kg: Math.round(st.narcotics_kg * fOps * 10) / 10,
        fuel_liters_seized: Math.round(st.fuel_liters_seized * fOps),
        property_seizures: Math.round(st.property_seizures * fOps),
        rescued_people: Math.round(st.rescued_people * fDet)
      };
    });

    // 4. KPIs Nacionales (o de la entidad seleccionada) calculados SIEMPRE sumando states
    const scopeStates = stateFilter ? states.filter((s) => s.state_code === stateFilter) : states;
    const kpis = {
      operations: 0,
      detentions: 0,
      firearms_seized: 0,
      vehicles_seized: 0,
      narcotics_kg: 0,
      fuel_liters_seized: 0,
      property_seizures: 0,
      rescued_people: 0
    };
    scopeStates.forEach((s) => {
      kpis.operations += Number(s.operations) || 0;
      kpis.detentions += Number(s.detentions) || 0;
      kpis.firearms_seized += Number(s.firearms_seized) || 0;
      kpis.vehicles_seized += Number(s.vehicles_seized) || 0;
      kpis.narcotics_kg += Number(s.narcotics_kg) || 0;
      kpis.fuel_liters_seized += Number(s.fuel_liters_seized) || 0;
      kpis.property_seizures += Number(s.property_seizures) || 0;
      kpis.rescued_people += Number(s.rescued_people) || 0;
    });
    kpis.narcotics_kg = Math.round(kpis.narcotics_kg * 10) / 10;

    // 5. Variaciones respecto al periodo anterior SOLO cuando existe base comparativa válida
    const variations = computeValidVariations(allMonthly, periodDef);

    // 6. Eventos filtrados
    const filteredEvents = (dataset.events || []).filter((ev) => {
      const m = (ev.date || '').slice(0, 7);
      if (!allowedMonths.has(m)) return false;
      if (stateFilter && ev.state_code !== stateFilter) return false;
      if (institutionFilter && ev.institution !== institutionFilter && !(ev.participants || []).includes(institutionFilter)) {
        return false;
      }
      return true;
    });

    const executiveEvents = filteredEvents.filter((ev) => isExecutiveStatus(ev.status));
    const pendingEvents = filteredEvents.filter((ev) => !isExecutiveStatus(ev.status));

    // 7. Agregados de aseguramientos por categoría/unidad (NUNCA suma unidades incompatibles)
    const seizuresByCategory = {};
    (dataset.catalogs?.seizure_categories || []).forEach((c) => {
      seizuresByCategory[c.id] = {
        id: c.id,
        name: c.name,
        unit: c.unit,
        event_total: 0,
        event_count: 0,
        subtypes: {}
      };
    });

    executiveEvents.forEach((ev) => {
      (ev.seizures || []).forEach((s) => {
        const cat = seizuresByCategory[s.category];
        if (!cat) return;
        // Regla estricta: solo sumar si la unidad coincide con la unidad oficial de la categoría
        let qty = Number(s.quantity) || 0;
        if (s.category === 'narcotics' && s.unit === 'g') {
          qty = qty / 1000;
        } else if (s.unit !== cat.unit) {
          return;
        }
        cat.event_total = Math.round((cat.event_total + qty) * 100) / 100;
        cat.event_count += 1;
        const sub = s.subcategory || s.label || cat.name;
        cat.subtypes[sub] = Math.round(((cat.subtypes[sub] || 0) + qty) * 100) / 100;
      });
    });

    // 8. Conteo de estatus y calidad de datos
    const statusCounts = {};
    (dataset.catalogs?.event_statuses || []).forEach((st) => (statusCounts[st] = 0));
    (dataset.events || []).forEach((ev) => {
      statusCounts[ev.status] = (statusCounts[ev.status] || 0) + 1;
    });

    // Detección de duplicados
    const seenIds = new Set();
    let duplicateCount = 0;
    (dataset.events || []).forEach((ev) => {
      if (seenIds.has(ev.event_id)) duplicateCount++;
      else seenIds.add(ev.event_id);
    });

    return {
      kpis,
      variations,
      states,
      monthlyTrends: filteredMonthly,
      allMonthlyTrends: allMonthly,
      institutions,
      filteredEvents,
      executiveEvents,
      pendingEvents,
      seizuresByCategory,
      statusCounts,
      dataQuality: {
        totalEvents: (dataset.events || []).length,
        executiveEventsCount: (dataset.events || []).filter((e) => isExecutiveStatus(e.status)).length,
        excludedEventsCount: (dataset.events || []).filter((e) => !isExecutiveStatus(e.status)).length,
        duplicateCount,
        statesMappedCount: states.length,
        rules: dataset.data_quality?.validation_rules || []
      }
    };
  }

  function computeValidVariations(allMonthly, periodDef) {
    const result = {
      operations: null,
      detentions: null,
      firearms_seized: null,
      vehicles_seized: null,
      narcotics_kg: null,
      fuel_liters_seized: null,
      property_seizures: null,
      rescued_people: null
    };

    const byMonth = {};
    allMonthly.forEach((m) => (byMonth[m.month] = m));

    if (periodDef.id === 'all') {
      // Base válida real: 2do Semestre vs 1er Semestre 2026 en monthly_trends
      const h1 = allMonthly.slice(0, 6);
      const h2 = allMonthly.slice(6, 12);
      if (h1.length === 6 && h2.length === 6) {
        const h1Ops = h1.reduce((a, m) => a + m.operations, 0);
        const h2Ops = h2.reduce((a, m) => a + m.operations, 0);
        const h1Det = h1.reduce((a, m) => a + m.detentions, 0);
        const h2Det = h2.reduce((a, m) => a + m.detentions, 0);
        if (h1Ops > 0) {
          result.operations = {
            pct: Math.round(((h2Ops - h1Ops) / h1Ops) * 1000) / 10,
            basis: '2S vs 1S 2026'
          };
        }
        if (h1Det > 0) {
          result.detentions = {
            pct: Math.round(((h2Det - h1Det) / h1Det) * 1000) / 10,
            basis: '2S vs 1S 2026'
          };
        }
      }
      return result;
    }

    if (Array.isArray(periodDef.prevMonths) && periodDef.prevMonths.length > 0) {
      const currOps = periodDef.months.reduce((a, k) => a + (byMonth[k]?.operations || 0), 0);
      const prevOps = periodDef.prevMonths.reduce((a, k) => a + (byMonth[k]?.operations || 0), 0);
      const currDet = periodDef.months.reduce((a, k) => a + (byMonth[k]?.detentions || 0), 0);
      const prevDet = periodDef.prevMonths.reduce((a, k) => a + (byMonth[k]?.detentions || 0), 0);
      if (prevOps > 0) {
        result.operations = {
          pct: Math.round(((currOps - prevOps) / prevOps) * 1000) / 10,
          basis: 'vs periodo anterior'
        };
      }
      if (prevDet > 0) {
        result.detentions = {
          pct: Math.round(((currDet - prevDet) / prevDet) * 1000) / 10,
          basis: 'vs periodo anterior'
        };
      }
    }

    return result;
  }

  function validateImportedJson(obj) {
    const errors = [];
    if (!obj || typeof obj !== 'object') {
      return ['El archivo no contiene un objeto JSON válido.'];
    }
    ['metadata', 'catalogs', 'states', 'events'].forEach((k) => {
      if (!(k in obj)) errors.push(`Falta el nodo obligatorio "${k}".`);
    });
    if (Array.isArray(obj.states) && obj.states.length !== 32) {
      errors.push(`Se esperaban 32 entidades en "states", se encontraron ${obj.states.length}.`);
    }
    if (!Array.isArray(obj.events)) {
      errors.push('El nodo "events" debe ser un arreglo.');
    }
    return errors;
  }

  function generateNextFolio(events) {
    let maxNum = 60;
    (events || []).forEach((e) => {
      const m = String(e.event_id || '').match(/DEMO-2026-(\d+)/);
      if (m) {
        const n = parseInt(m[1], 10);
        if (n > maxNum) maxNum = n;
      }
    });
    return 'DEMO-2026-' + String(maxNum + 1).padStart(4, '0');
  }

  return {
    KPI_DEFINITIONS,
    SEIZURE_SUBCATEGORIES,
    PERIOD_OPTIONS,
    isExecutiveStatus,
    formatNumber,
    loadInitialDataset,
    saveLocalMirror,
    persistNewEvent,
    persistUpdateEvent,
    persistStatusChange,
    resetToOriginalDemo,
    computeAnalytics,
    validateImportedJson,
    generateNextFolio,
    normalizeDataset
  };
})();

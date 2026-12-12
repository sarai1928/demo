/**
 * CONTROLADOR PRINCIPAL ALPINE.JS (9 MÓDULOS)
 * NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)
 */

window.nsicApp = function () {
  return {
    // Estado global
    loading: true,
    errorMessage: '',
    toast: { visible: false, message: '', type: 'info' },
    activeModule: 'dashboard',
    sidebarOpen: true,
    currentDateText: new Date().toLocaleDateString('es-MX', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }),
    lastUpdatedText: '',
    persistenceMode: 'Inicializando...',
    connectedUser: 'Cmdte. Analista Ejecutivo — CNI-MX',

    // Dataset y analítica calculada (Fuente Única de Verdad)
    dataset: null,
    analytics: null,

    // Filtros globales
    filters: {
      period: 'all',
      stateCode: '',
      institution: ''
    },

    // Configuración de mapa y dashboard
    dashboardRankMetric: 'operations',
    mapLayer: 'operations',
    mapLegend: { breaks: [], palette: [], layerDef: { label: 'Operativos', unit: 'operativos', format: 'int' } },
    selectedStateCode: 'JAL',
    mapViewMode: 'national', // national | state

    // Módulo Detenciones: búsqueda, filtros y ordenamiento
    detSearch: '',
    detFilterState: '',
    detFilterInst: '',
    detFilterType: '',
    detSortCol: 'date',
    detSortDir: 'desc',

    // Módulo Decomisos: pestaña activa
    seizureTab: 'drogas', // drogas | armas | vehiculos | hidrocarburos | otros
    seizureSearch: '',

    // Módulo Operativos: búsqueda, filtros y modal detalle
    opsSearch: '',
    opsFilterStatus: '',
    opsFilterType: '',
    selectedEventModal: null,

    // Módulo Análisis Estadístico
    compareStateCodes: ['JAL', 'GUA', 'BCN', 'CMX'],
    analyticsMetric: 'operations',
    analyticsChartType: 'area',

    // Módulo Registro de Información / Captura
    editingEventId: null,
    captureForm: {
      event_id: 'DEMO-2026-0061',
      date: new Date().toISOString().slice(0, 10),
      state_code: 'JAL',
      municipality: 'Municipio demostrativo 01',
      institution: 'Secretaría de Marina',
      participants: ['Secretaría de Marina', 'Guardia Nacional'],
      operation_type: 'Operativo coordinado',
      detentions: 2,
      priority_targets: 1,
      rescued_people: 0,
      detainees_list: [
        { alias: 'DET-DEMO-01', is_priority: true, procedural_note: 'Persona detenida (sin vinculación registrada)' },
        { alias: 'DET-DEMO-02', is_priority: false, procedural_note: 'Persona detenida (sin vinculación registrada)' }
      ],
      seizures: [
        { category: 'firearms', subcategory: 'Armas largas', label: 'Armas de fuego', quantity: 4, unit: 'piezas' }
      ],
      source: 'Registro DEMO capturado en plataforma ejecutiva',
      notes: 'Evento demostrativo para validación de flujo en tiempo real.'
    },
    captureErrors: [],
    captureQueueFilter: '',

    // Módulo Administración / Importación JSON
    importMode: 'merge',
    importReport: null,

    // Menú lateral de 9 módulos
    navItems: [
      { id: 'dashboard', label: 'Centro de Mando', icon: 'layout-dashboard', badge: 'LIVE' },
      { id: 'map', label: 'Mapa Nacional', icon: 'map', badge: '32' },
      { id: 'detentions', label: 'Detenciones', icon: 'users' },
      { id: 'seizures', label: 'Decomisos y Aseguramientos', icon: 'package-check' },
      { id: 'operations', label: 'Operativos', icon: 'shield-alert' },
      { id: 'institutions', label: 'Resultados Institucionales', icon: 'landmark' },
      { id: 'analytics', label: 'Análisis Estadístico', icon: 'bar-chart-3' },
      { id: 'capture', label: 'Registro de Información', icon: 'file-plus-2' },
      { id: 'admin', label: 'Administración', icon: 'settings-2' }
    ],

    get kpiDefs() {
      return window.NSICDataEngine.KPI_DEFINITIONS;
    },

    get periodOptions() {
      return window.NSICDataEngine.PERIOD_OPTIONS;
    },

    get currentPeriodLabel() {
      const p = this.periodOptions.find((x) => x.id === this.filters.period);
      return p ? p.label : 'Año completo 2026';
    },

    get selectedStateObj() {
      if (!this.analytics) return null;
      return this.analytics.states.find((s) => s.state_code === this.selectedStateCode) || this.analytics.states[0];
    },

    get selectedStateRank() {
      if (!this.analytics || !this.selectedStateObj) return 1;
      const sorted = [...this.analytics.states].sort((a, b) => (b[this.mapLayer] || 0) - (a[this.mapLayer] || 0));
      return sorted.findIndex((s) => s.state_code === this.selectedStateObj.state_code) + 1;
    },

    get selectedStateEvents() {
      if (!this.analytics || !this.selectedStateCode) return [];
      return this.analytics.filteredEvents.filter((e) => e.state_code === this.selectedStateCode);
    },

    async init() {
      try {
        const res = await window.NSICDataEngine.loadInitialDataset();
        this.dataset = res.dataset;
        this.persistenceMode = res.persistenceMode;
        this.lastUpdatedText = new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        this.resetCaptureForm();
        this.recompute();
        this.loading = false;

        this.$nextTick(() => {
          this.refreshIcons();
          this.renderActiveModuleVisuals();
        });
      } catch (err) {
        this.errorMessage = err.message || 'Error al inicializar la plataforma DEMO.';
        this.loading = false;
      }
    },

    showToast(message, type = 'info') {
      this.toast = { visible: true, message, type };
      clearTimeout(this._toastTimer);
      this._toastTimer = setTimeout(() => {
        this.toast.visible = false;
      }, 3600);
    },

    refreshIcons() {
      if (typeof lucide !== 'undefined') {
        lucide.createIcons();
      }
    },

    fmt(val, format = 'int') {
      return window.NSICDataEngine.formatNumber(val, format);
    },

    statusLabel(status) {
      const map = {
        borrador: 'Borrador',
        pendiente_revision: 'Pendiente revisión',
        validado: 'Validado',
        rechazado: 'Rechazado',
        publicado: 'Publicado',
        rectificado: 'Rectificado'
      };
      return map[status] || status;
    },

    recompute() {
      if (!this.dataset) return;
      this.analytics = window.NSICDataEngine.computeAnalytics(this.dataset, this.filters);
      this.lastUpdatedText = new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      this.$nextTick(() => {
        this.renderActiveModuleVisuals();
        this.refreshIcons();
      });
    },

    switchModule(modId) {
      this.activeModule = modId;
      window.scrollTo({ top: 0, behavior: 'smooth' });
      this.$nextTick(() => {
        this.renderActiveModuleVisuals();
        this.refreshIcons();
      });
    },

    clearGlobalFilters() {
      this.filters = { period: 'all', stateCode: '', institution: '' };
      this.recompute();
      this.showToast('Filtros globales restablecidos (Vista Nacional 2026).', 'info');
    },

    selectStateFromMap(code, navigateToMap = false, fromMapClick = false) {
      this.selectedStateCode = code;
      this.mapViewMode = 'state';
      if (navigateToMap) {
        this.activeModule = 'map';
        this.$nextTick(() => {
          this.renderActiveModuleVisuals(true);
          this.refreshIcons();
        });
        return;
      }

      // Actualizar en sitio sin destruir la capa GeoJSON ni cerrar el popup activo
      if (!fromMapClick) {
        if (this.activeModule === 'map') {
          window.NSICMapEngine.highlightState('national-map-container', code, { openPopup: true, fitBounds: true });
        } else if (this.activeModule === 'dashboard') {
          window.NSICMapEngine.highlightState('dashboard-map-container', code, { openPopup: true, fitBounds: false });
        }
      }

      this.$nextTick(() => {
        if (this.activeModule === 'map' && this.selectedStateObj && this.analytics) {
          window.NSICChartsEngine.renderStateProfileChart('chart-state-profile', this.selectedStateObj, this.analytics.states);
        }
        this.refreshIcons();
      });
    },

    resetMapNationalView() {
      this.mapViewMode = 'national';
      window.NSICMapEngine.resetView('national-map-container', false);
      window.NSICMapEngine.resetView('dashboard-map-container', true);
    },

    changeMapLayer(layerKey) {
      this.mapLayer = layerKey;
      this.$nextTick(() => this.renderActiveModuleVisuals());
    },

    async renderActiveModuleVisuals(openPopupOnMount = false) {
      if (!this.analytics) return;
      const CE = window.NSICChartsEngine;
      const ME = window.NSICMapEngine;

      if (this.activeModule === 'dashboard') {
        // Sparklines de las 8 tarjetas KPI
        const monthlyOps = this.analytics.allMonthlyTrends.map((m) => m.operations);
        const monthlyDet = this.analytics.allMonthlyTrends.map((m) => m.detentions);
        const monthlySz = this.analytics.allMonthlyTrends.map((m) => m.seizure_events);
        this.kpiDefs.forEach((def, idx) => {
          const baseSeries = def.key === 'detentions' ? monthlyDet : (idx >= 2 ? monthlySz : monthlyOps);
          CE.renderSparkline('spark-' + def.key, baseSeries, def.accent);
        });

        // Mapa embebido en Centro de Mando
        const legend = await ME.mountOrUpdate('dashboard-map-container', {
          states: this.analytics.states,
          layerKey: this.mapLayer,
          selectedStateCode: this.selectedStateCode,
          compact: true,
          openPopupOnMount,
          onSelectState: (code) => this.selectStateFromMap(code, false, true)
        });
        if (legend) this.mapLegend = legend;

        // Ranking, Instituciones, Evolución Histórica
        const rankDef = this.kpiDefs.find((d) => d.key === this.dashboardRankMetric) || this.kpiDefs[0];
        CE.renderStatesRanking('chart-dashboard-ranking', this.analytics.states, rankDef.key, rankDef.label, rankDef.accent, 10, (code) => this.selectStateFromMap(code, true));
        CE.renderInstitutionsComparison('chart-dashboard-institutions', this.analytics.institutions);
        CE.renderMonthlyTrends('chart-dashboard-trends', this.analytics.monthlyTrends, true);
      }

      if (this.activeModule === 'map') {
        const legend = await ME.mountOrUpdate('national-map-container', {
          states: this.analytics.states,
          layerKey: this.mapLayer,
          selectedStateCode: this.selectedStateCode,
          compact: false,
          openPopupOnMount,
          onSelectState: (code) => this.selectStateFromMap(code, false, true)
        });
        if (legend) this.mapLegend = legend;
        if (this.selectedStateObj) {
          CE.renderStateProfileChart('chart-state-profile', this.selectedStateObj, this.analytics.states);
        }
      }

      if (this.activeModule === 'detentions') {
        CE.renderStatesRanking('chart-det-states', this.analytics.states, 'detentions', 'Personas Detenidas', '#3b82f6', 12, (code) => this.selectStateFromMap(code, true));
        CE.renderMonthlyTrends('chart-det-monthly', this.analytics.monthlyTrends, true);
        // Distribución por tipo de operativo (eventos)
        const byType = {};
        this.analytics.executiveEvents.forEach((e) => {
          byType[e.operation_type] = (byType[e.operation_type] || 0) + (Number(e.detentions) || 0);
        });
        CE.renderDonut('chart-det-optype', Object.entries(byType).map(([name, value]) => ({ name, value })), 'Detenciones por tipo');
        CE.renderDonut('chart-det-inst', this.analytics.institutions.map((i) => ({ name: i.institution, value: i.detentions })), 'Detenciones por institución');
      }

      if (this.activeModule === 'seizures') {
        const metricByTab = {
          drogas: { key: 'narcotics_kg', label: 'Drogas Aseguradas (kg)', color: '#a855f7' },
          armas: { key: 'firearms_seized', label: 'Armas Aseguradas (piezas)', color: '#ef4444' },
          vehiculos: { key: 'vehicles_seized', label: 'Vehículos Asegurados (unidades)', color: '#f59e0b' },
          hidrocarburos: { key: 'fuel_liters_seized', label: 'Hidrocarburos (litros)', color: '#f97316' },
          otros: { key: 'property_seizures', label: 'Inmuebles Asegurados', color: '#14b8a6' }
        };
        const m = metricByTab[this.seizureTab] || metricByTab.drogas;
        CE.renderStatesRanking('chart-seizures-states', this.analytics.states, m.key, m.label, m.color, 10, (code) => this.selectStateFromMap(code, true));
        CE.renderMonthlyTrends('chart-seizures-trends', this.analytics.monthlyTrends, true);
      }

      if (this.activeModule === 'operations') {
        const byType = {};
        this.analytics.filteredEvents.forEach((e) => {
          byType[e.operation_type] = (byType[e.operation_type] || 0) + 1;
        });
        CE.renderDonut('chart-ops-types', Object.entries(byType).map(([name, value]) => ({ name, value })), 'Tipos de intervención');
        CE.renderMonthlyTrends('chart-ops-monthly', this.analytics.monthlyTrends, false);
        CE.renderStatesRanking('chart-ops-geo', this.analytics.states, 'operations', 'Operativos', '#22d3ee', 10, (code) => this.selectStateFromMap(code, true));
      }

      if (this.activeModule === 'institutions') {
        CE.renderInstitutionsComparison('chart-inst-main', this.analytics.institutions);
        CE.renderDonut('chart-inst-share', this.analytics.institutions.map((i) => ({ name: i.institution, value: i.operations })), 'Participación operativa');
      }

      if (this.activeModule === 'analytics') {
        const selectedObjs = this.analytics.states.filter((s) => this.compareStateCodes.includes(s.state_code));
        CE.renderMultiStateCompare('chart-analytics-states', selectedObjs, ['operations', 'detentions', 'firearms_seized', 'vehicles_seized', 'property_seizures', 'rescued_people']);
        CE.renderMonthlyTrends('chart-analytics-series', this.analytics.monthlyTrends, this.analyticsChartType === 'area');
        const mDef = this.kpiDefs.find((d) => d.key === this.analyticsMetric) || this.kpiDefs[0];
        CE.renderStatesRanking('chart-analytics-rank', this.analytics.states, mDef.key, mDef.label, mDef.accent, 12);
        CE.renderDonut('chart-analytics-donut', this.analytics.institutions.map((i) => ({ name: i.institution, value: i.detentions })), 'Distribución porcentual');
      }

      setTimeout(() => CE.resizeAll(), 120);
    },

    // ========================================================================
    // TABLAS FILTRADAS Y ORDENADAS (Detenciones, Decomisos, Operativos)
    // ========================================================================
    get filteredDetentionEvents() {
      if (!this.analytics) return [];
      const q = this.detSearch.trim().toLowerCase();
      let list = this.analytics.filteredEvents.filter((e) => {
        if (this.detFilterState && e.state_code !== this.detFilterState) return false;
        if (this.detFilterInst && e.institution !== this.detFilterInst) return false;
        if (this.detFilterType && e.operation_type !== this.detFilterType) return false;
        if (q) {
          const hay = `${e.event_id} ${e.state} ${e.municipality} ${e.institution} ${e.operation_type}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      const col = this.detSortCol;
      const dir = this.detSortDir === 'asc' ? 1 : -1;
      list = [...list].sort((a, b) => {
        const va = a[col] ?? '';
        const vb = b[col] ?? '';
        if (typeof va === 'number' && typeof vb === 'number') return (va - vb) * dir;
        return String(va).localeCompare(String(vb)) * dir;
      });
      return list;
    },

    toggleDetSort(col) {
      if (this.detSortCol === col) {
        this.detSortDir = this.detSortDir === 'asc' ? 'desc' : 'asc';
      } else {
        this.detSortCol = col;
        this.detSortDir = 'desc';
      }
    },

    get seizureLedgerRows() {
      if (!this.analytics) return [];
      const tabCats = {
        drogas: ['narcotics'],
        armas: ['firearms', 'ammunition'],
        vehiculos: ['vehicles'],
        hidrocarburos: ['fuel'],
        otros: ['cash', 'properties']
      };
      const allowed = new Set(tabCats[this.seizureTab] || []);
      const q = this.seizureSearch.trim().toLowerCase();
      const rows = [];
      this.analytics.filteredEvents.forEach((ev) => {
        (ev.seizures || []).forEach((s) => {
          if (!allowed.has(s.category)) return;
          const row = {
            event_id: ev.event_id,
            date: ev.date,
            state: ev.state,
            state_code: ev.state_code,
            municipality: ev.municipality,
            institution: ev.institution,
            status: ev.status,
            category: s.category,
            label: s.subcategory ? `${s.label} — ${s.subcategory}` : s.label,
            quantity: s.quantity,
            unit: s.unit
          };
          if (q) {
            const hay = `${row.event_id} ${row.state} ${row.institution} ${row.label} ${row.unit}`.toLowerCase();
            if (!hay.includes(q)) return;
          }
          rows.push(row);
        });
      });
      return rows;
    },

    get filteredOperationsEvents() {
      if (!this.analytics) return [];
      const q = this.opsSearch.trim().toLowerCase();
      return this.analytics.filteredEvents.filter((e) => {
        if (this.opsFilterStatus && e.status !== this.opsFilterStatus) return false;
        if (this.opsFilterType && e.operation_type !== this.opsFilterType) return false;
        if (q) {
          const hay = `${e.event_id} ${e.state} ${e.municipality} ${e.institution} ${e.operation_type} ${e.notes || ''}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
    },

    toggleCompareState(code) {
      if (this.compareStateCodes.includes(code)) {
        if (this.compareStateCodes.length > 1) {
          this.compareStateCodes = this.compareStateCodes.filter((c) => c !== code);
        }
      } else if (this.compareStateCodes.length < 6) {
        this.compareStateCodes = [...this.compareStateCodes, code];
      }
      this.$nextTick(() => this.renderActiveModuleVisuals());
    },

    // ========================================================================
    // MÓDULO DE CAPTURA Y FLUJO DE VALIDACIÓN
    // ========================================================================
    resetCaptureForm() {
      this.editingEventId = null;
      this.captureErrors = [];
      const nextFolio = window.NSICDataEngine.generateNextFolio(this.dataset?.events || []);
      this.captureForm = {
        event_id: nextFolio,
        date: new Date().toISOString().slice(0, 10),
        state_code: 'JAL',
        municipality: 'Municipio demostrativo 01',
        institution: 'Secretaría de Marina',
        participants: ['Secretaría de Marina', 'Guardia Nacional'],
        operation_type: 'Operativo coordinado',
        detentions: 2,
        priority_targets: 1,
        rescued_people: 0,
        detainees_list: [
          { alias: 'DET-DEMO-01', is_priority: true, procedural_note: 'Persona detenida (sin vinculación registrada)' },
          { alias: 'DET-DEMO-02', is_priority: false, procedural_note: 'Persona detenida (sin vinculación registrada)' }
        ],
        seizures: [
          { category: 'firearms', subcategory: 'Armas largas', label: 'Armas de fuego', quantity: 4, unit: 'piezas' }
        ],
        source: 'Registro DEMO capturado en plataforma ejecutiva',
        notes: 'Evento demostrativo para validación de flujo en tiempo real.'
      };
    },

    addDetaineeRow() {
      const idx = this.captureForm.detainees_list.length + 1;
      this.captureForm.detainees_list.push({
        alias: `DET-DEMO-${String(idx).padStart(2, '0')}`,
        is_priority: false,
        procedural_note: 'Persona detenida (sin vinculación registrada)'
      });
      this.syncDetaineeCounts();
    },

    removeDetaineeRow(index) {
      this.captureForm.detainees_list.splice(index, 1);
      this.syncDetaineeCounts();
    },

    syncDetaineeCounts() {
      this.captureForm.detentions = this.captureForm.detainees_list.length;
      this.captureForm.priority_targets = this.captureForm.detainees_list.filter((d) => d.is_priority).length;
    },

    addSeizureRow() {
      this.captureForm.seizures.push({
        category: 'narcotics',
        subcategory: 'Cannabis',
        label: 'Estupefacientes',
        quantity: 10,
        unit: 'kg'
      });
    },

    removeSeizureRow(index) {
      this.captureForm.seizures.splice(index, 1);
    },

    onSeizureCategoryChange(row) {
      const def = window.NSICDataEngine.SEIZURE_SUBCATEGORIES[row.category];
      if (def) {
        row.label = def.label;
        row.unit = def.unit;
        row.subcategory = def.subtypes[0] || def.label;
      }
    },

    getSubtypesForCategory(catId) {
      return window.NSICDataEngine.SEIZURE_SUBCATEGORIES[catId]?.subtypes || [];
    },

    toggleParticipant(instName) {
      if (this.captureForm.participants.includes(instName)) {
        if (instName === this.captureForm.institution) return; // Responsable siempre participa
        this.captureForm.participants = this.captureForm.participants.filter((i) => i !== instName);
      } else {
        this.captureForm.participants.push(instName);
      }
    },

    loadEventForEdit(ev) {
      this.editingEventId = ev.event_id;
      this.captureForm = {
        event_id: ev.event_id,
        date: ev.date,
        state_code: ev.state_code,
        municipality: ev.municipality,
        institution: ev.institution,
        participants: Array.isArray(ev.participants) && ev.participants.length ? [...ev.participants] : [ev.institution],
        operation_type: ev.operation_type,
        detentions: Number(ev.detentions) || 0,
        priority_targets: Number(ev.priority_targets) || 0,
        rescued_people: Number(ev.rescued_people) || 0,
        detainees_list: Array.isArray(ev.detainees_list) && ev.detainees_list.length
          ? JSON.parse(JSON.stringify(ev.detainees_list))
          : Array.from({ length: Number(ev.detentions) || 0 }, (_, idx) => ({
              alias: `DET-${ev.event_id.slice(-4)}-${idx + 1}`,
              is_priority: idx < (Number(ev.priority_targets) || 0),
              procedural_note: 'Persona detenida (sin vinculación registrada)'
            })),
        seizures: JSON.parse(JSON.stringify(ev.seizures || [])),
        source: ev.source || 'Registro DEMO',
        notes: ev.notes || ''
      };
      this.activeModule = 'capture';
      this.showToast(`Editando registro ${ev.event_id}`, 'info');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    async submitCapture(targetStatus) {
      this.captureErrors = [];
      const f = this.captureForm;

      if (!f.event_id.trim()) this.captureErrors.push('El folio es obligatorio.');
      if (!f.date) this.captureErrors.push('La fecha es obligatoria.');
      if (!f.municipality.trim()) this.captureErrors.push('El municipio es obligatorio.');

      if (!this.editingEventId) {
        const exists = this.dataset.events.some((e) => e.event_id === f.event_id.trim());
        if (exists) this.captureErrors.push(`El folio ${f.event_id} ya existe (duplicado detectado).`);
      }

      if (this.captureErrors.length) return;

      const stObj = this.dataset.states.find((s) => s.state_code === f.state_code);
      const participants = Array.from(new Set([f.institution, ...(f.participants || [])]));

      const eventPayload = {
        event_id: f.event_id.trim(),
        date: f.date,
        state_code: f.state_code,
        state: stObj ? stObj.state : f.state_code,
        municipality: f.municipality.trim(),
        institution: f.institution,
        participants,
        operation_type: f.operation_type,
        status: targetStatus,
        detentions: Math.max(0, Number(f.detentions) || 0),
        priority_targets: Math.max(0, Number(f.priority_targets) || 0),
        rescued_people: Math.max(0, Number(f.rescued_people) || 0),
        detainees_list: JSON.parse(JSON.stringify(f.detainees_list || [])),
        seizures: (f.seizures || []).map((s) => ({
          category: s.category,
          subcategory: s.subcategory || s.label,
          label: s.label,
          quantity: Math.max(0, Number(s.quantity) || 0),
          unit: s.unit
        })),
        source: f.source.trim() || 'Registro DEMO capturado en plataforma',
        sensitivity: 'agregado_demo',
        notes: f.notes.trim() || 'Dato sintético; no corresponde a un hecho real.',
        is_user_created: true,
        _baseExecutive: false
      };

      try {
        if (this.editingEventId) {
          const idx = this.dataset.events.findIndex((e) => e.event_id === this.editingEventId);
          if (idx !== -1) {
            eventPayload._baseExecutive = this.dataset.events[idx]._baseExecutive;
            this.dataset.events[idx] = { ...this.dataset.events[idx], ...eventPayload };
            await window.NSICDataEngine.persistUpdateEvent(this.dataset, this.dataset.events[idx]);
          }
          this.showToast(`Registro ${eventPayload.event_id} actualizado (${this.statusLabel(targetStatus)}).`, 'success');
        } else {
          this.dataset.events.unshift(eventPayload);
          await window.NSICDataEngine.persistNewEvent(this.dataset, eventPayload);
          const impactMsg = window.NSICDataEngine.isExecutiveStatus(targetStatus)
            ? 'Indicadores nacionales y mapa actualizados en tiempo real.'
            : 'Guardado en cola de validación (excluido de KPIs hasta ser aprobado).';
          this.showToast(`Registro ${eventPayload.event_id} creado. ${impactMsg}`, 'success');
        }
        this.recompute();
        this.resetCaptureForm();
      } catch (err) {
        this.captureErrors.push(err.message || 'No se pudo guardar el registro.');
      }
    },

    async changeEventStatus(eventId, newStatus) {
      const ev = this.dataset.events.find((e) => e.event_id === eventId);
      if (!ev) return;
      ev.status = newStatus;
      await window.NSICDataEngine.persistStatusChange(this.dataset, eventId, newStatus);
      this.recompute();
      const msg = window.NSICDataEngine.isExecutiveStatus(newStatus)
        ? `${eventId} marcado como ${this.statusLabel(newStatus)}. KPIs nacionales actualizados.`
        : `${eventId} marcado como ${this.statusLabel(newStatus)}.`;
      this.showToast(msg, 'success');
    },

    // ========================================================================
    // IMPORTACIÓN JSON Y EXPORTACIONES (CSV, Excel, PDF, JSON)
    // ========================================================================
    handleJsonUpload(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        try {
          const parsed = JSON.parse(e.target.result);
          const errors = window.NSICDataEngine.validateImportedJson(parsed);
          if (errors.length) {
            this.importReport = { ok: false, errors, added: 0, duplicates: [] };
            this.showToast('El archivo JSON presentó errores de estructura.', 'error');
            return;
          }

          if (this.importMode === 'replace') {
            this.dataset = window.NSICDataEngine.normalizeDataset(parsed);
            window.NSICDataEngine.saveLocalMirror(this.dataset);
            this.importReport = {
              ok: true,
              mode: 'replace',
              added: this.dataset.events.length,
              duplicates: [],
              catalogsLoaded: Object.keys(this.dataset.catalogs || {}).length
            };
          } else {
            const existingIds = new Set(this.dataset.events.map((x) => x.event_id));
            const duplicates = [];
            let added = 0;
            (parsed.events || []).forEach((ev) => {
              if (existingIds.has(ev.event_id)) {
                duplicates.push(ev.event_id);
              } else {
                this.dataset.events.unshift({ ...ev, is_user_created: true, _baseExecutive: false });
                existingIds.add(ev.event_id);
                added++;
              }
            });
            window.NSICDataEngine.saveLocalMirror(this.dataset);
            this.importReport = {
              ok: true,
              mode: 'merge',
              added,
              duplicates,
              catalogsLoaded: Object.keys(parsed.catalogs || {}).length
            };
          }

          this.recompute();
          this.showToast('Archivo JSON procesado e indicadores actualizados.', 'success');
        } catch (err) {
          this.importReport = { ok: false, errors: ['Error de sintaxis JSON: ' + err.message], added: 0, duplicates: [] };
        }
      };
      reader.readAsText(file, 'utf-8');
      event.target.value = '';
    },

    async restoreOriginalDemo() {
      this.dataset = await window.NSICDataEngine.resetToOriginalDemo();
      this.importReport = null;
      this.resetCaptureForm();
      this.recompute();
      this.showToast('Dataset seguridad_mexico_demo.json restaurado al estado original.', 'info');
    },

    exportData(format, scope = 'states') {
      if (!this.analytics) return;
      const EE = window.NSICExportEngine;

      if (format === 'pdf') {
        EE.exportExecutivePDF(this.analytics, this.dataset.metadata, this.currentPeriodLabel);
        return;
      }
      if (format === 'json') {
        EE.exportJSON(this.dataset);
        return;
      }

      let headers, rows, title;
      if (scope === 'states') {
        title = 'Indicadores por Entidad Federativa';
        headers = ['Clave', 'Entidad', 'Operativos', 'Detenciones', 'Armas (pzas)', 'Vehículos (unid)', 'Drogas (kg)', 'Hidrocarburos (L)', 'Inmuebles', 'Rescatadas', 'Clasificación'];
        rows = this.analytics.states.map((s) => [
          s.state_code, s.state, s.operations, s.detentions, s.firearms_seized,
          s.vehicles_seized, s.narcotics_kg, s.fuel_liters_seized, s.property_seizures,
          s.rescued_people, 'DEMO - DATOS FICTICIOS'
        ]);
      } else {
        title = 'Registro de Eventos y Operativos';
        headers = ['Folio', 'Fecha', 'Clave', 'Entidad', 'Municipio', 'Institución', 'Tipo Operativo', 'Estatus', 'Detenidos', 'Obj. Prioritarios', 'Rescatados', 'Aseguramientos', 'Clasificación'];
        rows = this.analytics.filteredEvents.map((e) => [
          e.event_id, e.date, e.state_code, e.state, e.municipality, e.institution,
          e.operation_type, e.status, e.detentions, e.priority_targets, e.rescued_people,
          (e.seizures || []).map((z) => `${z.label}: ${z.quantity} ${z.unit}`).join('; '),
          'DEMO - DATOS FICTICIOS'
        ]);
      }

      if (format === 'excel') EE.exportExcel(rows, headers, title, `nsic_demo_${scope}`);
      else EE.exportCSV(rows, headers, `nsic_demo_${scope}`);
      this.showToast(`Exportación ${format.toUpperCase()} generada correctamente.`, 'success');
    }
  };
};

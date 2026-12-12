/**
 * MOTOR DE VISUALIZACIÓN ESTADÍSTICA — APACHE ECHARTS (Dark Intelligence)
 * NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)
 */

window.NSICChartsEngine = (function () {
  const chartRegistry = {};

  const BASE_TOOLTIP = {
    backgroundColor: 'rgba(7, 18, 36, 0.95)',
    borderColor: 'rgba(34, 211, 238, 0.45)',
    borderWidth: 1,
    textStyle: { color: '#e2e8f0', fontSize: 12 }
  };

  function getOrInit(domId) {
    const el = document.getElementById(domId);
    if (!el || typeof echarts === 'undefined') return null;
    if (chartRegistry[domId] && chartRegistry[domId].getDom() !== el) {
      chartRegistry[domId].dispose();
      delete chartRegistry[domId];
    }
    if (!chartRegistry[domId]) {
      chartRegistry[domId] = echarts.init(el, null, { renderer: 'canvas' });
    }
    return chartRegistry[domId];
  }

  function resizeAll() {
    Object.values(chartRegistry).forEach((ch) => {
      try { ch.resize(); } catch (_) {}
    });
  }

  window.addEventListener('resize', () => {
    clearTimeout(window.__nsicResizeTimer);
    window.__nsicResizeTimer = setTimeout(resizeAll, 140);
  });

  function renderSparkline(domId, seriesData, color = '#22d3ee') {
    const chart = getOrInit(domId);
    if (!chart) return;
    chart.setOption({
      animationDuration: 450,
      grid: { left: 2, right: 2, top: 4, bottom: 2 },
      xAxis: { type: 'category', show: false, data: seriesData.map((_, i) => i) },
      yAxis: { type: 'value', show: false, min: (v) => Math.max(0, v.min * 0.85) },
      series: [{
        type: 'line',
        data: seriesData,
        smooth: true,
        showSymbol: false,
        lineStyle: { width: 2, color },
        areaStyle: {
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: color + '55' },
            { offset: 1, color: color + '02' }
          ])
        }
      }]
    }, true);
  }

  function renderStatesRanking(domId, states, metricKey, label, color = '#22d3ee', limit = 10, onClickState = null) {
    const chart = getOrInit(domId);
    if (!chart) return;
    const sorted = [...states].sort((a, b) => (Number(b[metricKey]) || 0) - (Number(a[metricKey]) || 0)).slice(0, limit).reverse();

    chart.setOption({
      tooltip: { ...BASE_TOOLTIP, trigger: 'axis', axisPointer: { type: 'shadow' } },
      grid: { left: 118, right: 32, top: 12, bottom: 22 },
      xAxis: {
        type: 'value',
        splitLine: { lineStyle: { color: 'rgba(148,163,184,0.1)' } },
        axisLabel: { color: '#94a3b8', fontSize: 10 }
      },
      yAxis: {
        type: 'category',
        data: sorted.map((s) => s.state),
        axisLine: { lineStyle: { color: 'rgba(148,163,184,0.2)' } },
        axisLabel: { color: '#cbd5e1', fontSize: 11 }
      },
      series: [{
        name: label,
        type: 'bar',
        barWidth: 14,
        data: sorted.map((s) => ({
          value: Number(s[metricKey]) || 0,
          state_code: s.state_code
        })),
        itemStyle: {
          borderRadius: [0, 4, 4, 0],
          color: new echarts.graphic.LinearGradient(0, 0, 1, 0, [
            { offset: 0, color: '#1d4ed8' },
            { offset: 1, color }
          ])
        },
        label: {
          show: true,
          position: 'right',
          color: '#e2e8f0',
          fontSize: 10,
          formatter: (p) => Number(p.value).toLocaleString('es-MX')
        }
      }]
    }, true);

    chart.off('click');
    if (onClickState) {
      chart.on('click', (params) => {
        if (params.data && params.data.state_code) {
          onClickState(params.data.state_code);
        }
      });
    }
  }

  function renderInstitutionsComparison(domId, institutions) {
    const chart = getOrInit(domId);
    if (!chart) return;
    const shortNames = institutions.map((i) =>
      i.institution
        .replace('Secretaría de la Defensa Nacional', 'SEDENA')
        .replace('Secretaría de Marina', 'SEMAR')
        .replace('Fiscalía General de la República', 'FGR')
        .replace('Secretaría de Seguridad y Protección Ciudadana', 'SSPC')
        .replace('Guardia Nacional', 'GN')
        .replace('Fiscalía Estatal', 'Fisc. Est.')
        .replace('Policía Estatal', 'Pol. Est.')
        .replace('Policía Municipal', 'Pol. Mun.')
    );

    chart.setOption({
      tooltip: { ...BASE_TOOLTIP, trigger: 'axis', axisPointer: { type: 'shadow' } },
      legend: { top: 0, textStyle: { color: '#cbd5e1', fontSize: 11 } },
      grid: { left: 42, right: 16, top: 34, bottom: 32 },
      xAxis: {
        type: 'category',
        data: shortNames,
        axisLabel: { color: '#94a3b8', fontSize: 10.5, interval: 0, rotate: 14 },
        axisLine: { lineStyle: { color: 'rgba(148,163,184,0.2)' } }
      },
      yAxis: {
        type: 'value',
        splitLine: { lineStyle: { color: 'rgba(148,163,184,0.1)' } },
        axisLabel: { color: '#94a3b8', fontSize: 10 }
      },
      series: [
        { name: 'Operativos', type: 'bar', data: institutions.map((i) => i.operations), itemStyle: { color: '#22d3ee', borderRadius: [3, 3, 0, 0] } },
        { name: 'Detenciones', type: 'bar', data: institutions.map((i) => i.detentions), itemStyle: { color: '#3b82f6', borderRadius: [3, 3, 0, 0] } },
        { name: 'Eventos Aseguramiento', type: 'bar', data: institutions.map((i) => i.seizure_events), itemStyle: { color: '#10b981', borderRadius: [3, 3, 0, 0] } }
      ]
    }, true);
  }

  function renderMonthlyTrends(domId, monthlyTrends, areaMode = true) {
    const chart = getOrInit(domId);
    if (!chart) return;
    chart.setOption({
      tooltip: { ...BASE_TOOLTIP, trigger: 'axis' },
      legend: { top: 0, textStyle: { color: '#cbd5e1', fontSize: 11 } },
      grid: { left: 44, right: 20, top: 34, bottom: 26 },
      xAxis: {
        type: 'category',
        boundaryGap: false,
        data: monthlyTrends.map((m) => m.month),
        axisLabel: { color: '#94a3b8', fontSize: 10.5 },
        axisLine: { lineStyle: { color: 'rgba(148,163,184,0.2)' } }
      },
      yAxis: {
        type: 'value',
        splitLine: { lineStyle: { color: 'rgba(148,163,184,0.1)' } },
        axisLabel: { color: '#94a3b8', fontSize: 10 }
      },
      series: [
        {
          name: 'Operativos',
          type: 'line',
          smooth: true,
          data: monthlyTrends.map((m) => m.operations),
          itemStyle: { color: '#22d3ee' },
          areaStyle: areaMode ? { color: 'rgba(34,211,238,0.12)' } : undefined
        },
        {
          name: 'Detenciones',
          type: 'line',
          smooth: true,
          data: monthlyTrends.map((m) => m.detentions),
          itemStyle: { color: '#3b82f6' },
          areaStyle: areaMode ? { color: 'rgba(59,130,246,0.12)' } : undefined
        },
        {
          name: 'Eventos de Aseguramiento',
          type: 'line',
          smooth: true,
          data: monthlyTrends.map((m) => m.seizure_events),
          itemStyle: { color: '#10b981' },
          areaStyle: areaMode ? { color: 'rgba(16,185,129,0.10)' } : undefined
        }
      ]
    }, true);
  }

  function renderStateProfileChart(domId, stateObj, allStates) {
    const chart = getOrInit(domId);
    if (!chart || !stateObj) return;

    const avg = (key) => {
      const sum = allStates.reduce((a, s) => a + (Number(s[key]) || 0), 0);
      return Math.round((sum / (allStates.length || 1)) * 10) / 10;
    };

    const categories = ['Operativos', 'Detenciones', 'Armas', 'Vehículos', 'Inmuebles', 'Rescatados'];
    const keys = ['operations', 'detentions', 'firearms_seized', 'vehicles_seized', 'property_seizures', 'rescued_people'];

    chart.setOption({
      tooltip: { ...BASE_TOOLTIP, trigger: 'axis', axisPointer: { type: 'shadow' } },
      legend: { top: 0, textStyle: { color: '#cbd5e1', fontSize: 11 } },
      grid: { left: 42, right: 16, top: 32, bottom: 26 },
      xAxis: { type: 'category', data: categories, axisLabel: { color: '#94a3b8', fontSize: 10.5 } },
      yAxis: { type: 'value', splitLine: { lineStyle: { color: 'rgba(148,163,184,0.1)' } }, axisLabel: { color: '#94a3b8', fontSize: 10 } },
      series: [
        { name: stateObj.state, type: 'bar', data: keys.map((k) => Number(stateObj[k]) || 0), itemStyle: { color: '#22d3ee', borderRadius: [4, 4, 0, 0] } },
        { name: 'Promedio Nacional', type: 'bar', data: keys.map((k) => avg(k)), itemStyle: { color: 'rgba(148,163,184,0.45)', borderRadius: [4, 4, 0, 0] } }
      ]
    }, true);
  }

  function renderDonut(domId, items, title = '') {
    const chart = getOrInit(domId);
    if (!chart) return;
    const palette = ['#22d3ee', '#3b82f6', '#10b981', '#f59e0b', '#a855f7', '#ef4444', '#14b8a6', '#f97316'];

    chart.setOption({
      tooltip: { ...BASE_TOOLTIP, trigger: 'item', formatter: '{b}: <b>{c}</b> ({d}%)' },
      legend: { bottom: 0, textStyle: { color: '#cbd5e1', fontSize: 10.5 }, type: 'scroll' },
      color: palette,
      series: [{
        name: title,
        type: 'pie',
        radius: ['46%', '72%'],
        center: ['50%', '44%'],
        itemStyle: { borderColor: '#071224', borderWidth: 2 },
        label: { show: false },
        data: items
      }]
    }, true);
  }

  function renderMultiStateCompare(domId, selectedStates, metricKeys) {
    const chart = getOrInit(domId);
    if (!chart) return;
    const labels = {
      operations: 'Operativos',
      detentions: 'Detenciones',
      firearms_seized: 'Armas (pzas)',
      vehicles_seized: 'Vehículos (unid)',
      property_seizures: 'Inmuebles',
      rescued_people: 'Rescatadas'
    };
    const colors = ['#22d3ee', '#3b82f6', '#10b981', '#f59e0b', '#a855f7', '#ef4444'];

    chart.setOption({
      tooltip: { ...BASE_TOOLTIP, trigger: 'axis', axisPointer: { type: 'shadow' } },
      legend: { top: 0, textStyle: { color: '#cbd5e1', fontSize: 11 } },
      grid: { left: 48, right: 18, top: 36, bottom: 28 },
      xAxis: { type: 'category', data: metricKeys.map((k) => labels[k] || k), axisLabel: { color: '#94a3b8', fontSize: 11 } },
      yAxis: { type: 'value', splitLine: { lineStyle: { color: 'rgba(148,163,184,0.1)' } }, axisLabel: { color: '#94a3b8', fontSize: 10 } },
      series: selectedStates.map((st, idx) => ({
        name: st.state,
        type: 'bar',
        data: metricKeys.map((k) => Number(st[k]) || 0),
        itemStyle: { color: colors[idx % colors.length], borderRadius: [4, 4, 0, 0] }
      }))
    }, true);
  }

  return {
    resizeAll,
    renderSparkline,
    renderStatesRanking,
    renderInstitutionsComparison,
    renderMonthlyTrends,
    renderStateProfileChart,
    renderDonut,
    renderMultiStateCompare
  };
})();

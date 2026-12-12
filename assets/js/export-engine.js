/**
 * MOTOR DE IMPORTACIÓN Y EXPORTACIÓN (CSV, Excel, JSON, Reporte Ejecutivo PDF)
 * NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)
 */

window.NSICExportEngine = (function () {
  function triggerDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    setTimeout(() => {
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    }, 150);
  }

  function escapeCsv(val) {
    const s = String(val ?? '');
    if (s.includes(',') || s.includes('"') || s.includes('\n')) {
      return '"' + s.replace(/"/g, '""') + '"';
    }
    return s;
  }

  function exportCSV(rows, headers, filenamePrefix) {
    const lines = [
      headers.map(escapeCsv).join(','),
      ...rows.map((r) => r.map(escapeCsv).join(','))
    ];
    const bom = '\uFEFF';
    const blob = new Blob([bom + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    triggerDownload(blob, `${filenamePrefix}_${new Date().toISOString().slice(0, 10)}.csv`);
  }

  function exportExcel(rows, headers, sheetTitle, filenamePrefix) {
    const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const html = `
      <html xmlns:o="urn:schemas-microsoft-com:office:office"
            xmlns:x="urn:schemas-microsoft-com:office:excel"
            xmlns="http://www.w3.org/TR/REC-html40">
      <head><meta charset="UTF-8" /></head>
      <body>
        <table>
          <tr><td colspan="${headers.length}" style="font-weight:bold;font-size:14pt;background:#071224;color:#22d3ee;">
            NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO | ${esc(sheetTitle)} [DATOS FICTICIOS - DEMO]
          </td></tr>
          <tr>
            ${headers.map((h) => `<th style="background:#0f172a;color:#38bdf8;border:1px solid #334155;">${esc(h)}</th>`).join('')}
          </tr>
          ${rows.map((r) => `<tr>${r.map((c) => `<td style="border:1px solid #cbd5e1;">${esc(c)}</td>`).join('')}</tr>`).join('')}
        </table>
      </body></html>
    `;
    const blob = new Blob(['\uFEFF' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    triggerDownload(blob, `${filenamePrefix}_${new Date().toISOString().slice(0, 10)}.xls`);
  }

  function exportJSON(dataset) {
    const blob = new Blob([JSON.stringify(dataset, null, 2)], { type: 'application/json;charset=utf-8;' });
    triggerDownload(blob, `nsic_mexico_demo_export_${new Date().toISOString().slice(0, 10)}.json`);
  }

  function exportExecutivePDF(analytics, metadata, periodLabel) {
    const k = analytics.kpis;
    const fmt = window.NSICDataEngine.formatNumber;
    const topStates = [...analytics.states].sort((a, b) => b.operations - a.operations).slice(0, 10);

    const win = window.open('', '_blank', 'width=1024,height=780');
    if (!win) {
      alert('Permita ventanas emergentes para generar el Reporte Ejecutivo PDF.');
      return;
    }

    const html = `<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Reporte Ejecutivo DEMO — NSIC México</title>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; margin: 28px; line-height: 1.45; }
    .banner { background: #fef3c7; border: 2px solid #f59e0b; color: #92400e; padding: 10px 14px; font-weight: 700; font-size: 12px; border-radius: 6px; margin-bottom: 18px; text-align: center; }
    .header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #071224; padding-bottom: 12px; margin-bottom: 20px; }
    .title { font-size: 20px; font-weight: 800; color: #071224; letter-spacing: 0.5px; }
    .subtitle { font-size: 12px; color: #475569; }
    .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 22px; }
    .kpi { border: 1px solid #cbd5e1; border-top: 3px solid #0284c7; border-radius: 6px; padding: 10px 12px; background: #f8fafc; }
    .kpi-label { font-size: 10px; text-transform: uppercase; color: #475569; font-weight: 700; }
    .kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 4px; }
    h3 { font-size: 14px; color: #071224; border-left: 4px solid #0284c7; padding-left: 8px; margin: 20px 0 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 16px; }
    th { background: #0f172a; color: #ffffff; text-align: left; padding: 7px 8px; }
    td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; }
    tr:nth-child(even) td { background: #f8fafc; }
    .footer { margin-top: 24px; font-size: 10px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 8px; display: flex; justify-content: space-between; }
    @media print { .no-print { display: none; } body { margin: 12mm; } }
  </style>
</head>
<body>
  <div class="no-print" style="margin-bottom:14px;text-align:right;">
    <button onclick="window.print()" style="background:#0284c7;color:#fff;border:none;padding:8px 16px;border-radius:6px;cursor:pointer;font-weight:700;">Imprimir / Guardar como PDF</button>
  </div>
  <div class="banner">AVISO DE CLASIFICACIÓN: DATOS FICTICIOS PARA DEMOSTRACIÓN — NO REPRESENTAN ESTADÍSTICAS OFICIALES</div>
  <div class="header">
    <div>
      <div class="title">NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO</div>
      <div class="subtitle">Reporte Ejecutivo de Resultados en Seguridad Pública (DEMO)</div>
    </div>
    <div style="text-align:right;font-size:11px;color:#334155;">
      <div><strong>Periodo:</strong> ${periodLabel}</div>
      <div><strong>Generado:</strong> ${new Date().toLocaleString('es-MX')}</div>
    </div>
  </div>

  <h3>1. Indicadores Nacionales Consolidados (Registros Validados/Publicados)</h3>
  <div class="kpi-grid">
    <div class="kpi"><div class="kpi-label">Operativos</div><div class="kpi-val">${fmt(k.operations)}</div></div>
    <div class="kpi"><div class="kpi-label">Personas Detenidas</div><div class="kpi-val">${fmt(k.detentions)}</div></div>
    <div class="kpi"><div class="kpi-label">Armas Aseguradas (pzas)</div><div class="kpi-val">${fmt(k.firearms_seized)}</div></div>
    <div class="kpi"><div class="kpi-label">Vehículos (unidades)</div><div class="kpi-val">${fmt(k.vehicles_seized)}</div></div>
    <div class="kpi"><div class="kpi-label">Drogas Aseguradas (kg)</div><div class="kpi-val">${fmt(k.narcotics_kg, 'decimal1')}</div></div>
    <div class="kpi"><div class="kpi-label">Hidrocarburos (litros)</div><div class="kpi-val">${fmt(k.fuel_liters_seized)}</div></div>
    <div class="kpi"><div class="kpi-label">Inmuebles Asegurados</div><div class="kpi-val">${fmt(k.property_seizures)}</div></div>
    <div class="kpi"><div class="kpi-label">Personas Rescatadas</div><div class="kpi-val">${fmt(k.rescued_people)}</div></div>
  </div>

  <h3>2. Top 10 Entidades Federativas por Actividad Operativa</h3>
  <table>
    <thead><tr><th>Entidad</th><th>Clave</th><th>Operativos</th><th>Detenciones</th><th>Armas (pzas)</th><th>Drogas (kg)</th><th>Hidrocarburos (L)</th><th>Rescatadas</th></tr></thead>
    <tbody>
      ${topStates.map((s) => `
        <tr>
          <td><strong>${s.state}</strong></td><td>${s.state_code}</td>
          <td>${fmt(s.operations)}</td><td>${fmt(s.detentions)}</td>
          <td>${fmt(s.firearms_seized)}</td><td>${fmt(s.narcotics_kg, 'decimal1')}</td>
          <td>${fmt(s.fuel_liters_seized)}</td><td>${fmt(s.rescued_people)}</td>
        </tr>
      `).join('')}
    </tbody>
  </table>

  <h3>3. Resultados Consolidados por Institución</h3>
  <table>
    <thead><tr><th>Institución</th><th>Operativos</th><th>Detenciones</th><th>Eventos con Aseguramiento</th></tr></thead>
    <tbody>
      ${analytics.institutions.map((i) => `
        <tr>
          <td><strong>${i.institution}</strong></td>
          <td>${fmt(i.operations)}</td><td>${fmt(i.detentions)}</td><td>${fmt(i.seizure_events)}</td>
        </tr>
      `).join('')}
    </tbody>
  </table>

  <div class="footer">
    <span>Fuente: ${metadata?.dataset_name || 'seguridad_mexico_demo.json'} (DEMO)</span>
    <span>No se suman unidades incompatibles. Detenciones ≠ sentencias.</span>
  </div>
</body>
</html>`;

    win.document.open();
    win.document.write(html);
    win.document.close();
  }

  return {
    exportCSV,
    exportExcel,
    exportJSON,
    exportExecutivePDF
  };
})();

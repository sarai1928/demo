<?php
/**
 * NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)
 * Plataforma Nacional de Inteligencia y Estadística de Seguridad Pública
 * Punto de entrada principal (PHP + HTML5 + Tailwind + Alpine.js + ECharts + Leaflet + Lucide)
 */
?><!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)</title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%23071224'/%3E%3Cpath d='M16 4l10 4v7c0 6.5-4.3 11.2-10 13-5.7-1.8-10-6.5-10-13V8l10-4z' fill='none' stroke='%2322d3ee' stroke-width='2.2'/%3E%3C/svg%3E" />

  <!-- Tipografía moderna institucional -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            navy: { 950: '#040b17', 900: '#071224', 800: '#0d1a2d', 700: '#152742' },
            intel: { cyan: '#22d3ee', electric: '#3b82f6' }
          }
        }
      }
    };
  </script>

  <!-- Leaflet CSS & JS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <!-- Apache ECharts -->
  <script src="https://cdn.jsdelivr.net/npm/echarts@5.5.1/dist/echarts.min.js"></script>

  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <!-- Estilos Dark Intelligence -->
  <link rel="stylesheet" href="assets/css/intelligence.css" />

  <!-- Motores modulares -->
  <script src="assets/js/data-engine.js"></script>
  <script src="assets/js/map-engine.js"></script>
  <script src="assets/js/charts-engine.js"></script>
  <script src="assets/js/export-engine.js"></script>
  <script src="assets/js/app.js"></script>

  <!-- Alpine.js (sin React) -->
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-intel-grid text-slate-200 min-h-screen overflow-x-hidden" x-data="nsicApp()" x-init="init()">

  <!-- NOTIFICACIÓN TOAST -->
  <div x-show="toast.visible" x-transition x-cloak
       class="fixed bottom-5 right-5 z-[10000] max-w-md px-4 py-3 rounded-lg border shadow-2xl flex items-center gap-3 text-sm"
       :class="{
         'bg-navy-800/95 border-emerald-500/50 text-emerald-300': toast.type === 'success',
         'bg-navy-800/95 border-red-500/50 text-red-300': toast.type === 'error',
         'bg-navy-800/95 border-cyan-500/50 text-cyan-200': toast.type === 'info'
       }">
    <i data-lucide="radar" class="w-4 h-4 shrink-0"></i>
    <span x-text="toast.message"></span>
  </div>

  <!-- PANTALLA DE CARGA -->
  <div x-show="loading" class="fixed inset-0 z-50 bg-navy-950 flex flex-col items-center justify-center gap-4">
    <div class="w-14 h-14 rounded-full border-2 border-cyan-400/30 border-t-cyan-400 animate-spin"></div>
    <div class="text-center">
      <div class="text-sm font-bold tracking-[0.25em] text-cyan-400">NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO</div>
      <div class="text-xs text-slate-400 mt-1">Inicializando cartografía de 32 entidades y motor estadístico DEMO...</div>
    </div>
  </div>

  <!-- ERROR CRÍTICO -->
  <div x-show="errorMessage && !loading" x-cloak class="p-8 max-w-xl mx-auto mt-20 intel-panel border-red-500/40 text-center">
    <h2 class="text-lg font-bold text-red-400">Error de Inicialización</h2>
    <p class="text-sm text-slate-300 mt-2" x-text="errorMessage"></p>
  </div>

  <!-- CONTENEDOR PRINCIPAL -->
  <div x-show="!loading && !errorMessage" x-cloak class="flex min-h-screen">

    <!-- ======================================================================
         MENÚ LATERAL (9 MÓDULOS)
    ====================================================================== -->
    <aside class="no-print fixed lg:sticky top-0 left-0 z-[1200] h-screen bg-navy-900/95 backdrop-blur-md border-r border-cyan-500/15 flex flex-col transition-all duration-200"
           :class="sidebarOpen ? 'w-64 translate-x-0' : 'w-64 -translate-x-full lg:translate-x-0 lg:w-20'">
      <!-- Marca institucional -->
      <div class="px-4 py-4 border-b border-cyan-500/15 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3 overflow-hidden">
          <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500/25 to-blue-600/30 border border-cyan-400/40 flex items-center justify-center shrink-0">
            <i data-lucide="shield" class="w-5 h-5 text-cyan-400"></i>
          </div>
          <div x-show="sidebarOpen" class="leading-tight truncate">
            <div class="text-[11px] font-extrabold tracking-[0.14em] text-cyan-400">NSIC · MÉXICO</div>
            <div class="text-[10px] text-slate-400 truncate">Inteligencia de Seguridad</div>
          </div>
        </div>
        <button @click="sidebarOpen = !sidebarOpen" class="p-1.5 rounded-md text-slate-400 hover:text-cyan-400 hover:bg-white/5" title="Contraer menú">
          <i data-lucide="panel-left" class="w-4 h-4"></i>
        </button>
      </div>

      <!-- Navegación -->
      <nav class="flex-1 overflow-y-auto py-3 px-2 space-y-1">
        <template x-for="item in navItems" :key="item.id">
          <button @click="switchModule(item.id)"
                  class="nav-item w-full flex items-center justify-between px-3 py-2.5 rounded-r-lg text-left text-xs font-medium text-slate-300"
                  :class="activeModule === item.id ? 'active' : ''">
            <span class="flex items-center gap-3 truncate">
              <i :data-lucide="item.icon" class="w-4 h-4 shrink-0"></i>
              <span x-show="sidebarOpen" class="truncate" x-text="item.label"></span>
            </span>
            <span x-show="sidebarOpen && item.badge"
                  class="text-[9px] font-mono-tech px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-300 border border-cyan-500/30"
                  x-text="item.badge"></span>
          </button>
        </template>
      </nav>

      <!-- Pie del sidebar: Clasificación DEMO permanente -->
      <div class="p-3 border-t border-cyan-500/15" x-show="sidebarOpen">
        <div class="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-[10.5px] text-amber-200 leading-snug">
          <div class="font-bold text-amber-400 flex items-center gap-1.5 mb-1">
            <span class="w-2 h-2 rounded-full bg-amber-400 pulse-dot"></span>
            ENTORNO DEMOSTRATIVO
          </div>
          Datos sintéticos para demostración ejecutiva. No son cifras oficiales.
        </div>
      </div>
    </aside>

    <!-- ======================================================================
         ÁREA DE CONTENIDO + ENCABEZADO SUPERIOR
    ====================================================================== -->
    <div class="flex-1 flex flex-col min-w-0">

      <!-- ENCABEZADO SUPERIOR EJECUTIVO -->
      <header class="no-print sticky top-0 z-[1100] bg-navy-900/90 backdrop-blur-md border-b border-cyan-500/15 px-4 lg:px-6 py-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg border border-cyan-500/20 text-slate-300">
              <i data-lucide="menu" class="w-4 h-4"></i>
            </button>
            <div>
              <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-sm lg:text-base font-extrabold tracking-[0.12em] text-white">
                  NATIONAL SECURITY INTELLIGENCE CENTER <span class="text-cyan-400">MÉXICO</span>
                </h1>
                <span class="demo-pill inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase">
                  <span class="w-1.5 h-1.5 rounded-full bg-amber-400 pulse-dot"></span>
                  DEMO · DATOS FICTICIOS
                </span>
              </div>
              <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-400 mt-0.5">
                <span class="inline-flex items-center gap-1"><i data-lucide="calendar" class="w-3 h-3 text-cyan-400"></i> <span x-text="currentDateText"></span></span>
                <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3 text-emerald-400"></i> Actualizado: <span class="font-mono-tech text-emerald-300" x-text="lastUpdatedText"></span></span>
                <span class="inline-flex items-center gap-1"><i data-lucide="database" class="w-3 h-3 text-blue-400"></i> <span x-text="persistenceMode"></span></span>
              </div>
            </div>
          </div>

          <!-- Controles de periodo y usuario conectado -->
          <div class="flex items-center gap-3 flex-wrap">
            <div class="flex items-center gap-2">
              <label class="text-[10px] uppercase tracking-wider text-slate-400 hidden sm:inline">Periodo:</label>
              <select x-model="filters.period" @change="recompute()" class="intel-select text-xs px-2.5 py-1.5">
                <template x-for="p in periodOptions" :key="p.id">
                  <option :value="p.id" x-text="p.label"></option>
                </template>
              </select>
            </div>

            <button @click="exportData('pdf')" class="px-3 py-1.5 rounded-lg bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-400/40 text-cyan-300 text-xs font-semibold inline-flex items-center gap-1.5 transition">
              <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
              <span class="hidden md:inline">Reporte PDF</span>
            </button>

            <div class="hidden xl:flex items-center gap-2 pl-3 border-l border-slate-700/80">
              <div class="w-7 h-7 rounded-full bg-blue-600/30 border border-blue-400/40 flex items-center justify-center text-cyan-300 text-xs font-bold">CN</div>
              <div class="leading-tight">
                <div class="text-[11px] font-semibold text-slate-200" x-text="connectedUser"></div>
                <div class="text-[10px] text-emerald-400">Sesión Activa · Nivel Ejecutivo</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Barra de filtros globales rápidos -->
        <div class="mt-2.5 pt-2.5 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-2 text-xs">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold flex items-center gap-1">
              <i data-lucide="filter" class="w-3 h-3 text-cyan-400"></i> Filtros Activos:
            </span>
            <select x-model="filters.stateCode" @change="recompute()" class="intel-select text-xs px-2.5 py-1">
              <option value="">Todas las entidades (32)</option>
              <template x-for="st in dataset?.states || []" :key="st.state_code">
                <option :value="st.state_code" x-text="st.state + ' (' + st.state_code + ')'"></option>
              </template>
            </select>
            <select x-model="filters.institution" @change="recompute()" class="intel-select text-xs px-2.5 py-1">
              <option value="">Todas las instituciones (8)</option>
              <template x-for="inst in dataset?.catalogs?.institutions || []" :key="inst">
                <option :value="inst" x-text="inst"></option>
              </template>
            </select>
            <button x-show="filters.period !== 'all' || filters.stateCode || filters.institution"
                    @click="clearGlobalFilters()"
                    class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 text-[11px] inline-flex items-center gap-1">
              <i data-lucide="rotate-ccw" class="w-3 h-3"></i> Limpiar filtros
            </button>
          </div>
          <div class="text-[11px] text-slate-400 font-mono-tech">
            Base ejecutiva: <span class="text-cyan-300 font-semibold" x-text="analytics?.dataQuality?.executiveEventsCount || 0"></span> eventos validados/publicados ·
            <span class="text-amber-300" x-text="analytics?.dataQuality?.excludedEventsCount || 0"></span> excluidos (pendientes/borrador)
          </div>
        </div>
      </header>

      <!-- ======================================================================
           CUERPO PRINCIPAL DE MÓDULOS
      ====================================================================== -->
      <main class="flex-1 p-4 lg:p-6 space-y-6 max-w-[1920px] w-full mx-auto">

        <!-- ====================================================================
             MÓDULO 1: CENTRO DE MANDO EJECUTIVO
        ==================================================================== -->
        <section x-show="activeModule === 'dashboard'" class="space-y-6 animate-panel">
          <!-- Encabezado de sección -->
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i data-lucide="layout-dashboard" class="w-5 h-5 text-cyan-400"></i>
                Centro de Mando Ejecutivo
              </h2>
              <p class="text-xs text-slate-400">Consolidado nacional calculado dinámicamente desde <span class="font-mono-tech text-cyan-300">seguridad_mexico_demo.json</span> — Alcance: <span class="text-slate-200 font-medium" x-text="filters.stateCode ? selectedStateObj?.state : '32 Entidades Federativas'"></span> (<span x-text="currentPeriodLabel"></span>)</p>
            </div>
            <div class="flex items-center gap-2">
              <button @click="switchModule('capture')" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-lg shadow-blue-900/40">
                <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Nuevo Operativo
              </button>
              <button @click="switchModule('map')" class="px-3 py-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 border border-cyan-500/30 text-cyan-300 text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i> Mapa Completo
              </button>
            </div>
          </div>

          <!-- PRIMERA SECCIÓN: 8 TARJETAS KPI NACIONALES -->
          <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <template x-for="def in kpiDefs" :key="def.key">
              <div class="intel-kpi-card p-4 flex flex-col justify-between cursor-pointer"
                   :style="'--kpi-accent:' + def.accent"
                   @click="switchModule(def.targetModule)">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="text-[11px] uppercase tracking-wider font-semibold text-slate-400" x-text="def.label"></div>
                    <div class="mt-1.5 flex items-baseline gap-1.5">
                      <span class="text-2xl xl:text-3xl font-extrabold text-white font-mono-tech tracking-tight"
                            x-text="fmt(analytics?.kpis?.[def.key], def.format)"></span>
                      <span class="text-[11px] text-slate-400" x-text="def.unit"></span>
                    </div>
                  </div>
                  <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 border"
                       :style="'background:' + def.accent + '18; border-color:' + def.accent + '45; color:' + def.accent">
                    <i :data-lucide="def.icon" class="w-4 h-4"></i>
                  </div>
                </div>

                <!-- Sparkline -->
                <div :id="'spark-' + def.key" class="w-full h-11 mt-2"></div>

                <!-- Variación válida + acceso al detalle -->
                <div class="mt-2 pt-2 border-t border-slate-800/80 flex items-center justify-between text-[11px]">
                  <template x-if="analytics?.variations?.[def.key]">
                    <span class="inline-flex items-center gap-1 font-semibold"
                          :class="analytics.variations[def.key].pct >= 0 ? 'text-emerald-400' : 'text-amber-400'">
                      <span x-text="(analytics.variations[def.key].pct >= 0 ? '+' : '') + analytics.variations[def.key].pct + '%'"></span>
                      <span class="text-slate-500 font-normal" x-text="analytics.variations[def.key].basis"></span>
                    </span>
                  </template>
                  <template x-if="!analytics?.variations?.[def.key]">
                    <span class="text-slate-500 italic">Sin base comparativa previa</span>
                  </template>
                  <span class="text-cyan-400 font-medium inline-flex items-center gap-0.5">
                    Detalle <i data-lucide="chevron-right" class="w-3 h-3"></i>
                  </span>
                </div>
              </div>
            </template>
          </div>

          <!-- SEGUNDA Y TERCERA SECCIÓN: MAPA NACIONAL + RANKING DE ENTIDADES -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <!-- Mapa Nacional Embebido -->
            <div class="xl:col-span-7 intel-panel p-4 flex flex-col">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                  <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i data-lucide="globe-2" class="w-4 h-4 text-cyan-400"></i>
                    Mapa Nacional Interactivo (32 Entidades)
                  </h3>
                  <p class="text-[11px] text-slate-400">Seleccione una entidad federativa para inspeccionar sus resultados</p>
                </div>
                <div class="flex items-center gap-2">
                  <select x-model="mapLayer" @change="changeMapLayer(mapLayer)" class="intel-select text-xs px-2.5 py-1">
                    <template x-for="def in kpiDefs" :key="def.key">
                      <option :value="def.key" x-text="'Capa: ' + def.shortLabel"></option>
                    </template>
                  </select>
                  <button @click="switchModule('map')" class="px-2.5 py-1 rounded bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 text-xs hover:bg-cyan-500/25">
                    Ampliar
                  </button>
                </div>
              </div>

              <div class="relative isolate rounded-lg overflow-hidden border border-cyan-500/20 flex-1 min-h-[370px]">
                <div id="dashboard-map-container" class="w-full h-[380px]"></div>
                <!-- Leyenda flotante -->
                <div class="absolute bottom-3 left-3 z-[500] pointer-events-none bg-navy-950/90 backdrop-blur border border-cyan-500/25 rounded-lg p-2.5 text-[10px]">
                  <div class="font-bold text-cyan-300 mb-1.5" x-text="mapLegend.layerDef.label + ' (' + mapLegend.layerDef.unit + ')'"></div>
                  <div class="flex items-center gap-1">
                    <template x-for="(col, i) in mapLegend.palette" :key="i">
                      <div class="w-7 h-2.5 rounded-sm" :style="'background:' + col"></div>
                    </template>
                  </div>
                  <div class="flex justify-between text-slate-400 mt-1 font-mono-tech">
                    <span x-text="fmt(mapLegend.breaks[0] || 0, mapLegend.layerDef.format)"></span>
                    <span x-text="fmt(mapLegend.breaks[5] || 0, mapLegend.layerDef.format)"></span>
                  </div>
                </div>
                <!-- Ficha rápida de entidad seleccionada -->
                <div x-show="selectedStateObj" class="absolute top-3 right-3 z-[500] bg-navy-950/92 backdrop-blur border border-cyan-400/35 rounded-lg p-3 w-56 shadow-xl">
                  <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-white" x-text="selectedStateObj?.state"></span>
                    <span class="text-[10px] font-mono-tech px-1.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300" x-text="selectedStateObj?.state_code"></span>
                  </div>
                  <div class="grid grid-cols-2 gap-1.5 mt-2 text-[11px]">
                    <div class="bg-navy-900/80 p-1.5 rounded"><span class="text-slate-400 block text-[9px]">Operativos</span><strong class="text-cyan-300 font-mono-tech" x-text="fmt(selectedStateObj?.operations)"></strong></div>
                    <div class="bg-navy-900/80 p-1.5 rounded"><span class="text-slate-400 block text-[9px]">Detenciones</span><strong class="text-blue-300 font-mono-tech" x-text="fmt(selectedStateObj?.detentions)"></strong></div>
                    <div class="bg-navy-900/80 p-1.5 rounded"><span class="text-slate-400 block text-[9px]">Armas</span><strong class="text-red-300 font-mono-tech" x-text="fmt(selectedStateObj?.firearms_seized)"></strong></div>
                    <div class="bg-navy-900/80 p-1.5 rounded"><span class="text-slate-400 block text-[9px]">Drogas (kg)</span><strong class="text-purple-300 font-mono-tech" x-text="fmt(selectedStateObj?.narcotics_kg, 'decimal1')"></strong></div>
                  </div>
                  <button @click="switchModule('map')" class="mt-2 w-full py-1 rounded bg-cyan-500/20 hover:bg-cyan-500/30 text-cyan-300 text-[11px] font-semibold">
                    Ver ficha estatal completa →
                  </button>
                </div>
              </div>
            </div>

            <!-- Ranking de Entidades -->
            <div class="xl:col-span-5 intel-panel p-4 flex flex-col">
              <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                  <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i data-lucide="trophy" class="w-4 h-4 text-amber-400"></i>
                    Ranking de Entidades Federativas (Top 10)
                  </h3>
                  <p class="text-[11px] text-slate-400">Clic en una barra para inspeccionar el estado</p>
                </div>
                <select x-model="dashboardRankMetric" @change="renderActiveModuleVisuals()" class="intel-select text-xs px-2 py-1">
                  <template x-for="def in kpiDefs" :key="def.key">
                    <option :value="def.key" x-text="def.shortLabel"></option>
                  </template>
                </select>
              </div>
              <div id="chart-dashboard-ranking" class="w-full h-[380px]"></div>
            </div>
          </div>

          <!-- CUARTA Y QUINTA SECCIÓN: RESULTADOS POR INSTITUCIÓN + EVOLUCIÓN HISTÓRICA -->
          <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="intel-panel p-4">
              <div class="flex items-center justify-between mb-2">
                <div>
                  <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i data-lucide="landmark" class="w-4 h-4 text-blue-400"></i>
                    Resultados por Institución
                  </h3>
                  <p class="text-[11px] text-slate-400">Operativos, detenciones y eventos con aseguramiento (sin doble conteo)</p>
                </div>
                <button @click="switchModule('institutions')" class="text-xs text-cyan-400 hover:underline">Ver detalle</button>
              </div>
              <div id="chart-dashboard-institutions" class="w-full h-[290px]"></div>
            </div>

            <div class="intel-panel p-4">
              <div class="flex items-center justify-between mb-2">
                <div>
                  <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i data-lucide="trending-up" class="w-4 h-4 text-emerald-400"></i>
                    Evolución Histórica Mensual (2026)
                  </h3>
                  <p class="text-[11px] text-slate-400">Serie temporal consolidada de operativos, detenciones y aseguramientos</p>
                </div>
                <button @click="switchModule('analytics')" class="text-xs text-cyan-400 hover:underline">Análisis avanzado</button>
              </div>
              <div id="chart-dashboard-trends" class="w-full h-[290px]"></div>
            </div>
          </div>

          <!-- SEXTA SECCIÓN: ÚLTIMOS EVENTOS REGISTRADOS -->
          <div class="intel-panel p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
              <div>
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                  <i data-lucide="activity" class="w-4 h-4 text-cyan-400"></i>
                  Últimos Eventos Registrados (DEMO)
                </h3>
                <p class="text-[11px] text-slate-400">Trazabilidad directa a registros de origen. Clic en un evento para ver su expediente completo.</p>
              </div>
              <button @click="switchModule('operations')" class="text-xs text-cyan-400 hover:underline">Ver todos los operativos →</button>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase tracking-wider text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2.5 px-3">Folio</th>
                    <th class="py-2.5 px-3">Fecha</th>
                    <th class="py-2.5 px-3">Entidad / Municipio</th>
                    <th class="py-2.5 px-3">Institución</th>
                    <th class="py-2.5 px-3">Tipo</th>
                    <th class="py-2.5 px-3 text-right">Detenidos</th>
                    <th class="py-2.5 px-3">Aseguramientos</th>
                    <th class="py-2.5 px-3">Estatus</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="ev in (analytics?.filteredEvents || []).slice(0, 10)" :key="ev.event_id">
                    <tr @click="selectedEventModal = ev" class="hover:bg-cyan-500/5 cursor-pointer transition">
                      <td class="py-2.5 px-3 font-mono-tech text-cyan-300 font-semibold" x-text="ev.event_id"></td>
                      <td class="py-2.5 px-3 font-mono-tech text-slate-300" x-text="ev.date"></td>
                      <td class="py-2.5 px-3"><span class="text-white font-medium" x-text="ev.state"></span> <span class="text-slate-400 block text-[10px]" x-text="ev.municipality"></span></td>
                      <td class="py-2.5 px-3 text-slate-300" x-text="ev.institution"></td>
                      <td class="py-2.5 px-3 text-slate-300" x-text="ev.operation_type"></td>
                      <td class="py-2.5 px-3 text-right font-mono-tech font-bold text-blue-300" x-text="ev.detentions"></td>
                      <td class="py-2.5 px-3 text-[11px] text-slate-300">
                        <template x-for="(z, zi) in ev.seizures" :key="zi">
                          <span class="inline-block mr-1.5 px-1.5 py-0.5 rounded bg-slate-800/90 border border-slate-700" x-text="z.label + ': ' + z.quantity + ' ' + z.unit"></span>
                        </template>
                      </td>
                      <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="'status-' + ev.status" x-text="statusLabel(ev.status)"></span>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 2: MAPA NACIONAL INTERACTIVO (32 ENTIDADES + VISTA ESTATAL)
        ==================================================================== -->
        <section x-show="activeModule === 'map'" class="space-y-5 animate-panel">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i data-lucide="map" class="w-5 h-5 text-cyan-400"></i>
                Mapa Nacional Interactivo — Cartografía Vectorial GeoJSON (32 Entidades)
              </h2>
              <p class="text-xs text-slate-400">Escalas dinámicas por intensidad, selección territorial interactiva y vista analítica por entidad federativa</p>
            </div>
            <div class="flex items-center gap-2">
              <button @click="resetMapNationalView()" class="px-3 py-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 border border-cyan-500/30 text-cyan-300 text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="globe" class="w-3.5 h-3.5"></i> Vista Nacional
              </button>
              <select x-model="selectedStateCode" @change="selectStateFromMap(selectedStateCode, false)" class="intel-select text-xs px-2.5 py-1.5">
                <template x-for="st in analytics?.states || []" :key="st.state_code">
                  <option :value="st.state_code" x-text="st.state + ' (' + st.state_code + ')'"></option>
                </template>
              </select>
            </div>
          </div>

          <!-- Selector de 8 capas -->
          <div class="flex flex-wrap gap-2">
            <template x-for="def in kpiDefs" :key="def.key">
              <button @click="changeMapLayer(def.key)"
                      class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition inline-flex items-center gap-1.5"
                      :class="mapLayer === def.key ? 'bg-cyan-500/20 border-cyan-400 text-cyan-300 shadow-lg shadow-cyan-950/50' : 'bg-navy-900/80 border-slate-700/80 text-slate-300 hover:border-cyan-500/40'">
                <i :data-lucide="def.icon" class="w-3.5 h-3.5"></i>
                <span x-text="def.shortLabel"></span>
              </button>
            </template>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <!-- Mapa principal -->
            <div class="xl:col-span-8 intel-panel p-3 relative isolate">
              <div id="national-map-container" class="w-full h-[560px] rounded-lg overflow-hidden border border-cyan-500/20"></div>
              <!-- Leyenda dinámica -->
              <div class="absolute bottom-6 left-6 z-[500] pointer-events-none bg-navy-950/92 backdrop-blur border border-cyan-500/30 rounded-lg p-3 text-xs">
                <div class="font-bold text-cyan-300 mb-1.5" x-text="mapLegend.layerDef.label + ' (' + mapLegend.layerDef.unit + ')'"></div>
                <div class="flex items-center gap-1">
                  <template x-for="(col, i) in mapLegend.palette" :key="i">
                    <div class="w-9 h-3 rounded-sm" :style="'background:' + col"></div>
                  </template>
                </div>
                <div class="flex justify-between text-[10px] text-slate-400 mt-1 font-mono-tech">
                  <span x-text="fmt(mapLegend.breaks[0] || 0, mapLegend.layerDef.format)"></span>
                  <span>Intensidad</span>
                  <span x-text="fmt(mapLegend.breaks[5] || 0, mapLegend.layerDef.format)"></span>
                </div>
              </div>
            </div>

            <!-- Panel de detalle estatal -->
            <div class="xl:col-span-4 intel-panel p-4 flex flex-col justify-between space-y-4">
              <div>
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                  <div>
                    <span class="text-[10px] uppercase tracking-widest text-cyan-400 font-bold">Entidad Seleccionada · DEMO</span>
                    <h3 class="text-xl font-extrabold text-white mt-0.5" x-text="selectedStateObj?.state"></h3>
                  </div>
                  <div class="text-right">
                    <span class="px-2.5 py-1 rounded-md bg-cyan-500/15 border border-cyan-400/40 text-cyan-300 font-mono-tech text-xs font-bold" x-text="selectedStateObj?.state_code"></span>
                    <div class="text-[10px] text-slate-400 mt-1">Ranking: <strong class="text-amber-300" x-text="'#' + selectedStateRank + ' / 32'"></strong></div>
                  </div>
                </div>

                <!-- 8 indicadores de la entidad -->
                <div class="grid grid-cols-2 gap-2.5 mt-4">
                  <template x-for="def in kpiDefs" :key="def.key">
                    <div class="p-2.5 rounded-lg bg-navy-950/80 border border-slate-800/90">
                      <div class="text-[10px] text-slate-400 truncate" x-text="def.shortLabel"></div>
                      <div class="text-base font-bold font-mono-tech text-white mt-0.5" x-text="fmt(selectedStateObj?.[def.key], def.format)"></div>
                      <div class="text-[9.5px] text-slate-500" x-text="def.unit"></div>
                    </div>
                  </template>
                </div>
              </div>

              <!-- Gráfica comparativa Estatal vs Promedio Nacional -->
              <div>
                <div class="text-xs font-bold text-slate-200 mb-1">Perfil Estatal vs Promedio Nacional</div>
                <div id="chart-state-profile" class="w-full h-[200px]"></div>
              </div>
            </div>
          </div>

          <!-- Eventos registrados en el estado seleccionado -->
          <div class="intel-panel p-4">
            <h3 class="text-sm font-bold text-white mb-2">
              Principales Eventos Registrados en <span class="text-cyan-400" x-text="selectedStateObj?.state"></span>
              (<span x-text="selectedStateEvents.length"></span> registros)
            </h3>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2 px-3">Folio</th><th class="py-2 px-3">Fecha</th><th class="py-2 px-3">Municipio</th>
                    <th class="py-2 px-3">Institución</th><th class="py-2 px-3">Tipo</th><th class="py-2 px-3 text-right">Detenidos</th><th class="py-2 px-3">Aseguramientos</th><th class="py-2 px-3">Estatus</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="ev in selectedStateEvents" :key="ev.event_id">
                    <tr @click="selectedEventModal = ev" class="hover:bg-cyan-500/5 cursor-pointer">
                      <td class="py-2 px-3 font-mono-tech text-cyan-300" x-text="ev.event_id"></td>
                      <td class="py-2 px-3 font-mono-tech" x-text="ev.date"></td>
                      <td class="py-2 px-3" x-text="ev.municipality"></td>
                      <td class="py-2 px-3" x-text="ev.institution"></td>
                      <td class="py-2 px-3" x-text="ev.operation_type"></td>
                      <td class="py-2 px-3 text-right font-mono-tech font-bold text-blue-300" x-text="ev.detentions"></td>
                      <td class="py-2 px-3" x-text="(ev.seizures || []).map(z => z.label + ': ' + z.quantity + ' ' + z.unit).join(' | ')"></td>
                      <td class="py-2 px-3"><span class="px-2 py-0.5 rounded-full text-[10px]" :class="'status-' + ev.status" x-text="statusLabel(ev.status)"></span></td>
                    </tr>
                  </template>
                  <tr x-show="selectedStateEvents.length === 0">
                    <td colspan="8" class="py-4 text-center text-slate-500">Sin eventos individuales detallados para el periodo seleccionado (las cifras consolidadas se muestran en la ficha estatal).</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 3: DETENCIONES
        ==================================================================== -->
        <section x-show="activeModule === 'detentions'" class="space-y-5 animate-panel">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i data-lucide="users" class="w-5 h-5 text-blue-400"></i>
                Módulo de Detenciones
              </h2>
              <p class="text-xs text-slate-400">Análisis nacional, territorial, institucional y por tipo de intervención (DEMO)</p>
            </div>
          </div>

          <!-- Nota metodológica obligatoria -->
          <div class="p-3 rounded-lg bg-blue-500/10 border border-blue-500/35 text-xs text-blue-200 flex items-start gap-2.5">
            <i data-lucide="info" class="w-4 h-4 text-blue-400 shrink-0 mt-0.5"></i>
            <div>
              <strong class="text-blue-300">Distinción Jurídica y Estadística Obligatoria:</strong> Las cifras de este módulo corresponden exclusivamente a <strong>personas detenidas en eventos operativos</strong>. No deben confundirse ni equipararse con <em>puestas a disposición</em>, <em>vinculaciones a proceso</em> o <em>sentencias condenatorias</em>.
            </div>
          </div>

          <!-- KPIs de Detenciones -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="intel-panel p-4">
              <div class="text-[11px] uppercase text-slate-400">Total Nacional de Detenciones</div>
              <div class="text-2xl font-extrabold font-mono-tech text-blue-300 mt-1" x-text="fmt(analytics?.kpis?.detentions)"></div>
              <div class="text-[10px] text-slate-500 mt-1">Consolidado validado DEMO</div>
            </div>
            <div class="intel-panel p-4">
              <div class="text-[11px] uppercase text-slate-400">Objetivos Prioritarios (Eventos)</div>
              <div class="text-2xl font-extrabold font-mono-tech text-amber-300 mt-1"
                   x-text="fmt((analytics?.executiveEvents || []).reduce((a, e) => a + (Number(e.priority_targets) || 0), 0))"></div>
              <div class="text-[10px] text-slate-500 mt-1">Trazables en eventos validados</div>
            </div>
            <div class="intel-panel p-4">
              <div class="text-[11px] uppercase text-slate-400">Personas Rescatadas (Separado)</div>
              <div class="text-2xl font-extrabold font-mono-tech text-emerald-300 mt-1" x-text="fmt(analytics?.kpis?.rescued_people)"></div>
              <div class="text-[10px] text-slate-500 mt-1">Indicador humanitario independiente</div>
            </div>
            <div class="intel-panel p-4">
              <div class="text-[11px] uppercase text-slate-400">Promedio Detenidos / Operativo</div>
              <div class="text-2xl font-extrabold font-mono-tech text-cyan-300 mt-1"
                   x-text="analytics?.kpis?.operations ? (analytics.kpis.detentions / analytics.kpis.operations).toFixed(2) : '0.00'"></div>
              <div class="text-[10px] text-slate-500 mt-1">Razón operativa nacional</div>
            </div>
          </div>

          <!-- Gráficas de Detenciones -->
          <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Detenciones por Entidad Federativa (Top 12)</h3>
              <div id="chart-det-states" class="w-full h-[310px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Evolución Mensual de Detenciones</h3>
              <div id="chart-det-monthly" class="w-full h-[310px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Detenciones por Institución</h3>
              <div id="chart-det-inst" class="w-full h-[270px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Distribución por Tipo de Operativo</h3>
              <div id="chart-det-optype" class="w-full h-[270px]"></div>
            </div>
          </div>

          <!-- Tabla interactiva con búsqueda, filtros y ordenamiento -->
          <div class="intel-panel p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-white">Registro Detallado de Detenciones por Evento</h3>
              <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="detSearch" placeholder="Buscar folio, estado, municipio..." class="intel-input text-xs px-3 py-1.5 w-56" />
                <select x-model="detFilterState" class="intel-select text-xs px-2.5 py-1.5">
                  <option value="">Todas las entidades</option>
                  <template x-for="st in dataset?.states || []" :key="st.state_code"><option :value="st.state_code" x-text="st.state"></option></template>
                </select>
                <select x-model="detFilterInst" class="intel-select text-xs px-2.5 py-1.5">
                  <option value="">Todas las instituciones</option>
                  <template x-for="i in dataset?.catalogs?.institutions || []" :key="i"><option :value="i" x-text="i"></option></template>
                </select>
                <select x-model="detFilterType" class="intel-select text-xs px-2.5 py-1.5">
                  <option value="">Todos los tipos</option>
                  <template x-for="t in dataset?.catalogs?.operation_types || []" :key="t"><option :value="t" x-text="t"></option></template>
                </select>
              </div>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800 select-none">
                  <tr>
                    <th @click="toggleDetSort('event_id')" class="py-2.5 px-3 cursor-pointer hover:text-cyan-300">Folio ↕</th>
                    <th @click="toggleDetSort('date')" class="py-2.5 px-3 cursor-pointer hover:text-cyan-300">Fecha ↕</th>
                    <th @click="toggleDetSort('state')" class="py-2.5 px-3 cursor-pointer hover:text-cyan-300">Entidad ↕</th>
                    <th class="py-2.5 px-3">Institución</th>
                    <th class="py-2.5 px-3">Tipo de Operativo</th>
                    <th @click="toggleDetSort('detentions')" class="py-2.5 px-3 text-right cursor-pointer hover:text-cyan-300">Detenidos ↕</th>
                    <th @click="toggleDetSort('priority_targets')" class="py-2.5 px-3 text-right cursor-pointer hover:text-cyan-300">Obj. Priorit. ↕</th>
                    <th class="py-2.5 px-3">Estatus</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="ev in filteredDetentionEvents" :key="ev.event_id">
                    <tr @click="selectedEventModal = ev" class="hover:bg-cyan-500/5 cursor-pointer">
                      <td class="py-2 px-3 font-mono-tech text-cyan-300" x-text="ev.event_id"></td>
                      <td class="py-2 px-3 font-mono-tech" x-text="ev.date"></td>
                      <td class="py-2 px-3"><span x-text="ev.state"></span> <span class="text-slate-500 text-[10px]" x-text="'(' + ev.municipality + ')'"></span></td>
                      <td class="py-2 px-3" x-text="ev.institution"></td>
                      <td class="py-2 px-3" x-text="ev.operation_type"></td>
                      <td class="py-2 px-3 text-right font-mono-tech font-bold text-blue-300" x-text="ev.detentions"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-amber-300" x-text="ev.priority_targets"></td>
                      <td class="py-2 px-3"><span class="px-2 py-0.5 rounded-full text-[10px]" :class="'status-' + ev.status" x-text="statusLabel(ev.status)"></span></td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 4: DECOMISOS Y ASEGURAMIENTOS
        ==================================================================== -->
        <section x-show="activeModule === 'seizures'" class="space-y-5 animate-panel">
          <div>
            <h2 class="text-lg font-bold text-white flex items-center gap-2">
              <i data-lucide="package-check" class="w-5 h-5 text-purple-400"></i>
              Decomisos y Aseguramientos
            </h2>
            <p class="text-xs text-slate-400">Clasificación especializada por categoría con respeto estricto a unidades de medida</p>
          </div>

          <div class="p-3 rounded-lg bg-purple-500/10 border border-purple-500/35 text-xs text-purple-200 flex items-center gap-2.5">
            <i data-lucide="scale" class="w-4 h-4 text-purple-400 shrink-0"></i>
            <span><strong>Integridad de Unidades:</strong> Nunca se suman cantidades con unidades incompatibles (<span class="font-mono-tech">kg</span>, <span class="font-mono-tech">piezas</span>, <span class="font-mono-tech">cartuchos</span>, <span class="font-mono-tech">unidades</span>, <span class="font-mono-tech">litros</span>, <span class="font-mono-tech">MXN</span>, <span class="font-mono-tech">inmuebles</span>).</span>
          </div>

          <!-- Pestañas de las 5 categorías especializadas -->
          <div class="flex flex-wrap gap-2">
            <button @click="seizureTab = 'drogas'; renderActiveModuleVisuals()" class="px-4 py-2 rounded-lg text-xs font-bold border transition" :class="seizureTab === 'drogas' ? 'bg-purple-500/20 border-purple-400 text-purple-200' : 'bg-navy-900 border-slate-700 text-slate-300'">DROGAS (kg)</button>
            <button @click="seizureTab = 'armas'; renderActiveModuleVisuals()" class="px-4 py-2 rounded-lg text-xs font-bold border transition" :class="seizureTab === 'armas' ? 'bg-red-500/20 border-red-400 text-red-200' : 'bg-navy-900 border-slate-700 text-slate-300'">ARMAS Y MUNICIONES</button>
            <button @click="seizureTab = 'vehiculos'; renderActiveModuleVisuals()" class="px-4 py-2 rounded-lg text-xs font-bold border transition" :class="seizureTab === 'vehiculos' ? 'bg-amber-500/20 border-amber-400 text-amber-200' : 'bg-navy-900 border-slate-700 text-slate-300'">VEHÍCULOS (unidades)</button>
            <button @click="seizureTab = 'hidrocarburos'; renderActiveModuleVisuals()" class="px-4 py-2 rounded-lg text-xs font-bold border transition" :class="seizureTab === 'hidrocarburos' ? 'bg-orange-500/20 border-orange-400 text-orange-200' : 'bg-navy-900 border-slate-700 text-slate-300'">HIDROCARBUROS (litros)</button>
            <button @click="seizureTab = 'otros'; renderActiveModuleVisuals()" class="px-4 py-2 rounded-lg text-xs font-bold border transition" :class="seizureTab === 'otros' ? 'bg-teal-500/20 border-teal-400 text-teal-200' : 'bg-navy-900 border-slate-700 text-slate-300'">OTROS BIENES</button>
          </div>

          <!-- Tarjetas de resumen por categoría activa -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <template x-if="seizureTab === 'drogas'">
              <div class="contents">
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Total Drogas Consolidado</div><div class="text-2xl font-extrabold font-mono-tech text-purple-300 mt-1" x-text="fmt(analytics?.kpis?.narcotics_kg, 'decimal1') + ' kg'"></div><div class="text-[10px] text-slate-500 mt-1">Estupefacientes validados en 32 estados</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Subclasificaciones Soportadas</div><div class="flex flex-wrap gap-1.5 mt-2 text-[10px]"><span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300">Cannabis</span><span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300">Cocaína</span><span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300">Metanfetaminas</span><span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300">Fentanilo</span><span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300">Heroína</span><span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300">Otras sustancias</span></div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Eventos Detallados (Narcóticos)</div><div class="text-2xl font-extrabold font-mono-tech text-cyan-300 mt-1" x-text="fmt(analytics?.seizuresByCategory?.narcotics?.event_total || 0, 'decimal1') + ' kg'"></div><div class="text-[10px] text-slate-500 mt-1" x-text="(analytics?.seizuresByCategory?.narcotics?.event_count || 0) + ' decomisos trazables'"></div></div>
              </div>
            </template>
            <template x-if="seizureTab === 'armas'">
              <div class="contents">
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Armas de Fuego Aseguradas</div><div class="text-2xl font-extrabold font-mono-tech text-red-300 mt-1" x-text="fmt(analytics?.kpis?.firearms_seized) + ' piezas'"></div><div class="text-[10px] text-slate-500 mt-1">Armas cortas, armas largas y otros elementos</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Municiones (Unidad Separada)</div><div class="text-2xl font-extrabold font-mono-tech text-amber-300 mt-1" x-text="fmt(analytics?.seizuresByCategory?.ammunition?.event_total || 0, 'decimal1') + ' cartuchos'"></div><div class="text-[10px] text-slate-500 mt-1">Contabilizadas aparte de armas (piezas)</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Catálogo de Armamento</div><div class="flex flex-wrap gap-1.5 mt-2 text-[10px]"><span class="px-2 py-0.5 rounded bg-red-500/15 text-red-300">Armas cortas</span><span class="px-2 py-0.5 rounded bg-red-500/15 text-red-300">Armas largas</span><span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Municiones (cartuchos)</span><span class="px-2 py-0.5 rounded bg-slate-700 text-slate-300">Otros elementos</span></div></div>
              </div>
            </template>
            <template x-if="seizureTab === 'vehiculos'">
              <div class="contents">
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Vehículos Asegurados</div><div class="text-2xl font-extrabold font-mono-tech text-amber-300 mt-1" x-text="fmt(analytics?.kpis?.vehicles_seized) + ' unidades'"></div><div class="text-[10px] text-slate-500 mt-1">Consolidado nacional validado</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Tipos de Vehículos</div><div class="flex flex-wrap gap-1.5 mt-2 text-[10px]"><span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Automóviles</span><span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Camionetas</span><span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Motocicletas</span><span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Vehículos de carga</span><span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Otros</span></div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Registros Detallados</div><div class="text-2xl font-extrabold font-mono-tech text-cyan-300 mt-1" x-text="fmt(analytics?.seizuresByCategory?.vehicles?.event_total || 0, 'decimal1') + ' unidades'"></div><div class="text-[10px] text-slate-500 mt-1" x-text="(analytics?.seizuresByCategory?.vehicles?.event_count || 0) + ' eventos trazables'"></div></div>
              </div>
            </template>
            <template x-if="seizureTab === 'hidrocarburos'">
              <div class="contents">
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Hidrocarburos Asegurados</div><div class="text-2xl font-extrabold font-mono-tech text-orange-300 mt-1" x-text="fmt(analytics?.kpis?.fuel_liters_seized) + ' litros'"></div><div class="text-[10px] text-slate-500 mt-1">Consolidado nacional validado</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Tipos de Combustible</div><div class="flex flex-wrap gap-1.5 mt-2 text-[10px]"><span class="px-2 py-0.5 rounded bg-orange-500/15 text-orange-300">Gasolina</span><span class="px-2 py-0.5 rounded bg-orange-500/15 text-orange-300">Diésel</span><span class="px-2 py-0.5 rounded bg-orange-500/15 text-orange-300">Gas LP</span><span class="px-2 py-0.5 rounded bg-orange-500/15 text-orange-300">Otros</span></div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Registros Detallados</div><div class="text-2xl font-extrabold font-mono-tech text-cyan-300 mt-1" x-text="fmt(analytics?.seizuresByCategory?.fuel?.event_total || 0, 'decimal1') + ' litros'"></div><div class="text-[10px] text-slate-500 mt-1" x-text="(analytics?.seizuresByCategory?.fuel?.event_count || 0) + ' eventos trazables'"></div></div>
              </div>
            </template>
            <template x-if="seizureTab === 'otros'">
              <div class="contents">
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Inmuebles Asegurados</div><div class="text-2xl font-extrabold font-mono-tech text-teal-300 mt-1" x-text="fmt(analytics?.kpis?.property_seizures) + ' inmuebles'"></div><div class="text-[10px] text-slate-500 mt-1">Consolidado nacional validado</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Dinero Asegurado (Eventos)</div><div class="text-2xl font-extrabold font-mono-tech text-emerald-300 mt-1" x-text="fmt(analytics?.seizuresByCategory?.cash?.event_total || 0, 'currency')"></div><div class="text-[10px] text-slate-500 mt-1">Unidad monetaria MXN separada</div></div>
                <div class="intel-panel p-4"><div class="text-[11px] text-slate-400 uppercase">Otros Bienes Soportados</div><div class="flex flex-wrap gap-1.5 mt-2 text-[10px]"><span class="px-2 py-0.5 rounded bg-teal-500/15 text-teal-300">Dinero (MXN)</span><span class="px-2 py-0.5 rounded bg-teal-500/15 text-teal-300">Inmuebles</span><span class="px-2 py-0.5 rounded bg-teal-500/15 text-teal-300">Maquinaria</span><span class="px-2 py-0.5 rounded bg-teal-500/15 text-teal-300">Mercancía</span><span class="px-2 py-0.5 rounded bg-teal-500/15 text-teal-300">Equipos de comunicación</span></div></div>
              </div>
            </template>
          </div>

          <!-- Gráficas de Decomisos -->
          <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Distribución Territorial (Top 10 Entidades)</h3>
              <div id="chart-seizures-states" class="w-full h-[300px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Evolución Temporal de Eventos con Aseguramiento</h3>
              <div id="chart-seizures-trends" class="w-full h-[300px]"></div>
            </div>
          </div>

          <!-- Tabla de aseguramientos de la categoría activa -->
          <div class="intel-panel p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-white">Detalle de Aseguramientos Registrados (<span x-text="seizureLedgerRows.length"></span> partidas)</h3>
              <input type="text" x-model="seizureSearch" placeholder="Filtrar por folio, entidad o bien..." class="intel-input text-xs px-3 py-1.5 w-64" />
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2 px-3">Folio</th><th class="py-2 px-3">Fecha</th><th class="py-2 px-3">Entidad</th>
                    <th class="py-2 px-3">Institución</th><th class="py-2 px-3">Categoría / Subtipo</th><th class="py-2 px-3 text-right">Cantidad</th><th class="py-2 px-3">Unidad</th><th class="py-2 px-3">Estatus</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="(r, idx) in seizureLedgerRows" :key="r.event_id + '-' + idx">
                    <tr class="hover:bg-cyan-500/5">
                      <td class="py-2 px-3 font-mono-tech text-cyan-300" x-text="r.event_id"></td>
                      <td class="py-2 px-3 font-mono-tech" x-text="r.date"></td>
                      <td class="py-2 px-3" x-text="r.state"></td>
                      <td class="py-2 px-3" x-text="r.institution"></td>
                      <td class="py-2 px-3 font-medium text-white" x-text="r.label"></td>
                      <td class="py-2 px-3 text-right font-mono-tech font-bold text-cyan-300" x-text="r.quantity"></td>
                      <td class="py-2 px-3"><span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 font-mono-tech text-[10px]" x-text="r.unit"></span></td>
                      <td class="py-2 px-3"><span class="px-2 py-0.5 rounded-full text-[10px]" :class="'status-' + r.status" x-text="statusLabel(r.status)"></span></td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 5: OPERATIVOS
        ==================================================================== -->
        <section x-show="activeModule === 'operations'" class="space-y-5 animate-panel">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i data-lucide="shield-alert" class="w-5 h-5 text-cyan-400"></i>
                Módulo de Operativos e Intervenciones
              </h2>
              <p class="text-xs text-slate-400">Consulta individual de operativos, instituciones participantes y resultados asociados</p>
            </div>
            <button @click="switchModule('capture')" class="px-3 py-1.5 rounded-lg bg-cyan-500/20 border border-cyan-400/40 text-cyan-300 text-xs font-semibold">
              + Registrar Operativo
            </button>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Tipos de Intervención</h3>
              <div id="chart-ops-types" class="w-full h-[260px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Distribución Geográfica (Top 10)</h3>
              <div id="chart-ops-geo" class="w-full h-[260px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Evolución Mensual</h3>
              <div id="chart-ops-monthly" class="w-full h-[260px]"></div>
            </div>
          </div>

          <!-- Tabla de Operativos -->
          <div class="intel-panel p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-white">Catálogo de Operativos Registrados (<span x-text="filteredOperationsEvents.length"></span>)</h3>
              <div class="flex flex-wrap gap-2">
                <input type="text" x-model="opsSearch" placeholder="Buscar folio, entidad, institución..." class="intel-input text-xs px-3 py-1.5 w-56" />
                <select x-model="opsFilterType" class="intel-select text-xs px-2.5 py-1.5">
                  <option value="">Todos los tipos</option>
                  <template x-for="t in dataset?.catalogs?.operation_types || []" :key="t"><option :value="t" x-text="t"></option></template>
                </select>
                <select x-model="opsFilterStatus" class="intel-select text-xs px-2.5 py-1.5">
                  <option value="">Todos los estatus</option>
                  <template x-for="s in dataset?.catalogs?.event_statuses || []" :key="s"><option :value="s" x-text="statusLabel(s)"></option></template>
                </select>
              </div>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2.5 px-3">Folio</th><th class="py-2.5 px-3">Fecha</th><th class="py-2.5 px-3">Entidad / Municipio</th>
                    <th class="py-2.5 px-3">Tipo de Intervención</th><th class="py-2.5 px-3">Institución Responsable</th>
                    <th class="py-2.5 px-3 text-right">Detenidos</th><th class="py-2.5 px-3">Estatus</th><th class="py-2.5 px-3 text-right">Acción</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="ev in filteredOperationsEvents" :key="ev.event_id">
                    <tr class="hover:bg-cyan-500/5">
                      <td class="py-2 px-3 font-mono-tech text-cyan-300 font-semibold" x-text="ev.event_id"></td>
                      <td class="py-2 px-3 font-mono-tech" x-text="ev.date"></td>
                      <td class="py-2 px-3"><span class="text-white" x-text="ev.state"></span> <span class="text-slate-500 block text-[10px]" x-text="ev.municipality"></span></td>
                      <td class="py-2 px-3" x-text="ev.operation_type"></td>
                      <td class="py-2 px-3">
                        <span x-text="ev.institution"></span>
                        <span x-show="(ev.participants || []).length > 1" class="ml-1 px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-300 text-[9.5px]" x-text="'+' + (ev.participants.length - 1) + ' coord.'"></span>
                      </td>
                      <td class="py-2 px-3 text-right font-mono-tech font-bold text-blue-300" x-text="ev.detentions"></td>
                      <td class="py-2 px-3"><span class="px-2 py-0.5 rounded-full text-[10px]" :class="'status-' + ev.status" x-text="statusLabel(ev.status)"></span></td>
                      <td class="py-2 px-3 text-right">
                        <button @click="selectedEventModal = ev" class="px-2.5 py-1 rounded bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 text-[11px] font-semibold">Consultar</button>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 6: RESULTADOS INSTITUCIONALES
        ==================================================================== -->
        <section x-show="activeModule === 'institutions'" class="space-y-5 animate-panel">
          <div>
            <h2 class="text-lg font-bold text-white flex items-center gap-2">
              <i data-lucide="landmark" class="w-5 h-5 text-blue-400"></i>
              Resultados Institucionales
            </h2>
            <p class="text-xs text-slate-400">Desempeño comparativo de las 8 instituciones federales, estatales y municipales</p>
          </div>

          <div class="p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-xs text-emerald-200 flex items-center gap-2.5">
            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-400 shrink-0"></i>
            <span><strong>Regla Anti-Duplicidad Interinstitucional:</strong> Los operativos conjuntos se contabilizan una sola vez en el total nacional (asignados a la institución responsable por <span class="font-mono-tech">event_id</span> único), registrando por separado las co-participaciones.</span>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-8 intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Comparativo Operativo por Institución</h3>
              <div id="chart-inst-main" class="w-full h-[330px]"></div>
            </div>
            <div class="xl:col-span-4 intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Participación en Operativos (%)</h3>
              <div id="chart-inst-share" class="w-full h-[330px]"></div>
            </div>
          </div>

          <!-- Tabla institucional -->
          <div class="intel-panel p-4">
            <h3 class="text-sm font-bold text-white mb-3">Matriz Consolidada por Institución</h3>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2.5 px-3">Institución</th>
                    <th class="py-2.5 px-3 text-right">Operativos (Responsable)</th>
                    <th class="py-2.5 px-3 text-right">Co-participaciones Conjuntas</th>
                    <th class="py-2.5 px-3 text-right">Personas Detenidas</th>
                    <th class="py-2.5 px-3 text-right">Eventos con Aseguramiento</th>
                    <th class="py-2.5 px-3 text-right">Detenciones / Operativo</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="ins in analytics?.institutions || []" :key="ins.institution">
                    <tr class="hover:bg-cyan-500/5">
                      <td class="py-2.5 px-3 font-semibold text-white" x-text="ins.institution"></td>
                      <td class="py-2.5 px-3 text-right font-mono-tech text-cyan-300 font-bold" x-text="fmt(ins.operations)"></td>
                      <td class="py-2.5 px-3 text-right font-mono-tech text-slate-400" x-text="ins.participations_interinstitutional"></td>
                      <td class="py-2.5 px-3 text-right font-mono-tech text-blue-300 font-bold" x-text="fmt(ins.detentions)"></td>
                      <td class="py-2.5 px-3 text-right font-mono-tech text-emerald-300" x-text="fmt(ins.seizure_events)"></td>
                      <td class="py-2.5 px-3 text-right font-mono-tech text-slate-300" x-text="ins.operations ? (ins.detentions / ins.operations).toFixed(2) : '0.00'"></td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 7: ANÁLISIS ESTADÍSTICO AVANZADO
        ==================================================================== -->
        <section x-show="activeModule === 'analytics'" class="space-y-5 animate-panel">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i data-lucide="bar-chart-3" class="w-5 h-5 text-cyan-400"></i>
                Análisis Estadístico Multidimensional
              </h2>
              <p class="text-xs text-slate-400">Compare entidades, instituciones, categorías y series temporales en tiempo real</p>
            </div>
            <div class="flex items-center gap-2">
              <select x-model="analyticsMetric" @change="renderActiveModuleVisuals()" class="intel-select text-xs px-2.5 py-1.5">
                <template x-for="def in kpiDefs" :key="def.key"><option :value="def.key" x-text="'Ranking: ' + def.label"></option></template>
              </select>
              <button @click="analyticsChartType = analyticsChartType === 'area' ? 'line' : 'area'; renderActiveModuleVisuals()"
                      class="px-3 py-1.5 rounded-lg bg-navy-800 border border-cyan-500/30 text-cyan-300 text-xs">
                Serie: <span x-text="analyticsChartType === 'area' ? 'Área' : 'Línea'"></span>
              </button>
            </div>
          </div>

          <!-- Selector interactivo de entidades a comparar -->
          <div class="intel-panel p-4">
            <div class="text-xs font-bold text-slate-200 mb-2">Seleccione hasta 6 Entidades para Comparativo Directo (<span x-text="compareStateCodes.length"></span>/6):</div>
            <div class="flex flex-wrap gap-1.5">
              <template x-for="st in analytics?.states || []" :key="st.state_code">
                <button @click="toggleCompareState(st.state_code)"
                        class="px-2 py-1 rounded text-[11px] font-medium border transition"
                        :class="compareStateCodes.includes(st.state_code) ? 'bg-cyan-500/25 border-cyan-400 text-cyan-200' : 'bg-navy-950/70 border-slate-800 text-slate-400 hover:text-slate-200'">
                  <span x-text="st.state_code + ' · ' + st.state"></span>
                </button>
              </template>
            </div>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Comparativo Multivariable entre Entidades Seleccionadas</h3>
              <div id="chart-analytics-states" class="w-full h-[310px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Serie Temporal y Tendencia (<span x-text="currentPeriodLabel"></span>)</h3>
              <div id="chart-analytics-series" class="w-full h-[310px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Ranking Nacional por Indicador Seleccionado</h3>
              <div id="chart-analytics-rank" class="w-full h-[300px]"></div>
            </div>
            <div class="intel-panel p-4">
              <h3 class="text-sm font-bold text-white mb-2">Distribución Porcentual Institucional (Detenciones)</h3>
              <div id="chart-analytics-donut" class="w-full h-[300px]"></div>
            </div>
          </div>

          <!-- Tabla dinámica de entidades comparadas -->
          <div class="intel-panel p-4">
            <h3 class="text-sm font-bold text-white mb-3">Tabla Dinámica Comparativa (Entidades Seleccionadas)</h3>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2 px-3">Entidad</th><th class="py-2 px-3 text-right">Operativos</th><th class="py-2 px-3 text-right">Detenciones</th>
                    <th class="py-2 px-3 text-right">Armas (pzas)</th><th class="py-2 px-3 text-right">Vehículos</th>
                    <th class="py-2 px-3 text-right">Drogas (kg)</th><th class="py-2 px-3 text-right">Hidrocarburos (L)</th>
                    <th class="py-2 px-3 text-right">Inmuebles</th><th class="py-2 px-3 text-right">Rescatadas</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="st in (analytics?.states || []).filter(s => compareStateCodes.includes(s.state_code))" :key="st.state_code">
                    <tr class="hover:bg-cyan-500/5">
                      <td class="py-2 px-3 font-semibold text-white" x-text="st.state + ' (' + st.state_code + ')'"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-cyan-300" x-text="fmt(st.operations)"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-blue-300" x-text="fmt(st.detentions)"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-red-300" x-text="fmt(st.firearms_seized)"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-amber-300" x-text="fmt(st.vehicles_seized)"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-purple-300" x-text="fmt(st.narcotics_kg, 'decimal1')"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-orange-300" x-text="fmt(st.fuel_liters_seized)"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-teal-300" x-text="fmt(st.property_seizures)"></td>
                      <td class="py-2 px-3 text-right font-mono-tech text-emerald-300" x-text="fmt(st.rescued_people)"></td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 8: REGISTRO DE INFORMACIÓN / CAPTURA Y VALIDACIÓN
        ==================================================================== -->
        <section x-show="activeModule === 'capture'" class="space-y-5 animate-panel">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i data-lucide="file-plus-2" class="w-5 h-5 text-emerald-400"></i>
                Registro de Información y Flujo de Validación
              </h2>
              <p class="text-xs text-slate-400">Capture nuevos operativos con múltiples detenidos y aseguramientos. Al aprobar/publicar, los indicadores nacionales y el mapa se actualizan de inmediato.</p>
            </div>
            <button x-show="editingEventId" @click="resetCaptureForm()" class="px-3 py-1.5 rounded bg-slate-800 text-slate-300 text-xs">Cancelar edición</button>
          </div>

          <div x-show="captureErrors.length > 0" class="p-3 rounded-lg bg-red-500/15 border border-red-500/40 text-xs text-red-200">
            <ul class="list-disc pl-5 space-y-1">
              <template x-for="err in captureErrors" :key="err"><li x-text="err"></li></template>
            </ul>
          </div>

          <!-- Formulario de Captura -->
          <div x-show="captureForm" class="intel-panel p-5 space-y-5">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
              <h3 class="text-sm font-bold text-cyan-300" x-text="editingEventId ? 'Editando Registro: ' + editingEventId : 'Nuevo Registro de Operativo (DEMO)'"></h3>
              <span class="demo-pill px-2.5 py-0.5 rounded-full text-[10px] font-bold">REGISTRO DEMOSTRATIVO</span>
            </div>

            <!-- Datos generales -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 text-xs">
              <div>
                <label class="block text-slate-400 mb-1">Folio Único *</label>
                <input type="text" x-model="captureForm.event_id" :readonly="Boolean(editingEventId)" class="intel-input w-full px-3 py-2 font-mono-tech" />
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Fecha del Evento *</label>
                <input type="date" x-model="captureForm.date" class="intel-input w-full px-3 py-2 font-mono-tech" />
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Entidad Federativa *</label>
                <select x-model="captureForm.state_code" class="intel-select w-full px-3 py-2">
                  <template x-for="st in dataset?.states || []" :key="st.state_code"><option :value="st.state_code" x-text="st.state + ' (' + st.state_code + ')'"></option></template>
                </select>
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Municipio *</label>
                <input type="text" x-model="captureForm.municipality" class="intel-input w-full px-3 py-2" />
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Institución Responsable *</label>
                <select x-model="captureForm.institution" @change="if(!captureForm.participants.includes(captureForm.institution)) captureForm.participants.push(captureForm.institution)" class="intel-select w-full px-3 py-2">
                  <template x-for="ins in dataset?.catalogs?.institutions || []" :key="ins"><option :value="ins" x-text="ins"></option></template>
                </select>
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Tipo de Operativo *</label>
                <select x-model="captureForm.operation_type" class="intel-select w-full px-3 py-2">
                  <template x-for="op in dataset?.catalogs?.operation_types || []" :key="op"><option :value="op" x-text="op"></option></template>
                </select>
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Personas Rescatadas</label>
                <input type="number" min="0" x-model.number="captureForm.rescued_people" class="intel-input w-full px-3 py-2 font-mono-tech" />
              </div>
              <div>
                <label class="block text-slate-400 mb-1">Fuente de Información</label>
                <input type="text" x-model="captureForm.source" class="intel-input w-full px-3 py-2" />
              </div>
            </div>

            <!-- Instituciones participantes (multi-selección) -->
            <div class="text-xs">
              <label class="block text-slate-400 mb-1.5">Instituciones Participantes (Operativo Interinstitucional — sin doble contabilización):</label>
              <div class="flex flex-wrap gap-2">
                <template x-for="ins in dataset?.catalogs?.institutions || []" :key="ins">
                  <button type="button" @click="toggleParticipant(ins)"
                          class="px-2.5 py-1 rounded border text-[11px] transition"
                          :class="captureForm.participants.includes(ins) ? 'bg-blue-500/20 border-blue-400 text-blue-200' : 'bg-navy-950 border-slate-800 text-slate-400'">
                    <span x-text="ins"></span>
                  </button>
                </template>
              </div>
            </div>

            <!-- Múltiples Personas Detenidas -->
            <div class="p-4 rounded-lg bg-navy-950/70 border border-slate-800 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold text-blue-300">
                  Personas Detenidas (<span x-text="captureForm.detentions"></span> total · <span class="text-amber-300" x-text="captureForm.priority_targets"></span> objetivos prioritarios)
                </div>
                <button type="button" @click="addDetaineeRow()" class="px-2.5 py-1 rounded bg-blue-600/25 border border-blue-400/40 text-blue-200 text-[11px] font-semibold">
                  + Agregar detenido
                </button>
              </div>
              <div class="space-y-2">
                <template x-for="(det, dIdx) in captureForm.detainees_list" :key="dIdx">
                  <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center text-xs">
                    <input type="text" x-model="det.alias" placeholder="Clave / Identificador DEMO" class="intel-input md:col-span-3 px-2.5 py-1.5 font-mono-tech" />
                    <input type="text" x-model="det.procedural_note" class="intel-input md:col-span-5 px-2.5 py-1.5" />
                    <label class="md:col-span-3 flex items-center gap-2 text-amber-300 cursor-pointer">
                      <input type="checkbox" x-model="det.is_priority" @change="syncDetaineeCounts()" class="rounded" />
                      Objetivo prioritario
                    </label>
                    <button type="button" @click="removeDetaineeRow(dIdx)" class="md:col-span-1 text-red-400 hover:text-red-300 text-right">Quitar</button>
                  </div>
                </template>
              </div>
            </div>

            <!-- Múltiples Aseguramientos -->
            <div class="p-4 rounded-lg bg-navy-950/70 border border-slate-800 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold text-purple-300">Bienes y Sustancias Aseguradas (Unidades estrictamente validadas)</div>
                <button type="button" @click="addSeizureRow()" class="px-2.5 py-1 rounded bg-purple-600/25 border border-purple-400/40 text-purple-200 text-[11px] font-semibold">
                  + Agregar aseguramiento
                </button>
              </div>
              <div class="space-y-2">
                <template x-for="(sz, sIdx) in captureForm.seizures" :key="sIdx">
                  <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center text-xs">
                    <select x-model="sz.category" @change="onSeizureCategoryChange(sz)" class="intel-select md:col-span-3 px-2.5 py-1.5">
                      <template x-for="cat in dataset?.catalogs?.seizure_categories || []" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name"></option>
                      </template>
                    </select>
                    <select x-model="sz.subcategory" class="intel-select md:col-span-3 px-2.5 py-1.5">
                      <template x-for="sub in getSubtypesForCategory(sz.category)" :key="sub">
                        <option :value="sub" x-text="sub"></option>
                      </template>
                    </select>
                    <input type="number" step="0.1" min="0" x-model.number="sz.quantity" class="intel-input md:col-span-3 px-2.5 py-1.5 font-mono-tech" placeholder="Cantidad" />
                    <input type="text" x-model="sz.unit" readonly class="intel-input md:col-span-2 px-2.5 py-1.5 font-mono-tech text-cyan-300 bg-slate-900" />
                    <button type="button" @click="removeSeizureRow(sIdx)" class="md:col-span-1 text-red-400 hover:text-red-300 text-right">Quitar</button>
                  </div>
                </template>
              </div>
            </div>

            <!-- Observaciones -->
            <div class="text-xs">
              <label class="block text-slate-400 mb-1">Observaciones</label>
              <textarea x-model="captureForm.notes" rows="2" class="intel-input w-full px-3 py-2"></textarea>
            </div>

            <!-- Botones de flujo de validación -->
            <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2 border-t border-slate-800">
              <button type="button" @click="submitCapture('borrador')" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-600 text-slate-200 text-xs font-semibold">
                Guardar Borrador
              </button>
              <button type="button" @click="submitCapture('pendiente_revision')" class="px-4 py-2 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 border border-amber-400/50 text-amber-200 text-xs font-semibold">
                Enviar a Validación
              </button>
              <button type="button" @click="submitCapture('publicado')" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg shadow-emerald-950/60">
                Aprobar y Publicar (Actualiza KPIs)
              </button>
            </div>
          </div>

          <!-- Cola de Validación y Gestión de Registros -->
          <div class="intel-panel p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-white">Bandeja de Validación, Aprobación y Edición</h3>
              <select x-model="captureQueueFilter" class="intel-select text-xs px-2.5 py-1">
                <option value="">Todos los estatus</option>
                <option value="pendiente_revision">Pendientes de revisión</option>
                <option value="borrador">Borradores</option>
                <option value="validado">Validados</option>
                <option value="publicado">Publicados</option>
                <option value="rechazado">Rechazados</option>
              </select>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[10px] uppercase text-slate-400 bg-navy-950/70 border-y border-slate-800">
                  <tr>
                    <th class="py-2 px-3">Folio</th><th class="py-2 px-3">Fecha</th><th class="py-2 px-3">Entidad</th>
                    <th class="py-2 px-3">Institución</th><th class="py-2 px-3 text-right">Detenidos</th><th class="py-2 px-3">Estatus</th><th class="py-2 px-3 text-right">Acciones de Flujo</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                  <template x-for="ev in (dataset?.events || []).filter(e => !captureQueueFilter || e.status === captureQueueFilter).slice(0, 20)" :key="ev.event_id">
                    <tr class="hover:bg-cyan-500/5">
                      <td class="py-2 px-3 font-mono-tech text-cyan-300" x-text="ev.event_id"></td>
                      <td class="py-2 px-3 font-mono-tech" x-text="ev.date"></td>
                      <td class="py-2 px-3" x-text="ev.state"></td>
                      <td class="py-2 px-3" x-text="ev.institution"></td>
                      <td class="py-2 px-3 text-right font-mono-tech font-bold" x-text="ev.detentions"></td>
                      <td class="py-2 px-3"><span class="px-2 py-0.5 rounded-full text-[10px]" :class="'status-' + ev.status" x-text="statusLabel(ev.status)"></span></td>
                      <td class="py-2 px-3 text-right space-x-1 whitespace-nowrap">
                        <button @click="changeEventStatus(ev.event_id, 'publicado')" class="px-2 py-1 rounded bg-emerald-500/20 hover:bg-emerald-500/35 text-emerald-300 text-[10px] font-semibold">Aprobar</button>
                        <button @click="changeEventStatus(ev.event_id, 'rechazado')" class="px-2 py-1 rounded bg-red-500/20 hover:bg-red-500/35 text-red-300 text-[10px] font-semibold">Rechazar</button>
                        <button @click="loadEventForEdit(ev)" class="px-2 py-1 rounded bg-cyan-500/20 hover:bg-cyan-500/35 text-cyan-300 text-[10px] font-semibold">Editar</button>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- ====================================================================
             MÓDULO 9: ADMINISTRACIÓN, IMPORTACIÓN Y EXPORTACIÓN
        ==================================================================== -->
        <section x-show="activeModule === 'admin'" class="space-y-5 animate-panel">
          <div>
            <h2 class="text-lg font-bold text-white flex items-center gap-2">
              <i data-lucide="settings-2" class="w-5 h-5 text-cyan-400"></i>
              Administración, Importación JSON y Exportación de Reportes
            </h2>
            <p class="text-xs text-slate-400">Carga y validación estructural de archivos JSON, detección de duplicados, generación de reportes y monitoreo de calidad de datos</p>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <!-- Importación JSON -->
            <div class="intel-panel p-5 space-y-4">
              <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i data-lucide="upload-cloud" class="w-4 h-4 text-cyan-400"></i>
                Importación de Archivo JSON con Detección de Duplicados
              </h3>
              <div class="flex items-center gap-4 text-xs">
                <label class="flex items-center gap-1.5 cursor-pointer">
                  <input type="radio" x-model="importMode" value="merge" /> Incorporar nuevos registros (Merge + Anti-duplicados)
                </label>
                <label class="flex items-center gap-1.5 cursor-pointer">
                  <input type="radio" x-model="importMode" value="replace" /> Reemplazar dataset completo
                </label>
              </div>
              <div class="border-2 border-dashed border-cyan-500/35 rounded-xl p-6 text-center bg-navy-950/60">
                <input type="file" accept=".json,application/json" @change="handleJsonUpload($event)" class="block mx-auto text-xs text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-cyan-500/20 file:text-cyan-300 hover:file:bg-cyan-500/30 cursor-pointer" />
                <p class="text-[11px] text-slate-400 mt-2">Seleccione <span class="font-mono-tech text-cyan-300">seguridad_mexico_demo.json</span> o un paquete compatible.</p>
              </div>

              <!-- Resultado de importación -->
              <div x-show="importReport" class="p-3 rounded-lg text-xs border"
                   :class="importReport?.ok ? 'bg-emerald-500/10 border-emerald-500/35 text-emerald-200' : 'bg-red-500/10 border-red-500/35 text-red-200'">
                <template x-if="importReport?.ok">
                  <div>
                    <div class="font-bold">Importación Exitosa (<span x-text="importReport.mode"></span>)</div>
                    <div class="mt-1">Registros incorporados: <strong x-text="importReport.added"></strong> · Duplicados omitidos: <strong x-text="importReport.duplicates.length"></strong> · Catálogos leídos: <strong x-text="importReport.catalogsLoaded"></strong></div>
                  </div>
                </template>
                <template x-if="importReport && !importReport.ok">
                  <div>
                    <div class="font-bold">Errores de Validación Estructural:</div>
                    <ul class="list-disc pl-4 mt-1"><template x-for="e in importReport.errors" :key="e"><li x-text="e"></li></template></ul>
                  </div>
                </template>
              </div>

              <div class="pt-2 border-t border-slate-800 flex items-center justify-between">
                <span class="text-[11px] text-slate-400">Restaurar estado inicial de demostración:</span>
                <button @click="restoreOriginalDemo()" class="px-3 py-1.5 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/40 text-amber-300 text-xs font-semibold">
                  Restaurar JSON DEMO Original
                </button>
              </div>
            </div>

            <!-- Exportaciones -->
            <div class="intel-panel p-5 space-y-4">
              <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4 text-emerald-400"></i>
                Exportación Ejecutiva (Excel, CSV, PDF y JSON)
              </h3>
              <p class="text-xs text-slate-400">Todas las exportaciones incluyen la etiqueta permanente de clasificación DEMO y respetan los filtros activos.</p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button @click="exportData('excel', 'states')" class="p-3 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/35 text-left transition">
                  <div class="text-xs font-bold text-emerald-300">Exportar Excel (.xls) — Entidades</div>
                  <div class="text-[10.5px] text-slate-400 mt-0.5">Matriz nacional de las 32 entidades</div>
                </button>
                <button @click="exportData('excel', 'events')" class="p-3 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/35 text-left transition">
                  <div class="text-xs font-bold text-emerald-300">Exportar Excel (.xls) — Operativos</div>
                  <div class="text-[10.5px] text-slate-400 mt-0.5">Listado detallado de eventos y decomisos</div>
                </button>
                <button @click="exportData('csv', 'states')" class="p-3 rounded-lg bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-500/35 text-left transition">
                  <div class="text-xs font-bold text-cyan-300">Exportar CSV — Entidades</div>
                  <div class="text-[10.5px] text-slate-400 mt-0.5">Formato UTF-8 con BOM compatible</div>
                </button>
                <button @click="exportData('csv', 'events')" class="p-3 rounded-lg bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-500/35 text-left transition">
                  <div class="text-xs font-bold text-cyan-300">Exportar CSV — Eventos</div>
                  <div class="text-[10.5px] text-slate-400 mt-0.5">Todos los registros filtrados</div>
                </button>
                <button @click="exportData('pdf')" class="p-3 rounded-lg bg-blue-600/25 hover:bg-blue-600/35 border border-blue-400/45 text-left transition sm:col-span-2">
                  <div class="text-xs font-bold text-blue-200">Generar Reporte Ejecutivo PDF</div>
                  <div class="text-[10.5px] text-slate-300 mt-0.5">Documento ejecutivo listo para impresión o guardado en PDF con KPIs, Top 10 estados e instituciones</div>
                </button>
                <button @click="exportData('json')" class="p-3 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-600 text-left transition sm:col-span-2">
                  <div class="text-xs font-bold text-slate-200">Descargar Respaldo JSON Completo</div>
                  <div class="text-[10.5px] text-slate-400 mt-0.5">Dataset activo incluyendo registros capturados en sesión</div>
                </button>
              </div>
            </div>
          </div>

          <!-- Monitor de Calidad de Datos y Reglas del JSON -->
          <div class="intel-panel p-5">
            <h3 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-400"></i>
              Auditoría de Calidad de Datos y Reglas de Validación Activas
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4 text-xs">
              <div class="p-3 rounded-lg bg-navy-950/70 border border-slate-800">
                <div class="text-slate-400">Entidades Cartografiadas</div>
                <div class="text-xl font-mono-tech font-bold text-emerald-400 mt-1" x-text="(analytics?.dataQuality?.statesMappedCount || 0) + ' / 32'"></div>
              </div>
              <div class="p-3 rounded-lg bg-navy-950/70 border border-slate-800">
                <div class="text-slate-400">Folios Duplicados</div>
                <div class="text-xl font-mono-tech font-bold text-emerald-400 mt-1" x-text="analytics?.dataQuality?.duplicateCount || 0"></div>
              </div>
              <div class="p-3 rounded-lg bg-navy-950/70 border border-slate-800">
                <div class="text-slate-400">Eventos Ejecutivos</div>
                <div class="text-xl font-mono-tech font-bold text-cyan-400 mt-1" x-text="analytics?.dataQuality?.executiveEventsCount || 0"></div>
              </div>
              <div class="p-3 rounded-lg bg-navy-950/70 border border-slate-800">
                <div class="text-slate-400">Excluidos (No Validados)</div>
                <div class="text-xl font-mono-tech font-bold text-amber-400 mt-1" x-text="analytics?.dataQuality?.excludedEventsCount || 0"></div>
              </div>
            </div>
            <ul class="space-y-1.5 text-xs text-slate-300">
              <template x-for="rule in analytics?.dataQuality?.rules || []" :key="rule">
                <li class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-emerald-400"></span> <span x-text="rule"></span></li>
              </template>
            </ul>
          </div>
        </section>

      </main>

      <!-- PIE DE PÁGINA INSTITUCIONAL -->
      <footer class="no-print border-t border-cyan-500/15 px-6 py-3 text-[11px] text-slate-500 flex flex-wrap items-center justify-between gap-2">
        <span>NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO · Prototipo Ejecutivo Funcional</span>
        <span class="text-amber-400/90 font-semibold">AVISO: TODOS LOS DATOS MOSTRADOS SON FICTICIOS (DEMO) Y NO CONSTITUYEN ESTADÍSTICAS OFICIALES.</span>
      </footer>
    </div>
  </div>

  <!-- ========================================================================
       MODAL DE DETALLE DE OPERATIVO / EVENTO
  ======================================================================== -->
  <div x-show="selectedEventModal" x-cloak @click.self="selectedEventModal = null"
       class="fixed inset-0 z-[9999] bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div x-show="selectedEventModal" class="intel-panel max-w-2xl w-full p-5 space-y-4 border-cyan-400/40 max-h-[90vh] overflow-y-auto">
      <div class="flex items-start justify-between border-b border-slate-800 pb-3">
        <div>
          <span class="text-[10px] uppercase tracking-widest text-amber-400 font-bold">Expediente de Operativo · DEMO</span>
          <h3 class="text-lg font-extrabold text-white font-mono-tech mt-0.5" x-text="selectedEventModal?.event_id"></h3>
        </div>
        <button @click="selectedEventModal = null" class="p-1.5 rounded bg-slate-800 text-slate-300 hover:text-white">✕</button>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
        <div class="p-2.5 rounded bg-navy-950/80"><span class="text-slate-400 block text-[10px]">Fecha</span><strong class="font-mono-tech text-white" x-text="selectedEventModal?.date"></strong></div>
        <div class="p-2.5 rounded bg-navy-950/80"><span class="text-slate-400 block text-[10px]">Entidad / Municipio</span><strong class="text-white" x-text="(selectedEventModal?.state || '') + ' — ' + (selectedEventModal?.municipality || '')"></strong></div>
        <div class="p-2.5 rounded bg-navy-950/80"><span class="text-slate-400 block text-[10px]">Estatus</span><span class="px-2 py-0.5 rounded-full text-[10px] inline-block mt-0.5" :class="'status-' + selectedEventModal?.status" x-text="statusLabel(selectedEventModal?.status)"></span></div>
        <div class="p-2.5 rounded bg-navy-950/80"><span class="text-slate-400 block text-[10px]">Institución Responsable</span><strong class="text-cyan-300" x-text="selectedEventModal?.institution"></strong></div>
        <div class="p-2.5 rounded bg-navy-950/80"><span class="text-slate-400 block text-[10px]">Tipo de Intervención</span><strong class="text-white" x-text="selectedEventModal?.operation_type"></strong></div>
        <div class="p-2.5 rounded bg-navy-950/80"><span class="text-slate-400 block text-[10px]">Detenidos / Priorit. / Rescat.</span><strong class="font-mono-tech text-blue-300" x-text="(selectedEventModal?.detentions || 0) + ' / ' + (selectedEventModal?.priority_targets || 0) + ' / ' + (selectedEventModal?.rescued_people || 0)"></strong></div>
      </div>

      <div class="text-xs">
        <div class="text-slate-400 font-semibold mb-1.5">Aseguramientos Asociados:</div>
        <div class="flex flex-wrap gap-2">
          <template x-for="(z, i) in selectedEventModal?.seizures || []" :key="i">
            <span class="px-2.5 py-1 rounded-lg bg-purple-500/15 border border-purple-500/35 text-purple-200 font-mono-tech" x-text="z.label + ': ' + z.quantity + ' ' + z.unit"></span>
          </template>
          <span x-show="!(selectedEventModal?.seizures || []).length" class="text-slate-500">Sin aseguramientos registrados.</span>
        </div>
      </div>

      <div class="text-xs bg-navy-950/70 p-3 rounded-lg border border-slate-800">
        <div class="text-slate-400 text-[10px] uppercase">Observaciones y Fuente</div>
        <p class="text-slate-200 mt-1" x-text="selectedEventModal?.notes"></p>
        <p class="text-slate-500 mt-1 text-[11px]" x-text="'Fuente: ' + (selectedEventModal?.source || '')"></p>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-800">
        <button @click="changeEventStatus(selectedEventModal.event_id, 'publicado'); selectedEventModal = null" class="px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold">Aprobar / Publicar</button>
        <button @click="loadEventForEdit(selectedEventModal); selectedEventModal = null" class="px-3 py-1.5 rounded bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/40 text-cyan-300 text-xs font-semibold">Editar Registro</button>
        <button @click="selectedEventModal = null" class="px-3 py-1.5 rounded bg-slate-800 text-slate-300 text-xs">Cerrar</button>
      </div>
    </div>
  </div>

</body>
</html>

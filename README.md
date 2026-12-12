# NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)

Prototipo funcional de la **Plataforma Nacional de Inteligencia y Estadística de Seguridad Pública de México**, desarrollado con arquitectura modular en **PHP, MySQL, HTML5, Tailwind CSS, JavaScript, Alpine.js, Apache ECharts, Leaflet, GeoJSON y Lucide Icons** (sin React).

> **AVISO IMPORTANTE:** Todos los datos, registros, cantidades y resultados de esta plataforma son **FICTICIOS PARA DEMOSTRACIÓN** (`seguridad_mexico_demo.json`, `is_real_data: false`). No representan estadísticas oficiales ni hechos reales.

---

## Módulos Incluidos

1. **Centro de Mando Ejecutivo:** 8 tarjetas KPI nacionales calculadas dinámicamente desde el JSON, sparklines, variaciones con base comparativa válida, mapa nacional embebido, ranking de entidades, comparativo institucional, evolución mensual y últimos eventos.
2. **Mapa Nacional Interactivo:** Cartografía vectorial GeoJSON real de las 32 entidades federativas (`assets/data/mexico_states.geojson`) con 8 capas seleccionables, escalas de color dinámicas, leyenda, tooltips al pasar el cursor, **popup persistente con los 8 indicadores al hacer clic**, zoom, selección estatal y panel de detalle con gráfica estatal vs promedio nacional.
3. **Detenciones:** Indicadores, gráficas territoriales/institucionales/mensuales/por tipo de operativo, tabla con búsqueda/filtros/ordenamiento y distinción explícita entre detenciones y etapas procesales.
4. **Decomisos y Aseguramientos:** 5 vistas especializadas (**Drogas**, **Armas**, **Vehículos**, **Hidrocarburos**, **Otros Bienes**) con respeto estricto a unidades de medida (nunca suma unidades incompatibles).
5. **Operativos:** Visualización de intervenciones, distribución geográfica y expediente modal de cada operativo.
6. **Resultados Institucionales:** Comparativo de las 8 instituciones con regla anti-duplicidad para operativos interinstitucionales.
7. **Análisis Estadístico:** Comparador multivariable de hasta 6 entidades simultáneas, series temporales, rankings y tabla dinámica.
8. **Registro de Información (Captura):** Formulario completo con múltiples detenidos, múltiples aseguramientos, co-participación institucional y flujo de validación (**Guardar borrador**, **Enviar a validación**, **Aprobar/Publicar**, **Rechazar**, **Editar**) con actualización inmediata de KPIs y mapa.
9. **Administración, Importación y Exportación:** Carga de JSON con validación estructural y detección de duplicados, restauración del dataset DEMO, exportación a **Excel (.xls)**, **CSV**, **JSON** y **Reporte Ejecutivo PDF**, y monitor de calidad de datos.

---

## Últimas Actualizaciones y Correcciones

- **Inicialización limpia en Alpine.js y Favicon SVG:** Se inicializó `captureForm` de forma síncrona en `assets/js/app.js` para eliminar errores de lectura sobre `null` durante el arranque, y se integró un favicon SVG institucional embebido (`data:image/svg+xml`) en `index.php` e `index.html`.
- **Popup persistente en el Mapa Nacional (`c77083e`):** Se corrigió la interacción de clic sobre entidades en `assets/js/map-engine.js` y `assets/js/app.js`. Ahora la selección estatal resalta el polígono en sitio mediante `highlightState()` sin destruir ni reconstruir la capa GeoJSON, manteniendo abierto el popup con los 8 indicadores estatales sincronizado con el panel lateral y la gráfica comparativa.
- **Corrección de traslape entre Mapa y Modales (`a04e788`):** Se aisló el contexto de apilamiento de Leaflet (`isolation: isolate; z-index: 1`) en `assets/css/intelligence.css` y se elevaron las capas de modales (`z-[9999]`), notificaciones toast (`z-[10000]`), menú lateral (`z-[1200]`) y encabezado fijo (`z-[1100]`) para evitar cualquier superposición al consultar eventos sobre vistas con mapa.
- **Documentación de despliegue:** Se añadió la guía práctica para GitHub y Render en `docs/GUIA_GITHUB_Y_RENDER.md`.

---

## Documentación Adicional

- [Análisis del JSON y Arquitectura Técnica](docs/ARQUITECTURA_Y_JSON.md)
- [Guía Práctica de GitHub y Despliegue en Render](docs/GUIA_GITHUB_Y_RENDER.md)

---

## Cómo Ejecutar y Desplegar

### Opción A — Despliegue en Render (`onrender.com`) como Static Site (Recomendada para Demo)
1. Conecta el repositorio `https://github.com/sarai1928/demo` en Render (**+ New → Static Site**).
2. Configura:
   - **Branch:** `main`
   - **Build Command:** *(vacío)*
   - **Publish Directory:** `.`
3. Haz clic en **Deploy Static Site**. Cada `git push` a `main` actualiza automáticamente el sitio en línea.

### Opción B — Entorno PHP + MySQL (XAMPP / Laragon / Apache / Nginx)
1. Copie la carpeta del proyecto en su directorio web (`htdocs/` o `www/`).
2. (Opcional) Importe `database/schema.sql` en MySQL 8+ y ajuste credenciales en `api/config.php` (o variables `NSIC_DB_*`). Si MySQL no está configurado, el API PHP opera automáticamente sobre `storage/demo_store.json`.
3. Abra `http://localhost/sistema_naval_informacion/index.php`.

### Opción C — Vista Previa Local Rápida sin PHP (Python / Live Server)
```powershell
python -m http.server 8080
```
Abra `http://localhost:8080/index.html` en su navegador. Todos los módulos, filtros, mapa GeoJSON, capturas, aprobaciones, importaciones y exportaciones funcionan en vivo con persistencia local DEMO.

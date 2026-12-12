# Análisis del Archivo JSON y Arquitectura de la Plataforma

**Plataforma:** NATIONAL SECURITY INTELLIGENCE CENTER — MÉXICO (DEMO)  
**Fuente de datos inicial:** `seguridad_mexico_demo.json`  
**Clasificación:** DATOS FICTICIOS PARA DEMOSTRACIÓN (`is_real_data: false`)

---

## 1. Estructura Documentada de `seguridad_mexico_demo.json`

El archivo `seguridad_mexico_demo.json` (59.8 KB, 2,061 líneas) contiene 8 nodos principales:

| Nodo | Tipo | Contenido |
| :--- | :--- | :--- |
| `metadata` | Objeto | Nombre del dataset, versión (`1.0.0`), fecha de generación (`2026-12-12`), clasificación (`DATOS FICTICIOS PARA DEMOSTRACIÓN`), bandera `is_real_data: false`, moneda (`MXN`), periodo (`2026-01-01` a `2026-12-12`) y aviso legal. |
| `catalogs` | Objeto | 8 instituciones, 6 estatus de flujo (`borrador`, `pendiente_revision`, `validado`, `rechazado`, `publicado`, `rectificado`), 5 tipos de operativo, 7 categorías de aseguramiento con su unidad oficial y 8 unidades permitidas. |
| `national_kpis` | Objeto | 8 indicadores nacionales consolidados: `operations` (2,226), `detentions` (1,712), `firearms_seized` (805), `vehicles_seized` (403), `narcotics_kg` (6,704.4), `fuel_liters_seized` (1,079,021), `property_seizures` (194), `rescued_people` (148). |
| `states` | Arreglo (32) | Las 32 entidades federativas vinculadas por clave ISO-3 (`state_code`: `AGU`..`ZAC`). La suma exacta de las 32 entidades coincide al 100% con `national_kpis`. |
| `monthly_trends` | Arreglo (12) | Serie mensual `2026-01` a `2026-12` con `operations`, `detentions` y `seizure_events`. |
| `institutions` | Arreglo (8) | Consolidado por institución con `operations`, `detentions` y `seizure_events`. |
| `events` | Arreglo (60) | Registros detallados `DEMO-2026-0001` a `DEMO-2026-0060` (20 `publicado`, 20 `validado`, 20 `pendiente_revision`) con municipio, institución, tipo de operativo, detenciones, objetivos prioritarios, personas rescatadas y arreglo `seizures` (categoría, etiqueta, cantidad, unidad). |
| `data_quality` | Objeto | 5 reglas de validación obligatorias y lineamientos de comportamiento DEMO. |

---

## 2. Reglas de Integridad y Fuente Única de Verdad

1. **Cálculo dinámico desde la fuente única:** Ningún KPI está escrito manualmente en el frontend. El motor `assets/js/data-engine.js` calcula los totales nacionales sumando directamente los registros de las 32 entidades más el delta de los nuevos eventos que alcancen estatus `validado` o `publicado`.
2. **Exclusión de no validados:** Los eventos en estatus `borrador`, `pendiente_revision` o `rechazado` se almacenan y muestran en las colas operativas/de validación, pero **no incrementan** los indicadores ejecutivos hasta ser aprobados o publicados.
3. **Unidades incompatibles:** Jamás se suman cantidades con unidades distintas (`kg`, `piezas`, `cartuchos`, `unidades`, `litros`, `MXN`, `inmuebles`).
4. **No duplicación interinstitucional:** Cada operativo posee un `event_id` único. Cuando participan múltiples instituciones, se atribuye a la institución responsable en el total nacional y se contabiliza su participación sin duplicar cifras globales.
5. **Distinción procesal:** El módulo de Detenciones distingue explícitamente *personas detenidas* de *puestas a disposición*, *vinculaciones a proceso* y *sentencias*.

---

## 3. Arquitectura Técnica Modular

```text
├── index.php                     # Punto de entrada PHP (entorno XAMPP/Laragon/Apache/Nginx)
├── index.html                    # Espejo compatible para vista previa estática inmediata
├── database/schema.sql           # Esquema relacional MySQL 8 (9 tablas + vista ejecutiva)
├── api/
│   ├── config.php                # Conexión PDO MySQL con respaldo automático a archivo JSON
│   ├── bootstrap.php             # Helpers HTTP, validación estructural y detección de duplicados
│   ├── dataset.php               # GET dataset, POST importación JSON, POST restauración
│   ├── events.php                # CRUD completo + transiciones de estatus de validación
│   └── export.php                # Exportación servidor CSV / Excel / JSON
└── assets/
    ├── data/mexico_states.geojson # Cartografía vectorial real de las 32 entidades (clave state_code)
    ├── css/intelligence.css       # Sistema de diseño Dark Intelligence + estilos de impresión PDF
    └── js/
        ├── data-engine.js         # Motor analítico, filtros, KPIs y sincronización API/LocalStorage
        ├── map-engine.js          # Mapa coroplético Leaflet + GeoJSON con 8 capas interactivas
        ├── charts-engine.js       # Gráficas Apache ECharts de nivel inteligencia
        ├── export-engine.js       # Exportación Excel, CSV, JSON y Reporte Ejecutivo PDF
        └── app.js                 # Controlador reactivo Alpine.js para los 9 módulos
```

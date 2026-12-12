# Guía Práctica: Cómo Usar GitHub y Desplegar en Render (`onrender.com`)

Esta guía te explica paso a paso cómo subir proyectos desde tu computadora (Windows) a **GitHub**, actualizar cambios de forma ordenada y conectarlos con **Render** para tener tu sitio o aplicación publicada en línea automáticamente.

---

## 1. Conceptos Clave (en 1 minuto)

| Herramienta | ¿Qué es y para qué sirve? |
| :--- | :--- |
| **Git** | Programa instalado en tu PC que guarda el historial de cambios de tus archivos (como "puntos de guardado"). |
| **GitHub** | Plataforma en la nube donde almacenas tus repositorios de Git y colaboras o conectas servidores. |
| **Render (`onrender.com`)** | Servicio de hosting en la nube que lee tu repositorio de GitHub y publica tu web o API automáticamente cada vez que haces `git push`. |

Flujo de trabajo diario:
```text
Editas archivos en tu PC  -->  git add  -->  git commit  -->  git push (GitHub)  -->  Render redespliega solo
```

---

## 2. Configuración Inicial de Git (solo una vez en tu PC)

Abre **PowerShell** o la terminal de VS Code y configura tu nombre y correo de GitHub:

```powershell
git config --global user.name "TuNombreDeUsuario"
git config --global user.email "tu_correo@ejemplo.com"
```

Verifica que quedó guardado:
```powershell
git config --list
```

---

## 3. Subir un Proyecto Nuevo a GitHub (Paso a Paso)

### Paso 1: Crear el repositorio en GitHub
1. Entra a [github.com/new](https://github.com/new).
2. Escribe el **Repository name** (ejemplo: `mi-proyecto`).
3. Elige **Public** o **Private**.
4. **NO** marques *Add a README* ni *.gitignore* si ya tienes archivos locales (así evitas conflictos iniciales).
5. Haz clic en **Create repository** y copia la URL (ej. `https://github.com/tu-usuario/mi-proyecto.git`).

### Paso 2: Crear un archivo `.gitignore` en tu carpeta
Antes de subir archivos, crea un archivo llamado `.gitignore` en la raíz de tu proyecto para **no subir archivos basura, contraseñas ni carpetas pesadas**:

```gitignore
# Archivos de entorno y contraseñas (NUNCA subir a GitHub)
.env

# Dependencias que se reinstalan en el servidor
node_modules/
vendor/

# Archivos del sistema operativo y editores
.DS_Store
Thumbs.db
.vscode/
*.log
```

### Paso 3: Inicializar, guardar y subir desde tu carpeta
Dentro de la carpeta de tu proyecto en PowerShell:

```powershell
# 1. Inicializa Git en la rama principal 'main'
git init -b main

# 2. Conecta tu carpeta con el repositorio de GitHub
git remote add origin https://github.com/tu-usuario/mi-proyecto.git

# 3. Prepara todos los archivos para guardarlos
git add .

# 4. Crea tu primer punto de guardado (commit)
git commit -m "feat: primera version del proyecto"

# 5. Sube los archivos a GitHub
git push -u origin main
```

> La primera vez que hagas `git push`, Windows abrirá una ventana de **Git Credential Manager** para que inicies sesión en GitHub con tu navegador. Después ya quedará recordado.

---

## 4. Flujo Diario: Cómo Subir Cambios Nuevos

Cada vez que modifiques código o agregues archivos en tu proyecto, solo necesitas 3 comandos:

```powershell
# Ver qué archivos cambiaron
git status

# 1. Agregar todos los cambios
git add .

# 2. Guardar con un mensaje claro de qué hiciste
git commit -m "fix: corregir menu movil"

# 3. Subir a GitHub
git push
```

### Buenos mensajes de commit (recomendado)
- `feat: agregar modulo de reportes` (nueva funcionalidad)
- `fix: corregir error en popup del mapa` (corrección de error)
- `style: mejorar colores y tipografia` (cambios visuales)
- `docs: actualizar README` (documentación)

### Si trabajaste desde otra PC o editaste directo en GitHub
Antes de empezar a editar, descarga los cambios más recientes:
```powershell
git pull origin main
```

---

## 5. Cómo Conectar tu Repositorio de GitHub a Render (`onrender.com`)

Render soporta varios tipos de servicios. Elige el adecuado según tu proyecto:

### Caso A: Sitio Estático (HTML, CSS, JS, JSON, Vite, React build, etc.)
*Gratis, muy rápido, HTTPS automático y sin tiempos de espera.*

1. Entra a [dashboard.render.com](https://dashboard.render.com).
2. Haz clic en **+ New** → **Static Site**.
3. Selecciona tu repositorio de GitHub (si no aparece, haz clic en *Configure GitHub App* para darle permiso).
4. Configura:
   - **Branch:** `main`
   - **Root Directory:** *(vacío, salvo que tu web esté dentro de una subcarpeta)*
   - **Build Command:**
     - Si es HTML/CSS/JS puro: *(déjalo vacío)*
     - Si es Vite/React/Vue: `npm install && npm run build`
   - **Publish Directory:**
     - Si es HTML/CSS/JS puro: `.`
     - Si es Vite: `dist`
     - Si es Create React App: `build`
5. Haz clic en **Deploy Static Site**.

### Caso B: Servidor Backend (Node.js, Python, PHP con Docker)
1. En Render haz clic en **+ New** → **Web Service**.
2. Selecciona tu repositorio de GitHub.
3. Configura según tecnología:
   - **Node.js:** Build `npm install` · Start `node server.js` (o `npm start`).
   - **Python (FastAPI/Flask):** Build `pip install -r requirements.txt` · Start `uvicorn main:app --host 0.0.0.0 --port $PORT`.
   - **PHP:** Render no trae PHP nativo, así que elige **Runtime: Docker** y agrega un archivo `Dockerfile` en la raíz de tu repo:
     ```dockerfile
     FROM php:8.2-apache
     RUN docker-php-ext-install pdo pdo_mysql
     COPY . /var/www/html/
     EXPOSE 80
     ```
4. Si tu app usa contraseñas, API keys o base de datos, agrégalas en la pestaña **Environment** de Render (nunca en el código).
5. Haz clic en **Create Web Service**.

### Despliegue Automático (Auto-Deploy)
Por defecto Render activa **Auto-Deploy: On Commit**. Eso significa que cada vez que ejecutes `git push` desde tu PC hacia `main`, Render detectará el cambio y actualizará tu página automáticamente en 30–60 segundos.

---

## 6. Errores Comunes y Cómo Resolverlos

| Error | Causa | Solución |
| :--- | :--- | :--- |
| `fatal: not a git repository` | Estás en una carpeta sin `.git` o en la carpeta equivocada. | Verifica con `pwd` que estás dentro de tu proyecto o ejecuta `git init -b main`. |
| `rejected - fetch first` al hacer `git push` | GitHub tiene cambios (ej. un README) que no tienes en tu PC. | Ejecuta `git pull --rebase origin main` y luego `git push`. |
| `Author identity unknown` | No has configurado tu nombre y correo en Git. | Ejecuta los dos comandos `git config --global ...` de la Sección 2. |
| Render muestra **404 Not Found** | Falta `index.html` en la raíz o `Publish Directory` está mal configurado. | Asegúrate de tener `index.html` en la carpeta indicada en *Publish Directory*. |
| Cambios no se ven en Render | Caché del navegador o despliegue todavía en curso. | Revisa la pestaña **Events/Logs** en Render y recarga con `Ctrl + Shift + R`. |

---

## 7. Checklist Rápido de Comandos Útiles

```powershell
git status                  # Ver archivos modificados
git log --oneline -n 5      # Ver los últimos 5 commits
git diff                    # Ver qué líneas cambiaste antes de hacer commit
git checkout -- archivo.js  # Deshacer cambios locales en un archivo
git remote -v               # Ver a qué repositorio de GitHub apunta tu carpeta
```

<div align="center">

  <img src="portada/img/logo.png" alt="Logo DobleM" width="160" />

  # Proyecto DobleM — Doble Agenda

  **Asignaturas:** Metodologías de Desarrollo Ágil (MDA) & Dirección y Gestión de Proyectos (DGP)  
  **Universidad de Granada (UGR)**

  [![LaTeX](https://img.shields.io/badge/Documentación-LaTeX-008080?style=for-the-badge&logo=LaTeX&logoColor=white)](https://www.latex-project.org/)
  [![PHP](https://img.shields.io/badge/Backend-PHP_/_Twig-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
  [![Docker](https://img.shields.io/badge/Entorno-Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://www.docker.com/)
  [![Jira](https://img.shields.io/badge/Gestión-Jira-0052CC?style=for-the-badge&logo=jira&logoColor=white)](https://www.atlassian.com/software/jira)
  [![Estado](https://img.shields.io/badge/Estado-Iteración_3_Cerrada-5FA777?style=for-the-badge)](#)

</div>

---

## 📌 Visión General del Proyecto

**DobleM** desarrolla **Doble Agenda**, una aplicación web colaborativa orientada a facilitar la organización diaria de alumnado con discapacidad intelectual o baja visión, así como la coordinación entre **estudiantes**, **familias**, **profesorado** y **administración**, siguiendo las pautas **WCAG 2.1 (nivel AA)** y **Lectura Fácil**.

---

## 👥 Equipo de Trabajo y Roles (Actualizado Iteración 3)

| Miembro | Asignatura | Rol actual (tras reorganización 10/12) |
| :--- | :---: | :--- |
| **Minerva Cebrián Marín** | MDA & DGP | **Catalogadora** · Back-End / Integración *(antes Gestora de Calidad)* |
| **Kirsten Gazy Manalo** | Solo DGP | **Gestora de Calidad** *(antes Front-End)* |
| **Cristina García Gázquez** | Solo DGP | **Gestora de Accesibilidad** · Front-End |
| **Ángela García Olmos** | MDA & DGP | **Moderadora** · Front-End |
| **Daniel Vega Jiménez** | MDA & DGP | **Presentador** · Back-End / Integración |
| **Jorge García Gámiz** | Solo MDA | **Catalogador** · Análisis y descomposición de HUs |

> 🔄 *Nota:* El rol de **Coordinador** es rotatorio según la fase del proyecto. Los cambios de rol de la Iteración 3 se formalizaron en el *Acta Extraordinaria N.º 001 (10/12/2026)*.

---

## Funcionalidades Principales

La aplicación **Doble Agenda** permite la gestión coordinada de rutinas y actividades entre cuatro perfiles de usuario:

- **Estudiante**
  - Visualización de agenda diaria y consulta detallada de actividades.
  - Creación de actividades personales.
  - Interfaz adaptada a **Lectura Fácil** y soporte para pictogramas.
- **Familia**
  - Creación y programación de actividades para los estudiantes a cargo.
  - Personalización de preferencias de visualización (formato visual, vista semanal, gestión del tiempo y paleta de color).
- **Profesorado**
  - Creación, asignación y seguimiento de actividades para el alumnado.
  - Consulta de participantes inscritos en cada actividad.
  - Configuración de preferencias individuales del estudiante.
- **Administración**
  - Gestión de usuarios, grupos y asociaciones entre estudiantes y responsables.

### Accesibilidad y Estándares
- Diseño conforme a las pautas **WCAG 2.1 (nivel AA)** y criterios de **Lectura Fácil**.
- Soporte para paletas de color personalizables y controles de alto contraste.
- Validación de interfaces mediante herramientas automatizadas (**WAVE**, puntuación AIM 10/10 sin errores críticos).

---

## 🎨 Guía de Estilo y Paleta de Colores (LaTeX)

Para garantizar la coherencia visual en todas las memorias oficiales, se ha definido una paleta institucional en `portada/portada.tex`:

| Muestra | Nombre en LaTeX | Código HEX | Uso en Documentación |
| :---: | :--- | :--- | :--- |
| 🟩 | `verdeApagado` | `#A4BEA7` | Destacados y acentos primarios |
| 🟦 | `azulPastelApagado` | `#ABBBCB` | Cabeceras de tablas y secciones |
| 🩵 | `azulclaro` | `#D1DBE4` | Fondos de bloques e indicadores |

---

## 📁 Arquitectura del Repositorio

```mermaid
graph TD
    ROOT[Doble-M] --> APP[📁 app/]
    ROOT --> PORT[📁 portada/]
    ROOT --> README[📄 README.md]

    %% Aplicación web (Docker + PHP/Twig)
    APP --> DC[docker-compose.yml]
    APP --> CFG[📁 config/]
    APP --> WWW[📁 www/]

    WWW --> API[📁 api/ — Endpoints PHP]
    WWW --> PAGES[📁 pages/ — Controladores]
    WWW --> TPL[📁 templates/ — Vistas Twig]
    WWW --> SRV[📁 services/ — BD y sesión]
    WWW --> UTILS[📁 utils/ — Funciones]
    WWW --> JS[📁 js/]
    WWW --> CSS[📁 css/]
    WWW --> BDB[📁 BDbackup/ — SQL y seed]
    WWW --> IDX[index.php]

    %% Documentación en LaTeX
    PORT --> TEX[portada.tex]
    PORT --> PDF[📄 portada.pdf]
    PORT --> CAP[📁 cap/]
    PORT --> IMG[📁 img/]

    CAP --> DGP[📁 dgp/]
    CAP --> MDA[📁 mda/]

    DGP --> DGP_0[primerosdocumentos/]
    DGP --> DGP_1[primeraiteracion/]
    DGP --> DGP_2[segundaiteracion/]
    DGP --> DGP_3[terceraiteracion/]

    MDA --> MDA_0[primeros documentos/]
    MDA --> MDA_1[primeraiteracion/]
    MDA --> MDA_2[segundaiteracion/]
    MDA --> MDA_3[terceraiteracion/]

    IMG --> IMG_0[primerosdocumentos/]
    IMG --> IMG_1[primeraiteracion/]
    IMG --> IMG_2[segundaiteracion/]
    IMG --> IMG_3[terceraiteracion/]

    %% Estilos institucionales
    style ROOT fill:#A4BEA7,stroke:#333,stroke-width:2px,color:#000
    style APP fill:#ABBBCB,stroke:#333,stroke-width:1px,color:#000
    style PORT fill:#ABBBCB,stroke:#333,stroke-width:1px,color:#000
    style PDF fill:#E57373,stroke:#333,stroke-width:1px,color:#fff
    style WWW fill:#d1dbe4,stroke:#333,stroke-width:1px,color:#000
    style CAP fill:#d1dbe4,stroke:#333,stroke-width:1px,color:#000
    style IMG fill:#d1dbe4,stroke:#333,stroke-width:1px,color:#000
```

---

## 🛠️ Puesta en marcha (Docker)

1. Entra en la carpeta de la aplicación y levanta los contenedores:
   ```bash
   cd app
   docker compose up -d
   ```
2. Para cargar los datos de ejemplo en la base de datos, importa `app/www/BDbackup/agenda.sql` o ejecuta `app/www/BDbackup/run_seed.sh`.
3. Accede a la aplicación desde el navegador en `http://localhost` (según el puerto configurado en `app/.env` y `app/docker-compose.yml`).

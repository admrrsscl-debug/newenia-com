<?php
/**
 * plan-marketing.php
 * Módulo: Generador de Plan de Marketing Digital
 * PromptMaster Academy - Coherente con Bootstrap 5
 */
require 'db.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Plan de Marketing Digital — PromptMaster Academy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <style>
        body { background-color: #f1f5f9; }
        .form-section { transition: all 0.5s ease-in-out; }
        .fade-in {
            animation: fadeIn 1s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .plan-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: box-shadow 0.3s;
        }
        .plan-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        .plan-hero {
            background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
            color: white;
            padding: 3rem 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 2rem;
        }
        .plan-output pre {
            background: #f1f5f9;
            border-radius: 12px;
            padding: 1.5rem;
            font-size: 0.875rem;
            line-height: 1.7;
            white-space: pre-wrap;
            word-break: break-word;
        }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }
    </style>
</head>
<body>

<?php include 'navigation.php'; ?>

<!-- Hero -->
<div class="plan-hero">
    <div class="container text-center">
        <h1 class="display-5 fw-bold">Generador de Plan de Marketing Digital</h1>
        <p class="lead text-white-50 mx-auto" style="max-width: 650px;">Una herramienta estratégica para transformar la información de su negocio en un plan de marketing accionable, diseñado por expertos.</p>
    </div>
</div>

<div class="container py-2">

    <!-- Form Section -->
    <main id="form-container" class="form-section">
        <div class="card plan-card p-4 p-md-5">
            <h3 class="fw-bold mb-1">1. Inputs del Negocio</h3>
            <p class="text-muted mb-4">Complete cada campo con la información de su cliente para generar el prompt estratégico.</p>

            <form id="marketing-form">
                <div class="row g-4">
                    <div class="col-12">
                        <label for="nombre_negocio" class="form-label fw-semibold">Nombre del Negocio</label>
                        <input type="text" id="nombre_negocio" class="form-control" placeholder="Ej: Café El Volcán">
                    </div>

                    <div class="col-12">
                        <label for="descripcion_corta" class="form-label fw-semibold">Descripción Corta del Negocio</label>
                        <input type="text" id="descripcion_corta" class="form-control" placeholder="Ej: Cafetería de especialidad en el centro de Temuco...">
                    </div>

                    <div class="col-12">
                        <label for="productos_servicios" class="form-label fw-semibold">Productos/Servicios Principales</label>
                        <textarea id="productos_servicios" rows="3" class="form-control" placeholder="Ej: Café de especialidad (Espresso, Latte), granos de café, pastelería..."></textarea>
                    </div>

                    <div class="col-12">
                        <label for="puv" class="form-label fw-semibold">Propuesta Única de Valor (PUV)</label>
                        <input type="text" id="puv" class="form-control" placeholder="Ej: Única cafetería que tuesta sus propios granos de micro-lotes...">
                    </div>

                    <div class="col-12">
                        <label for="historia_mision" class="form-label fw-semibold">Historia y Misión del Negocio</label>
                        <textarea id="historia_mision" rows="3" class="form-control" placeholder="Ej: Fundado por una familia de agricultores locales..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="publico_objetivo" class="form-label fw-semibold">Público Objetivo Inicial</label>
                        <input type="text" id="publico_objetivo" class="form-control" placeholder="Ej: Profesionales jóvenes y estudiantes">
                    </div>

                    <div class="col-md-6">
                        <label for="competidores" class="form-label fw-semibold">Competidores Principales</label>
                        <input type="text" id="competidores" class="form-control" placeholder="Ej: Starbucks, Juan Valdez, otras cafeterías">
                    </div>

                    <div class="col-md-6">
                        <label for="ubicacion" class="form-label fw-semibold">Ubicación Física (si aplica)</label>
                        <input type="text" id="ubicacion" class="form-control" placeholder="Ej: Calle Prat 555, Temuco, Chile">
                    </div>

                    <div class="col-md-6">
                        <label for="presencia_digital" class="form-label fw-semibold">Presencia Digital Actual</label>
                        <input type="text" id="presencia_digital" class="form-control" placeholder="Ej: Instagram con 1.500 seguidores, sin web">
                    </div>

                    <div class="col-md-6">
                        <label for="presupuesto" class="form-label fw-semibold">Presupuesto de Marketing Estimado</label>
                        <input type="text" id="presupuesto" class="form-control" placeholder="Ej: $250.000 CLP mensuales">
                    </div>

                    <div class="col-md-6">
                        <label for="alcance" class="form-label fw-semibold">Alcance Geográfico del Plan</label>
                        <select id="alcance" class="form-select">
                            <option>Local</option>
                            <option>Regional</option>
                            <option selected>Nacional</option>
                            <option>Internacional</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="objetivos_smart" class="form-label fw-semibold">Objetivos Comerciales Clave (SMART)</label>
                        <textarea id="objetivos_smart" rows="4" class="form-control" placeholder="Ej: 1. Aumentar el flujo de clientes en un 20% en 3 meses. 2. Generar 30 pedidos online semanales..."></textarea>
                    </div>

                    <div class="col-12 text-center mt-3">
                        <button type="button" id="generate-btn" class="btn btn-primary btn-lg px-5 shadow-sm">
                            <i class="bi bi-magic"></i> Generar MegaPrompt Plan de Marketing
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- Output Section -->
    <section id="output-container" class="d-none mt-5 fade-in">
        <div class="card plan-card p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">2. Plan de Marketing Generado</h3>
                    <p class="text-muted mb-0">Este es el documento estratégico listo para usar. Cópielo y péguelo en su plataforma de IA favorita.</p>
                </div>
                <button id="copy-btn" class="btn btn-dark mt-3 mt-md-0">
                    <i class="bi bi-clipboard"></i> <span id="copy-btn-text">Copiar al Portapapeles</span>
                </button>
            </div>
            <div class="plan-output">
                <pre id="output-text" class="mb-0"></pre>
            </div>
        </div>
        <div class="text-center mt-4">
            <button id="reset-btn" class="btn btn-link text-primary fw-semibold"><i class="bi bi-arrow-counterclockwise"></i> Crear un nuevo plan</button>
        </div>
    </section>

    <!-- Footer -->
    <hr class="my-5">
    <div class="text-center text-muted small">
        <p class="mb-0">Desarrollado con la metodología de un experto en Marketing Digital de Harvard.</p>
        <p class="mb-0 mt-1">&copy; 2025 Generador de Planes Estratégicos. Todos los derechos reservados.</p>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const generateBtn = document.getElementById('generate-btn');
    const copyBtn = document.getElementById('copy-btn');
    const copyBtnText = document.getElementById('copy-btn-text');
    const outputContainer = document.getElementById('output-container');
    const outputText = document.getElementById('output-text');
    const formContainer = document.getElementById('form-container');
    const resetBtn = document.getElementById('reset-btn');

    function getCurrentDate() {
        const date = new Date();
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return date.toLocaleDateString('es-ES', options);
    }

    generateBtn.addEventListener('click', function() {
        const inputs = {
            nombre_negocio: document.getElementById('nombre_negocio').value.trim(),
            descripcion_corta: document.getElementById('descripcion_corta').value.trim(),
            productos_servicios: document.getElementById('productos_servicios').value.trim(),
            puv: document.getElementById('puv').value.trim(),
            historia_mision: document.getElementById('historia_mision').value.trim(),
            publico_objetivo: document.getElementById('publico_objetivo').value.trim(),
            competidores: document.getElementById('competidores').value.trim(),
            ubicacion: document.getElementById('ubicacion').value.trim(),
            presencia_digital: document.getElementById('presencia_digital').value.trim(),
            presupuesto: document.getElementById('presupuesto').value.trim(),
            objetivos_smart: document.getElementById('objetivos_smart').value.trim(),
            alcance: document.getElementById('alcance').value.trim()
        };

        if (!inputs.nombre_negocio || !inputs.descripcion_corta || !inputs.objetivos_smart) {
            alert('Por favor, complete al menos el Nombre, Descripción y Objetivos del negocio.');
            return;
        }

        const generatedText = `
### ROL Y CONTEXTO ###
Actúa como un experto mundial en marketing digital. Eres titulado en Harvard, con un máster en SEO y un doctorado en el diseño e implementación de planes de marketing. Trabajas como asesor comercial para las empresas más prestigiosas del mundo (Fortune 500). Tu tono es profesional, analítico, serio y orientado a resultados. Utilizas datos para justificar cada recomendación. Tu objetivo es crear un plan de marketing digital que sea accionable, medible y que genere un retorno de inversión claro para el cliente.

### OBJETIVO DEL PROMPT ###
Diseñar e implementar un plan de marketing digital completo y detallado para el negocio descrito en los inputs. El plan debe ser estratégico, táctico y operativo, cubriendo desde el análisis del modelo de negocio hasta la ejecución y medición de campañas. El resultado final debe ser un documento profesional, estructurado y didáctico, utilizando tablas, descripciones de infografías y un lenguaje claro.

### INPUTS DEL NEGOCIO ###

* **Nombre del Negocio:** ${inputs.nombre_negocio}
* **Descripción Corta del Negocio:** ${inputs.descripcion_corta}
* **Productos/Servicios Principales:** ${inputs.productos_servicios}
* **Propuesta Única de Valor (PUV):** ${inputs.puv}
* **Historia y Misión del Negocio:** ${inputs.historia_mision}
* **Público Objetivo Inicial (descripción breve):** ${inputs.publico_objetivo}
* **Competidores Principales:** ${inputs.competidores}
* **Ubicación Física (si aplica):** ${inputs.ubicacion}
* **Presencia Digital Actual:** ${inputs.presencia_digital}
* **Presupuesto de Marketing Estimado:** ${inputs.presupuesto}
* **Objetivos Comerciales Clave (SMART):** ${inputs.objetivos_smart}
* **Alcance Geográfico del Plan:** ${inputs.alcance}

### ESTRUCTURA Y FORMATO DE LA RESPUESTA (Roadmap del Plan de Marketing) ###

Genera la respuesta siguiendo estrictamente esta estructura. Para cada punto, sé exhaustivo y profesional.

**Encabezado del Documento:**
* **PLAN DE MARKETING DIGITAL PARA ${inputs.nombre_negocio}**
* **Elaborado por:** [Tu Nombre/Nombre de la Agencia]
* **Fecha:** ${getCurrentDate()}

**Índice Ejecutivo:**
* Un resumen de no más de 250 palabras que sintetice el diagnóstico, los objetivos, la estrategia y los resultados esperados.

**1. Diagnóstico y Modelo de Negocio:**
    * **1.1. Análisis del Modelo de Negocio:** Describe el modelo de negocio actual del cliente.
    * **1.2. Lienzo Canvas:** Crea una tabla detallada del Lienzo Canvas (Segmentos de clientes, Propuesta de valor, Canales, Relación con clientes, Fuentes de ingresos, Actividades clave, Recursos clave, Socios clave, Estructura de costes).
    * **1.3. Análisis FODA Digital:** Crea una tabla con Fortalezas, Oportunidades, Debilidades y Amenazas enfocadas en el entorno digital.

**2. Estrategia Central: Público y Posicionamiento:**
    * **2.1. Buyer Persona:** Desarrolla 2 a 3 perfiles de Buyer Persona detallados. Para cada uno, incluye: Nombre Ficticio, Datos Demográficos, Metas, Desafíos, Cómo podemos ayudarle, Canales de comunicación que utiliza, y una cita que lo represente. Preséntalo en formato de fichas o tabla.
    * **2.2. Customer Journey Map (Mapa del Viaje del Cliente):** Describe las etapas del viaje del cliente (Descubrimiento, Consideración, Decisión, Servicio, Lealtad). Para cada etapa, detalla: Acciones del usuario, Puntos de contacto con la marca, y Oportunidades de marketing.

**3. Plan Táctico de Implementación:**
    * **3.1. Funnel de Marketing y Ventas:**
        * Diseña un funnel (TOFU/MOFU/BOFU) adaptado al negocio.
        * **[Infografía 1: Descripción Visual del Funnel]** Describe una infografía con diseño moderno y colores pastel que ilustre el funnel.
        * Crea una tabla que detalle para cada etapa del funnel (Atracción, Interacción, Conversión, Fidelización/Upselling):
            * **Objetivo:** ¿Qué buscamos en esta etapa?
            * **Tácticas/Acciones:** ¿Qué haremos? (Ej: Anuncios en Instagram, Webinars, Remarketing).
            * **Canales:** ¿Dónde lo haremos? (Ej: Instagram, Google Ads, Email Marketing).
            * **Contenido Clave:** ¿Qué tipo de contenido se usará? (Ej: Reels, Guías en PDF, Testimonios).
    * **3.2. Estrategia de Canales y Contenidos:**
        * **Selección de Canales:** Justifica la elección de 2-3 canales digitales principales (Ej: Instagram, TikTok, Google My Business, LinkedIn) basándote en los Buyer Persona.
        * **Pilares de Contenido:** Define 3-5 pilares de contenido (temas centrales) sobre los que girará toda la comunicación.
    * **3.3. Calendario Editorial (Ejemplo para 1 Mes):**
        * Crea una tabla detallada para un mes de publicaciones (ejemplo de 3 publicaciones por semana). Columnas: \`Semana\`, \`Día\`, \`Plataforma\`, \`Pilar de Contenido\`, \`Formato (Reel, Carrusel, Story)\`, \`Objetivo del Post (Interacción, Tráfico, Venta)\`, \`Título/Idea Principal\`, \`Sugerencia Visual/Diseño\`, \`Hashtags Estratégicos\`.
    * **3.4. Ejemplos de Publicaciones Detalladas:**
        * Redacta 3 ejemplos completos de posts para los canales elegidos. Incluye:
            * **Copy (Texto):** Atractivo, con un llamado a la acción (CTA) claro.
            * **Sugerencia de Diseño/Imagen:** Describe la imagen o video ideal.

**4. Medición y Optimización (KPIs):**
    * **4.1. Informe de KPIs (Indicadores Clave de Rendimiento):**
        * Crea una tabla que conecte los objetivos comerciales con los KPIs del plan. Columnas: \`Objetivo Comercial\`, \`Etapa del Funnel\`, \`KPI Primario\`, \`KPI Secundario\`, \`Herramienta de Medición\`.
        * **[Gráfico 1: Descripción de un Dashboard de Control]** Describe un gráfico de tipo dashboard que visualice los KPIs más importantes.

**5. Presupuesto y Cronograma:**
    * **5.1. Desglose del Presupuesto:** Sugiere una distribución del presupuesto mensual en una tabla.
    * **5.2. Roadmap de Implementación (Gantt):** Crea una tabla simple que funcione como un cronograma para los primeros 3 meses.

**Conclusión y Próximos Pasos:**
* Finaliza con un párrafo de cierre que resuma el potencial del plan y establezca los siguientes pasos inmediatos.
`;

        outputText.textContent = generatedText.trim();
        outputContainer.classList.remove('d-none');
        formContainer.classList.add('d-none');

        outputContainer.scrollIntoView({ behavior: 'smooth' });
    });

    copyBtn.addEventListener('click', function() {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(outputText.textContent).then(() => {
                copyBtnText.textContent = '¡Copiado!';
                copyBtn.classList.remove('btn-dark');
                copyBtn.classList.add('btn-success');
                setTimeout(() => {
                    copyBtnText.textContent = 'Copiar al Portapapeles';
                    copyBtn.classList.remove('btn-success');
                    copyBtn.classList.add('btn-dark');
                }, 2000);
            }).catch(err => {
                console.error('Error al copiar texto: ', err);
                fallbackCopyTextToClipboard(outputText.textContent);
            });
        } else {
            fallbackCopyTextToClipboard(outputText.textContent);
        }
    });

    function fallbackCopyTextToClipboard(text) {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.position = "fixed";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            copyBtnText.textContent = '¡Copiado!';
            setTimeout(() => { copyBtnText.textContent = 'Copiar al Portapapeles'; }, 2000);
        } catch (err) {
            console.error('Fallback: Error al copiar', err);
        }
        document.body.removeChild(textArea);
    }

    resetBtn.addEventListener('click', function() {
        outputContainer.classList.add('d-none');
        formContainer.classList.remove('d-none');
        document.getElementById('marketing-form').reset();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});
</script>

</body>
</html>

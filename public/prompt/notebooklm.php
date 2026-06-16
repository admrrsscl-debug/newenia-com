<?php
/**
 * notebooklm.php
 * Módulo: Prompts NotebookLM para perfiles directivos
 * PromptMaster Academy - Coherente con Bootstrap 5
 */
require 'db.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prompts NotebookLM — PromptMaster Academy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <style>
        /* ── Hero NotebookLM ── */
        .hero-notebooklm {
            background: linear-gradient(135deg, #042C53 0%, #0C447C 60%, #185FA5 100%);
            padding: 3rem 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        .hero-notebooklm::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        /* ── Tabs de secciones ── */
        .notebooklm-tabs {
            background: white;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 8px rgba(0,0,0,0.06);
        }
        .notebooklm-tab {
            border: none;
            background: none;
            padding: 12px 18px;
            font-size: 13px;
            font-weight: 500;
            color: #7A7A9A;
            cursor: pointer;
            white-space: nowrap;
            border-bottom: 2.5px solid transparent;
            transition: all 0.18s;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .notebooklm-tab:hover { color: #185FA5; }
        .notebooklm-tab.active {
            color: #185FA5;
            border-bottom-color: #185FA5;
        }
        .notebooklm-tab .dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: #B4B2A9;
            display: inline-block;
            margin-right: 6px;
            flex-shrink: 0;
        }
        .notebooklm-tab.active .dot { background: #378ADD; }

        /* ── Secciones (show/hide) ── */
        .notebooklm-section { display: none; }
        .notebooklm-section.active { display: block; }

        /* ── Prompt Card ── */
        .prompt-card-nb {
            border: 1px solid rgba(0,0,0,0.08);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 20px;
            transition: box-shadow 0.2s;
            background: white;
        }
        .prompt-card-nb:hover {
            box-shadow: 0 4px 20px rgba(24, 95, 165, 0.08);
        }
        .prompt-card-header-nb {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            cursor: pointer;
            user-select: none;
        }
        .prompt-icon-nb {
            width: 36px; height: 36px;
            border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .prompt-label-nb { flex: 1; min-width: 0; }
        .prompt-label-tag-nb {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .prompt-label-title-nb {
            font-size: 14px;
            font-weight: 500;
            color: #1A1A2E;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .prompt-chevron-nb {
            color: #7A7A9A;
            font-size: 18px;
            transition: transform 0.22s;
            flex-shrink: 0;
        }
        .prompt-card-nb.open .prompt-chevron-nb { transform: rotate(180deg); }
        .prompt-body-nb { display: none; padding: 0 20px 20px; }
        .prompt-card-nb.open .prompt-body-nb { display: block; }

        /* ── Context box ── */
        .context-box-nb {
            background: #E6F1FB;
            border: 1px solid #B5D4F4;
            border-radius: 10px;
            padding: 12px 16px;
            margin: 16px 0;
            font-size: 13px;
            color: #042C53;
            display: flex;
            gap: 10px;
            align-items: flex-start;
            line-height: 1.55;
        }
        .context-box-nb i { font-size: 16px; flex-shrink: 0; margin-top: 1px; color: #185FA5; }

        /* ── Prompt text block ── */
        .prompt-block-nb {
            background: #F8FAFF;
            border: 1px solid rgba(0,0,0,0.15);
            border-left: 3px solid #378ADD;
            border-radius: 10px;
            padding: 16px 18px;
            margin: 12px 0;
            position: relative;
        }
        .prompt-block-label-nb {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #888780;
            margin-bottom: 8px;
        }
        .prompt-text-nb {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.7;
            color: #1A1A2E;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .prompt-text-nb .var {
            background: #FAEEDA;
            color: #854F0B;
            border: 1px solid rgba(186,117,23,0.25);
            border-radius: 4px;
            padding: 0px 4px;
            font-weight: 500;
            font-style: normal;
        }
        .prompt-text-nb .note {
            color: #888780;
            font-style: italic;
        }

        /* ── Copy button ── */
        .copy-btn-nb {
            position: absolute;
            top: 12px;
            right: 12px;
            background: white;
            border: 1px solid rgba(0,0,0,0.15);
            border-radius: 6px;
            padding: 5px 11px;
            font-size: 12px;
            font-weight: 500;
            color: #5F5E5A;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            transition: all 0.15s;
        }
        .copy-btn-nb:hover {
            background: #E6F1FB;
            color: #185FA5;
            border-color: #B5D4F4;
        }
        .copy-btn-nb.copied {
            background: #EAF3DE;
            color: #3B6D11;
            border-color: rgba(99,153,34,0.3);
        }

        /* ── Tips grid ── */
        .tips-grid-nb {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 14px;
        }
        .tip-item-nb {
            background: #F8F9FA;
            border: 1px solid rgba(0,0,0,0.08);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 13px;
        }
        .tip-item-label-nb {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #888780;
            margin-bottom: 4px;
        }
        .tip-item-val-nb {
            color: #1A1A2E;
            font-weight: 500;
        }

        /* ── Callouts ── */
        .callout-nb {
            border-radius: 10px;
            padding: 13px 16px;
            font-size: 13px;
            line-height: 1.6;
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin: 14px 0;
        }
        .callout-nb i { font-size: 16px; flex-shrink: 0; margin-top: 2px; }
        .callout-nb.info { background: #E6F1FB; color: #042C53; border: 1px solid #B5D4F4; }
        .callout-nb.tip { background: #E1F5EE; color: #0F6E56; border: 1px solid #9FE1CB; }
        .callout-nb.warn { background: #FAEEDA; color: #854F0B; border: 1px solid rgba(186,117,23,0.2); }

        /* ── Color dots ── */
        .color-dots-nb {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 6px 0;
        }
        .color-dot-nb {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #5F5E5A;
        }
        .color-dot-swatch-nb {
            width: 14px; height: 14px; border-radius: 50%; border: 1px solid rgba(0,0,0,0.1);
            display: inline-block;
        }

        /* ── Divider ── */
        .sub-heading-nb {
            font-size: 13px;
            font-weight: 600;
            color: #5F5E5A;
            margin: 18px 0 8px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
        }

        /* ── Scroll reveal ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .notebooklm-section.active .prompt-card-nb {
            animation: fadeUp 0.3s ease both;
        }
        .notebooklm-section.active .prompt-card-nb:nth-child(2) { animation-delay: 0.05s; }
        .notebooklm-section.active .prompt-card-nb:nth-child(3) { animation-delay: 0.1s; }
        .notebooklm-section.active .prompt-card-nb:nth-child(4) { animation-delay: 0.15s; }

        @media (max-width: 640px) {
            .hero-notebooklm { padding: 2rem 1rem; }
            .notebooklm-tab { padding: 10px 13px; font-size: 12px; }
        }
    </style>
</head>
<body>

<?php include 'navigation.php'; ?>

<!-- HERO -->
<div class="hero-notebooklm">
    <div class="container position-relative text-center">
        <span class="badge bg-light text-primary mb-3" style="font-size:0.75rem;letter-spacing:0.12em;">IA Aplicada · Programa Directivo</span>
        <h1 class="display-5 fw-bold text-white">Prompts <span style="color:#85B7EB;">NotebookLM</span><br><span style="font-size:1.3rem;">para Elecnor Chile</span></h1>
        <p class="text-white-50 mx-auto mb-4" style="max-width:600px;font-size:1rem;">Biblioteca de prompts optimizados para perfiles directivos. Investigación, análisis y comunicación estratégica con IA.</p>
        <div class="d-flex justify-content-center gap-4 flex-wrap text-white-50 small">
            <span><i class="bi bi-pencil"></i> 8 prompts mejorados</span>
            <span><i class="bi bi-clock"></i> Nivel gerencial y directivo</span>
            <span><i class="bi bi-house-door"></i> Contexto Gerencial ELECNOR</span>
        </div>
    </div>
</div>

<!-- NAV TABS (sticky) -->
<div class="notebooklm-tabs">
    <div class="container d-flex overflow-auto" style="scrollbar-width:none;">
        <button class="notebooklm-tab active" onclick="showSection('investigacion', this)">
            <span class="dot"></span> Investigación
        </button>
        <button class="notebooklm-tab" onclick="showSection('fuentes', this)">
            <span class="dot"></span> Selección de Fuentes
        </button>
        <button class="notebooklm-tab" onclick="showSection('podcast', this)">
            <span class="dot"></span> Podcast
        </button>
        <button class="notebooklm-tab" onclick="showSection('infografia', this)">
            <span class="dot"></span> Infografía
        </button>
        <button class="notebooklm-tab" onclick="showSection('presentacion', this)">
            <span class="dot"></span> Presentación
        </button>
        <button class="notebooklm-tab" onclick="showSection('video', this)">
            <span class="dot"></span> Video
        </button>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container py-4">

    <!-- ══ SECCIÓN: INVESTIGACIÓN ══ -->
    <section class="notebooklm-section active" id="sec-investigacion">

        <div class="mb-4">
            <span class="badge bg-primary mb-1" style="font-size:0.65rem;letter-spacing:0.1em;">Prompt de base</span>
            <h3 class="fw-semibold" style="color:#1A1A2E;">Investigación profunda</h3>
            <p class="text-muted" style="max-width:680px;">Punto de partida para cargar fuentes de alta calidad en NotebookLM. Establece los criterios de rigor informativo adaptados al contexto del sector energético e infraestructuras.</p>
        </div>

        <div class="prompt-card-nb open">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#E6F1FB;">
                    <i class="bi bi-search text-primary"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#185FA5;">Prompt Principal</div>
                    <div class="prompt-label-title-nb">Investigación estratégica para directivos Elecnor</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="context-box-nb">
                    <i class="bi bi-info-circle"></i>
                    <div><strong>Contexto de uso:</strong> Carga este prompt antes de añadir fuentes al cuaderno. Define el estándar de calidad y el enfoque gerencial que mantendrá toda la sesión.</div>
                </div>

                <div class="prompt-block-nb" id="pb-invest">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-invest', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Actúa como asesor estratégico senior especializado en el sector energético e infraestructuras.

Investiga en profundidad el tema: <span class="var">[Tendencias y regulaciones emergentes en transmisión eléctrica de alta tensión en América Latina]</span>

<span class="note">— Adapta el tema según el área de negocio: Energía, ERNC, Telecomunicaciones, Infraestructura o Concesiones.</span>

FUENTES ADMITIDAS — prioriza en este orden:
① Organismos reguladores y gubernamentales (CNE, Coordinador Eléctrico Nacional, Ministerio de Energía Chile, CEPAL, BID)
② Publicaciones académicas revisadas por pares (journals de energía, ingeniería eléctrica, sostenibilidad)
③ Informes técnicos de organismos internacionales (IEA, IRENA, WEF, OCDE)
④ Documentación técnica y memorias anuales de empresas del sector (Elecnor, Celeo, Siemens Energy, ABB, Schneider Electric)
⑤ Análisis de consultoras especializadas de primer nivel (McKinsey, Deloitte, Wood Mackenzie, BloombergNEF)
⑥ Normativas y estándares técnicos aplicables (IEC, IEEE, NCh)

FUENTES EXCLUIDAS:
✗ Blogs personales sin respaldo institucional
✗ Artículos de opinión sin evidencia técnica
✗ Material de marketing comercial no técnico
✗ Foros y redes sociales
✗ Fuentes sin autoría identificable o sin fecha

ENFOQUE EJECUTIVO — estructura los hallazgos en:
• Contexto regulatorio y tendencias de mercado relevantes para Chile
• Implicancias estratégicas para una empresa de infraestructuras y concesiones
• Riesgos y oportunidades para la toma de decisiones a nivel directivo
• Brechas de información identificadas que requieren análisis adicional</div>
                </div>

                <div class="sub-heading-nb">Variantes temáticas sugeridas para Elecnor</div>
                <div class="tips-grid-nb">
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Energía & ERNC</div>
                        <div class="tip-item-val-nb">Mercado de almacenamiento energético en Chile: baterías, BESS y oportunidades de concesión</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Infraestructura</div>
                        <div class="tip-item-val-nb">Normativas de eficiencia energética en obras de gran escala en Chile 2024–2030</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Sostenibilidad</div>
                        <div class="tip-item-val-nb">Estándares ESG aplicados al sector de transmisión eléctrica en mercados emergentes</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Telecomunicaciones</div>
                        <div class="tip-item-val-nb">Convergencia entre infraestructura eléctrica y redes de fibra óptica: modelos de negocio</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ SECCIÓN: SELECCIÓN DE FUENTES ══ -->
    <section class="notebooklm-section" id="sec-fuentes">

        <div class="mb-4">
            <span class="badge bg-primary mb-1" style="font-size:0.65rem;letter-spacing:0.1em;">Prompts 01 · 02 · 03</span>
            <h3 class="fw-semibold" style="color:#1A1A2E;">Selección y análisis de fuentes</h3>
            <p class="text-muted" style="max-width:680px;">Tres prompts complementarios para evaluar la calidad, relevancia y perspectiva de las fuentes cargadas en el cuaderno. Diseñados para que un directivo pueda auditar la base informativa antes de tomar decisiones.</p>
        </div>

        <!-- P01 -->
        <div class="prompt-card-nb open">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#E1F5EE;">
                    <i class="bi bi-files text-success"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#0F6E56;">Prompt 01</div>
                    <div class="prompt-label-title-nb">Tabla de credibilidad y clasificación de fuentes</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb info">
                    <i class="bi bi-info-circle"></i>
                    <span><strong>Para qué sirve:</strong> Permite al equipo directivo saber con qué respaldo informativo cuenta antes de usar el cuaderno para decisiones estratégicas o presentaciones corporativas.</span>
                </div>
                <div class="prompt-block-nb" id="pb-f01">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-f01', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Analiza todas las fuentes cargadas en este cuaderno y genera una tabla estructurada con las siguientes columnas:

| Nombre de la fuente | Año de publicación | Autor/Institución | Credenciales del autor | Tipo de fuente | Nivel de rigor |

Clasificación para "Tipo de fuente":
• Fuente primaria (datos originales, normativas, estudios propios)
• Análisis secundario (revisión o síntesis de fuentes primarias)
• Informe técnico / corporativo
• Artículo de opinión especializada

Clasificación para "Nivel de rigor":
🟢 Alto — revisión por pares, organismo oficial, institución de primer nivel
🟡 Medio — análisis técnico de consultora reconocida, informe sectorial
🔴 Bajo — sin autoría clara, sin fecha, fuente opinativa

Al finalizar la tabla, indica:
→ Porcentaje de fuentes de rigor alto en el cuaderno
→ Alertas: si existe alguna fuente que no cumpla los estándares de una investigación ejecutiva
→ Recomendación sobre si la base documental es suficiente para una presentación ante el directorio</div>
                </div>
            </div>
        </div>

        <!-- P02 -->
        <div class="prompt-card-nb">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#EEEDFE;">
                    <i class="bi bi-bar-chart-fill text-purple" style="color:#534AB7;"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#534AB7;">Prompt 02</div>
                    <div class="prompt-label-title-nb">Mapa de autoridad: fuentes más citadas del cuaderno</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb tip">
                    <i class="bi bi-shield-check text-success"></i>
                    <span><strong>Para qué sirve:</strong> Identifica qué fuentes tienen mayor peso epistémico en el cuaderno. Útil para saber a qué documentos dar prioridad al tomar decisiones.</span>
                </div>
                <div class="prompt-block-nb" id="pb-f02">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-f02', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Analiza todas las fuentes de este cuaderno y determina cuáles son las más referenciadas o citadas por otras fuentes dentro del mismo conjunto documental.

Construye una tabla con las columnas:

| Nombre exacto de la fuente | Veces citada o referenciada | Temas para los que es referencia clave | Relevancia para Elecnor |

Columna "Relevancia para Elecnor" — clasifica según impacto potencial en las áreas de negocio de la empresa:
⚡ Alta — impacto directo en decisiones de transmisión, generación o concesiones
🔧 Media — útil para ingeniería, sostenibilidad o gestión de proyectos
📋 Baja — referencia general, sin impacto operativo inmediato

Después de la tabla, entrega:
→ Las 3 fuentes con mayor autoridad en el cuaderno y por qué
→ Si hay fuentes poco citadas que podrían eliminarse sin pérdida de valor informativo
→ Recomendación ejecutiva: ¿qué fuentes deberían leer primero los directivos con tiempo limitado?</div>
                </div>
            </div>
        </div>

        <!-- P03 -->
        <div class="prompt-card-nb">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#FAECE7;">
                    <i class="bi bi-eye text-danger"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#993C1D;">Prompt 03</div>
                    <div class="prompt-label-title-nb">Clasificación por perspectiva y sesgo potencial</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb warn">
                    <i class="bi bi-exclamation-triangle text-warning"></i>
                    <span><strong>Para qué sirve:</strong> Fundamental para directivos que deben presentar análisis equilibrados ante el directorio. Permite detectar si la base documental tiene sesgo sectorial, ideológico o comercial.</span>
                </div>
                <div class="prompt-block-nb" id="pb-f03">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-f03', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Clasifica todas las fuentes de este cuaderno según el punto de vista o perspectiva desde la que abordan el tema.

Genera una tabla con las columnas:

| Fuente | Perspectiva dominante | Posición respecto al tema | Sesgo potencial | Valor estratégico para Elecnor |

Categorías para "Perspectiva dominante":
• Regulatoria / Gubernamental
• Técnica / Ingenieril
• Económica / Financiera
• Ambiental / Sostenibilidad
• Industria / Corporativa
• Académica / Investigación

Categorías para "Posición respecto al tema":
→ Favorable a la expansión/inversión
→ Crítica o cautelosa
→ Neutral / descriptiva
→ Prospectiva / orientada al futuro

Al finalizar:
① Identifica si hay perspectivas importantes no representadas en el cuaderno (p. ej., visión de comunidades, perspectiva financiera, marco regulatorio chileno)
② Indica si el conjunto de fuentes es suficientemente plural para fundamentar una decisión estratégica equilibrada
③ Sugiere qué tipo de fuente adicional fortalecería el análisis para una presentación ante el directorio de Elecnor</div>
                </div>
            </div>
        </div>

    </section>

    <!-- ══ SECCIÓN: PODCAST ══ -->
    <section class="notebooklm-section" id="sec-podcast">

        <div class="mb-4">
            <span class="badge bg-primary mb-1" style="font-size:0.65rem;letter-spacing:0.1em;">Formato audio</span>
            <h3 class="fw-semibold" style="color:#1A1A2E;">Podcast ejecutivo</h3>
            <p class="text-muted" style="max-width:680px;">Genera un episodio de podcast a partir del cuaderno. Enfocado en la audiencia directiva de Elecnor: lenguaje técnico-estratégico, sin simplificaciones innecesarias.</p>
        </div>

        <div class="prompt-card-nb open">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#FAEEDA;">
                    <i class="bi bi-mic text-warning" style="color:#BA7517;"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#854F0B;">Prompt Podcast</div>
                    <div class="prompt-label-title-nb">Episodio de análisis estratégico para directivos</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb info">
                    <i class="bi bi-info-circle"></i>
                    <span><strong>Audiencia objetivo:</strong> Gerentes, directores y supervisores de Elecnor Chile. Personas con sólida formación técnica o de gestión que consumen contenido estratégico durante desplazamientos o entre reuniones.</span>
                </div>
                <div class="prompt-block-nb" id="pb-pod">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-pod', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Crea un episodio de podcast de análisis estratégico focalizado exclusivamente en: <span class="var">[El impacto de las nuevas concesiones de transmisión eléctrica en la rentabilidad y expansión de Elecnor en Chile]</span>

<span class="note">— Ajusta el foco según el área: operaciones, sostenibilidad, nuevas tecnologías, regulación, etc.</span>

PERFIL DEL OYENTE: Director, Gerente o Supervisor de Elecnor Chile.
Profesional con formación técnica o de gestión. Toma decisiones de alto impacto. Escucha en trayectos o entre reuniones. No necesita introducción básica al sector.

FORMATO DEL EPISODIO:
• Duración aproximada: 12–18 minutos
• Dos voces: Conductora senior (estrategia y negocio) + Especialista técnico (ingeniería o regulación)
• Tono: Riguroso, directo, con datos. Sin relleno ni explicaciones triviales.

ESTRUCTURA:
① APERTURA (90 seg): La pregunta estratégica central del episodio
② CONTEXTO SECTORIAL (3 min): Situación actual con datos y cifras de las fuentes
③ ANÁLISIS TÉCNICO-ESTRATÉGICO (6 min): Implicancias operativas, regulatorias y financieras
④ TENSIONES Y RIESGOS (3 min): Factores críticos que un directivo debe monitorear
⑤ CIERRE EJECUTIVO (90 seg): Una conclusión accionable y una pregunta para reflexión del oyente

ESTILO DE LENGUAJE:
✓ Usa terminología técnica del sector sin definirla (BESS, CAPEX, PPA, SIC, CNE, licitación, etc.)
✓ Cita datos y fuentes específicas del cuaderno
✓ Las intervenciones son concisas, densas en información
✗ Evita frases de relleno como "excelente pregunta", "eso es muy interesante"</div>
                </div>

                <div class="sub-heading-nb">Variantes de enfoque para Elecnor</div>
                <div class="tips-grid-nb">
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Para Gerencia General</div>
                        <div class="tip-item-val-nb">Posicionamiento competitivo de Elecnor frente a la expansión de renovables en Chile 2024–2030</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Para Gerencia Técnica</div>
                        <div class="tip-item-val-nb">Estado del arte en sistemas de protección y automatización de subestaciones AT/MT</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Para Gerencia Financiera</div>
                        <div class="tip-item-val-nb">Modelos de financiamiento para proyectos de transmisión: project finance y concesiones en Chile</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Para Sostenibilidad</div>
                        <div class="tip-item-val-nb">Obligaciones ESG emergentes para operadores de infraestructura eléctrica en Chile</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ SECCIÓN: INFOGRAFÍA ══ -->
    <section class="notebooklm-section" id="sec-infografia">

        <div class="mb-4">
            <span class="badge bg-primary mb-1" style="font-size:0.65rem;letter-spacing:0.1em;">Formato visual</span>
            <h3 class="fw-semibold" style="color:#1A1A2E;">Infografía ejecutiva</h3>
            <p class="text-muted" style="max-width:680px;">Genera infografías de alta calidad visual a partir de los datos del cuaderno. Orientadas a presentaciones ante el directorio o comunicaciones internas de alto nivel.</p>
        </div>

        <div class="prompt-card-nb open">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#E1F5EE;">
                    <i class="bi bi-columns-gap text-success"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#0F6E56;">Prompt Infografía</div>
                    <div class="prompt-label-title-nb">Infografía estratégica para comunicación directiva</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb tip">
                    <i class="bi bi-shield-check text-success"></i>
                    <span><strong>Uso recomendado:</strong> Ideal para sintetizar hallazgos del cuaderno en formato visual para presentaciones ante el directorio, informes ejecutivos o comunicaciones internas de liderazgo.</span>
                </div>
                <div class="prompt-block-nb" id="pb-info">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-info', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Diseña una infografía ejecutiva profesional que sintetice: <span class="var">[Panorama actual y proyecciones de las energías renovables no convencionales (ERNC) en el sistema eléctrico chileno]</span>

<span class="note">— Adapta el tema al área estratégica: transmisión, concesiones, eficiencia energética, regulación, etc.</span>

PROPÓSITO: Presentación ante el Directorio o Comité Ejecutivo de Elecnor Chile.

ESTRUCTURA DE CONTENIDO (6 bloques máximo):
① TÍTULO + DATO ANCLA — una cifra impactante y verificada que encuadre el tema
② CONTEXTO EN 3 PUNTOS — situación actual, tendencia y punto de inflexión
③ MAPA O DIAGRAMA — representación visual del sistema, proceso o cadena de valor
④ INDICADORES CLAVE — 4–6 KPIs o métricas relevantes para la gestión
⑤ OPORTUNIDADES vs. RIESGOS — tabla de dos columnas orientada a la toma de decisiones
⑥ IMPLICANCIA PARA ELECNOR — conclusión accionable de una línea

DISEÑO:
• Paleta: <span class="var">[Azul corporativo #185FA5, gris neutro #5F5E5A, blanco #FFFFFF]</span> con un color de acento para alertas (#D85A30 para riesgos, #1D9E75 para oportunidades)
• Tipografía limpia, sans-serif, jerarquía clara entre título, dato y cuerpo
• Estilo: corporativo de primer nivel, sin ornamentos decorativos innecesarios
• Formato horizontal (16:9) apto para proyección o PDF ejecutivo

REQUISITOS DE CONTENIDO:
✓ Todos los datos deben provenir de las fuentes del cuaderno (indica fuente al pie de cada dato)
✓ Máximo 80 palabras de texto en toda la infografía
✓ Cada bloque debe poder leerse en 10 segundos
✗ Sin decoración gratuita que no aporte información
✗ Sin jerga técnica sin definición contextual en el visual</div>
                </div>

                <div class="sub-heading-nb">Paleta corporativa de referencia</div>
                <div class="color-dots-nb">
                    <span class="color-dot-nb"><span class="color-dot-swatch-nb" style="background:#185FA5;"></span> Azul primario — datos y estructura</span>
                    <span class="color-dot-nb"><span class="color-dot-swatch-nb" style="background:#5F5E5A;"></span> Gris neutro — textos y fondos</span>
                    <span class="color-dot-nb"><span class="color-dot-swatch-nb" style="background:#1D9E75;"></span> Verde — oportunidades</span>
                    <span class="color-dot-nb"><span class="color-dot-swatch-nb" style="background:#D85A30;"></span> Coral — riesgos / alertas</span>
                    <span class="color-dot-nb"><span class="color-dot-swatch-nb" style="background:#FFFFFF; border:1px solid #D3D1C7;"></span> Blanco — fondo y contraste</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ SECCIÓN: PRESENTACIÓN ══ -->
    <section class="notebooklm-section" id="sec-presentacion">

        <div class="mb-4">
            <span class="badge bg-primary mb-1" style="font-size:0.65rem;letter-spacing:0.1em;">Formato slides</span>
            <h3 class="fw-semibold" style="color:#1A1A2E;">Presentación directiva</h3>
            <p class="text-muted" style="max-width:680px;">Estructura presentaciones estratégicas a partir del cuaderno. Diseñadas para audiencias directivas: información densa, visual y orientada a decisiones, no a lectura.</p>
        </div>

        <div class="prompt-card-nb open">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#EEEDFE;">
                    <i class="bi bi-easel" style="color:#534AB7;"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#534AB7;">Prompt Presentación</div>
                    <div class="prompt-label-title-nb">Deck ejecutivo para directorio o comité de gestión</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb info">
                    <i class="bi bi-info-circle"></i>
                    <span><strong>Audiencia:</strong> Directores, gerentes de área y comité ejecutivo de Elecnor Chile. Tomadores de decisión con tiempo limitado y alta demanda de síntesis estratégica.</span>
                </div>
                <div class="prompt-block-nb" id="pb-pres">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-pres', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Crea la estructura de una presentación ejecutiva focalizada en: <span class="var">[Estrategia de Elecnor Chile frente a la expansión del mercado de almacenamiento energético: oportunidades en BESS y nuevas concesiones]</span>

AUDIENCIA: <span class="var">[Directorio y comité ejecutivo de Elecnor Chile]</span>
<span class="note">— Adapta según audiencia: gerencia técnica, inversores, reguladores, equipos de proyectos, etc.</span>

PRINCIPIOS DE DISEÑO DEL DECK:
• Cada diapositiva tiene una sola idea central (regla de una idea por slide)
• El título de cada slide es la conclusión, no el tema (p. ej., "El BESS reduce LCOE un 18%" en lugar de "Almacenamiento energético")
• Máximo 40 palabras de texto por slide; el resto son datos, gráficos o esquemas
• Toda afirmación va respaldada por fuente del cuaderno

ESTRUCTURA (máximo 12 slides):
① PORTADA — Título + subtítulo estratégico + fecha
② CONTEXTO EJECUTIVO — 3 datos que justifican la relevancia del tema hoy
③ SITUACIÓN ACTUAL — Estado del mercado y posición de Elecnor
④ ANÁLISIS ESTRATÉGICO — Marco 2×2 o tabla comparativa de opciones
⑤–⑧ DESARROLLO — Slides de análisis técnico-estratégico (1 idea/slide)
⑨ RIESGOS CRÍTICOS — Tabla de riesgos con probabilidad e impacto
⑩ OPORTUNIDADES — Roadmap o matriz de priorización
⑪ RECOMENDACIÓN EJECUTIVA — Decisión propuesta con criterios de evaluación
⑫ PRÓXIMOS PASOS — Acciones concretas, responsables y plazos

Para cada slide indica:
[TÍTULO DEL SLIDE] → mensaje clave de la slide → tipo de visual recomendado (gráfico, tabla, esquema, dato destacado)</div>
                </div>

                <div class="sub-heading-nb">Tipos de slide según propósito</div>
                <div class="tips-grid-nb">
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Dato de impacto</div>
                        <div class="tip-item-val-nb">Número grande + contexto en una línea. Para abrir o cerrar secciones.</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Comparativa</div>
                        <div class="tip-item-val-nb">Tabla 2×2 o barras. Para comparar escenarios, alternativas o competidores.</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Proceso</div>
                        <div class="tip-item-val-nb">Diagrama de flujo horizontal. Para etapas de proyectos o secuencias de decisión.</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Mapa de riesgos</div>
                        <div class="tip-item-val-nb">Matriz probabilidad × impacto con codificación de color.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ SECCIÓN: VIDEO ══ -->
    <section class="notebooklm-section" id="sec-video">

        <div class="mb-4">
            <span class="badge bg-primary mb-1" style="font-size:0.65rem;letter-spacing:0.1em;">Formato audiovisual</span>
            <h3 class="fw-semibold" style="color:#1A1A2E;">Guion para video explicativo</h3>
            <p class="text-muted" style="max-width:680px;">Genera guiones para videos de divulgación técnica y comunicación estratégica. Diseñados para ser accesibles sin sacrificar rigor, con identidad visual clara de Elecnor.</p>
        </div>

        <div class="prompt-card-nb open">
            <div class="prompt-card-header-nb" onclick="toggleCard(this)">
                <div class="prompt-icon-nb" style="background:#E6F1FB;">
                    <i class="bi bi-camera-video text-primary"></i>
                </div>
                <div class="prompt-label-nb">
                    <div class="prompt-label-tag-nb" style="color:#185FA5;">Prompt Video</div>
                    <div class="prompt-label-title-nb">Video explicativo con identidad visual Elecnor</div>
                </div>
                <i class="bi bi-chevron-down prompt-chevron-nb"></i>
            </div>
            <div class="prompt-body-nb">
                <div class="callout-nb tip">
                    <i class="bi bi-shield-check text-success"></i>
                    <span><strong>Uso recomendado:</strong> Formación interna de mandos medios y técnicos, comunicación corporativa, onboarding de proyectos, o divulgación ante clientes y stakeholders.</span>
                </div>
                <div class="prompt-block-nb" id="pb-vid">
                    <div class="prompt-block-label-nb">Prompt optimizado</div>
                    <button class="copy-btn-nb" onclick="copyPrompt('pb-vid', this)">
                        <i class="bi bi-files"></i> Copiar
                    </button>
                    <div class="prompt-text-nb">Crea el guion completo de un video explicativo sobre: <span class="var">[¿Cómo funciona una subestación eléctrica de alta tensión? El corazón de los proyectos de Elecnor]</span>

<span class="note">— Adapta el tema: líneas de transmisión, energía solar, gestión de proyectos, sostenibilidad, etc.</span>

AUDIENCIA: <span class="var">[Mandos medios, técnicos senior y público no especializado interesado en el sector energético]</span>
DURACIÓN OBJETIVO: 3–5 minutos
TONO: Claro y accesible, sin tecnicismos innecesarios. Riguroso pero no académico.

IDENTIDAD VISUAL ELECNOR:
• Estilo: Profesional, moderno, limpio. Líneas simples con energía y dinamismo.
• Paleta: Azul corporativo (#185FA5) como color dominante + blanco (#FFFFFF) + gris neutro (#5F5E5A)
• Tipografía: Sans-serif, legible, moderna. Sin serifas ni fuentes decorativas.
• Animaciones: Lineales y funcionales. Diagramas que se construyen progresivamente.
• Sin efectos llamativos ni transiciones complejas. Elegancia técnica.

ESTRUCTURA DEL GUION:
Formatea cada segmento así:
⏱ [TIEMPO ESTIMADO]
🎙 NARRACIÓN: [texto del locutor]
🎬 VISUAL: [descripción de lo que se ve en pantalla]
📝 TEXTO EN PANTALLA: [rótulo o dato sobreimpuesto]

SECCIONES:
① GANCHO (0:00–0:20) — Pregunta o dato impactante que genera interés inmediato
② CONTEXTO (0:20–1:00) — Por qué este tema importa para Chile y para Elecnor
③ EXPLICACIÓN CORE (1:00–3:30) — El concepto en 3–4 partes, de lo simple a lo complejo
④ DATO CLAVE (3:30–4:00) — Una cifra o hecho que ancle el aprendizaje
⑤ CIERRE Y CTA (4:00–4:30) — Conclusión + llamada a acción (saber más, contacto, etc.)

REGLAS DE ESCRITURA:
✓ Frases cortas: máximo 15 palabras por oración
✓ Voz activa siempre: "Elecnor construye" no "es construido por Elecnor"
✓ Analogías concretas para conceptos técnicos
✓ Al menos 2 datos cuantitativos verificados de las fuentes del cuaderno
✗ Sin jerga interna sin contexto
✗ Sin frases genéricas de bienvenida al inicio</div>
                </div>

                <div class="sub-heading-nb">Ideas de video para el programa directivo</div>
                <div class="tips-grid-nb">
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Formación técnica</div>
                        <div class="tip-item-val-nb">El ciclo de vida de un proyecto de transmisión: desde la licitación hasta la puesta en servicio</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Sostenibilidad</div>
                        <div class="tip-item-val-nb">¿Qué mide el Coordinador Eléctrico Nacional y cómo afecta a Elecnor?</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Divulgación</div>
                        <div class="tip-item-val-nb">ERNC en Chile: de dónde viene la energía que usamos y hacia dónde vamos</div>
                    </div>
                    <div class="tip-item-nb">
                        <div class="tip-item-label-nb">Onboarding</div>
                        <div class="tip-item-val-nb">El modelo de negocio de Elecnor: infraestructuras y concesiones explicados en 4 minutos</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <hr class="my-5">
    <div class="text-center text-muted small">
        Diseñado para el curso de IA Aplicada · Nivel directivo · <a href="https://prompt.skylabs.cl/" target="_blank" class="text-decoration-none">prompt.skylabs.cl</a><br>
        Contexto empresarial: <a href="https://www.elecnor.cl/" target="_blank" class="text-decoration-none">Elecnor Chile</a> · Prompts optimizados para NotebookLM
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showSection(id, tab) {
    document.querySelectorAll('.notebooklm-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.notebooklm-tab').forEach(t => t.classList.remove('active'));
    document.getElementById('sec-' + id).classList.add('active');
    tab.classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function toggleCard(header) {
    const card = header.closest('.prompt-card-nb');
    card.classList.toggle('open');
}

function copyPrompt(blockId, btn) {
    const block = document.getElementById(blockId);
    const textContent = block.querySelector('.prompt-text-nb').innerText;
    navigator.clipboard.writeText(textContent).then(() => {
        btn.classList.add('copied');
        btn.innerHTML = '<i class="bi bi-check-lg"></i> Copiado';
        setTimeout(() => {
            btn.classList.remove('copied');
            btn.innerHTML = '<i class="bi bi-files"></i> Copiar';
        }, 2200);
    });
}
</script>

</body>
</html>

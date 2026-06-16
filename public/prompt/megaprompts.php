<?php 
/**
 * megaprompts.php - Generador de Megaprompts Académicos
 * Módulo integrado en PromptMaster Academy para generación de prompts académicos
 */
require 'db.php'; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PromptMaster Academy - Generador de Megaprompts Académicos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', 'Segoe UI', sans-serif; }
        
        /* Estilos específicos para el generador de megaprompts */
        .megaprompt-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .megaprompt-header {
            text-align: center;
            border-bottom: 3px solid #f1c40f;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .megaprompt-header h1 { 
            color: #003366; 
            font-size: 24px; 
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        
        .section-title {
            background: #003366;
            color: white;
            padding: 12px 15px;
            border-radius: 4px;
            margin: 25px 0 15px 0;
            font-size: 15px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .grid-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .form-group { margin-bottom: 15px; }
        .full-width { grid-column: 1 / -1; }
        
        .megaprompt-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            font-size: 13px;
            color: #003366;
        }
        
        .megaprompt-input, .megaprompt-select, .megaprompt-textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .section-card {
            background: #fdfdfd;
            border: 1px solid #e0e0e0;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .btn-megaprompt-add { 
            background: #27ae60; 
            color: white; 
            border: none; 
            padding: 6px 12px; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 12px; 
        }
        
        .btn-megaprompt-remove { 
            background: #e74c3c; 
            color: white; 
            border: none; 
            padding: 5px 10px; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 11px; 
            margin-top: 10px; 
        }
        
        .eval-box {
            border: 2px solid #f1c40f;
            padding: 20px;
            border-radius: 8px;
            background-color: #fffef9;
            display: none;
            margin-top: 15px;
        }
        
        .file-list-container {
            margin-top: 10px;
            background: #f8f9fa;
            border: 1px dashed #ccc;
            padding: 10px;
            border-radius: 4px;
            min-height: 40px;
        }
        
        .file-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 10px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            margin-bottom: 5px;
        }
        
        .moment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .checkbox-group {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            padding: 15px;
            background: #f1f4f6;
            border-radius: 8px;
        }
        
        .checkbox-item { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            font-size: 14px; 
        }
        
        .main-btn {
            background: linear-gradient(135deg, #003366, #00509e);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: block;
            width: 100%;
            margin-top: 30px;
            transition: all 0.3s ease;
        }
        
        .main-btn:hover {
            background: linear-gradient(135deg, #00509e, #003366);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        #result-container {
            margin-top: 40px;
            display: none;
        }
        
        #prompt-output {
            width: 100%;
            min-height: 300px;
            padding: 20px;
            border: 2px solid #003366;
            border-radius: 8px;
            background: #f8f9fa;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.6;
            resize: vertical;
        }
    </style>
</head>
<body>

<?php include 'navigation.php'; ?>

<div class="container py-4">
    <div class="megaprompt-container">
        <div class="megaprompt-header">
            <h1>Generador de Megaprompt Académico Maestro</h1>
            <p class="text-muted">Instituto Tecnológico - Universidad Católica de Temuco</p>
            <p class="text-muted">Integrado en PromptMaster Academy - Módulo de Generación de Contenidos Académicos</p>
        </div>

        <form id="promptForm">
            <!-- 1. Contexto Institucional -->
            <div class="section-title"><span><i class="fas fa-university"></i> 1. Contexto Institucional</span></div>
            <div class="grid-form">
                <div class="form-group full-width">
                    <label class="megaprompt-label">Carrera</label>
                    <select class="megaprompt-select" id="carrera">
                        <option>Técnico Universitario en Informática</option>
                        <option>Técnico Universitario en Gestión y Administración de Empresas</option>
                        <option>Técnico Universitario en Educación Parvularia y Nivel Básico 1</option>
                        <option>Técnico Universitario en Electricidad y Eficiencia Energética</option>
                        <option>Técnico Universitario en Educación Diferencial</option>
                        <option>Técnico Universitario en Producción Agropecuaria Sostenible</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="megaprompt-label">Nombre del Curso</label>
                    <select class="megaprompt-select" id="curso">
                        <option value="Diseño y Desarrollo Web + Inteligencia Artificial">Diseño y Desarrollo Web + Inteligencia Artificial</option>
                        <option>Curso 2</option><option>Curso 3</option><option>Curso 4</option>
                        <option>Curso 5</option><option>Curso 6</option><option>Curso 7</option>
                        <option>Curso 8</option><option>Curso 9</option><option>Curso 10</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="megaprompt-label">Semestre / Año</label>
                    <div style="display: flex; gap: 5px;">
                        <select class="megaprompt-select" id="semestre"><option>I</option><option>II</option><option selected>III</option><option>IV</option><option>V</option></select>
                        <select class="megaprompt-select" id="anio"><option>I</option><option selected>II</option><option>III</option></select>
                    </div>
                </div>
            </div>

            <!-- 2. Secciones -->
            <div class="section-title">
                <span><i class="fas fa-users"></i> 2. Configuración de Secciones</span>
                <button type="button" class="btn-megaprompt-add" onclick="addSection()">+ Agregar Sección</button>
            </div>
            <div id="sections-container">
                <div class="section-card">
                    <div class="grid-form">
                        <div class="form-group"><label class="megaprompt-label">Sección (Número)</label><input type="text" class="megaprompt-input sec-id" value="1"></div>
                        <div class="form-group"><label class="megaprompt-label">N° Estudiantes</label><input type="number" class="megaprompt-input sec-estudiantes" value="37"></div>
                        <div class="form-group"><label class="megaprompt-label">Sesiones por Semana</label><input type="number" class="megaprompt-input sec-sesiones" value="2"></div>
                        <div class="form-group"><label class="megaprompt-label">Horas Totales Semanales</label><input type="number" class="megaprompt-input sec-horas" value="6"></div>
                    </div>
                </div>
            </div>

            <!-- 3. Contexto de la Guía de Aprendizaje (GA) -->
            <div class="section-title"><span><i class="fas fa-book-reader"></i> 3. Contexto de la Guía de Aprendizaje</span></div>
            <div class="grid-form">
                <div class="form-group"><label class="megaprompt-label">Semana N°</label><input type="number" class="megaprompt-input" id="semanaN" value="1"></div>
                <div class="form-group"><label class="megaprompt-label">Rango de Fechas</label><input type="text" class="megaprompt-input" id="semanaFechas" placeholder="Ej: 17 al 21 de marzo"></div>
                
                <div class="form-group full-width">
                    <label class="megaprompt-label">RA: Resultado de Aprendizaje</label>
                    <textarea class="megaprompt-textarea" id="evalRA" rows="2" placeholder="Describa el resultado de aprendizaje..."></textarea>
                </div>

                <div class="form-group full-width">
                    <label class="megaprompt-label">Evaluación de Competencias (CG/CE) e Instrumento</label>
                    <textarea class="megaprompt-textarea" id="evalCG" rows="2" placeholder="Ej: CG1: Comunicación efectiva. Instrumento: Lista de cotejo."></textarea>
                </div>
                
                <div class="form-group full-width">
                    <label class="megaprompt-label">Archivos de Referencia de la Guía (GA, Programa, etc.)</label>
                    <input type="file" class="megaprompt-input" id="fileGA" onchange="addFile('fileGA', 'listGA', fileArrayGA)">
                    <div class="file-list-container" id="listGA"></div>
                </div>
            </div>

            <label style="margin-top: 15px; display: block; color: #003366;"><strong>Momentos Didácticos:</strong></label>
            <div class="moment-grid">
                <div class="form-group"><label class="megaprompt-label">Activación</label><textarea class="megaprompt-textarea" id="momActivacion" rows="3"></textarea></div>
                <div class="form-group"><label class="megaprompt-label">Desarrollo</label><textarea class="megaprompt-textarea" id="momDesarrollo" rows="3"></textarea></div>
                <div class="form-group"><label class="megaprompt-label">Aplicación</label><textarea class="megaprompt-textarea" id="momAplicacion" rows="3"></textarea></div>
                <div class="form-group"><label class="megaprompt-label">Metacognición</label><textarea class="megaprompt-textarea" id="momMetacognicion" rows="3"></textarea></div>
            </div>

            <label style="margin-top: 15px; display: block; color: #003366;"><strong>Modalidades de Trabajo:</strong></label>
            <div class="grid-form">
                <div class="form-group"><label class="megaprompt-label">Presencial</label><input type="number" class="megaprompt-input" id="actPresencial" value="4"></div>
                <div class="form-group"><label class="megaprompt-label">Mixta</label><input type="number" class="megaprompt-input" id="actMixta" value="2"></div>
                <div class="form-group"><label class="megaprompt-label">Autónoma</label><input type="number" class="megaprompt-input" id="actAutonoma" value="2"></div>
            </div>

            <!-- 4. Contenidos y Archivos de la Semana -->
            <div class="section-title"><span><i class="fas fa-folder-open"></i> 4. Contenidos y Archivos de la Semana</span></div>
            <div class="grid-form">
                <div class="form-group full-width">
                    <label class="megaprompt-label">Contenidos Base (Referencias, links, bibliografía)</label>
                    <textarea class="megaprompt-textarea" id="contenidosBase" rows="3" placeholder="Incluya links, libros, artículos, etc."></textarea>
                </div>
                
                <!-- Nueva sección: Actividades Semana para Educa -->
                <div class="form-group full-width">
                    <label class="megaprompt-label" style="color: #003366; font-size: 14px; font-weight: bold;">
                        <i class="fas fa-tasks"></i> Actividades Semana - Detalle para Educa
                    </label>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #003366; margin-top: 10px;">
                        <div class="form-group">
                            <label class="megaprompt-label">Descripción de Actividades Estudiantiles</label>
                            <textarea class="megaprompt-textarea" id="actividadesEstudiantes" rows="4" placeholder="Ej: Durante la semana, los estudiantes: Analizarán... Ejecutarán... Manipularán... Implementarán... Desarrollarán..."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="megaprompt-label">Metodología de Trabajo</label>
                            <textarea class="megaprompt-textarea" id="metodologiaTrabajo" rows="2" placeholder="Ej: Las actividades serán desarrolladas mediante aprendizaje práctico guiado, resolución de ejercicios..."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="megaprompt-label">Tipo de Evaluación e Instrumentos</label>
                            <textarea class="megaprompt-textarea" id="evaluacionInstrumentos" rows="3" placeholder="Ej: Las actividades de la semana serán evaluadas como evaluación de proceso (formativa). Instrumentos: Pauta de ejercicios prácticos, Escala de apreciación..."></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label class="megaprompt-label">Archivos Adjuntos para la Semana (PDFs, PPTs, Imágenes, etc.)</label>
                    <input type="file" class="megaprompt-input" id="fileSemana" onchange="addFile('fileSemana', 'listSemana', fileArraySemana)">
                    <div class="file-list-container" id="listSemana"></div>
                </div>
            </div>

            <!-- 5. Evaluación Sumativa Especial -->
            <div class="section-title">
                <span><i class="fas fa-file-signature"></i> 5. Evaluación Sumativa Especial</span>
                <label class="checkbox-item" style="color: white; cursor: pointer;">
                    <input type="checkbox" id="enableEval" onchange="toggleEvalBox()"> Activar Carga de Contexto
                </label>
            </div>
            
            <div id="evalSectionBox" class="eval-box">
                <div class="grid-form">
                    <div class="form-group"><label class="megaprompt-label">Nombre Evaluación</label><input type="text" class="megaprompt-input" id="evalNombre"></div>
                    <div class="form-group"><label class="megaprompt-label">Formato</label>
                        <select class="megaprompt-select" id="evalFormato">
                            <option>Cuestionario</option>
                            <option>Caso</option>
                            <option selected>Ejercicio Práctico</option>
                            <option>Desafío</option>
                            <option>Proyecto</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="megaprompt-label">Puntaje</label><input type="number" class="megaprompt-input" id="evalPuntaje" value="100"></div>
                    <div class="form-group full-width"><label class="megaprompt-label">Objetivo y Descripción</label><textarea class="megaprompt-textarea" id="evalDesc" rows="2"></textarea></div>
                    <div class="form-group full-width">
                        <label class="megaprompt-label">Archivos Adjuntos para la Evaluación</label>
                        <input type="file" class="megaprompt-input" id="fileEval" onchange="addFile('fileEval', 'listEval', fileArrayEval)">
                        <div class="file-list-container" id="listEval"></div>
                    </div>
                </div>
            </div>

            <!-- 6. Productos Requeridos -->
            <div class="section-title"><span><i class="fas fa-tasks"></i> 6. Productos Requeridos</span></div>
            <div class="checkbox-group">
                <div class="checkbox-item"><input type="checkbox" id="out1" checked disabled><label>Presentaciones</label></div>
                <div class="checkbox-item"><input type="checkbox" id="out2" checked><label>Ejercicios Prácticos</label></div>
                <div class="checkbox-item"><input type="checkbox" id="out3" checked><label>Videos de Apoyo</label></div>
                <div class="checkbox-item"><input type="checkbox" id="out4" checked><label>Descripción Académica</label></div>
                <div class="checkbox-item"><input type="checkbox" id="out5" checked><label>Recursos EDUCA</label></div>
            </div>
            <div class="grid-form" style="margin-top: 15px;">
                <div class="form-group"><label class="megaprompt-label">N° de Presentaciones</label><input type="number" class="megaprompt-input" id="numPresentaciones" value="2"></div>
            </div>

            <button type="button" class="main-btn" onclick="generatePrompt()">Generar Megaprompt Maestro <i class="fas fa-magic"></i></button>
        </form>

        <div id="result-container">
            <div class="section-title"><span><i class="fas fa-terminal"></i> Resultado Final</span> <button class="btn-megaprompt-add" onclick="copyToClipboard()">Copiar</button></div>
            <textarea id="prompt-output" readonly></textarea>
        </div>
    </div>
</div>

<script>
    // Arreglos para nombres de archivos
    let fileArrayGA = [];
    let fileArraySemana = [];
    let fileArrayEval = [];

    // Función para mostrar/ocultar el panel de evaluación sumativa
    function toggleEvalBox() {
        const checkbox = document.getElementById('enableEval');
        const box = document.getElementById('evalSectionBox');
        if (checkbox && box) {
            box.style.display = checkbox.checked ? 'block' : 'none';
        }
    }

    // Función para agregar secciones de forma dinámica
    function addSection() {
        const container = document.getElementById('sections-container');
        if (!container) return;
        
        const div = document.createElement('div');
        div.className = 'section-card';
        div.innerHTML = `
            <div class="grid-form">
                <div class="form-group"><label class="megaprompt-label">Sección</label><input type="text" class="megaprompt-input sec-id"></div>
                <div class="form-group"><label class="megaprompt-label">Estudiantes</label><input type="number" class="megaprompt-input sec-estudiantes"></div>
                <div class="form-group"><label class="megaprompt-label">Sesiones</label><input type="number" class="megaprompt-input sec-sesiones"></div>
                <div class="form-group"><label class="megaprompt-label">Horas</label><input type="number" class="megaprompt-input sec-horas"></div>
            </div>
            <button type="button" class="btn-megaprompt-remove" onclick="this.parentElement.remove()">Eliminar</button>`;
        container.appendChild(div);
    }

    // Función genérica para agregar archivos a las listas
    function addFile(inputId, listId, array) {
        const input = document.getElementById(inputId);
        if (input && input.files.length > 0) {
            array.push(input.files[0].name);
            renderFiles(listId, array);
            input.value = "";
        }
    }

    function renderFiles(listId, array) {
        const container = document.getElementById(listId);
        if (container) {
            container.innerHTML = array.map((f, i) => `
                <div class="file-item"><span>${f}</span> <i class="fas fa-trash" onclick="removeFile('${listId}', ${i})"></i></div>
            `).join('');
        }
    }

    function removeFile(listId, index) {
        let array;
        if(listId === 'listGA') array = fileArrayGA;
        else if(listId === 'listSemana') array = fileArraySemana;
        else array = fileArrayEval;
        
        array.splice(index, 1);
        renderFiles(listId, array);
    }

    function generatePrompt() {
        const infoSec = Array.from(document.querySelectorAll('.section-card')).map(card => {
            const id = card.querySelector('.sec-id').value;
            const est = card.querySelector('.sec-estudiantes').value;
            const ses = card.querySelector('.sec-sesiones').value;
            const hrs = card.querySelector('.sec-horas').value;
            return `- Sección ${id}: ${est} est., ${ses} ses., ${hrs} hrs.`;
        }).join('\n');

        let prompt = `Actúa como un experto en docencia universitaria y formación técnico profesional en el área de ${document.getElementById('curso').value}. 

CONTEXTO INSTITUCIONAL:
Carrera: ${document.getElementById('carrera').value}
Curso: ${document.getElementById('curso').value} (${document.getElementById('semestre').value} Semestre, Año ${document.getElementById('anio').value})
Secciones:\n${infoSec}

GUÍA DE APRENDIZAJE (CONTEXTO):
Semana ${document.getElementById('semanaN').value} (${document.getElementById('semanaFechas').value})
RA (Resultado de Aprendizaje): ${document.getElementById('evalRA').value}
Competencias a evaluar (CG/CE): ${document.getElementById('evalCG').value}
Archivos de la Guía: ${fileArrayGA.join(', ') || 'No adjuntos'}

MOMENTOS DIDÁCTICOS:
1. Activación: ${document.getElementById('momActivacion').value}
2. Desarrollo: ${document.getElementById('momDesarrollo').value}
3. Aplicación: ${document.getElementById('momAplicacion').value}
4. Metacognición: ${document.getElementById('momMetacognicion').value}

MODALIDADES:
Presencial: ${document.getElementById('actPresencial').value} | Mixta: ${document.getElementById('actMixta').value} | Autónoma: ${document.getElementById('actAutonoma').value}

CONTENIDOS Y ARCHIVOS SEMANALES:
Referencias: ${document.getElementById('contenidosBase').value}
Archivos: ${fileArraySemana.join(', ') || 'Ninguno'}

🔹 ACTIVIDADES SEMANA (PARA EDUCA):
Las actividades tributan al ${document.getElementById('evalRA').value}.
${document.getElementById('actividadesEstudiantes').value}
${document.getElementById('metodologiaTrabajo').value}
${document.getElementById('evaluacionInstrumentos').value}

PRODUCTOS REQUERIDOS:

🔹 1. PRESENTACIONES (OBLIGATORIO)
Generar ${document.getElementById('numPresentaciones').value} presentaciones detalladas (máx 12 diapositivas). Incluir script docente, ejemplos y sugerencia de imágenes.

🔹 2. EJERCICIOS PRÁCTICOS
3 ejercicios por sesión: Guiado, Autónomo y Desafío. Con soluciones completas.

🔹 3. VIDEOS DE APOYO
2 videos con link y justificación pedagógica.

🔹 4. DESCRIPCIÓN ACADÉMICA DE LA SEMANA
Tono académico: Resultados de aprendizaje, detalle de actividades, tipos de evaluación e instrumentos.

🔹 5. RECURSOS PARA EDUCA (MOODLE)
Texto listo para publicar: Mensaje, descripción, instrucciones, actividades y recomendaciones.

`;

        if (document.getElementById('enableEval').checked) {
            prompt += `🔹 6. EVALUACIÓN SUMATIVA ESPECIAL
Nombre: ${document.getElementById('evalNombre').value} | Formato: ${document.getElementById('evalFormato').value} | Puntaje: ${document.getElementById('evalPuntaje').value}
Descripción: ${document.getElementById('evalDesc').value}
Archivos adicionales: ${fileArrayEval.join(', ')}
Incluir Rúbrica detallada.

`;
        }

        prompt += `Calidad: Enfoque práctico, código funcional y rigor académico.`;

        document.getElementById('prompt-output').value = prompt;
        document.getElementById('result-container').style.display = 'block';
    }

    function copyToClipboard() {
        const el = document.getElementById('prompt-output');
        el.select();
        document.execCommand('copy');
        alert("¡Megaprompt copiado al portapapeles!");
    }

    // Inicializar: ocultar el formulario de evaluación al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        const box = document.getElementById('evalSectionBox');
        if (box) {
            box.style.display = 'none';
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html><
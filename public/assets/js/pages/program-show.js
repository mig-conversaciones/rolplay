(function () {
    const root = document.getElementById('program-show-page');
    if (!root) {
        return;
    }

    const rawData = document.getElementById('program-show-data')?.textContent;
    if (!rawData) {
        return;
    }

    const data = JSON.parse(rawData);
    const loadingModal = document.getElementById('loading-modal');
    const loadingMessage = document.getElementById('loading-message');
    const loadingSubmessage = document.getElementById('loading-submessage');
    const asyncStatus = document.getElementById('async-status');

    function notify(message, type = 'info', duration = 4500) {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type, duration);
            return;
        }

        window.alert(message);
    }

    function showLoadingModal(message, submessage) {
        if (loadingMessage) {
            loadingMessage.textContent = message;
        }
        if (loadingSubmessage && submessage) {
            loadingSubmessage.textContent = submessage;
        }
        if (loadingModal) {
            loadingModal.classList.add('is-visible');
        }
    }

    function hideLoadingModal() {
        if (loadingModal) {
            loadingModal.classList.remove('is-visible');
        }
    }

    function ensurePuterMiniModal() {
        let modal = document.getElementById('puter-mini-modal');
        if (modal) {
            return modal;
        }

        modal = document.createElement('div');
        modal.id = 'puter-mini-modal';
        modal.className = 'app-mini-status';
        modal.textContent = 'Conectando a Puter...';
        document.body.appendChild(modal);
        return modal;
    }

    function showPuterMiniModal(message) {
        const modal = ensurePuterMiniModal();
        modal.textContent = message || 'Conectando a Puter...';
        modal.classList.add('is-visible');
    }

    function hidePuterMiniModal() {
        const modal = document.getElementById('puter-mini-modal');
        if (modal) {
            modal.classList.remove('is-visible');
        }
    }

    function isPuterLoggedIn() {
        if (!window.puter) {
            return false;
        }
        if (typeof puter.isLoggedIn === 'function') {
            return puter.isLoggedIn();
        }
        if (puter.auth && typeof puter.auth.isSignedIn === 'function') {
            return puter.auth.isSignedIn();
        }
        if (puter.auth && typeof puter.auth.isLoggedIn === 'function') {
            return puter.auth.isLoggedIn();
        }
        return false;
    }

    async function ensurePuterSession() {
        if (!window.puter || !data.puterSettings.enabled) {
            return false;
        }
        if (isPuterLoggedIn()) {
            return true;
        }

        try {
            showPuterMiniModal('Conectando a Puter...');
            const options = {
                prompt: data.puterSettings.promptMode || 'login',
                screen_hint: data.puterSettings.promptMode || 'login',
                auth_type: 'login',
                mode: 'signin',
                login_hint: data.puterSettings.loginHint || undefined,
                loginHint: data.puterSettings.loginHint || undefined
            };

            if (puter.auth && typeof puter.auth.signIn === 'function') {
                await puter.auth.signIn(options);
            } else if (typeof puter.signIn === 'function') {
                await puter.signIn(options);
            } else if (puter.auth && typeof puter.auth.login === 'function') {
                await puter.auth.login(options);
            }
        } catch (error) {
            console.warn('Puter login cancelado o fallo:', error);
        } finally {
            hidePuterMiniModal();
        }

        return isPuterLoggedIn();
    }

    async function readStream(stream) {
        if (typeof stream === 'string') {
            return stream;
        }
        if (stream && typeof stream.getReader === 'function') {
            let fullResponse = '';
            const reader = stream.getReader();
            const decoder = new TextDecoder();
            while (true) {
                const { done, value } = await reader.read();
                if (done) {
                    break;
                }
                fullResponse += decoder.decode(value, { stream: true });
            }
            return fullResponse;
        }
        if (stream && typeof stream.text === 'function') {
            return stream.text();
        }
        return String(stream ?? '');
    }

    function extractJsonBlock(text) {
        const cleaned = text.replace(/```json|```/gi, '').trim();
        const start = cleaned.indexOf('{');
        if (start === -1) {
            return '';
        }

        const stack = [];
        let inString = false;
        let escape = false;

        for (let index = start; index < cleaned.length; index += 1) {
            const char = cleaned[index];
            if (inString) {
                if (escape) {
                    escape = false;
                } else if (char === '\\') {
                    escape = true;
                } else if (char === '"') {
                    inString = false;
                }
                continue;
            }

            if (char === '"') {
                inString = true;
                continue;
            }

            if (char === '{') {
                stack.push(char);
            } else if (char === '}') {
                stack.pop();
                if (stack.length === 0) {
                    return cleaned.slice(start, index + 1);
                }
            }
        }

        return cleaned.slice(start);
    }

    function parseJsonSafely(text) {
        const cleaned = text.replace(/```json|```/gi, '').trim();
        try {
            return JSON.parse(cleaned);
        } catch (error) {
            const extracted = extractJsonBlock(cleaned);
            if (!extracted) {
                throw error;
            }
            return JSON.parse(extracted);
        }
    }

    function buildScenarioPrompt(analysis, focus) {
        const perfil = analysis.perfil_egresado || '';
        const contextos = Array.isArray(analysis.contextos_laborales) ? analysis.contextos_laborales.join(', ') : '';
        const competencias = Array.isArray(analysis.competencias) ? analysis.competencias.join(', ') : '';
        const focusText = focus && focus.trim() !== '' ? focus.trim() : competencias;

        return `Eres un disenador instruccional experto en gamificacion educativa. Crea un escenario laboral simulado para un aprendiz del SENA con este perfil:

PERFIL: ${perfil}
CONTEXTOS LABORALES: ${contextos}
COMPETENCIAS: ${competencias}
COMPETENCIA A ENFATIZAR: ${focusText}

El escenario debe:
1. Ser realista y relevante al contexto laboral del aprendiz
2. Presentar una situacion problematica que requiera toma de decisiones
3. Tener entre 3 y 5 pasos de decision
4. Cada paso debe tener 3-4 opciones de respuesta
5. Cada opcion debe impactar en: Comunicacion, Liderazgo, Trabajo en Equipo, Toma de Decisiones
6. Incluir retroalimentacion al final

Responde SOLO en JSON con esta estructura:
{
  "title": "Titulo del escenario",
  "description": "Descripcion breve",
  "area": "area formativa",
  "difficulty": "basico|intermedio|avanzado",
  "steps": [
    {
      "id": 0,
      "text": "Situacion",
      "options": [
        {
          "text": "Opcion A",
          "result": 1,
          "feedback": "good|neutral|bad",
          "scores": {
            "Comunicacion": 10,
            "Liderazgo": 5,
            "Trabajo en Equipo": 5,
            "Toma de Decisiones": 10
          }
        }
      ]
    },
    {
      "id": 3,
      "text": "Cierre",
      "feedbackText": "Analisis final",
      "options": []
    }
  ]
}`;
    }

    async function handleGenerateScenario(event) {
        event.preventDefault();

        if (!data.programAnalysis) {
            notify('El programa debe ser analizado primero.', 'warning');
            return;
        }

        if (!data.puterSettings.enabled) {
            notify('La integracion con Puter esta desactivada en configuracion.', 'warning');
            return;
        }

        if (!await ensurePuterSession()) {
            notify('Debes iniciar sesion en Puter para generar escenarios.', 'warning');
            return;
        }

        showLoadingModal('Generando escenario con IA...', 'Esto puede tomar hasta 1 minuto si la IA esta ocupada.');

        const focus = document.getElementById('focus')?.value || '';
        const prompt = buildScenarioPrompt(data.programAnalysis, focus);

        try {
            const stream = await puter.ai.chat([
                { role: 'system', content: 'Responde solo con JSON valido y sin explicaciones.' },
                { role: 'user', content: prompt }
            ], {
                model: 'gemini-2.5-flash'
            });

            const response = await readStream(stream);
            const jsonResponse = parseJsonSafely(response);
            const saveResponse = await fetch(`${data.routes.saveScenarioBase}${data.programId}/save-scenario`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(jsonResponse)
            });

            const saveData = await saveResponse.json();
            if (saveData.ok) {
                window.location.reload();
                return;
            }

            hideLoadingModal();
            notify('Error guardando el escenario: ' + (saveData.message || 'Error desconocido.'), 'error', 6000);
        } catch (error) {
            hideLoadingModal();
            console.error('Error generando o guardando el escenario:', error);
            notify('Hubo un error al generar el escenario con Puter.js: ' + error.message, 'error', 6000);
        }
    }

    async function startAsyncAnalysis(event) {
        event.preventDefault();
        showLoadingModal('Analizando programa...', 'Esto puede tomar hasta 1 minuto si la IA esta ocupada.');

        if (asyncStatus) {
            asyncStatus.textContent = 'Analisis en segundo plano iniciado. Puedes seguir navegando.';
        }

        try {
            const response = await fetch(data.routes.analyzeAsync, {
                method: 'POST',
                credentials: 'same-origin'
            });
            const payload = await response.json();
            if (!payload || !payload.ok) {
                hideLoadingModal();
                notify(payload && payload.message ? payload.message : 'No se pudo iniciar el analisis.', 'error', 6000);
                return;
            }

            pollAnalysisStatus();
        } catch (error) {
            hideLoadingModal();
            notify('No se pudo iniciar el analisis.', 'error', 6000);
        }
    }

    function pollAnalysisStatus() {
        const interval = setInterval(async () => {
            try {
                const response = await fetch(`${data.routes.analysisStatus}?t=${Date.now()}`, {
                    credentials: 'same-origin'
                });
                const payload = await response.json();
                if (!payload || !payload.ok) {
                    return;
                }

                if (payload.status === 'COMPLETADO') {
                    clearInterval(interval);
                    hideLoadingModal();
                    window.location.reload();
                }

                if (payload.status === 'ERROR') {
                    clearInterval(interval);
                    hideLoadingModal();
                    notify('El analisis termino con error. Revisa el log.', 'error', 6000);
                }
            } catch (error) {
                console.warn('Polling de analisis fallo:', error);
            }
        }, 4000);
    }

    document.getElementById('loading-close')?.addEventListener('click', hideLoadingModal);
    document.getElementById('generate-scenario-form')?.addEventListener('submit', handleGenerateScenario);
    document.getElementById('analyze-form')?.addEventListener('submit', startAsyncAnalysis);

    if (data.puterSettings.autoLogin && data.puterSettings.enabled) {
        window.addEventListener('load', () => {
            ensurePuterSession().catch(() => {});
        });
    }
})();

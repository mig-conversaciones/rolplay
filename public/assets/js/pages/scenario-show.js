(function () {
    const root = document.getElementById('scenario-show-page');
    if (!root) {
        return;
    }

    const rawData = document.getElementById('scenario-show-data')?.textContent;
    if (!rawData) {
        return;
    }

    const data = JSON.parse(rawData);
    const rpStepTitle = document.getElementById('rp-step-title');
    const rpStepId = document.getElementById('rp-step-id');
    const rpStepText = document.getElementById('rp-step-text');
    const rpOptions = document.getElementById('rp-options');
    const rpFeedback = document.getElementById('rp-feedback');
    const rpNext = document.getElementById('rp-next');
    const rpProgress = document.getElementById('rp-progress');
    const rpDecisions = document.getElementById('rp-decisions');
    const rpScoreboard = document.getElementById('rp-scoreboard');

    if (!rpStepTitle || !rpStepText || !rpOptions || !rpNext || !rpProgress || !rpDecisions || !rpScoreboard) {
        return;
    }

    const steps = Array.isArray(data.steps) ? data.steps.slice() : [];
    const puterSettings = data.puterSettings || {};
    const scenarioContext = data.scenarioContext || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let currentIndex = 0;
    let decisionsCount = 0;
    let currentScores = {};
    let sessionId = null;
    let chosenOptionIndex = null;
    let totalPlayable = steps.filter(step => Array.isArray(step.options) && step.options.length > 0).length;
    const MAX_STEPS = 4;
    let generatingNext = false;

    function notify(message, type = 'info', duration = 4000) {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type, duration);
        }
    }

    function buildPostHeaders(extraHeaders = {}) {
        return {
            'X-CSRF-Token': csrfToken,
            ...extraHeaders
        };
    }

    function isPuterLoggedIn() {
        if (!window.puter) return false;
        if (typeof puter.isLoggedIn === 'function') return puter.isLoggedIn();
        if (puter.auth && typeof puter.auth.isSignedIn === 'function') return puter.auth.isSignedIn();
        if (puter.auth && typeof puter.auth.isLoggedIn === 'function') return puter.auth.isLoggedIn();
        return false;
    }

    function ensurePuterMiniModal() {
        let modal = document.getElementById('puter-mini-modal');
        if (modal) return modal;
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
        if (modal) modal.classList.remove('is-visible');
    }

    async function ensurePuterSession() {
        if (!window.puter || !puterSettings.enabled) return false;
        if (isPuterLoggedIn()) return true;

        try {
            showPuterMiniModal('Conectando a Puter...');
            const options = {
                prompt: 'login',
                screen_hint: 'login',
                auth_type: 'login',
                mode: 'signin',
                login_hint: puterSettings.loginHint || undefined,
                loginHint: puterSettings.loginHint || undefined
            };
            if (puter.auth && typeof puter.auth.signIn === 'function') {
                await puter.auth.signIn(options);
            } else if (typeof puter.signIn === 'function') {
                await puter.signIn(options);
            } else if (puter.auth && typeof puter.auth.login === 'function') {
                await puter.auth.login(options);
            }
        } catch (err) {
            console.warn('Puter login cancelado o fallo:', err);
        } finally {
            hidePuterMiniModal();
        }

        return isPuterLoggedIn();
    }

    function setProgress() {
        const effectiveTotal = Math.max(totalPlayable, MAX_STEPS);
        const progress = effectiveTotal > 0 ? Math.min(100, Math.round((decisionsCount / effectiveTotal) * 100)) : 0;
        rpProgress.textContent = progress;
        rpDecisions.textContent = decisionsCount;
        const totalDisplay = document.getElementById('rp-total-playable');
        if (totalDisplay) {
            totalDisplay.textContent = Math.max(totalPlayable, MAX_STEPS);
        }
    }

    function updateScoreboard() {
        const entries = Object.entries(currentScores);
        if (!entries.length) {
            rpScoreboard.textContent = '';
            return;
        }

        rpScoreboard.textContent = entries.map(([key, value]) => {
            const score = Number(value || 0);
            const tag = score < 0 ? 'Mejora' : score > 0 ? 'Favorable' : 'Neutral';
            return `${key}: ${score} (${tag})`;
        }).join(' - ');
    }

    function optionButton(option, optionIndex) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'neu-flat p-4 text-left rounded-lg';
        btn.innerHTML = `<strong>Opcion ${String.fromCharCode(65 + optionIndex)}</strong><div class="mt-1">${option.text || ''}</div>`;
        btn.addEventListener('click', () => onChooseOption(option, optionIndex, btn));
        return btn;
    }

    function feedbackBox(text, kind) {
        const div = document.createElement('div');
        const palette = kind === 'good'
            ? 'bg-green-100 border-green-200 text-green-800'
            : kind === 'bad'
                ? 'bg-red-100 border-red-200 text-red-800'
                : 'bg-blue-100 border-blue-200 text-blue-800';
        div.className = `p-4 rounded-lg ${palette}`;

        const labelMap = {
            good: 'Bueno',
            bad: 'Malo',
            neutral: 'Neutral',
            god: 'Bueno'
        };
        const normalized = String(text || '').trim();
        const lower = normalized.toLowerCase();
        div.textContent = labelMap[lower] ?? normalized;
        return div;
    }

    function renderStep(step, index) {
        rpStepTitle.textContent = `Paso ${index + 1}`;
        rpStepId.textContent = step.id !== undefined ? `#${step.id}` : '';
        rpStepText.textContent = step.text || step.situation || step.context || '';
        rpOptions.innerHTML = '';
        rpFeedback.innerHTML = '';

        const summary = document.getElementById('rp-summary');
        if (summary) {
            summary.innerHTML = '';
        }

        chosenOptionIndex = null;
        rpNext.disabled = true;

        const options = Array.isArray(step.options) ? step.options : [];
        if (!options.length) {
            if (step.feedbackText) {
                rpFeedback.appendChild(feedbackBox(step.feedbackText, 'neutral'));
            }
            if (index >= steps.length - 1) {
                showSummaryModal();
            }
            return;
        }

        options.forEach((option, optionIndex) => {
            rpOptions.appendChild(optionButton(option, optionIndex));
        });
    }

    function recordDecision(step, optionIndex, optionData) {
        if (!sessionId) return;

        const payload = new URLSearchParams();
        payload.set('session_id', String(sessionId));
        payload.set('step_number', String(currentIndex + 1));
        payload.set('option_chosen', String(optionIndex));
        payload.set('feedback_type', String(optionData.feedback || 'neutral'));
        payload.set('scores_impact', JSON.stringify(optionData.scores || {}));
        payload.set('total_steps', String(totalPlayable));
        payload.set('decisions_count', String(decisionsCount));

        fetch(data.routes.recordDecision, {
            method: 'POST',
            headers: buildPostHeaders({
                'Content-Type': 'application/x-www-form-urlencoded'
            }),
            body: payload.toString()
        }).catch(err => {
            console.warn('[RolPlay] No se pudo registrar la decision:', err);
        });
    }

    function applyScores(scores) {
        if (!scores || typeof scores !== 'object') return;
        Object.entries(scores).forEach(([key, value]) => {
            const current = Number(currentScores[key] || 0);
            currentScores[key] = current + Number(value || 0);
        });
    }

    function onChooseOption(optionData, optionIndex, button) {
        if (chosenOptionIndex !== null) return;
        chosenOptionIndex = optionIndex;

        const buttons = rpOptions.querySelectorAll('button');
        buttons.forEach(btn => {
            btn.disabled = true;
        });
        button.classList.add('ring-2', 'ring-sena-green');

        decisionsCount += 1;
        applyScores(optionData.scores || {});
        setProgress();
        updateScoreboard();

        const feedbackText = optionData.feedbackText || optionData.feedback_text || optionData.feedback || '';
        if (feedbackText) {
            rpFeedback.appendChild(feedbackBox(feedbackText, optionData.feedback || 'neutral'));
        }

        recordDecision(steps[currentIndex], optionIndex, optionData);
        rpNext.disabled = false;
    }

    async function startSession() {
        try {
            const response = await fetch(data.routes.startSession, {
                method: 'POST',
                headers: buildPostHeaders({ Accept: 'application/json' })
            });
            const payload = await response.json();
            if (payload?.success && payload.data?.session_id) {
                sessionId = payload.data.session_id;
            }
        } catch (err) {
            console.warn('[RolPlay] No se pudo iniciar la sesion:', err);
            notify('Tu progreso no se guardara en esta sesion. Verifica tu conexion.', 'warning', 6000);
        }
    }

    async function readStream(stream) {
        if (typeof stream === 'string') return stream;
        if (stream && typeof stream.getReader === 'function') {
            let fullResponse = '';
            const reader = stream.getReader();
            const decoder = new TextDecoder();
            while (true) {
                const { done, value } = await reader.read();
                if (done) break;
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
        if (!text) return '';
        const cleaned = text.replace(/```json|```/g, '').trim();
        const firstBrace = cleaned.indexOf('{');
        const firstBracket = cleaned.indexOf('[');
        let start = -1;
        if (firstBrace >= 0 && firstBracket >= 0) {
            start = Math.min(firstBrace, firstBracket);
        } else {
            start = Math.max(firstBrace, firstBracket);
        }
        if (start === -1) return '';

        const stack = [];
        let inString = false;
        let escape = false;
        for (let i = start; i < cleaned.length; i += 1) {
            const ch = cleaned[i];
            if (inString) {
                if (escape) {
                    escape = false;
                } else if (ch === '\\') {
                    escape = true;
                } else if (ch === '"') {
                    inString = false;
                }
                continue;
            }
            if (ch === '"') {
                inString = true;
                continue;
            }
            if (ch === '{' || ch === '[') {
                stack.push(ch);
            } else if (ch === '}' || ch === ']') {
                stack.pop();
                if (stack.length === 0) {
                    return cleaned.slice(start, i + 1);
                }
            }
        }
        return cleaned.slice(start);
    }

    function parseJsonSafely(text) {
        if (!text) throw new Error('Respuesta vacia de IA.');
        const cleaned = text.replace(/```json|```/g, '').trim();
        try {
            return JSON.parse(cleaned);
        } catch (primaryError) {
            const extracted = extractJsonBlock(cleaned);
            if (!extracted) throw primaryError;
            return JSON.parse(extracted);
        }
    }

    function buildNextStepPrompt(history, skillKeys, isLastStep) {
        let base = `Genera el siguiente paso de la simulacion con base en el caso y la decision tomada. Responde SOLO en JSON.\n\nHISTORIAL:\n${history}\n\nEVALUA ESTAS COMPETENCIAS:\n${skillKeys.join(', ')}\n\n`;

        if (isLastStep) {
            base += `ESTE ES EL ULTIMO PASO DE LA SIMULACION. DEBES CERRAR EL CASO OBLIGATORIAMENTE.\nNo ofrezcas mas opciones al usuario.\nResponde con este formato JSON:\n{\n  "id": 99,\n  "text": "Cierre final del caso indicando el resultado global de la situacion...",\n  "feedbackText": "Conclusiones y aprendizajes del caso",\n  "options": []\n}`;
        } else {
            base += `Si la decision del usuario fue incorrecta, ineficiente o contraproducente, asigna puntos negativos en las competencias afectadas.\nResponde con JSON:\n{\n  "id": 0,\n  "text": "Situacion siguiente",\n  "options": [\n    {\n      "text": "Opcion A",\n      "feedback": "good|neutral|bad",\n      "scores": {\n        "${skillKeys[0] || 'Comunicacion'}": -2\n      },\n      "feedbackText": "Retroalimentacion breve"\n    }\n  ]\n}\n\nSi el caso ya debe cerrarse, responde:\n{\n  "id": 99,\n  "text": "Cierre",\n  "feedbackText": "Conclusiones del caso",\n  "options": []\n}`;
        }

        return base;
    }

    async function generateFirstStepWithAI() {
        if (!window.puter || !puterSettings.enabled) return null;
        if (!await ensurePuterSession()) return null;

        rpStepTitle.textContent = 'Paso 1';
        rpStepText.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Generando situacion inicial...';
        rpOptions.innerHTML = '';
        rpFeedback.innerHTML = '';

        const prompt = `Genera el primer paso para un simulador de escenarios con las siguientes caracteristicas:\n\nTitulo: ${scenarioContext.title}\nDescripcion: ${scenarioContext.description}\nArea: ${scenarioContext.area}\nDificultad: ${scenarioContext.difficulty}\n\nEVALUA ESTAS COMPETENCIAS: Comunicacion, Liderazgo, Trabajo en Equipo, Toma de Decisiones\n\nResponde SOLO con JSON valido:\n{\n  "id": 1,\n  "text": "Descripcion detallada de la situacion inicial a la que se enfrenta el usuario...",\n  "options": [\n    {\n      "text": "Opcion A",\n      "feedback": "good|neutral|bad",\n      "scores": {\n        "Comunicacion": 5,\n        "Toma de Decisiones": -2\n      },\n      "feedbackText": "Breve retroalimentacion de la consecuencia"\n    }\n  ]\n}`;

        try {
            const stream = await puter.ai.chat([
                { role: 'system', content: 'Eres un simulador interactivo. Responde solo con JSON valido sin bloques markdown extra.' },
                { role: 'user', content: prompt }
            ], { model: 'gemini-2.5-flash' });
            const response = await readStream(stream);
            return parseJsonSafely(response);
        } catch (err) {
            console.error('Error generando paso inicial:', err);
            rpStepText.textContent = 'Error al generar el escenario dinamico. Intenta recargar la pagina.';
            return null;
        }
    }

    function buildHistory() {
        return steps.map((step, idx) => {
            const chosen = step._chosenOption != null ? step.options?.[step._chosenOption]?.text || '' : '';
            return `Paso ${idx + 1}: ${step.text || ''}\nDecision: ${chosen}`;
        }).join('\n\n');
    }

    async function generateNextStepWithAI() {
        if (!window.puter || !puterSettings.enabled) return null;
        if (!await ensurePuterSession()) return null;
        if (generatingNext) return null;

        generatingNext = true;
        const history = buildHistory();
        const sampleScores = steps[currentIndex]?.options?.[chosenOptionIndex]?.scores || {};
        const skillKeys = Object.keys(sampleScores).length ? Object.keys(sampleScores) : ['Comunicacion', 'Liderazgo', 'Trabajo en Equipo', 'Toma de Decisiones'];
        const isLastStep = decisionsCount >= MAX_STEPS;
        const prompt = buildNextStepPrompt(history, skillKeys, isLastStep);

        try {
            const stream = await puter.ai.chat([
                { role: 'system', content: 'Responde solo con JSON valido y sin explicaciones.' },
                { role: 'user', content: prompt }
            ], { model: 'gemini-2.5-flash' });
            const response = await readStream(stream);
            return parseJsonSafely(response);
        } catch (err) {
            console.error('Error generando siguiente paso:', err);
            return null;
        } finally {
            generatingNext = false;
        }
    }

    async function handleNext() {
        const isLast = currentIndex >= steps.length - 1;
        if (!isLast) {
            currentIndex += 1;
            renderStep(steps[currentIndex], currentIndex);
            return;
        }

        const currentStep = steps[currentIndex];
        if (currentStep && Array.isArray(currentStep.options) && currentStep.options.length > 0) {
            rpNext.disabled = true;
            rpNext.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Analizando...';
            rpOptions.innerHTML = '';
            rpFeedback.innerHTML = '';
            rpStepText.innerHTML = '<div class="text-center py-6"><i class="fas fa-robot text-4xl text-sena-green mb-4 animate-bounce"></i><p class="text-neu-text-light font-medium">Analizando tu decision y generando el siguiente paso...</p></div>';

            const nextStep = await generateNextStepWithAI();
            rpNext.innerHTML = 'Siguiente';

            if (nextStep) {
                steps.push(nextStep);
                if (Array.isArray(nextStep.options) && nextStep.options.length > 0) {
                    totalPlayable += 1;
                }
                currentIndex += 1;
                renderStep(nextStep, currentIndex);
                return;
            }

            rpStepText.textContent = 'Hubo un error al conectar con la IA para generar el siguiente paso. Por favor, intenta de nuevo o finaliza la sesion.';
            rpNext.disabled = false;
            return;
        }

        showSummaryModal();
        rpNext.disabled = true;
    }

    function showSummaryModal() {
        if (sessionId) {
            const payload = new URLSearchParams();
            payload.set('session_id', String(sessionId));
            payload.set('is_final', '1');
            payload.set('decisions_count', String(decisionsCount));

            fetch(data.routes.recordDecision, {
                method: 'POST',
                headers: buildPostHeaders({
                    'Content-Type': 'application/x-www-form-urlencoded'
                }),
                body: payload.toString()
            }).catch(err => {
                console.warn('[RolPlay] Error al marcar sesion finalizada:', err);
            });
        }

        const summary = document.getElementById('rp-summary');
        const entries = Object.entries(currentScores);
        const lines = entries.length
            ? entries.map(([key, value]) => {
                const score = Number(value || 0);
                const tag = score < 0 ? 'Desfavorable (mejora requerida)' : score > 0 ? 'Favorable' : 'Neutral';
                return `<li>${key}: ${score} - ${tag}</li>`;
            }).join('')
            : '<li>No hay puntajes registrados.</li>';

        if (summary) {
            summary.innerHTML = '';
        }

        const modal = document.getElementById('rp-summary-modal');
        const modalContent = document.getElementById('rp-summary-content');
        if (modalContent) {
            modalContent.innerHTML = `<ul class="list-disc list-inside">${lines}</ul>`;
        }
        if (modal) {
            modal.classList.add('is-visible');
        }
    }

    async function init() {
        if (puterSettings.autoLogin && puterSettings.enabled) {
            ensurePuterSession();
        }

        if (!steps.length) {
            rpStepTitle.textContent = 'Iniciando simulacion...';
            rpStepText.textContent = 'Solicitando el escenario a la Inteligencia Artificial...';
            rpNext.disabled = true;

            const firstStep = await generateFirstStepWithAI();
            if (firstStep) {
                steps.push(firstStep);
                totalPlayable = Array.isArray(firstStep.options) && firstStep.options.length > 0 ? 1 : 0;
                setProgress();
                updateScoreboard();
                renderStep(steps[currentIndex], currentIndex);
                startSession();
            } else {
                rpStepTitle.textContent = 'Error';
                rpStepText.textContent = 'No se pudo generar la situacion inicial de este escenario dinamico.';
            }
        } else {
            setProgress();
            updateScoreboard();
            renderStep(steps[currentIndex], currentIndex);
            startSession();
        }

        rpNext.addEventListener('click', handleNext);

        const closeBtn = document.getElementById('rp-summary-close');
        const modal = document.getElementById('rp-summary-modal');
        if (closeBtn && modal) {
            closeBtn.addEventListener('click', () => {
                modal.classList.remove('is-visible');
            });
            modal.addEventListener('click', event => {
                if (event.target === modal) {
                    modal.classList.remove('is-visible');
                }
            });
        }
    }

    init();
})();

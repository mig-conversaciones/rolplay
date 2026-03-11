(function () {
    const root = document.getElementById('session-play-dynamic-page');
    if (!root) {
        return;
    }

    const rawData = document.getElementById('session-play-dynamic-data')?.textContent;
    if (!rawData) {
        return;
    }

    const data = JSON.parse(rawData);
    const form = document.getElementById('decision-form');
    const loadingOverlay = document.getElementById('loading-overlay');
    const submitButton = document.getElementById('submit-btn');
    const optionCards = Array.from(document.querySelectorAll('.session-option-card'));

    if (!form || !submitButton) {
        return;
    }

    function showLoading() {
        loadingOverlay?.classList.add('is-visible');
        submitButton.disabled = true;
    }

    function hideLoading() {
        loadingOverlay?.classList.remove('is-visible');
        submitButton.disabled = false;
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
            console.warn('Puter login cancelado o fallido:', error);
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
        const firstBrace = cleaned.indexOf('{');
        if (firstBrace === -1) {
            return '';
        }

        const stack = [];
        let inString = false;
        let escape = false;
        for (let index = firstBrace; index < cleaned.length; index += 1) {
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

            if (char === '{' || char === '[') {
                stack.push(char);
            } else if (char === '}' || char === ']') {
                stack.pop();
                if (stack.length === 0) {
                    return cleaned.slice(firstBrace, index + 1);
                }
            }
        }

        return cleaned.slice(firstBrace);
    }

    function parseJsonSafely(text) {
        const cleaned = String(text || '')
            .replace(/```json|```/gi, '')
            .replace(/[â€œâ€]/g, '"')
            .replace(/[â€˜â€™]/g, "'")
            .trim();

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

    function sanitizeText(value, fallback) {
        const cleaned = String(value || '')
            .replace(/```json|```/gi, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        return cleaned || fallback;
    }

    function softSkillNames() {
        return data.softSkills
            .map(skill => String(skill.soft_skill_name || '').trim())
            .filter(Boolean)
            .slice(0, 5);
    }

    function selectedOptionData(index) {
        return Array.isArray(data.stageContent.options) ? data.stageContent.options[index] || null : null;
    }

    function fallbackScoreMap(seed) {
        const names = softSkillNames();
        const normalized = {};
        names.forEach((name, index) => {
            if (seed === 'positive') {
                normalized[name] = index === 0 ? 2 : 1;
            } else if (seed === 'balanced') {
                normalized[name] = index === 0 ? 1 : 0;
            } else {
                normalized[name] = index === 0 ? -2 : -1;
            }
        });
        return normalized;
    }

    function sanitizeScoreMap(rawScores, optionIndex) {
        const names = softSkillNames();
        const fallbackSeed = optionIndex === 0 ? 'positive' : optionIndex === 1 ? 'balanced' : 'negative';
        const fallback = fallbackScoreMap(fallbackSeed);
        const normalized = {};

        names.forEach(name => {
            const score = Number(rawScores?.[name] ?? fallback[name] ?? 0);
            normalized[name] = Number.isFinite(score) ? Math.max(-4, Math.min(4, Math.round(score))) : 0;
        });

        return normalized;
    }

    function uniqueNonEmpty(values) {
        return [...new Set(values.map(value => String(value || '').trim()).filter(Boolean))];
    }

    function buildPromptSeed(optionIndex) {
        const decisionTrace = data.previousDecisions.map(item => `${item.stage}-${item.option_chosen}`).join('-');
        return `S${data.sessionId}-E${data.currentStage + 1}-O${optionIndex}-${decisionTrace || 'start'}`;
    }

    function buildDynamicPrompt(optionIndex) {
        const option = selectedOptionData(optionIndex);
        if (!option) {
            return '';
        }

        const skillNames = softSkillNames();
        const previous = data.previousDecisions
            .map(item => `Etapa ${item.stage}: opcion ${String.fromCharCode(65 + Number(item.option_chosen || 0))}`)
            .join('\n');
        const narrativeAvoid = uniqueNonEmpty([option.text || '']).join(' | ');

        const commonContext = [
            `Programa: ${data.program.title || 'Programa de formacion'}`,
            `Sector: ${data.program.sector || 'general'}`,
            `Soft skills a evaluar: ${skillNames.join(', ')}`,
            `Etapa actual: ${data.currentStage}`,
            `Semilla narrativa: ${buildPromptSeed(optionIndex)}`,
            `Titulo actual: ${data.stageContent.title || ''}`,
            `Pregunta actual: ${data.stageContent.question || ''}`,
            `Opcion elegida: ${option.text || ''}`,
            previous ? `Historial previo:\n${previous}` : 'Sin historial previo.',
            narrativeAvoid ? `Evita repetir o parafrasear estas decisiones previas: ${narrativeAvoid}` : 'No repitas frases ni estructuras ya usadas.'
        ].join('\n');

        if (data.currentStage === 1) {
            return `${commonContext}

Genera la ETAPA 2 de un escenario dinamico laboral.
Responde SOLO con JSON valido:
{
  "title": "string",
  "consequence": "string",
  "new_situation": "string",
  "question": "string",
  "options": [
    { "text": "string", "scores": { "${skillNames[0] || 'Comunicacion'}": 2 } },
    { "text": "string", "scores": { "${skillNames[0] || 'Comunicacion'}": 0 } },
    { "text": "string", "scores": { "${skillNames[0] || 'Comunicacion'}": -2 } }
  ]
}`;
        }

        return `${commonContext}

Genera la ETAPA 3 y final de un escenario dinamico laboral.
Responde SOLO con JSON valido:
{
  "title": "string",
  "resolution": "string",
  "final_situation": "string",
  "question": "string",
  "overall_feedback": "string",
  "options": [
    { "text": "string", "scores": { "${skillNames[0] || 'Comunicacion'}": 2 } },
    { "text": "string", "scores": { "${skillNames[0] || 'Comunicacion'}": 0 } },
    { "text": "string", "scores": { "${skillNames[0] || 'Comunicacion'}": -2 } }
  ]
}`;
    }

    function normalizeGeneratedStage(payload, targetStage) {
        if (!payload || typeof payload !== 'object' || !Array.isArray(payload.options) || payload.options.length === 0) {
            return null;
        }

        const normalizedOptions = payload.options.slice(0, 3).map((option, index) => {
            if (!option || typeof option !== 'object') {
                return null;
            }
            const text = sanitizeText(option.text, '');
            if (!text) {
                return null;
            }

            return {
                text,
                scores: sanitizeScoreMap(option.scores, index)
            };
        }).filter(Boolean);

        while (normalizedOptions.length < 3) {
            const index = normalizedOptions.length;
            normalizedOptions.push({
                text: index === 0
                    ? 'Alineas al equipo, clarificas responsables y ejecutas con seguimiento inmediato.'
                    : index === 1
                        ? 'Resuelves lo urgente con una salida parcial, aunque dejas riesgos abiertos.'
                        : 'Actuas de forma improvisada y dejas al equipo sin una direccion clara.',
                scores: sanitizeScoreMap({}, index)
            });
        }

        if (targetStage === 2) {
            return {
                title: sanitizeText(payload.title, 'Escalada de la situacion'),
                consequence: sanitizeText(payload.consequence, 'Tu decision inicial genero consecuencias visibles y obliga a reordenar el caso con menos margen de error.'),
                new_situation: sanitizeText(payload.new_situation, 'La situacion cambia de nuevo y ahora debes responder con claridad, criterio y capacidad de coordinacion.'),
                question: sanitizeText(payload.question, 'Como respondes ante este nuevo punto de tension?'),
                options: normalizedOptions
            };
        }

        return {
            title: sanitizeText(payload.title, 'Cierre de la simulacion'),
            resolution: sanitizeText(payload.resolution, 'El caso entra en su tramo final y tu ultima decision definira si logras un cierre profesional o una salida fragil.'),
            final_situation: sanitizeText(payload.final_situation, 'Debes cerrar compromisos, ordenar el mensaje final y asegurar continuidad sin reabrir el conflicto.'),
            question: sanitizeText(payload.question, 'Como haces el cierre final del caso?'),
            overall_feedback: sanitizeText(payload.overall_feedback, ''),
            options: normalizedOptions
        };
    }

    async function generateNextStageWithPuter(optionIndex) {
        if (data.currentStage >= 3 || !data.puterSettings.enabled || !window.puter) {
            return null;
        }

        if (!await ensurePuterSession()) {
            return null;
        }

        try {
            showPuterMiniModal('Generando siguiente etapa con Puter...');
            const stream = await puter.ai.chat([
                { role: 'system', content: 'Eres un generador de simulaciones laborales. Responde solo con JSON valido y sin markdown.' },
                { role: 'user', content: buildDynamicPrompt(optionIndex) }
            ], { model: 'gpt-5-mini' });

            const response = await readStream(stream);
            return normalizeGeneratedStage(parseJsonSafely(response), data.currentStage + 1);
        } catch (error) {
            console.warn('Fallo la generacion con Puter. Se usara el fallback backend.', error);
            return null;
        } finally {
            hidePuterMiniModal();
        }
    }

    optionCards.forEach(card => {
        card.tabIndex = 0;
        card.setAttribute('role', 'radio');
        card.setAttribute('aria-checked', 'false');

        const selectCard = () => {
            optionCards.forEach(item => {
                item.classList.remove('is-selected');
                item.setAttribute('aria-checked', 'false');
            });

            card.classList.add('is-selected');
            card.setAttribute('aria-checked', 'true');
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
            submitButton.disabled = false;
        };

        card.addEventListener('click', selectCard);
        card.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectCard();
            }
        });
    });

    submitButton.addEventListener('click', async () => {
        const selectedOption = form.querySelector('input[name="option"]:checked');
        if (!selectedOption) {
            if (typeof window.showToast === 'function') {
                window.showToast('Por favor selecciona una opcion.', 'warning');
            }
            return;
        }

        showLoading();

        try {
            const optionValue = Number(selectedOption.value);
            const generatedStage = await generateNextStageWithPuter(optionValue);
            const payload = new URLSearchParams();
            payload.set('option', String(optionValue));
            payload.set('csrf_token', data.csrfToken);

            if (generatedStage) {
                payload.set('generated_stage_json', JSON.stringify(generatedStage));
            }

            const response = await fetch(data.routes.submitDecision, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: payload.toString()
            });
            const result = await response.json();

            if (!result.success) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Error: ' + (result.message || 'No se pudo procesar la decision'), 'error', 6000);
                }
                hideLoading();
                return;
            }

            window.location.href = result.completed ? data.routes.results : data.routes.play;
        } catch (error) {
            console.error('Error:', error);
            if (typeof window.showToast === 'function') {
                window.showToast('Error de conexion. Por favor intenta de nuevo.', 'error', 6000);
            }
            hideLoading();
        }
    });

    if (data.puterSettings.autoLogin && data.puterSettings.enabled) {
        ensurePuterSession().catch(() => {});
    }
})();

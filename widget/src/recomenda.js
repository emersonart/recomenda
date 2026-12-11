(function () {
    const script = document.currentScript;
    if (!(script instanceof HTMLScriptElement)) {
        return;
    }

    const token = (script.dataset.token || '').trim();
    if (!token) {
        return;
    }

    const baseUrl = (
        script.dataset.baseUrl ||
        new URL(script.src, window.location.href).origin
    ).replace(/\/+$/, '');
    const attendantCode = (script.dataset.attendant || '').trim();
    const customSource = (script.dataset.source || '').trim();
    const position = script.dataset.position === 'left' ? 'left' : 'right';
    const storageKey = `recomenda:widget:${token}`;

    function el(tag, props, children) {
        const node = document.createElement(tag);
        if (props) {
            Object.entries(props).forEach(([key, value]) => {
                if (key === 'className') {
                    node.className = value;
                } else if (key === 'textContent') {
                    node.textContent = value;
                } else if (
                    key.startsWith('on') &&
                    typeof value === 'function'
                ) {
                    node.addEventListener(key.slice(2).toLowerCase(), value);
                } else if (value !== undefined && value !== null) {
                    node.setAttribute(key, String(value));
                }
            });
        }
        if (Array.isArray(children)) {
            children.forEach((child) => {
                if (child) {
                    node.appendChild(child);
                }
            });
        }
        return node;
    }

    function createChatIcon() {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('width', '16');
        svg.setAttribute('height', '16');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS(ns, 'path');
        path.setAttribute(
            'd',
            'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z',
        );
        svg.appendChild(path);
        return svg;
    }

    function mount(config) {
        const accent = config.color || '#2563eb';
        const host = document.createElement('div');
        host.setAttribute('data-recomenda-widget', token);
        const shadow = host.attachShadow({ mode: 'open' });

        const style = document.createElement('style');
        style.textContent = `
            :host {
                all: initial;
                --rc-surface: #ffffff;
                --rc-muted: #f3f3fe;
                --rc-text: #191b23;
                --rc-text-muted: #434655;
                --rc-border: #c3c6d7;
                --rc-accent: ${accent};
                position: fixed;
                bottom: 24px;
                ${position}: 24px;
                z-index: 2147483000;
                font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                color: var(--rc-text);
            }
            @media (prefers-color-scheme: dark) {
                :host {
                    --rc-surface: #191b23;
                    --rc-muted: #1d1f27;
                    --rc-text: #e1e2ed;
                    --rc-text-muted: #c3c6d7;
                    --rc-border: #434655;
                }
            }
            * { box-sizing: border-box; }
            .wrap {
                display: flex;
                flex-direction: column;
                align-items: ${position === 'left' ? 'flex-start' : 'flex-end'};
                gap: 12px;
            }
            .trigger {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                border: 0;
                border-radius: 9999px;
                padding: 10px 18px;
                font-family: inherit;
                font-size: 14px;
                font-weight: 600;
                color: #ffffff;
                background: var(--rc-accent);
                box-shadow: 0 10px 24px rgba(17, 19, 27, 0.18);
                cursor: pointer;
                transition: opacity 120ms ease-out;
            }
            .trigger:hover { opacity: 0.92; }
            @keyframes rc-enter {
                from {
                    opacity: 0;
                    transform: translateY(8px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            .card {
                width: min(384px, calc(100vw - 32px));
                background: var(--rc-surface);
                border: 1px solid var(--rc-border);
                border-radius: 8px;
                box-shadow: 0 18px 40px rgba(17, 19, 27, 0.16);
                overflow: hidden;
                animation: rc-enter 200ms cubic-bezier(0.2, 0, 0, 1);
            }
            .bar { height: 4px; background: var(--rc-accent); }
            .body { padding: 20px; }
            .header {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 14px;
            }
            .org { font-size: 12px; font-weight: 500; color: var(--rc-text-muted); margin: 0 0 4px; }
            .question { font-size: 16px; font-weight: 600; line-height: 1.35; margin: 0; color: var(--rc-text); }
            .close {
                border: 0;
                background: transparent;
                color: var(--rc-text-muted);
                font-size: 18px;
                line-height: 1;
                cursor: pointer;
                padding: 4px 6px;
                border-radius: 6px;
                transition: background-color 120ms ease-out;
            }
            .close:hover { background: var(--rc-muted); color: var(--rc-text); }
            .scores {
                display: grid;
                grid-template-columns: repeat(11, minmax(0, 1fr));
                gap: 4px;
            }
            .score-btn {
                border: 1px solid var(--rc-border);
                background: var(--rc-muted);
                border-radius: 6px;
                height: 32px;
                font-family: inherit;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                color: var(--rc-text);
                font-variant-numeric: tabular-nums;
                transition: border-color 120ms ease-out, background-color 120ms ease-out;
            }
            .score-btn:hover { border-color: var(--rc-accent); }
            .score-btn.active {
                background: var(--rc-accent);
                border-color: var(--rc-accent);
                color: #ffffff;
            }
            .scale {
                display: flex;
                justify-content: space-between;
                font-size: 12px;
                font-weight: 500;
                color: var(--rc-text-muted);
                margin: 6px 0 12px;
            }
            .field { margin-bottom: 12px; }
            .label { display: block; font-size: 12px; font-weight: 500; color: var(--rc-text); margin-bottom: 4px; }
            select, textarea {
                width: 100%;
                border: 1px solid var(--rc-border);
                border-radius: 6px;
                padding: 8px 10px;
                font-family: inherit;
                font-size: 13px;
                color: var(--rc-text);
                background: var(--rc-muted);
                outline: none;
                transition: border-color 120ms ease-out;
            }
            select:focus, textarea:focus { border-color: var(--rc-accent); }
            textarea { resize: vertical; min-height: 68px; }
            .submit {
                width: 100%;
                border: 0;
                border-radius: 6px;
                padding: 10px 14px;
                font-family: inherit;
                font-size: 14px;
                font-weight: 600;
                color: #ffffff;
                background: var(--rc-accent);
                cursor: pointer;
                transition: opacity 120ms ease-out;
            }
            .submit:hover:not(:disabled) { opacity: 0.92; }
            .submit:disabled { opacity: 0.45; cursor: not-allowed; }
            .thanks { text-align: center; padding: 18px 8px; }
            .thanks h3 { margin: 0 0 6px; font-size: 16px; color: var(--rc-text); }
            .thanks p { margin: 0; font-size: 13px; color: var(--rc-text-muted); }
            @media (prefers-reduced-motion: reduce) {
                .card { animation: none; }
                .trigger, .close, .score-btn, select, textarea, .submit {
                    transition: none;
                }
            }
        `;

        let isOpen = false;
        let selectedScore = null;
        let selectedAttendantId = null;
        let commentValue = '';
        let submitting = false;
        let submitted = sessionStorage.getItem(storageKey) === '1';

        const container = el('div', { className: 'wrap' });
        shadow.appendChild(style);
        shadow.appendChild(container);

        function render() {
            container.textContent = '';

            if (isOpen) {
                const body = el('div', { className: 'body' });
                const closeBtn = el('button', {
                    type: 'button',
                    className: 'close',
                    'aria-label': 'Fechar pesquisa',
                    textContent: '×',
                    onClick: () => {
                        isOpen = false;
                        render();
                    },
                });

                body.appendChild(
                    el('div', { className: 'header' }, [
                        el('div', null, [
                            el('p', {
                                className: 'org',
                                textContent: config.organization_name || '',
                            }),
                            el('p', {
                                className: 'question',
                                textContent: config.question || '',
                            }),
                        ]),
                        closeBtn,
                    ]),
                );

                if (submitted) {
                    body.appendChild(
                        el('div', { className: 'thanks' }, [
                            el('h3', {
                                textContent: 'Obrigado pela sua avaliação!',
                            }),
                            el('p', {
                                textContent: 'Sua opinião foi registrada.',
                            }),
                        ]),
                    );
                } else {
                    const scoresRow = el('div', { className: 'scores' });
                    for (let value = 0; value <= 10; value += 1) {
                        scoresRow.appendChild(
                            el('button', {
                                type: 'button',
                                className:
                                    selectedScore === value
                                        ? 'score-btn active'
                                        : 'score-btn',
                                textContent: String(value),
                                onClick: () => {
                                    selectedScore = value;
                                    render();
                                },
                            }),
                        );
                    }
                    body.appendChild(scoresRow);
                    body.appendChild(
                        el('div', { className: 'scale' }, [
                            el('span', { textContent: '0 — Nada provável' }),
                            el('span', { textContent: '10 — Muito provável' }),
                        ]),
                    );

                    if (
                        config.attendant_mode === 'ask' &&
                        !attendantCode &&
                        Array.isArray(config.attendants) &&
                        config.attendants.length > 0
                    ) {
                        const select = el('select', {
                            onChange: (event) => {
                                const val = event.target.value;
                                selectedAttendantId = val ? Number(val) : null;
                            },
                        });
                        select.appendChild(
                            el('option', {
                                value: '',
                                textContent: 'Prefiro não informar',
                            }),
                        );
                        config.attendants.forEach((attendant) => {
                            const option = el('option', {
                                value: String(attendant.id),
                                textContent: attendant.name,
                            });
                            if (selectedAttendantId === attendant.id) {
                                option.selected = true;
                            }
                            select.appendChild(option);
                        });
                        body.appendChild(
                            el('div', { className: 'field' }, [
                                el('label', {
                                    className: 'label',
                                    textContent: 'Quem te atendeu? (opcional)',
                                }),
                                select,
                            ]),
                        );
                    }

                    const textarea = el('textarea', {
                        maxlength: 1000,
                        placeholder: 'Quer deixar algum comentário? (opcional)',
                        onInput: (event) => {
                            commentValue = event.target.value;
                        },
                    });
                    textarea.value = commentValue;
                    body.appendChild(
                        el('div', { className: 'field' }, [textarea]),
                    );

                    const submitBtn = el('button', {
                        type: 'button',
                        className: 'submit',
                        textContent: submitting
                            ? 'Enviando...'
                            : 'Enviar avaliação',
                        disabled:
                            submitting || selectedScore === null
                                ? 'true'
                                : null,
                        onClick: async () => {
                            if (submitting || selectedScore === null) {
                                return;
                            }
                            submitting = true;
                            render();

                            try {
                                const res = await fetch(
                                    `${baseUrl}/api/v1/widget/${encodeURIComponent(token)}/responses`,
                                    {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            Accept: 'application/json',
                                        },
                                        body: JSON.stringify({
                                            score: selectedScore,
                                            comment: commentValue || null,
                                            attendant_id: selectedAttendantId,
                                            attendant_code:
                                                attendantCode || null,
                                            source:
                                                customSource ||
                                                window.location.href.slice(
                                                    0,
                                                    100,
                                                ),
                                        }),
                                    },
                                );
                                if (res.ok) {
                                    submitted = true;
                                    sessionStorage.setItem(storageKey, '1');
                                }
                            } finally {
                                submitting = false;
                                render();
                            }
                        },
                    });
                    body.appendChild(submitBtn);
                }

                container.appendChild(
                    el('div', { className: 'card' }, [
                        el('div', { className: 'bar' }),
                        body,
                    ]),
                );
            }

            container.appendChild(
                el(
                    'button',
                    {
                        type: 'button',
                        className: 'trigger',
                        onClick: () => {
                            isOpen = !isOpen;
                            render();
                        },
                    },
                    [
                        createChatIcon(),
                        el('span', {
                            textContent: isOpen ? 'Fechar' : 'Avaliar',
                        }),
                    ],
                ),
            );
        }

        render();
        document.body.appendChild(host);
    }

    fetch(`${baseUrl}/api/v1/widget/${encodeURIComponent(token)}`, {
        headers: { Accept: 'application/json' },
    })
        .then((res) => (res.ok ? res.json() : null))
        .then((config) => {
            if (config && config.question) {
                mount(config);
            }
        })
        .catch(() => {
            // Falha silenciosa para não impactar a página hospedeira.
        });
})();

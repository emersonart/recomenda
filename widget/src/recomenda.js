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

    function mount(config) {
        const accent = config.color || '#18181b';
        const host = document.createElement('div');
        host.setAttribute('data-recomenda-widget', token);
        const shadow = host.attachShadow({ mode: 'open' });

        const style = document.createElement('style');
        style.textContent = `
            :host {
                all: initial;
                position: fixed;
                bottom: 20px;
                ${position}: 20px;
                z-index: 2147483000;
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                color: #18181b;
            }
            * { box-sizing: border-box; }
            .trigger {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                border: 0;
                border-radius: 9999px;
                padding: 10px 18px;
                font-size: 14px;
                font-weight: 600;
                color: #ffffff;
                background: ${accent};
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18);
                cursor: pointer;
            }
            .trigger:hover { opacity: 0.92; }
            .card {
                width: min(360px, calc(100vw - 32px));
                background: #ffffff;
                border: 1px solid #e4e4e7;
                border-radius: 14px;
                box-shadow: 0 18px 40px rgba(0, 0, 0, 0.16);
                overflow: hidden;
                margin-bottom: 10px;
            }
            .bar { height: 4px; background: ${accent}; }
            .body { padding: 16px; }
            .header {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 12px;
            }
            .org { font-size: 11px; color: #71717a; margin: 0 0 2px; }
            .question { font-size: 15px; font-weight: 600; line-height: 1.35; margin: 0; }
            .close {
                border: 0;
                background: transparent;
                color: #71717a;
                font-size: 18px;
                line-height: 1;
                cursor: pointer;
                padding: 2px 4px;
            }
            .scores {
                display: grid;
                grid-template-columns: repeat(11, minmax(0, 1fr));
                gap: 4px;
            }
            .score-btn {
                border: 1px solid #e4e4e7;
                background: #ffffff;
                border-radius: 6px;
                height: 32px;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                color: #18181b;
                font-variant-numeric: tabular-nums;
            }
            .score-btn:hover { border-color: #71717a; }
            .score-btn.active {
                background: ${accent};
                border-color: ${accent};
                color: #ffffff;
            }
            .scale {
                display: flex;
                justify-content: space-between;
                font-size: 11px;
                color: #71717a;
                margin: 6px 0 12px;
            }
            .field { margin-bottom: 10px; }
            .label { display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px; }
            select, textarea {
                width: 100%;
                border: 1px solid #e4e4e7;
                border-radius: 8px;
                padding: 8px 10px;
                font-family: inherit;
                font-size: 13px;
                color: #18181b;
                background: #ffffff;
            }
            textarea { resize: vertical; min-height: 68px; }
            .submit {
                width: 100%;
                border: 0;
                border-radius: 8px;
                padding: 10px 14px;
                font-size: 13px;
                font-weight: 600;
                color: #ffffff;
                background: ${accent};
                cursor: pointer;
            }
            .submit:disabled { opacity: 0.45; cursor: not-allowed; }
            .thanks { text-align: center; padding: 18px 8px; }
            .thanks h3 { margin: 0 0 6px; font-size: 16px; }
            .thanks p { margin: 0; font-size: 13px; color: #71717a; }
        `;

        let isOpen = false;
        let selectedScore = null;
        let selectedAttendantId = null;
        let commentValue = '';
        let submitting = false;
        let submitted = sessionStorage.getItem(storageKey) === '1';

        const container = el('div');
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
                el('button', {
                    type: 'button',
                    className: 'trigger',
                    textContent: isOpen ? 'Fechar' : 'Avaliar',
                    onClick: () => {
                        isOpen = !isOpen;
                        render();
                    },
                }),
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

/* Scoped settings and Classic Editor controls. */
(function (wp) {
    'use strict';
    const { __, sprintf } = wp.i18n;
    const t = (text) => __(text, 'uibms-seo');

    function init() {
        const tabRoot = document.querySelector('[data-uibms-tabs]');
        if (tabRoot) {
            const tabButtons = [...tabRoot.querySelectorAll('[data-uibms-tab]')];
            const tabPanels = [...tabRoot.querySelectorAll('[data-uibms-tab-panel]')];
            const saveBar = tabRoot.querySelector('[data-uibms-save-bar]');
            const settingsForm = tabRoot.querySelector('[data-uibms-settings-form]');
            const dirtyNotice = tabRoot.querySelector('[data-uibms-dirty-notice]');
            const tabIds = tabButtons.map((btn) => btn.dataset.uibmsTab);

            if (tabButtons.length && tabPanels.length) {
                tabRoot.classList.add('uibms-seo-tabs-ready');
                const activateTab = (id, focus, updateHash) => {
                    const target = tabIds.includes(id) ? id : tabIds[0];
                    tabButtons.forEach((btn) => {
                        const selected = btn.dataset.uibmsTab === target;
                        btn.setAttribute('aria-selected', selected ? 'true' : 'false');
                        btn.tabIndex = selected ? 0 : -1;
                        if (selected && focus) btn.focus();
                    });
                    tabPanels.forEach((panel) => {
                        panel.hidden = panel.dataset.uibmsTabPanel !== target;
                    });
                    if (saveBar) {
                        saveBar.hidden = target === 'migration';
                    }
                    if (updateHash && window.history && window.history.replaceState) {
                        const nextUrl = window.location.pathname + window.location.search + '#tab=' + encodeURIComponent(target);
                        window.history.replaceState(null, '', nextUrl);
                    }
                };
                const readHashTab = () => {
                    const raw = window.location.hash ? window.location.hash.slice(1) : '';
                    const match = raw.match(/^(?:tab=)?([a-z0-9_-]+)$/i);
                    return match && tabIds.includes(match[1]) ? match[1] : tabIds[0];
                };
                tabButtons.forEach((btn, idx) => {
                    btn.addEventListener('click', () => activateTab(btn.dataset.uibmsTab, false, true));
                    btn.addEventListener('keydown', (event) => {
                        let next = -1;
                        if (event.key === 'ArrowRight') next = (idx + 1) % tabButtons.length;
                        else if (event.key === 'ArrowLeft') next = (idx - 1 + tabButtons.length) % tabButtons.length;
                        else if (event.key === 'Home') next = 0;
                        else if (event.key === 'End') next = tabButtons.length - 1;
                        if (next !== -1) {
                            event.preventDefault();
                            activateTab(tabButtons[next].dataset.uibmsTab, true, true);
                        }
                    });
                });
                window.addEventListener('hashchange', () => activateTab(readHashTab(), false, false));
                activateTab(readHashTab(), false, false);
            }

            if (settingsForm && dirtyNotice) {
                const markDirty = (event) => {
                    if (event.target && event.target.name && event.target.name.startsWith('uibms_seo_settings[')) {
                        dirtyNotice.hidden = false;
                    }
                };
                settingsForm.addEventListener('input', markDirty);
                settingsForm.addEventListener('change', markDirty);
                settingsForm.addEventListener('submit', () => {
                    dirtyNotice.hidden = true;
                });
            }
        }

        const identity = document.querySelector('#uibms_identity_type');
        if (identity) {
            const updateBusiness = () => {
                const mode = identity.value;
                document.querySelectorAll('[data-uibms-business-row]').forEach((row) => {
                    const scope = row.dataset.uibmsBusinessRow;
                    const local = mode === 'LocalBusiness', service = mode === 'ServiceAreaBusiness';
                    const visible = (scope === 'both' && (local || service)) || (scope === 'local' && local) || (scope === 'service' && service);
                    row.hidden = !visible;
                    row.classList.toggle('hidden', !visible);
                    row.querySelectorAll('input, select, textarea, button').forEach((field) => {
                        field.disabled = !visible;
                    });
                });
            };
            identity.addEventListener('change', updateBusiness);
            updateBusiness();
            document.querySelectorAll('[data-uibms-business-hours]').forEach((day) => {
                const mode = day.querySelector('[data-uibms-hours-mode]');
                const intervals = day.querySelector('[data-uibms-hours-intervals]');
                const update = () => { intervals.hidden = mode.value !== 'open'; };
                mode.addEventListener('change', update);
                update();
            });
        }
        document.querySelectorAll('[data-uibms-schema]').forEach((panel) => {
            const select = panel.querySelector('[data-uibms-schema-type]');
            const search = panel.querySelector('[data-uibms-schema-search]');
            if (!select || !search) return;
            const update = () => {
                const value = select.value || panel.dataset.uibmsSchemaDefault;
                panel.querySelectorAll('[data-uibms-schema-property]').forEach((row) => {
                    row.hidden = !row.dataset.uibmsSchemaProperty.split(',').includes(value);
                });
                const query = search.value.trim().toLowerCase();
                Array.from(select.options).forEach((option) => {
                    option.hidden = !!query && !!option.value && option.value !== 'none'
                        && option.value !== select.value && !option.textContent.toLowerCase().includes(query)
                        && !(option.parentElement.label || '').toLowerCase().includes(query);
                });
            };
            search.addEventListener('input', update);
            select.addEventListener('change', update);
            update();
        });
        document.querySelectorAll('[data-uibms-image]').forEach((container) => {
            const input = container.querySelector('[data-uibms-image-id]');
            const preview = container.querySelector('[data-uibms-image-preview]');
            const choose = container.querySelector('[data-uibms-image-select]');
            const remove = container.querySelector('[data-uibms-image-remove]');
            if (!wp.media || !input || !choose || !remove || !preview) return;
            let frame;
            choose.addEventListener('click', () => {
                if (!frame) {
                    frame = wp.media({ title: t('Select social image'), library: { type: 'image' }, multiple: false });
                    frame.on('select', () => {
                        const image = frame.state().get('selection').first().toJSON();
                        input.value = String(image.id);
                        preview.textContent = '';
                        const thumb = document.createElement('img');
                        thumb.src = (image.sizes && image.sizes.thumbnail && image.sizes.thumbnail.url) || image.url;
                        thumb.alt = image.alt || '';
                        thumb.style.maxWidth = '150px';
                        thumb.style.height = 'auto';
                        preview.appendChild(thumb);
                        remove.hidden = false;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
                frame.open();
            });
            remove.addEventListener('click', () => {
                input.value = '0'; preview.textContent = ''; remove.hidden = true;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        const root = document.querySelector('[data-uibms-classic]');
        if (!root || !wp.apiFetch) return;
        const id = Number(root.dataset.uibmsClassic);
        if (!id) return;
        const metaFields = [...root.querySelectorAll('[name^="uibms_meta["]')];
        const status = root.querySelector('[data-uibms-preview-status]');
        let timer, sequence = 0, lastPayload = '';

        function count(name, value) {
            const node = root.querySelector('[data-uibms-count="' + name + '"]');
            if (!node) return;
            const size = Array.from(value || '').length;
            const description = name === 'description', min = description ? 70 : 30, max = description ? 160 : 60;
            let color = '#50575e', message = t('Short, but may be sufficient');
            if (size === 0) {
                message = description ? t('No description') : t('Missing resolved title');
                if (!description) color = '#b32d2e';
            } else if (size > max) {
                color = '#8a4b08'; message = t('May be truncated');
            } else if (size >= min) {
                color = '#006b36'; message = t('Suggested length');
            }
            node.style.color = color;
            node.textContent = sprintf(t('%1$d / %2$d suggested — %3$s'), size, max, message);
        }

        function payload() {
            const data = { meta: {}, text_only: true };
            metaFields.forEach((field) => {
                const match = field.name.match(/^uibms_meta\[(.+)\]$/);
                if (match && ['_uibms_seo_title', '_uibms_seo_description', '_uibms_seo_canonical'].includes(match[1])) data.meta[match[1]] = field.value;
            });
            const editor = wp.data && wp.data.select && wp.data.select('core/editor');
            if (editor && editor.getCurrentPostId && Number(editor.getCurrentPostId()) === id) {
                ['title', 'excerpt'].forEach((name) => {
                    let value = editor.getEditedPostAttribute(name);
                    if (value && typeof value.raw === 'string') value = value.raw;
                    if (typeof value === 'string' || typeof value === 'number') data[name] = value;
                });
                if (root.dataset.uibmsPreviewContent !== '0' && !(typeof data.excerpt === 'string' && data.excerpt.trim() && !/[<&\[]/.test(data.excerpt))) {
                    const content = editor.getEditedPostAttribute('content');
                    data.content = typeof content === 'string' ? content : (content?.raw || '');
                }
                return data;
            }
            [['title', 'title'], ['excerpt', 'excerpt']].forEach(([name, elementId]) => {
                const field = document.getElementById(elementId);
                if (field) data[name] = field.value;
            });
            if (root.dataset.uibmsPreviewContent !== '0' && !(typeof data.excerpt === 'string' && data.excerpt.trim() && !/[<&\[]/.test(data.excerpt))) {
                const tiny = window.tinymce && window.tinymce.get('content');
                const field = document.getElementById('content');
                data.content = tiny && !tiny.isHidden() ? tiny.getContent() : (field ? field.value : undefined);
            }
            return data;
        }

        function refresh(force) {
            const data = payload(), serialized = JSON.stringify(data);
            if (!force && serialized === lastPayload) return;
            lastPayload = serialized;
            window.clearTimeout(timer);
            const request = ++sequence;
            status.textContent = t('Updating preview…');
            timer = window.setTimeout(() => {
                wp.apiFetch({ path: '/uibms-seo/v1/preview/' + id, method: 'POST', data })
                    .then((result) => {
                        if (request !== sequence) return;
                        ['title', 'description', 'url'].forEach((name) => {
                            const node = root.querySelector('[data-uibms-preview-' + name + ']');
                            if (node) node.textContent = result[name] || '';
                        });
                        ['title', 'description'].forEach((name) => {
                            count(name, result[name]);
                            const field = root.querySelector('#_uibms_seo_' + name);
                            if (field) field.placeholder = result['automatic_' + name] || t('Automatic');
                        });
                        status.textContent = result.protected ? t('Protected or non-public content will not receive plugin-generated public metadata.') : '';
                    })
                    .catch(() => {
                        if (request === sequence) status.textContent = t('Preview and character guidance are temporarily unavailable. Metadata can still be saved.');
                    });
            }, 800);
        }

        root.addEventListener('input', () => refresh(false));
        root.addEventListener('change', () => refresh(false));
        document.addEventListener('input', (event) => {
            if (['title', 'excerpt', 'content', '_thumbnail_id'].includes(event.target.id)) refresh(false);
        });
        document.addEventListener('change', (event) => {
            if (['title', 'excerpt', 'content', '_thumbnail_id'].includes(event.target.id)) refresh(false);
        });
        if (window.tinymce) {
            const connect = (editor) => {
                if (editor && editor.id === 'content') editor.on('input change undo redo', () => refresh(false));
            };
            connect(window.tinymce.get('content'));
            window.tinymce.on('AddEditor', (event) => connect(event.editor));
        }
        // Gutenberg fallback metaboxes also react to unsaved document edits.
        if (wp.data && wp.data.select && wp.data.select('core/editor') && wp.data.subscribe) {
            wp.data.subscribe(() => refresh(false));
        }
        refresh(true);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})(window.wp);

/* Native WordPress editor extension; no frontend asset or build dependency. */
(function (wp, config) {
    'use strict';
    if (!wp || !wp.plugins || !wp.data || !wp.editor || !wp.components) return;
    const Panel = wp.editor.PluginDocumentSettingPanel || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
    if (!Panel) return;
    const h = wp.element.createElement;
    const { useEffect, useState } = wp.element;
    const { useSelect, useDispatch } = wp.data;
    const { TextControl, TextareaControl, SelectControl, PanelBody, Button, Notice } = wp.components;
    const { MediaUpload, MediaUploadCheck } = wp.blockEditor;
    const { __, sprintf } = wp.i18n;
    const t = (text) => __(text, 'uibms-seo');
    const key = (name) => '_uibms_seo_' + name;
    const fieldNames = ['title', 'description', 'canonical', 'index', 'follow', 'social_title', 'social_description', 'social_image'];
    const asString = (value) => typeof value === 'string' ? value : (value && typeof value.raw === 'string' ? value.raw : '');

    function Count({ value, description, pending, unavailable }) {
        if (unavailable) {
            return h('p', { className: 'description', role: 'status' }, t('Automatic character guidance unavailable.'));
        }
        if (pending) {
            return h('p', { className: 'description', role: 'status' }, t('Updating character guidance…'));
        }
        const count = Array.from(value || '').length;
        const min = description ? 70 : 30;
        const max = description ? 160 : 60;
        let color = '#50575e', message = t('Short, but may be sufficient');
        if (count === 0) {
            message = description ? t('No description') : t('Missing resolved title');
            if (!description) color = '#b32d2e';
        } else if (count > max) {
            color = '#8a4b08'; message = t('May be truncated');
        } else if (count >= min) {
            color = '#006b36'; message = t('Suggested length');
        }
        return h('p', { className: 'description', style: { color }, 'aria-live': 'polite' },
            sprintf(t('%1$d / %2$d suggested — %3$s'), count, max, message));
    }

    function SEO() {
        const draft = useSelect((select) => {
            const editor = select('core/editor');
            if (!editor || !editor.getCurrentPostId) return null;
            return {
                id: editor.getCurrentPostId(),
                type: editor.getCurrentPostType(),
                meta: editor.getEditedPostAttribute('meta'),
                title: asString(editor.getEditedPostAttribute('title')),
                content: asString(editor.getEditedPostAttribute('content')),
                excerpt: asString(editor.getEditedPostAttribute('excerpt')),
                featured_media: Number(editor.getEditedPostAttribute('featured_media')) || 0
            };
        }, []);
        const { editPost } = useDispatch('core/editor');
        const [result, setResult] = useState(null);
        const [failed, setFailed] = useState(false);
        const meta = draft && draft.meta && typeof draft.meta === 'object' ? draft.meta : {};
        const supported = !!(draft && draft.id && Object.prototype.hasOwnProperty.call(meta, key('title')));
        const snapshot = supported ? JSON.stringify({
            title: draft.title,
            content: draft.content,
            excerpt: draft.excerpt,
            featured_media: draft.featured_media,
            meta: Object.fromEntries(fieldNames.map((name) => [key(name), meta[key(name)] ?? (name === 'social_image' ? 0 : '')]))
        }) : '';
        const postId = draft && draft.id;

        useEffect(() => {
            if (!supported) return;
            let cancelled = false;
            setFailed(false);
            const timer = window.setTimeout(() => {
                wp.apiFetch({ path: '/uibms-seo/v1/preview/' + postId, method: 'POST', data: JSON.parse(snapshot) })
                    .then((data) => {
                        if (!cancelled) setResult({ postId, snapshot, data });
                    })
                    .catch(() => {
                        if (!cancelled) setFailed(true);
                    });
            }, 350);
            return () => { cancelled = true; window.clearTimeout(timer); };
        }, [supported, postId, snapshot]);

        if (!supported) return null;
        const resolved = result && result.postId === postId ? result.data : {};
        const pending = !failed && (!result || result.postId !== postId || result.snapshot !== snapshot);
        const get = (name) => meta[key(name)] ?? (name === 'social_image' ? 0 : '');
        const change = (name, value) => {
            const latest = wp.data.select('core/editor').getEditedPostAttribute('meta') || {};
            editPost({ meta: Object.assign({}, latest, { [key(name)]: value }) });
        };
        const automatic = (name, label) => h('div', null,
            h(TextControl, {
                label,
                value: get(name),
                placeholder: (name === 'title' ? resolved.automatic_title : '') || t('Automatic'),
                onChange: (value) => change(name, value),
                help: t('Leave empty to use automatic metadata.')
            }),
            get(name) !== '' && h(Button, { variant: 'link', onClick: () => change(name, '') }, t('Reset to automatic'))
        );
        const descriptionField = h('div', null,
            h(TextareaControl, {
                label: t('Meta description'),
                value: get('description'),
                placeholder: resolved.automatic_description || t('Automatic'),
                onChange: (value) => change('description', value),
                rows: 3,
                help: t('Leave empty to use automatic metadata.')
            }),
            get('description') !== '' && h(Button, { variant: 'link', onClick: () => change('description', '') }, t('Reset to automatic'))
        );
        const valueForCount = (name) => !pending && !failed ? (resolved[name] || '') :
            (get(name).trim().replace(/\s+/g, ' ') || (resolved[name] || ''));
        const countPending = (name) => pending && get(name) === '';
        const imageId = Number(get('social_image')) || 0;
        return h(Panel, { name: 'seo', title: t('SEO') },
            config && (config.outputEnabled === false || config.outputEnabled === '0') && h(Notice, { status: 'warning', isDismissible: false },
                t('Metadata output is paused. Review Settings → SEO before switching from another SEO plugin.')),
            automatic('title', t('SEO title')),
            h(Count, { value: valueForCount('title'), pending: countPending('title'), unavailable: failed && get('title') === '' }),
            descriptionField,
            h(Count, { value: valueForCount('description'), description: true, pending: countPending('description'), unavailable: failed && get('description') === '' }),
            failed && h('p', { role: 'status', className: 'description' }, t('Live preview is temporarily unavailable. Custom character counts and metadata saving remain available.')),
            h(PanelBody, { title: t('Search preview'), initialOpen: false },
                pending && h('p', { role: 'status' }, t('Updating preview…')),
                !failed && !pending && h('div', null,
                    h('p', { className: 'description', style: { overflowWrap: 'anywhere' } }, resolved.url || ''),
                    h('p', { style: { color: '#1d4ed8', overflowWrap: 'anywhere' } }, h('strong', null, resolved.title || '')),
                    h('p', { style: { overflowWrap: 'anywhere' } }, resolved.description || ''),
                    resolved.protected && h('p', { role: 'status' }, t('Protected or non-public content will not receive plugin-generated public metadata.'))
                ),
                h('p', { className: 'description' }, t('Illustrative preview. Actual search results may differ. URLs may change before publication.'))
            ),
            h(PanelBody, { title: t('Social sharing'), initialOpen: false },
                h(TextControl, { label: t('Social title'), value: get('social_title'), placeholder: resolved.title || t('Inherit SEO title'), onChange: (value) => change('social_title', value) }),
                h(TextareaControl, { label: t('Social description'), value: get('social_description'), placeholder: resolved.description || t('Inherit meta description'), onChange: (value) => change('social_description', value), rows: 3 }),
                h('p', null, h('strong', null, t('Social image'))),
                h(MediaUploadCheck, null, h(MediaUpload, {
                    onSelect: (media) => change('social_image', Number(media.id) || 0),
                    allowedTypes: ['image'],
                    value: imageId || undefined,
                    render: ({ open }) => h(Button, { variant: 'secondary', onClick: open }, imageId ? t('Replace image') : t('Select image'))
                })),
                imageId > 0 && h('p', null, sprintf(t('Selected image ID: %d'), imageId), ' ',
                    h(Button, { variant: 'link', onClick: () => change('social_image', 0) }, t('Reset to automatic'))),
                h('p', { className: 'description' }, t('Automatic: featured image, then global fallback. Suggested dimensions: 1200 × 630 pixels.'))
            ),
            h(PanelBody, { title: t('Advanced'), initialOpen: false },
                h(TextControl, {
                    label: t('Canonical URL'),
                    value: get('canonical'),
                    placeholder: t('Automatic'),
                    onChange: (value) => change('canonical', value),
                    help: t('Use an absolute HTTP or HTTPS URL without a fragment. Invalid values are ignored.')
                }),
                h(SelectControl, {
                    label: t('Indexing'),
                    value: get('index'),
                    options: [{ label: t('Inherit'), value: '' }, { label: t('Do not index'), value: 'noindex' }],
                    onChange: (value) => change('index', value)
                }),
                h(SelectControl, {
                    label: t('Following links'),
                    value: get('follow'),
                    options: [{ label: t('Inherit'), value: '' }, { label: t('Do not follow'), value: 'nofollow' }],
                    onChange: (value) => change('follow', value)
                }),
                h('p', { className: 'description' }, t('Inherited privacy and indexing restrictions cannot be overridden here.'))
            )
        );
    }

    wp.plugins.registerPlugin('uibms-seo', { render: SEO, icon: null });
})(window.wp, window.uibmsSEO);

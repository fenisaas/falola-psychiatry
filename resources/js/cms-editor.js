function snapshot(value) {
    return JSON.parse(JSON.stringify(value));
}

async function fetchJson(url, { method = 'GET', data } = {}) {
    const headers = { Accept: 'application/json' };
    const isUpload = data instanceof FormData;

    if (method !== 'GET') {
        headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;

        if (!isUpload) {
            headers['Content-Type'] = 'application/json';
        }
    }

    const response = await fetch(url, {
        method,
        headers,
        body: isUpload ? data : data === undefined ? undefined : JSON.stringify(data),
        credentials: 'same-origin',
    });

    const payload = response.headers.get('Content-Type')?.includes('application/json')
        ? await response.json()
        : {};

    if (!response.ok) {
        throw Object.assign(new Error(payload.message || 'The request could not be completed.'), {
            status: response.status,
            fields: payload.errors ?? {},
        });
    }

    return payload;
}

function fileDetails(image) {
    if (!image) {
        return '';
    }

    const dimensions = image.width && image.height ? `${image.width} × ${image.height}` : '';
    const size = image.bytes ? `${Math.max(1, Math.round(image.bytes / 1024))} KB` : '';

    return [image.source, dimensions, size].filter(Boolean).join(' · ');
}

function pageEditor() {
    return {
        form: {},
        saved: {},
        media: {},
        urls: {},
        version: '',
        status: '',
        number: 1,
        section: '',
        anchorPrefix: '',
        pageTitle: '',
        tab: 'edit',
        previewVisible: true,
        viewport: 'desktop',
        viewports: { desktop: 1440, tablet: 820, mobile: 390 },
        previewUrl: '',
        previewSource: '',
        previewLoading: false,
        previewRefresh: 0,
        previewSection: null,
        sectionHidden: false,
        saving: false,
        errors: {},
        message: '',
        messageTone: '',

        init() {
            const data = JSON.parse(this.$el.dataset.state);
            this.applyRevision(data);
            this.urls = data.urls;
            this.section = data.initialSection;
            this.anchorPrefix = data.anchorPrefix;
            this.pageTitle = data.pageTitle;
            this.media = data.media ?? {};
            if (data.urls.preview) {
                this.refreshPreview();
            }

            this.beforeUnload = event => {
                if (this.dirty) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            };
            window.addEventListener('beforeunload', this.beforeUnload);

            this.$nextTick(() => {
                if (this.$refs.previewViewport) {
                    this.observer = new ResizeObserver(() => this.measurePreview());
                    this.observer.observe(this.$refs.previewViewport);
                }
            });
        },

        destroy() {
            window.removeEventListener('beforeunload', this.beforeUnload);
            this.observer?.disconnect();
        },

        get dirty() {
            return JSON.stringify(this.form) !== JSON.stringify(this.saved);
        },

        get statusLabel() {
            if (this.dirty) {
                return 'Draft (unsaved changes)';
            }

            return this.status === 'draft' ? 'Saved draft · awaiting publication' : 'Published';
        },

        get fullPreviewUrl() {
            return this.previewUrl ? `${this.previewUrl}#${this.anchorPrefix}${this.section}` : this.urls.preview;
        },

        applyRevision(revision) {
            this.saved = snapshot(revision.content);
            this.form = snapshot(revision.content);
            this.version = revision.version;
            this.number = revision.number;
            this.status = revision.status;
        },

        sectionDirty(section) {
            return JSON.stringify(this.form[section]) !== JSON.stringify(this.saved[section]);
        },

        sectionHasErrors(section) {
            return Object.keys(this.errors).some(key => key.startsWith(`content.${section}.`));
        },

        selectSection(section) {
            this.section = section;
            this.tab = 'edit';
            this.previewSection = section;

            this.$nextTick(() => {
                this.$refs.contentScroller.scrollTop = 0;
                if (!this.previewLoading) {
                    this.findSection();
                }
            });
        },

        async mutate(action) {
            if (this.saving) {
                return;
            }

            this.saving = true;
            this.message = '';
            this.errors = {};
            try {
                const result = await fetchJson(this.urls[action], {
                    method: action === 'draft' ? 'PUT' : 'POST',
                    data: { content: this.form, version: this.version, ...this.saveOptions?.(action) },
                });
                this.applyRevision(result);
                this.messageTone = 'success';
                this.message = action === 'draft' ? 'Draft saved.' : `${this.pageTitle} changes published.`;
                this.afterSave?.(result, action);
                if (this.$refs.previewViewport) {
                    await this.refreshPreview(true);
                }
            } catch (error) {
                this.showErrors(error);
            } finally {
                this.saving = false;
            }
        },

        showErrors(error) {
            this.errors = error.fields ?? {};
            this.messageTone = 'error';
            this.message = this.errors.version?.[0]
                || (Object.keys(this.errors).length ? 'Review the highlighted fields and try again.' : error.message);

            const field = Object.keys(this.errors).find(key => key.startsWith('content.'));
            if (field && this.$refs.contentScroller) {
                this.selectSection(field.split('.')[1]);
            }

            this.$nextTick(() => {
                this.$refs.contentScroller?.querySelector(
                    `[data-editor-section="${this.section}"] [aria-invalid="true"]`,
                )?.scrollIntoView({ block: 'nearest' });
                this.$refs.feedback?.focus({ preventScroll: true });
            });
        },

        discardChanges() {
            if (!this.dirty || !window.confirm('Discard the unsaved changes in this editor?')) {
                return;
            }

            this.form = snapshot(this.saved);
            this.errors = {};
            this.messageTone = 'success';
            this.message = 'Unsaved changes discarded.';
            this.refreshPreview(true);
        },

        openPreview() {
            this.tab = 'preview';
            this.previewVisible = true;
            this.refreshPreview(true);
        },

        hidePreview() {
            this.tab = 'edit';
            this.previewVisible = false;
            this.$nextTick(() => this.$refs.previewAction.focus());
        },

        async refreshPreview(locate = false) {
            const request = ++this.previewRefresh;
            const working = this.dirty;
            this.previewLoading = true;
            this.previewSection = locate ? this.section : null;
            this.sectionHidden = false;

            try {
                const url = new URL(this.urls.preview, window.location.origin);
                if (working) {
                    const result = await fetchJson(this.urls.workingPreview, { method: 'POST', data: { content: this.form } });
                    url.search = new URL(result.url, window.location.origin).search;
                } else {
                    url.searchParams.set('revision', this.version.split(':')[0]);
                }

                if (request !== this.previewRefresh) {
                    return;
                }

                url.searchParams.set('view', request);
                this.previewSource = working ? 'Unsaved preview' : `${this.status === 'draft' ? 'Saved draft' : 'Published'} · revision ${this.number}`;
                this.previewUrl = url.pathname + url.search;
            } catch (error) {
                if (request === this.previewRefresh) {
                    this.previewLoading = false;
                    this.showErrors(error);
                }
            }
        },

        changeViewport(viewport) {
            this.viewport = viewport;
            this.previewSection = this.section;
            this.$nextTick(() => {
                this.measurePreview();
                requestAnimationFrame(() => this.findSection());
            });
        },

        previewLoaded() {
            if (!this.previewUrl) {
                return;
            }

            this.previewLoading = false;
            this.measurePreview();
            requestAnimationFrame(() => this.findSection());
        },

        measurePreview() {
            const viewport = this.$refs.previewViewport;
            const frame = this.$refs.previewFrame;
            if (!viewport.clientWidth || !viewport.clientHeight) {
                return;
            }

            const width = this.viewports[this.viewport];
            const scale = Math.min(viewport.clientWidth / width, 1);
            viewport.style.setProperty('--homepage-preview-scale', scale);
            frame.style.width = `${width}px`;
            frame.style.height = `${Math.ceil(viewport.clientHeight / scale)}px`;
        },

        findSection() {
            if (!this.previewSection || !this.$refs.previewViewport.clientHeight) {
                return;
            }

            const frame = this.$refs.previewFrame;
            const previewDocument = frame.contentDocument;
            const target = previewDocument?.getElementById(`${this.anchorPrefix}${this.previewSection}`)
                ?? previewDocument?.querySelector(`[data-cms-section="${CSS.escape(this.previewSection)}"]`);
            this.sectionHidden = !target;

            if (target) {
                const header = previewDocument.querySelector('header');
                const top = target.getBoundingClientRect().top + frame.contentWindow.scrollY - (header?.offsetHeight ?? 0);
                frame.contentWindow.scrollTo({ top, behavior: 'instant' });
            }
        },

        imageDetails: fileDetails,

        pickImage(section, index = null) {
            if (!this.saving) {
                this.$dispatch('cms-media-open', { section, index });
            }
        },

        chooseImage({ image, context }) {
            this.media[image.id] = image;
            this.form[context.section].image = { media_id: image.id, alt: image.alt };
        },
    };
}

export function homepageEditor() {
    const editor = pageEditor();
    const chooseImage = editor.chooseImage;

    return Object.assign(editor, {
        slideIndex: 0,

        chooseImage({ image, context }) {
            if (context.section !== 'hero') {
                chooseImage.call(this, { image, context });
                return;
            }

            this.media[image.id] = image;
            const reference = { media_id: image.id, alt: image.alt };

            if (context.index === null) {
                this.form.hero.images.push({ ...reference, position: 'center' });
            } else {
                const position = this.form.hero.images[context.index]?.position ?? 'center';
                this.form.hero.images[context.index] = { ...reference, position };
            }
        },

        openSlide(index) {
            this.slideIndex = index;
            this.$refs.slideDialog.showModal();
        },

        moveSlide(destination) {
            const images = this.form.hero.images;
            if (destination < 0 || destination >= images.length) {
                return;
            }

            const [image] = images.splice(this.slideIndex, 1);
            images.splice(destination, 0, image);
            this.slideIndex = destination;
        },

        replaceSlide() {
            this.$refs.slideDialog.close();
            this.pickImage('hero', this.slideIndex);
        },

        removeSlide() {
            this.form.hero.images.splice(this.slideIndex, 1);
            this.$refs.slideDialog.close();
        },
    });
}

export function aboutEditor() {
    return Object.assign(pageEditor(), {
        addListItem(items, button) {
            items.push(JSON.parse(button.dataset.blank));
            this.$nextTick(() => {
                const rows = button.closest('[data-about-list]').querySelectorAll('details');
                const row = rows[rows.length - 1];
                row.open = true;
                row.querySelector('input, textarea').focus();
            });
        },

        moveListItem(items, index, destination) {
            if (destination < 0 || destination >= items.length) {
                return;
            }

            const [item] = items.splice(index, 1);
            items.splice(destination, 0, item);
        },
    });
}

export function servicesEditor() {
    const editor = pageEditor();
    const initialize = editor.init;

    return Object.assign(editor, {
        query: '',
        cards: {},
        publicListing: null,
        selectedService: null,
        orderEditing: false,
        dragging: null,
        orderMessage: '',

        init() {
            initialize.call(this);
            const data = JSON.parse(this.$el.dataset.state);
            this.cards = data.cards ?? {};
            this.publicListing = data.publicListing ?? null;

            const params = new URLSearchParams(window.location.search);
            if (data.urls.preview && params.get('section') === 'listing') {
                this.selectSection('listing');
                const service = params.get('service');
                if (Object.hasOwn(this.form.listing.metadata, service)) {
                    this.selectedService = service;
                    this.$nextTick(() => document.getElementById('service-' + service)?.querySelector('summary')?.focus());
                }
            }
        },

        filteredServices() {
            const term = this.query.trim().toLocaleLowerCase();
            return this.form.listing?.order.filter(slug => [this.cards[slug].name, this.form.listing.metadata[slug].summary]
                .some(value => value?.toLocaleLowerCase().includes(term))) ?? [];
        },

        hasServiceChanges(slug) {
            const published = this.publicListing.metadata[slug];
            const working = this.form.listing.metadata[slug];
            return this.publicListing.order.indexOf(slug) !== this.form.listing.order.indexOf(slug)
                || published.summary !== working.summary || published.alt !== working.alt;
        },

        beginOrdering() {
            this.query = '';
            this.orderEditing = true;
            this.$nextTick(() => this.$refs.orderTools.focus());
        },

        moveService(slug, destination, name) {
            const order = this.form.listing.order;
            const index = order.indexOf(slug);
            if (!Number.isInteger(destination) || destination < 0 || destination >= order.length || destination === index || index < 0) {
                return;
            }

            order.splice(index, 1);
            order.splice(destination, 0, slug);
            this.orderMessage = name + ' moved to position ' + (destination + 1) + ' of ' + order.length + '.';
        },

        startDrag(event, slug) {
            this.dragging = slug;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', slug);
        },

        dropService(destination) {
            if (this.dragging && this.orderEditing && !this.query.trim() && !this.saving) {
                this.moveService(this.dragging, this.form.listing.order.indexOf(destination), this.cards[this.dragging].name);
            }
            this.dragging = null;
        },
    });
}

export function cmsMediaPicker() {
    return {
        catalogUrl: '',
        uploadUrl: '',
        images: [],
        current: 1,
        last: 1,
        search: '',
        context: null,
        loading: false,
        uploading: false,
        uploadFile: null,
        uploadAlt: '',
        error: '',
        loadId: 0,

        init() {
            this.catalogUrl = this.$el.dataset.catalog;
            this.uploadUrl = this.$el.dataset.upload;
        },

        async openPicker(context) {
            if (this.uploading) {
                return;
            }

            this.context = context;
            this.search = '';
            this.error = '';
            this.uploadFile = null;
            this.uploadAlt = '';
            this.$refs.file.value = '';
            this.$refs.picker.showModal();
            await this.load(1);
        },

        async load(page) {
            const request = ++this.loadId;
            this.loading = true;
            this.error = '';
            try {
                const url = new URL(this.catalogUrl, window.location.origin);
                url.searchParams.set('search', this.search);
                url.searchParams.set('page', page);
                const result = await fetchJson(url);
                if (request === this.loadId) {
                    this.images = result.data;
                    this.current = result.current_page;
                    this.last = result.last_page;
                }
            } catch (error) {
                if (request === this.loadId) {
                    this.error = error.message;
                }
            } finally {
                if (request === this.loadId) {
                    this.loading = false;
                }
            }
        },

        async upload() {
            if (!this.uploadFile || this.uploading) {
                return;
            }

            this.uploading = true;
            this.error = '';
            const data = new FormData();
            data.append('image', this.uploadFile);
            data.append('alt', this.uploadAlt);

            try {
                const result = await fetchJson(this.uploadUrl, { method: 'POST', data });
                if (this.$refs.picker.open) {
                    this.choose(result.image);
                }
            } catch (error) {
                this.error = error.fields?.image?.[0] || error.fields?.alt?.[0] || error.message;
            } finally {
                this.uploading = false;
            }
        },

        choose(image) {
            this.$dispatch('cms-media-picked', { image, context: this.context });
            this.$refs.picker.close();
        },

        imageDetails: fileDetails,
    };
}

export function serviceEditor() {
    const editor = pageEditor();

    const {
        init: initialize,
        destroy: destroyEditor,
        applyRevision,
        selectSection: selectEditorSection,
        refreshPreview: refreshEditorPreview,
        previewLoaded: editorPreviewLoaded,
    } = editor;

    return Object.assign(editor, {
        workspace: 'content',
        serviceQuery: '',
        previewError: false,
        historyPreview: false,
        historyStale: false,
        previewTimer: null,
        previousPreviewScroll: 0,

        init() {
            this.workspace = this.$el.dataset.workspace;
            initialize.call(this);

            this.$watch('form', () => {
                clearTimeout(this.previewTimer);
                if (this.dirty && this.previewVisible && !this.historyPreview) {
                    this.previewTimer = setTimeout(() => {
                        if (!this.saving && this.previewVisible && !this.historyPreview) {
                            this.refreshPreview();
                        }
                    }, 500);
                }
            });
        },

        destroy() {
            clearTimeout(this.previewTimer);
            destroyEditor.call(this);
        },

        applyRevision(revision) {
            this.historyStale ||= Boolean(this.version && this.version !== revision.version);
            applyRevision.call(this, revision);
        },

        matchesService(name) {
            return name.toLowerCase().includes(this.serviceQuery.trim().toLowerCase());
        },

        visibleServices() {
            return [...this.$el.querySelectorAll('.individual-service-link')].some(link => this.matchesService(link.dataset.name));
        },

        switchService(event, destination) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            const url = new URL(destination, window.location.origin);
            if (url.pathname === window.location.pathname || this.saving
                || (this.dirty && !window.confirm('Leave this service and discard your unsaved changes?'))) {
                if (event.target instanceof HTMLSelectElement) {
                    event.target.value = event.target.dataset.current;
                }

                return;
            }

            if (this.workspace !== 'content') {
                url.searchParams.set('workspace', this.workspace);
            }
            window.removeEventListener('beforeunload', this.beforeUnload);
            window.location.assign(url);
        },

        setWorkspace(workspace) {
            this.workspace = workspace;
            const url = new URL(window.location.href);
            url.searchParams.set('workspace', workspace);
            if (workspace !== 'history') {
                url.searchParams.delete('history_page');
            }
            if (workspace === 'history' && this.historyStale && !this.dirty) {
                window.location.replace(url);
                return;
            }

            window.history.replaceState(null, '', url);
            if (workspace !== 'history' && this.historyPreview) {
                this.refreshPreview();
            }
            this.$refs.contentScroller.scrollTop = 0;
        },

        selectSection(section) {
            if (section === 'hero' && (this.errors['content.hero.image'] || this.errors['content.hero.image.alt']
                || this.errors['content.hero.image.media_id'] || this.errors['content.hero.position_x'] || this.errors['content.hero.position_y'])) {
                this.setWorkspace('media');
            } else if (section === 'seo') {
                this.setWorkspace('settings');
            } else {
                this.setWorkspace(section === 'listing' ? 'media' : 'content');
            }

            selectEditorSection.call(this, section);
            const details = this.$refs.contentScroller.querySelector(`details[data-editor-section="${section}"]`);
            if (details) {
                details.open = true;
            }
        },

        moveConcern(index, direction) {
            const items = this.form.concerns.items;
            const destination = index + direction;
            if (destination >= 0 && destination < items.length) {
                [items[index], items[destination]] = [items[destination], items[index]];
            }
        },

        refreshPreview(locate = false) {
            this.historyPreview = false;
            this.previewError = false;
            const frame = this.$refs.previewFrame;
            this.previousPreviewScroll = !locate && frame?.contentDocument ? frame.contentWindow.scrollY : 0;
            return refreshEditorPreview.call(this, locate);
        },

        previewLoaded() {
            const frame = this.$refs.previewFrame;
            if (this.previewUrl && !frame.contentDocument?.querySelector('[data-service-preview]')) {
                this.previewError = true;
                this.previewLoading = false;

                return;
            }

            editorPreviewLoaded.call(this);
            if (this.previousPreviewScroll && frame.contentDocument) {
                frame.contentWindow.scrollTo(0, this.previousPreviewScroll);
            }
        },

        previewHistory(url, number) {
            clearTimeout(this.previewTimer);
            this.previewRefresh++;
            this.previewError = false;
            this.historyPreview = true;
            this.previewVisible = true;
            this.previewLoading = true;
            this.previewSection = null;
            this.sectionHidden = false;
            this.previousPreviewScroll = 0;
            this.tab = 'preview';
            this.previewSource = `Viewing revision ${number}`;
            this.previewUrl = url + '&view=' + this.previewRefresh;
        },

        confirmRestore(event) {
            const warning = this.dirty
                ? 'Discard your unsaved changes and restore this revision as a new draft?'
                : 'Restore this revision as a new draft? The published page will stay live.';
            if (this.saving || !window.confirm(warning)) {
                event.preventDefault();

                return;
            }
            window.removeEventListener('beforeunload', this.beforeUnload);
        },
    });
}

export function practicePageEditor() {
    const editor = pageEditor();
    const { init, destroy, previewLoaded, refreshPreview } = editor;

    return Object.assign(editor, {
        previewError: false,
        previewTimer: null,

        init() {
            init.call(this);
            this.$watch('form', () => {
                clearTimeout(this.previewTimer);
                if (this.dirty && this.previewVisible) {
                    this.previewTimer = setTimeout(() => {
                        if (!this.saving && this.previewVisible) {
                            this.refreshPreview();
                        }
                    }, 600);
                }
            });
        },

        destroy() {
            clearTimeout(this.previewTimer);
            destroy.call(this);
        },

        refreshPreview(locate = false) {
            this.previewError = false;
            return refreshPreview.call(this, locate);
        },

        previewLoaded() {
            if (this.previewUrl && !this.$refs.previewFrame.contentDocument?.querySelector('[data-cms-section]')) {
                this.previewError = true;
                this.previewLoading = false;
                return;
            }
            previewLoaded.call(this);
        },

        movePolicy(key, direction) {
            const order = this.form.policies.order;
            const index = order.indexOf(key);
            const next = index + direction;
            if (next >= 0 && next < order.length) {
                [order[index], order[next]] = [order[next], order[index]];
            }
        },

        policyError(key, field) {
            return this.errors[`content.policies.entries.${key}.${field}`]?.[0] || '';
        },
    });
}

export function testimonialsEditor() {
    return collectionEditor({
        title: 'Testimonials',
        entry: 'Testimonial',
        empty: () => ({ quote: '', name: null, rating: null, source: null, visible: false, confirm: false }),
        searchable: item => [item.quote, item.name || 'Anonymous'],
        ready: item => item?.quote.trim(),
    });
}

function collectionEditor(profile) {
    const editor = pageEditor();
    const { init, destroy, applyRevision, mutate } = editor;

    return Object.defineProperties(editor, Object.getOwnPropertyDescriptors({
        selected: '',
        workspace: 'content',
        metadata: {},
        query: '',
        filter: '',
        dragged: null,
        previewTimer: null,
        previewError: false,
        publishedOnly: false,
        historyPreview: null,
        historyEntries: [],
        historyLoading: false,
        historyPage: 1,
        historyMore: false,

        init() {
            const data = JSON.parse(this.$el.dataset.state);
            this.selected = data.content.items[0]?.id ?? '';
            init.call(this);
            this.pageTitle = profile.title;

            this.$watch('form', () => {
                clearTimeout(this.previewTimer);
                if (this.dirty && profile.ready(this.current) && !this.publishedOnly && !this.historyPreview) {
                    this.previewTimer = setTimeout(() => {
                        if (!this.saving) {
                            this.refreshPreview();
                        }
                    }, 450);
                }
            });

            if (new URLSearchParams(window.location.search).get('add') === '1') {
                this.addEntry();
            }
        },

        destroy() {
            clearTimeout(this.previewTimer);
            destroy.call(this);
        },

        get current() {
            return this.form.items?.find(item => item.id === this.selected);
        },

        get authorizationMessage() {
            const record = this.metadata[this.selected];
            if (!record?.recorded) {
                return record?.status === 'Published' ? 'Existing published entry · authorization verification pending.' : 'No authorization confirmation recorded.';
            }

            const previous = this.saved.items?.find(item => item.id === this.selected);
            if (['quote', 'name', 'rating', 'source'].some(field => this.current[field] !== previous?.[field])) {
                return 'This material change requires a new authorization confirmation.';
            }

            return `Confirmed by ${record.recorded_by} on ${new Date(record.recorded_at).toLocaleDateString()}.`;
        },

        applyRevision(revision) {
            applyRevision.call(this, revision);
            this.metadata = revision.metadata;
        },

        filtered() {
            const query = this.query.trim().toLowerCase();
            return (this.form.items ?? []).filter(item =>
                (!this.filter || this.entryStatus(item.id) === this.filter)
                && profile.searchable(item).some(text => text.toLowerCase().includes(query)));
        },

        entryIndex(id) {
            return this.form.items.findIndex(item => item.id === id);
        },

        entryStatus(id) {
            return this.metadata[id]?.status ?? 'Draft';
        },

        fieldError(field) {
            return this.errors[`content.items.${this.entryIndex(this.selected)}.${field}`]?.[0] ?? '';
        },

        discardBeforeSelection() {
            if (this.saving) {
                return false;
            }
            if (!this.dirty) {
                return true;
            }
            if (!window.confirm(`Discard unsaved ${profile.entry.toLowerCase()} changes?`)) {
                return false;
            }

            this.form = snapshot(this.saved);
            this.errors = {};
            this.message = '';
            return true;
        },

        selectEntry(id) {
            if (id === this.selected || !this.discardBeforeSelection()) {
                return;
            }

            this.selected = id;
            this.publishedOnly = false;
            this.historyPreview = null;
            this.refreshPreview();
        },

        addEntry() {
            if (!this.discardBeforeSelection()) {
                return;
            }

            const item = { id: crypto.randomUUID(), ...profile.empty() };
            this.form.items.push(item);
            this.selected = item.id;
            this.query = '';
            this.filter = '';
            this.tab = 'edit';
            this.publishedOnly = false;
            this.historyPreview = null;
            this.setWorkspace('content');
            this.$nextTick(() => this.$refs.contentScroller.querySelector('textarea')?.focus());
        },

        move(id, delta) {
            if (this.saving) {
                return;
            }

            const index = this.entryIndex(id);
            const destination = index + delta;
            if (index >= 0 && destination >= 0 && destination < this.form.items.length) {
                const [item] = this.form.items.splice(index, 1);
                this.form.items.splice(destination, 0, item);
            }
        },

        startDrag(event, id) {
            if (this.query.trim() || this.filter || this.verificationFilter || this.saving) {
                event.preventDefault();
                return;
            }

            this.dragged = id;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', id);
        },

        dropAt(event, id) {
            if (this.dragged && this.dragged !== id) {
                const current = this.entryIndex(this.dragged);
                const target = this.entryIndex(id);
                const rect = event.currentTarget.getBoundingClientRect();
                const insertion = target + (event.clientY > rect.top + rect.height / 2 ? 1 : 0);
                this.move(this.dragged, insertion - current - (current < insertion ? 1 : 0));
            }
            this.dragged = null;
        },

        setWorkspace(workspace) {
            this.workspace = workspace;
            this.$refs.contentScroller.scrollTop = 0;
            if (workspace === 'history') {
                this.loadHistory();
            }
        },

        async loadHistory(page = 1) {
            this.historyLoading = true;
            try {
                const { data, current_page, next_page_url } = await fetchJson(this.urls.history + '?page=' + page);
                this.historyEntries = data;
                this.historyPage = current_page;
                this.historyMore = Boolean(next_page_url);
            } catch (error) {
                this.showErrors(error);
            } finally {
                this.historyLoading = false;
            }
        },

        async mutate(action) {
            this.historyPreview = null;
            await mutate.call(this, action);
            if (this.workspace === 'history') {
                await this.loadHistory();
            }
        },

        async restore(revision, order) {
            if (this.saving || !window.confirm(order
                ? 'Restore this collection order as a draft?'
                : 'Restore this entry’s previous content as a draft? Its current visibility and display order will be kept.')) {
                return;
            }
            if (!this.discardBeforeSelection()) {
                return;
            }

            this.saving = true;
            try {
                const result = await fetchJson(this.urls.restore, {
                    method: 'POST',
                    data: { version: this.version, revision: revision.id, order, entry: order ? null : this.selected },
                });
                this.applyRevision(result);
                this.message = order ? 'Collection order restored as a draft.' : `${profile.entry} restored as a draft.`;
                this.messageTone = 'success';
                this.errors = {};
                await this.loadHistory();
                this.showPreview(false);
            } catch (error) {
                this.showErrors(error);
            } finally {
                this.saving = false;
            }
        },

        showErrors(error) {
            this.errors = error.fields ?? {};
            this.messageTone = 'error';
            this.message = this.errors.version?.[0] || Object.values(this.errors)[0]?.[0] || error.message;

            const field = Object.keys(this.errors).find(key => /^content\.items\.\d+\./.test(key));
            if (field) {
                this.selected = this.form.items[Number(field.split('.')[2])]?.id || this.selected;
                this.setWorkspace('content');
                this.tab = 'edit';
            }

            this.$nextTick(() => this.$refs.feedback?.focus({ preventScroll: true }));
        },

        showPreview(published) {
            this.publishedOnly = published;
            this.historyPreview = null;
            this.refreshPreview();
        },

        showHistoryPreview(revision) {
            this.publishedOnly = false;
            this.historyPreview = revision;
            this.openPreview();
        },

        openPreview() {
            this.tab = 'preview';
            this.refreshPreview();
        },

        async refreshPreview() {
            const request = ++this.previewRefresh;
            this.previewLoading = true;
            this.previewError = false;

            try {
                const url = new URL(this.urls.preview, window.location.origin);

                if (this.publishedOnly) {
                    url.searchParams.set('published', '1');
                    this.previewSource = 'Published collection';
                } else if (this.historyPreview) {
                    url.searchParams.set('revision', this.historyPreview.id);
                    this.previewSource = `Viewing revision ${this.historyPreview.number}`;
                } else if (this.dirty && profile.ready(this.current)) {
                    const result = await fetchJson(this.urls['preview.store'], { method: 'POST', data: { content: this.form } });
                    url.search = new URL(result.url, window.location.origin).search;
                    this.previewSource = 'Unsaved preview';
                } else {
                    this.previewSource = this.status === 'draft' ? 'Saved draft collection' : 'Selected entry';
                }

                if (request !== this.previewRefresh) {
                    return;
                }

                if (!this.publishedOnly && this.selected) {
                    url.searchParams.set('selected', this.selected);
                }
                url.searchParams.set('view', request);
                this.previewUrl = url.pathname + url.search;
            } catch (error) {
                if (request === this.previewRefresh) {
                    this.previewLoading = false;
                    this.previewError = true;
                    this.showErrors(error);
                }
            }
        },

        previewLoaded() {
            if (!this.previewUrl) {
                return;
            }

            const doc = this.$refs.previewFrame.contentDocument;
            this.previewLoading = false;
            this.previewError = !doc?.querySelector('[data-testimonial-preview]');
            this.measurePreview();
            const carousel = doc?.querySelector('[data-testimonial-carousel]');
            if (!carousel) {
                return;
            }

            const slides = [...carousel.querySelectorAll('[data-testimonial-slide]')];
            const indicators = [...carousel.querySelectorAll('[data-testimonial-indicator]')];
            const container = carousel.querySelector('#testimonial-slides');
            let active = Number(carousel.dataset.initialSlide);

            const goTo = index => {
                active = (index + slides.length) % slides.length;
                slides.forEach((slide, position) => {
                    slide.hidden = position !== active;
                    slide.removeAttribute('x-cloak');
                });
                indicators.forEach((indicator, position) => {
                    indicator.setAttribute('aria-current', String(position === active));
                    const dot = indicator.querySelector('span');
                    dot.classList.toggle('bg-brand-green', position === active);
                    dot.classList.toggle('bg-brand-green/30', position !== active);
                });
            };

            container.setAttribute('aria-live', 'polite');
            carousel.querySelector('[data-testimonial-previous]').onclick = () => goTo(active - 1);
            carousel.querySelector('[data-testimonial-next]').onclick = () => goTo(active + 1);
            indicators.forEach((indicator, position) => { indicator.onclick = () => goTo(position); });
            carousel.onkeydown = event => {
                const positions = { ArrowLeft: active - 1, ArrowRight: active + 1, Home: 0, End: slides.length - 1 };
                if (Object.prototype.hasOwnProperty.call(positions, event.key)) {
                    event.preventDefault();
                    goTo(positions[event.key]);
                }
            };
            goTo(active);
        },
    }));
}


export function insuranceEditor() {
    const editor = collectionEditor({
        title: 'Accepted Insurance',
        entry: 'Insurance provider',
        empty: () => ({
            name: '', display_name: null, media_id: null, alt: null, use_badge: false, visible: false,
            verification_status: 'pending', notes: null, reference: null, review_on: null, confirm: false,
        }),
        searchable: item => [item.name, item.display_name ?? ''],
        ready: item => item?.name.trim(),
    });
    const { filtered, addEntry, showErrors } = editor;

    return Object.defineProperties(editor, Object.getOwnPropertyDescriptors({
        verificationFilter: '',

        get logoUrl() {
            const id = this.current?.media_id;
            if (!id) {
                return null;
            }

            return this.media[id]?.url || this.metadata[this.selected]?.image?.url || null;
        },

        get verificationMessage() {
            const record = this.metadata[this.selected];
            if (!record?.recorded) {
                return 'No practice confirmation recorded.';
            }
            const saved = this.saved.items?.find(item => item.id === this.selected);
            if (saved?.name !== this.current.name || saved?.display_name !== this.current.display_name) {
                return 'The name change requires fresh practice confirmation.';
            }

            return 'Confirmed by ' + record.recorded_by + ' on ' + new Date(record.recorded_at).toLocaleDateString() + '.';
        },

        addEntry() {
            const previous = this.selected;
            addEntry.call(this);
            if (this.selected !== previous) {
                this.verificationFilter = '';
            }
        },

        filtered() {
            return filtered.call(this).filter(item => !this.verificationFilter || item.verification_status === this.verificationFilter);
        },

        showErrors(error) {
            showErrors.call(this, error);
            if (Object.keys(this.errors).some(field => field.endsWith('.confirm'))) {
                this.setWorkspace('verification');
            }
        },

        chooseImage({ image }) {
            if (!this.current) {
                return;
            }

            this.media[image.id] = image;
            this.current.media_id = image.id;
            this.current.alt = image.alt || '';
            this.current.use_badge = false;
        },

        removeLogo() {
            this.current.media_id = null;
            this.current.alt = null;
            this.current.use_badge = false;
        },

        previewLoaded() {
            if (this.previewUrl) {
                this.previewLoading = false;
                this.previewError = !this.$refs.previewFrame.contentDocument?.querySelector('[data-insurance-preview]');
                this.measurePreview();
            }
        },
    }));
}

function orderedJson(value) {
    return JSON.stringify(value, (_key, item) => item && typeof item === 'object' && !Array.isArray(item)
        ? Object.fromEntries(Object.keys(item).sort().map(key => [key, item[key]]))
        : item);
}

export function websiteSettingsEditor() {
    const editor = pageEditor();
    const { init, destroy, applyRevision, selectSection, showErrors, changeViewport, previewLoaded } = editor;

    return Object.assign(editor, {
        published: {},
        publishedNumber: null,
        publishedId: null,
        sectionLabels: {},
        destinationLabels: {},
        previewMode: 'working',
        previewError: '',
        previewTimer: null,
        skipSectionConfirmation: false,

        init() {
            const state = JSON.parse(this.$el.dataset.state);
            this.published = state.published;
            this.publishedNumber = state.publishedNumber;
            this.publishedId = state.publishedId;
            this.sectionLabels = state.sectionLabels;
            this.destinationLabels = state.destinationLabels;
            init.call(this);
            this.$watch('form', () => {
                clearTimeout(this.previewTimer);
                if (this.previewMode === 'working' && this.previewVisible) {
                    this.previewTimer = setTimeout(() => {
                        if (!this.saving) this.refreshPreview();
                    }, 550);
                }
            });
        },

        destroy() {
            clearTimeout(this.previewTimer);
            this.previewRefresh++;
            destroy.call(this);
        },

        applyRevision(revision) {
            applyRevision.call(this, revision);
            if (revision.status === 'published') {
                this.published = snapshot(revision.content);
                this.publishedId = revision.version.split(':')[0];
                this.publishedNumber = revision.number;
            }
        },

        selectSection(section) {
            if (!this.sectionLabels[section] || section === this.section) return;
            if (!this.skipSectionConfirmation && this.sectionDirty(this.section)
                && !window.confirm('Keep your unsaved changes and switch settings sections?')) return;

            selectSection.call(this, section);
            const url = new URL(window.location.href);
            url.searchParams.set('section', section);
            window.history.replaceState(null, '', url);
            this.refreshPreview(true);
        },

        showErrors(error) {
            this.skipSectionConfirmation = true;
            showErrors.call(this, error);
            this.skipSectionConfirmation = false;
        },

        sectionPending(section, revision = this.form) {
            return orderedJson(revision[section]) !== orderedJson(this.published[section]);
        },

        pendingSections() {
            return Object.keys(this.sectionLabels).filter(section => this.sectionPending(section));
        },

        moveItem(items, index, direction) {
            const next = index + direction;
            if (next < 0 || next >= items.length) return;
            const entry = items.splice(index, 1)[0];
            items.splice(next, 0, entry);
        },

        addProfile() {
            if (this.form.social.profiles.length < 8) {
                this.form.social.profiles.push({platform: 'facebook', url: '', label: '', visible: true});
            }
        },

        chooseImage({image, context}) {
            const placement = context.section;
            if (!Object.hasOwn(this.form.branding, placement)) return;

            this.media[image.id] = image;
            const selection = this.form.branding[placement];
            selection.media_id = image.id;
            if (placement !== 'favicon') selection.alt = image.alt || null;
        },

        setPreviewMode(mode) {
            this.previewMode = mode;
            this.refreshPreview(true);
        },

        changeViewport(viewport) {
            changeViewport.call(this, viewport);
            if (this.section === 'header') this.refreshPreview(true);
        },

        async refreshPreview(locate = false) {
            const request = ++this.previewRefresh;
            const published = this.previewMode === 'published';
            const working = !published && this.dirty;
            this.previewLoading = true;
            this.previewError = '';
            if (locate) this.previewSection = this.section;

            try {
                const url = new URL(this.urls.preview, window.location.origin);
                if (working) {
                    const result = await fetchJson(this.urls.workingPreview, { method: 'POST', data: { content: this.form } });
                    url.search = new URL(result.url, window.location.origin).search;
                } else {
                    url.searchParams.set('revision', published ? this.publishedId : this.version.split(':')[0]);
                }

                if (request !== this.previewRefresh) return;
                if (this.section === 'header' && this.viewport !== 'desktop') url.searchParams.set('menu', '1');
                this.addPreviewParameters?.(url);
                url.searchParams.set('view', request);
                this.previewSource = working ? 'Unsaved settings'
                    : published ? 'Published · revision ' + this.publishedNumber
                        : (this.status === 'draft' ? 'Saved draft' : 'Published') + ' · revision ' + this.number;
                this.previewUrl = url.pathname + url.search;
            } catch (error) {
                if (request !== this.previewRefresh) return;
                this.previewLoading = false;
                this.previewError = error.status === 422
                    ? 'Complete the settings fields before previewing these changes.'
                    : 'Website preview could not be loaded.';
            }
        },

        previewLoaded() {
            if (this.previewUrl && !this.$refs.previewFrame.contentDocument?.querySelector('[data-site-header]')) {
                this.previewError = 'Website preview could not be loaded.';
                this.previewLoading = false;
                return;
            }
            previewLoaded.call(this);
        },

        findSection() {
            if (!this.previewSection || !this.$refs.previewViewport?.clientHeight) return;
            const frame = this.$refs.previewFrame;
            const view = frame.contentDocument;
            if (this.previewSection === 'social' || this.previewSection === 'footer') {
                const social = this.previewSection === 'social' && view?.querySelector('[data-site-social]');
                const footer = view?.querySelector('[data-site-footer]');
                (social || footer)?.scrollIntoView({block: 'end', behavior: 'instant'});
            } else {
                frame.contentWindow?.scrollTo({top: 0, behavior: 'instant'});
            }
            this.previewSection = null;
        },
    });
}

export function appointmentIntegrationEditor() {
    const editor = websiteSettingsEditor();
    const {init, setPreviewMode, selectSection, findSection} = editor;

    return Object.assign(editor, {
        checks: {},
        verificationUrl: '',
        manualResult: '',
        attested: false,
        verifying: false,
        verificationMessage: '',
        verificationRequest: 0,

        init() {
            this.verificationUrl = JSON.parse(this.$el.dataset.state).verificationUrl;
            init.call(this);
            this.loadChecks();
        },

        addPreviewParameters(url) {
            url.searchParams.set('section', this.section);
            if (this.viewport !== 'desktop' && this.section === 'portal') url.searchParams.set('menu', '1');
        },

        selectSection(section) {
            selectSection.call(this, section);
            if (this.section === 'verification' || this.section === 'overview') this.loadChecks();
        },

        findSection() {
            if (!this.previewSection || !this.$refs.previewViewport?.clientHeight) return;
            const frame = this.$refs.previewFrame;
            if (['embed', 'fallback'].includes(this.previewSection)) {
                frame.contentDocument?.querySelector('[data-integration-scheduler]')?.scrollIntoView({block: 'center'});
                this.previewSection = null;
            } else {
                findSection.call(this);
            }
        },

        setPreviewMode(mode) {
            setPreviewMode.call(this, mode);
            this.loadChecks();
        },

        saveOptions(action) {
            return action === 'publish' ? {confirmed: true} : {};
        },

        afterSave(result, action) {
            if (action === 'publish' && !result.handoffConfirmed) {
                this.message = 'The revision was published. Outage protection is awaiting automatic reconciliation.';
            }
            this.loadChecks();
        },

        verificationVersion() {
            return this.previewMode === 'published' && this.publishedId ? this.publishedId + ':published' : this.version;
        },

        async loadChecks() {
            const request = ++this.verificationRequest;
            this.checks = {};
            this.manualResult = '';
            this.attested = false;
            try {
                const url = new URL(this.verificationUrl, window.location.origin);
                url.searchParams.set('version', this.verificationVersion());
                const checks = await fetchJson(url.pathname + url.search);
                if (request === this.verificationRequest) this.checks = checks;
            } catch (error) {
                if (request === this.verificationRequest) this.verificationMessage = error.message;
            }
        },

        async recordCheck(type) {
            const version = this.verificationVersion();
            this.verifying = true;
            this.verificationMessage = '';
            try {
                const data = {type, version};
                if (type === 'manual') {
                    data.result = this.manualResult;
                    data.attested = this.attested;
                }
                const checks = await fetchJson(this.verificationUrl, {method: 'POST', data});
                if (version === this.verificationVersion()) this.checks = checks;
                this.verificationMessage = type === 'configuration' ? 'Configuration check recorded.' : 'Browser result recorded.';
                this.attested = false;
                this.manualResult = '';
            } catch (error) {
                this.verificationMessage = error.fields?.version?.[0] || error.message;
            } finally {
                this.verifying = false;
            }
        },

        checkLabel(check) {
            return ({passed: 'Verification successful', failed: 'Verification unsuccessful', inconclusive: 'Verification inconclusive'})[check?.result]
                || 'Verification pending';
        },

        publicationValues(section) {
            if (section === 'embed') {
                return (this.form.embed.mode === 'iframe' ? 'Automatic embed' : 'External scheduling') + ' · Notice after ' + this.form.embed.timeout_ms + ' ms';
            }

            return this.form[section]?.url || 'Uses the scheduling destination';
        },
    });
}

export function contactInformationEditor() {
    const editor = websiteSettingsEditor();
    const {findSection} = editor;

    return Object.assign(editor, {
        previewTarget: null,
        previewTargetSection: null,

        activePreviewTarget() {
            if (this.previewTargetSection === this.section && this.previewTarget) return this.previewTarget;
            return {location: 'office', hours: 'hours', map: 'map', display: 'footer'}[this.section] || 'contact';
        },

        choosePreview(target) {
            this.previewTarget = target;
            this.previewTargetSection = this.section;
            this.refreshPreview(true);
        },

        addPreviewParameters(url) {
            url.searchParams.set('target', this.activePreviewTarget());
        },

        findSection() {
            if (!this.previewSection || !this.$refs.previewViewport?.clientHeight) return;
            const target = this.activePreviewTarget();
            const anchor = {
                office: '#homepage-office',
                hours: '#hours-heading',
                map: '#location-heading',
                footer: '[data-site-footer]',
            }[target];
            if (anchor) {
                this.$refs.previewFrame.contentDocument?.querySelector(anchor)?.scrollIntoView({block: 'start', behavior: 'instant'});
                this.previewSection = null;
            } else {
                findSection.call(this);
            }
        },

        officeAddress(location = this.form.location) {
            const street = [location.street, location.suite].map(value => value?.trim()).filter(Boolean).join(' ');
            const locality = location.city?.trim() + ', ' + location.region?.trim() + ' ' + location.postal_code?.trim();
            return [street, locality, location.country?.trim()].filter(Boolean).join(', ');
        },

        saveOptions(action) {
            return action === 'publish' ? {confirmed: true} : {};
        },

        afterSave(result, action) {
            if (action === 'publish' && !result.handoffConfirmed) {
                this.messageTone = 'pending';
                this.message = 'The revision is live. Telephone outage protection is awaiting automatic reconciliation.';
            }
        },

        publicationValues(section) {
            if (section === 'contact') return this.published.contact?.phone_label + ' → ' + this.form.contact.phone_label;
            if (section === 'location' && this.published.location) return this.officeAddress(this.published.location) + ' → ' + this.officeAddress();
            return '';
        },
    });
}

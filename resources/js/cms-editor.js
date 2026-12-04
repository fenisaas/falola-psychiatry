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
                    data: { content: this.form, version: this.version },
                });
                this.applyRevision(result);
                this.messageTone = 'success';
                this.message = action === 'draft' ? 'Draft saved.' : `${this.pageTitle} changes published.`;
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
            const target = previewDocument?.getElementById(`${this.anchorPrefix}${this.previewSection}`);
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

const defaults = {query: '', category: 'all', type: '', usage: '', source: '', uploaded_on: '', sort: 'newest', size: 12, page: 1};

export function mediaLibrary() {
    return {
        filters: {...defaults},
        counts: {},
        pagination: {},
        assets: [],
        view: 'grid',
        loaded: false,
        loading: false,
        catalogError: '',
        notice: '',
        details: null,
        selectedId: null,
        detailsLoading: false,
        detailsError: '',
        detailsTrigger: null,
        showAllLocations: false,
        editingAlt: false,
        alt: '',
        savingAlt: false,
        uploadQueue: [],
        uploading: false,
        replacement: null,
        uploadNotice: '',
        uploadTrigger: null,
        report: null,
        reportError: '',
        deleting: false,
        deleteError: '',
        retrying: null,
        pickedInitialAsset: false,

        init() {
            this.endpoints = JSON.parse(this.$el.dataset.endpoints);
            const id = Number(new URLSearchParams(location.search).get('asset'));
            this.initialId = Number.isSafeInteger(id) && id > 0 ? id : null;
            this.load();
        },

        destroy() {
            this.catalogRequest?.abort();
            this.detailsRequest?.abort();
        },

        async request(url, options = {}) {
            const response = await fetch(url, {
                ...options,
                headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, ...options.headers},
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const messages = {
                    401: 'Sign in again to continue.',
                    403: 'Your account cannot perform this action.',
                    404: 'This asset is no longer available.',
                    409: data.message || 'This asset is protected or has changed.',
                    413: 'This file is too large for an upload.',
                    419: 'Your session expired. Reload the page and sign in again.',
                    429: 'Upload limit reached. Wait a minute, then retry.',
                    503: 'The Media Library is temporarily unavailable.',
                };
                throw new Error(response.status === 422
                    ? Object.values(data.errors ?? {}).flat()[0] ?? 'Check the submitted information.'
                    : messages[response.status] ?? 'The operation could not be completed. Try again.');
            }
            return data;
        },

        json(data) {
            return {headers: {'Content-Type': 'application/json'}, body: JSON.stringify(data)};
        },

        async load() {
            this.catalogRequest?.abort();
            const request = new AbortController();
            this.catalogRequest = request;
            const filters = new URLSearchParams(Object.entries(this.filters).filter(([, value]) => value !== ''));
            this.loading = true;
            this.catalogError = '';
            try {
                const {counts, results} = await this.request(this.endpoints.catalog + '?' + filters, {signal: request.signal});
                if (request.signal.aborted) return;
                this.counts = counts;
                this.pagination = results;
                this.assets = results.data;
                this.filters.page = results.current_page;
                this.loaded = true;
                if (!this.pickedInitialAsset) {
                    this.pickedInitialAsset = true;
                    if (this.initialId) {
                        this.openDetails({id: this.initialId, details: this.$el.dataset.assetBase + '/' + this.initialId});
                    } else if (matchMedia('(min-width: 1280px)').matches && this.assets.length) {
                        this.openDetails(this.assets[0]);
                    }
                }
            } catch (error) {
                if (!request.signal.aborted) this.catalogError = error.message;
            } finally {
                if (!request.signal.aborted) this.loading = false;
            }
        },

        refine() {
            this.filters.page = 1;
            this.load();
        },

        category(category) {
            this.filters.category = category;
            this.filters.usage = '';
            this.filters.source = '';
            this.refine();
        },

        clearFilters() {
            this.filters = {...defaults};
            this.load();
        },

        async openDetails(asset, trigger = null) {
            this.detailsRequest?.abort();
            const request = new AbortController();
            this.detailsRequest = request;
            this.detailsTrigger = trigger;
            this.details = null;
            this.selectedId = asset.id;
            this.detailsLoading = true;
            this.detailsError = '';
            this.editingAlt = false;
            this.showAllLocations = false;
            this.$nextTick(() => {
                if (trigger && !matchMedia('(min-width: 1280px)').matches) this.$refs.closeDetails.focus();
            });
            try {
                const details = await this.request(asset.details, {signal: request.signal});
                if (!request.signal.aborted) this.details = details;
            } catch (error) {
                if (!request.signal.aborted) this.detailsError = error.message;
            } finally {
                if (!request.signal.aborted) this.detailsLoading = false;
            }
        },

        closeDetails(restoreFocus = true) {
            this.detailsRequest?.abort();
            this.selectedId = null;
            this.details = null;
            this.detailsLoading = false;
            if (restoreFocus) this.$nextTick(() => (this.detailsTrigger?.isConnected ? this.detailsTrigger : this.$refs.search).focus());
        },

        async saveAlt() {
            this.savingAlt = true;
            try {
                const {alt} = await this.request(this.details.update, {method: 'PATCH', ...this.json({alt: this.alt})});
                this.details.alt = alt;
                this.editingAlt = false;
                this.notice = 'Default alternative text saved.';
                this.load();
            } catch (error) {
                this.detailsError = error.message;
            } finally {
                this.savingAlt = false;
            }
        },

        openUpload(replacement = null) {
            this.replacement = replacement;
            this.uploadQueue = [];
            this.uploadNotice = '';
            this.uploadTrigger = document.activeElement;
            this.$refs.uploadFiles.value = '';
            this.$refs.upload.showModal();
        },

        addFiles(files) {
            if (this.uploading) return;
            this.uploadNotice = '';
            for (const file of files) {
                const key = [file.name, file.size, file.lastModified].join('|');
                if (this.uploadQueue.some(item => item.key === key)) continue;
                if (this.uploadQueue.length >= (this.replacement ? 1 : 10)) {
                    this.uploadNotice = this.replacement ? 'Choose one replacement image.' : 'Choose up to 10 images per batch.';
                    break;
                }
                this.uploadQueue.push({key, file, name: file.name, alt: '', state: 'ready', message: 'Ready'});
            }
        },

        async uploadFiles() {
            if (this.uploading) return;
            this.uploading = true;
            let success = 0;
            let newest;
            try {
                for (const item of this.uploadQueue.filter(item => item.state !== 'done')) {
                    item.state = 'processing';
                    item.message = 'Uploading and processing…';
                    const form = new FormData();
                    form.append('image', item.file);
                    form.append('alt', item.alt);
                    if (this.replacement) form.append('replacement_for', this.replacement.id);
                    try {
                        const {image} = await this.request(this.endpoints.store, {method: 'POST', body: form});
                        item.state = 'done';
                        item.message = 'Uploaded';
                        newest = image;
                        success++;
                    } catch (error) {
                        item.state = 'failed';
                        item.message = error.message;
                    }
                }
            } finally {
                this.uploading = false;
                if (success > 0) {
                    this.uploadNotice = success === 1 ? '1 image added to the Media Library.' : success + ' images added to the Media Library.';
                    if (this.replacement) {
                        this.uploadNotice = 'Replacement saved as a new asset. Open a linked CMS editor to select it and save a draft.';
                    } else {
                        this.filters = {...defaults, category: 'uploaded'};
                    }
                    await this.load();
                    if (!this.replacement && newest) {
                        this.openDetails({id: newest.id, details: this.$el.dataset.assetBase + '/' + newest.id});
                    }
                }
            }
        },

        async openReport() {
            this.$refs.usageReport.showModal();
            await this.refreshReport();
        },

        async refreshReport() {
            this.report = null;
            this.reportError = '';
            try {
                this.report = await this.request(this.endpoints.report);
            } catch (error) {
                this.reportError = error.message;
            }
        },

        inspectReportAsset(asset) {
            this.$refs.usageReport.close();
            this.openDetails(asset, this.$refs.reportTrigger);
        },

        reportFilter(filter) {
            this.$refs.usageReport.close();
            this.closeDetails(false);
            this.filters = {...defaults};
            if (['all', 'bundled', 'uploaded'].includes(filter)) {
                this.filters.category = filter;
            } else {
                this.filters.usage = filter;
            }
            this.$nextTick(() => this.$refs.search.focus());
            this.load();
        },

        async retryCleanup(item) {
            this.retrying = item.retry;
            try {
                const {pending} = await this.request(item.retry, {method: 'POST'});
                if (pending) {
                    this.reportError = 'The file is still unavailable for deletion. Retry when storage is available.';
                } else {
                    await this.refreshReport();
                    this.notice = 'Pending file deletion completed.';
                }
            } catch (error) {
                this.reportError = error.message;
            } finally {
                this.retrying = null;
            }
        },

        async deleteAsset() {
            if (this.deleting) return;
            this.deleting = true;
            this.deleteError = '';
            try {
                const {pending} = await this.request(this.details.delete, {method: 'DELETE', ...this.json({confirmed: true})});
                this.$refs.confirmDeletion.close();
                this.closeDetails(false);
                this.$refs.search.focus();
                this.notice = pending ? 'Asset removed from the library. Retry file deletion in the usage report.' : 'Asset deleted.';
                await this.load();
            } catch (error) {
                this.deleteError = error.message;
            } finally {
                this.deleting = false;
            }
        },

        dimensions(asset) {
            return asset.width && asset.height ? asset.width + ' × ' + asset.height : 'Unknown';
        },

        sizeLabel(bytes) {
            if (bytes === null || bytes === undefined) return 'Unknown';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return Math.round(bytes / 1024) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        },

        format(asset) {
            return asset.mime === 'image/jpeg' ? 'JPG' : asset.mime.split('/')[1].toUpperCase();
        },

        stateLabel(state) {
            return {published: 'Published', draft: 'Current draft', historical: 'Historical revision', retained: 'Protected reference'}[state];
        },
    };
}

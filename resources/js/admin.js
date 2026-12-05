import Alpine from 'alpinejs';
import { aboutEditor, appointmentIntegrationEditor, cmsMediaPicker, contactInformationEditor, homepageEditor, insuranceEditor, practicePageEditor, serviceEditor, servicesEditor, testimonialsEditor, websiteSettingsEditor } from './cms-editor';
import { mediaLibrary } from './media-library';

Alpine.data('adminShell', () => ({
    collapsed: localStorage.getItem('falola.admin.sidebar') === 'collapsed',
    drawerOpen: false,

    init() {
        const desktop = window.matchMedia('(min-width: 1024px)');
        const closeDrawerOnDesktop = (event) => {
            if (event.matches && this.$refs.drawer.open) {
                this.$refs.drawer.close();
            }
        };

        desktop.addEventListener('change', closeDrawerOnDesktop);
        this.cleanup = () => desktop.removeEventListener('change', closeDrawerOnDesktop);
    },

    destroy() {
        this.cleanup?.();
    },

    toggleSidebar() {
        this.collapsed = !this.collapsed;
        localStorage.setItem('falola.admin.sidebar', this.collapsed ? 'collapsed' : 'expanded');
    },

    openDrawer() {
        this.$refs.drawer.showModal();
        this.drawerOpen = true;
    },
}));

Alpine.data('adminPreview', () => ({
    loading: true,

    init() {
        this.observer = new ResizeObserver(([entry]) => {
            const width = Number(this.$el.dataset.previewWidth ?? 1440);
            this.$el.style.setProperty('--preview-scale', entry.contentRect.width / width);
        });

        this.observer.observe(this.$el);
    },

    destroy() {
        this.observer?.disconnect();
    },
}));

Alpine.data('homepageEditor', homepageEditor);
Alpine.data('aboutEditor', aboutEditor);
Alpine.data('servicesEditor', servicesEditor);
Alpine.data('serviceEditor', serviceEditor);
Alpine.data('practicePageEditor', practicePageEditor);
Alpine.data('testimonialsEditor', testimonialsEditor);
Alpine.data('insuranceEditor', insuranceEditor);
Alpine.data('cmsMediaPicker', cmsMediaPicker);
Alpine.data('mediaLibrary', mediaLibrary);
Alpine.data('websiteSettingsEditor', websiteSettingsEditor);
Alpine.data('appointmentIntegrationEditor', appointmentIntegrationEditor);
Alpine.data('contactInformationEditor', contactInformationEditor);

Alpine.start();

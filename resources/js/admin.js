import Alpine from 'alpinejs';
import { cmsMediaPicker, homepageEditor } from './homepage-editor';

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
            this.$el.style.setProperty('--preview-scale', entry.contentRect.width / 1440);
        });

        this.observer.observe(this.$el);
    },

    destroy() {
        this.observer?.disconnect();
    },
}));

Alpine.data('homepageEditor', homepageEditor);
Alpine.data('cmsMediaPicker', cmsMediaPicker);

Alpine.start();

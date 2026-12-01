import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import rtlcss from 'rtlcss';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

const rtlcssPlugin = () => ({
    postcssPlugin: 'vite-rtlcss',
    Once(root, { result, postcss }) {
        const from = result.opts?.from || '';
        if (/custom-rtl\.scss|style-rtl\.scss/i.test(from)) {
            return;
        }
        const rtlRoot = postcss.parse(rtlcss.process(root.toString()), { from });
        root.removeAll();
        root.append(rtlRoot.nodes);
    },
});
rtlcssPlugin.postcss = true;

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Default entries
                'resources/css/CustomStyle.css',
                'resources/sass/app.scss',
                'resources/js/app.js',

                // Core & Custom SCSS
                'resources/scss/core.scss',
                'resources/scss/overrides.scss',
                'resources/assets/scss/style.scss',
                'resources/scss/base/custom-rtl.scss',
                'resources/assets/scss/style-rtl.scss',

                // Themes SCSS
                'resources/scss/base/themes/bordered-layout.scss',
                'resources/scss/base/themes/dark-layout.scss',
                'resources/scss/base/themes/semi-dark-layout.scss',

                // Menu & Core SCSS
                'resources/scss/base/core/colors/palette-noui.scss',
                'resources/scss/base/core/menu/menu-types/horizontal-menu.scss',
                'resources/scss/base/core/menu/menu-types/vertical-menu.scss',

                // Page SCSS
                'resources/scss/base/pages/app-calendar.scss',
                'resources/scss/base/pages/app-chat.scss',
                'resources/scss/base/pages/app-chat-list.scss',
                'resources/scss/base/pages/app-ecommerce.scss',
                'resources/scss/base/pages/app-ecommerce-details.scss',
                'resources/scss/base/pages/app-email.scss',
                'resources/scss/base/pages/app-file-manager.scss',
                'resources/scss/base/pages/app-invoice-list.scss',
                'resources/scss/base/pages/app-invoice-print.scss',
                'resources/scss/base/pages/app-kanban.scss',
                'resources/scss/base/pages/app-todo.scss',
                'resources/scss/base/pages/authentication.scss',
                'resources/scss/base/pages/dashboard-ecommerce.scss',
                'resources/scss/base/pages/modal-create-app.scss',
                'resources/scss/base/pages/page-blog.scss',
                'resources/scss/base/pages/page-faq.scss',
                'resources/scss/base/pages/page-knowledge-base.scss',
                'resources/scss/base/pages/page-misc.scss',
                'resources/scss/base/pages/page-profile.scss',

                // Plugin SCSS
                'resources/scss/base/plugins/charts/chart-apex.scss',
                'resources/scss/base/plugins/extensions/ext-component-context-menu.scss',
                'resources/scss/base/plugins/extensions/ext-component-drag-drop.scss',
                'resources/scss/base/plugins/extensions/ext-component-media-player.scss',
                'resources/scss/base/plugins/extensions/ext-component-ratings.scss',
                'resources/scss/base/plugins/extensions/ext-component-sliders.scss',
                'resources/scss/base/plugins/extensions/ext-component-sweet-alerts.scss',
                'resources/scss/base/plugins/extensions/ext-component-swiper.scss',
                'resources/scss/base/plugins/extensions/ext-component-toastr.scss',
                'resources/scss/base/plugins/extensions/ext-component-tour.scss',
                'resources/scss/base/plugins/extensions/ext-component-tree.scss',
                'resources/scss/base/plugins/forms/form-file-uploader.scss',
                'resources/scss/base/plugins/forms/form-number-input.scss',
                'resources/scss/base/plugins/forms/form-quill-editor.scss',
                'resources/scss/base/plugins/forms/form-validation.scss',
                'resources/scss/base/plugins/forms/form-wizard.scss',
                'resources/scss/base/plugins/forms/pickers/form-flat-pickr.scss',
                'resources/scss/base/plugins/forms/pickers/form-pickadate.scss',
                'resources/scss/base/plugins/maps/map-leaflet.scss',

                // Core & Custom JS
                'resources/js/core/app.js',
                'resources/js/core/app-menu.js',
                'resources/assets/js/scripts.js',
                'resources/js/scripts/customizer.js',

                // Card & Chart JS
                'resources/js/scripts/cards/card-advance.js',
                'resources/js/scripts/cards/card-analytics.js',
                'resources/js/scripts/cards/card-statistics.js',
                'resources/js/scripts/charts/chart-apex.js',
                'resources/js/scripts/charts/chart-chartjs.js',

                // Component & Extension JS
                'resources/js/scripts/components/components-accordion.js',
                'resources/js/scripts/components/components-alerts.js',
                'resources/js/scripts/components/components-bs-toast.js',
                'resources/js/scripts/components/components-modals.js',
                'resources/js/scripts/components/components-popovers.js',
                'resources/js/scripts/components/components-tooltips.js',
                'resources/js/scripts/extensions/ext-component-blockui.js',
                'resources/js/scripts/extensions/ext-component-clipboard.js',
                'resources/js/scripts/extensions/ext-component-context-menu.js',
                'resources/js/scripts/extensions/ext-component-drag-drop.js',
                'resources/js/scripts/extensions/ext-component-media-player.js',
                'resources/js/scripts/extensions/ext-component-ratings.js',
                'resources/js/scripts/extensions/ext-component-sliders.js',
                'resources/js/scripts/extensions/ext-component-sweet-alerts.js',
                'resources/js/scripts/extensions/ext-component-swiper.js',
                'resources/js/scripts/extensions/ext-component-toastr.js',
                'resources/js/scripts/extensions/ext-component-tour.js',
                'resources/js/scripts/extensions/ext-component-tree.js',

                // Forms, Maps, Pagination, Tables JS
                'resources/js/scripts/forms/form-file-uploader.js',
                'resources/js/scripts/forms/form-input-mask.js',
                'resources/js/scripts/forms/form-number-input.js',
                'resources/js/scripts/forms/form-quill-editor.js',
                'resources/js/scripts/forms/form-repeater.js',
                'resources/js/scripts/forms/form-select2.js',
                'resources/js/scripts/forms/form-tooltip-valid.js',
                'resources/js/scripts/forms/form-validation.js',
                'resources/js/scripts/forms/form-wizard.js',
                'resources/js/scripts/forms/pickers/form-pickers.js',
                'resources/js/scripts/maps/map-leaflet.js',
                'resources/js/scripts/pagination/components-pagination.js',
                'resources/js/scripts/tables/table-datatables-advanced.js',
                'resources/js/scripts/tables/table-datatables-basic.js',

                // Page JS
                'resources/js/scripts/pages/app-access-permission.js',
                'resources/js/scripts/pages/app-access-roles.js',
                'resources/js/scripts/pages/app-calendar.js',
                'resources/js/scripts/pages/app-calendar-events.js',
                'resources/js/scripts/pages/app-chat.js',
                'resources/js/scripts/pages/app-ecommerce.js',
                'resources/js/scripts/pages/app-ecommerce-checkout.js',
                'resources/js/scripts/pages/app-ecommerce-details.js',
                'resources/js/scripts/pages/app-ecommerce-wishlist.js',
                'resources/js/scripts/pages/app-email.js',
                'resources/js/scripts/pages/app-invoice-list.js',
                'resources/js/scripts/pages/app-kanban.js',
                'resources/js/scripts/pages/app-todo.js',
                'resources/js/scripts/pages/app-user-list.js',
                'resources/js/scripts/pages/app-user-view.js',
                'resources/js/scripts/pages/app-user-view-account.js',
                'resources/js/scripts/pages/app-user-view-billing.js',
                'resources/js/scripts/pages/app-user-view-security.js',
                'resources/js/scripts/pages/auth-forgot-password.js',
                'resources/js/scripts/pages/auth-login.js',
                'resources/js/scripts/pages/auth-register.js',
                'resources/js/scripts/pages/auth-reset-password.js',
                'resources/js/scripts/pages/auth-two-steps.js',
                'resources/js/scripts/pages/dashboard-analytics.js',
                'resources/js/scripts/pages/dashboard-ecommerce.js',
                'resources/js/scripts/pages/modal-add-new-address.js',
                'resources/js/scripts/pages/modal-add-new-cc.js',
                'resources/js/scripts/pages/modal-add-permission.js',
                'resources/js/scripts/pages/modal-add-role.js',
                'resources/js/scripts/pages/modal-create-app.js',
                'resources/js/scripts/pages/modal-edit-cc.js',
                'resources/js/scripts/pages/modal-edit-permission.js',
                'resources/js/scripts/pages/modal-edit-user.js',
                'resources/js/scripts/pages/modal-share-project.js',
                'resources/js/scripts/pages/modal-two-factor-auth.js',
                'resources/js/scripts/pages/page-account-settings-account.js',
                'resources/js/scripts/pages/page-account-settings-billing.js',
                'resources/js/scripts/pages/page-account-settings-security.js',
                'resources/js/scripts/pages/page-api-key.js',
                'resources/js/scripts/pages/page-blog-edit.js',
                'resources/js/scripts/pages/page-knowledge-base.js',
                'resources/js/scripts/pages/page-pricing.js',
                'resources/js/scripts/pages/page-profile.js',
                'resources/css/pages/print-calculator.css',
                'resources/js/pages/print-calculator.js',
                'resources/css/pages/print-machines.css',
                'resources/js/pages/print-machines.js',
                'resources/js/pages/lazer-machines.js',
                'resources/js/pages/press-machines.js',
                'resources/js/pages/print-admin.js',
            ],
            refresh: true,
        }),
    ],
    css: {
        postcss: {
            plugins: [rtlcssPlugin()],
        },
        preprocessorOptions: {
            scss: {
                loadPaths: [
                    path.resolve(__dirname, 'node_modules'),
                    path.resolve(__dirname, 'resources/assets'),
                ],
                quietDeps: true,
                silenceDeprecations: [
                    'import',
                    'global-builtin',
                    'color-functions',
                    'slash-div',
                ],
            },
        },
    },
});

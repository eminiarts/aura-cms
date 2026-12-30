// The Appearance page (livewire/appearance.blade.php). The draft lives here, so every control previews at once
// on the whole admin; the server only validates and saves. All values come from ThemeTokens::catalog(), this
// file merges them the way ThemeTokens::design(), paletteVariables() and buttonColors() do.

const STYLE_ID = 'aura-theme-preview';
const SAVED_FLAG = 'aura-appearance-saved';

const channels = (hex) => [1, 3, 5].map((start) => parseInt(hex.slice(start, start + 2), 16)).join(' ');
const isHex = (value) => /^#[0-9a-f]{6}$/i.test(value ?? '');
const toPixels = (value) => Math.round(parseFloat(value) * (value.endsWith('rem') ? 16 : 1));

export default function (Alpine) {
    Alpine.data('auraAppearance', ({ saved, catalog, presets, palettes, savedMessage }) => ({
        catalog,
        draft: { ...saved },
        saved: { ...saved },
        presets,
        saving: false,
        tab: new URLSearchParams(window.location.search).get('tab') ?? 'overview',
        controlsOpen: false,

        init() {
            if (sessionStorage.getItem(SAVED_FLAG)) {
                sessionStorage.removeItem(SAVED_FLAG);
                this.$nextTick(() => this.$dispatch('notify', { message: savedMessage, type: 'success' }));
            }

            this.$watch('draft', () => this.preview());

            // The sidebar re-renders with the saved classes, keep the preview on top.
            this.unhook = window.Livewire.hook('morphed', ({ el }) => {
                if (this.changed && el.classList?.contains('aura-sidebar')) this.previewShell(this.draft);
            });

            this.stop = this.stop.bind(this);
            document.addEventListener('livewire:navigating', this.stop, { once: true });
        },

        destroy() {
            this.unhook?.();
            this.stop();
        },

        /** Back to the saved theme, also when the user leaves with unsaved changes. */
        stop() {
            document.removeEventListener('livewire:navigating', this.stop);

            if (document.getElementById(STYLE_ID)) {
                document.getElementById(STYLE_ID).remove();
                this.previewShell(this.saved);
            }
        },

        get changed() {
            return Object.keys(this.saved).some((key) => String(this.draft[key] ?? '') !== String(this.saved[key] ?? ''));
        },

        get expert() {
            return Boolean(this.draft['appearance-expert-mode']);
        },

        // ---- palettes -------------------------------------------------------------------------------------

        shades(kind) {
            const setting = kind === 'gray' ? 'gray-color-palette' : 'color-palette';
            const all = this.catalog.palettes[kind];
            const palette = all[this.draft[setting]] ?? all[kind === 'gray' ? 'slate' : 'aura'];

            if (this.draft[setting] !== 'custom') return palette.shades;

            return Object.fromEntries(
                Object.entries(palette.shades).map(([shade, hex]) => {
                    const custom = this.draft[`${kind}-${shade}`];

                    return [shade, isHex(custom) ? custom : hex];
                }),
            );
        },

        paletteLabel(kind) {
            const name = this.draft[kind === 'gray' ? 'gray-color-palette' : 'color-palette'];

            return this.catalog.palettes[kind][name]?.label ?? palettes.custom;
        },

        /** A custom palette starts from the shades on screen. */
        useCustomPalette(kind) {
            const setting = kind === 'gray' ? 'gray-color-palette' : 'color-palette';

            if (this.draft[setting] === 'custom') return;

            const shades = this.shades(kind);
            const filled = Object.keys(shades).some((shade) => isHex(this.draft[`${kind}-${shade}`]));

            if (!filled) {
                for (const [shade, hex] of Object.entries(shades)) this.draft[`${kind}-${shade}`] = hex;
            }

            this.set(setting, 'custom');
        },

        // ---- settings -------------------------------------------------------------------------------------

        set(setting, value) {
            this.draft[setting] = value;
            this.followPreset(setting);
        },

        /** A preset change updates the expert values it governs, so expert mode always starts from what is on screen. */
        followPreset(setting) {
            if (setting === 'color-palette' || setting.startsWith('primary-')) {
                const palette = this.catalog.palettes.primary[this.draft['color-palette']] ?? this.catalog.palettes.primary.aura;
                const shades = this.shades('primary');

                for (const [name, shade] of Object.entries(palette.sidebar)) {
                    this.draft[`expert-light-sidebar-${name}`] = shades[shade];
                    this.draft[`expert-dark-sidebar-${name}`] = shades[shade];
                }

                return;
            }

            const tokens = this.catalog.presets[setting]?.[this.draft[setting]];

            if (!tokens) return;

            for (const [slug, variable] of Object.entries(this.catalog.overrides)) {
                if (variable in tokens) this.draft[slug] = toPixels(tokens[variable]);
            }
        },

        restoreExpertDefaults() {
            for (const setting of ['color-palette', ...Object.keys(this.catalog.presets)]) this.followPreset(setting);
            this.draft['expert-control-height'] = 36;
        },

        applyPreset(preset) {
            for (const [setting, value] of Object.entries(preset.settings)) this.set(setting, value);
            this.draft['appearance-expert-mode'] = false;
        },

        isPreset(preset) {
            return !this.expert && Object.entries(preset.settings).every(([setting, value]) => this.draft[setting] === value);
        },

        presetSwatch(preset, kind) {
            return this.catalog.palettes[kind][preset.settings[kind === 'gray' ? 'gray-color-palette' : 'color-palette']].shades[600];
        },

        discard() {
            this.draft = { ...this.saved };
        },

        async save() {
            this.saving = true;

            for (const [setting, value] of Object.entries(this.draft)) this.$wire.form.fields[setting] = value;

            await this.$wire.save();
            this.saving = false;
        },

        /** The head keeps the theme of the first page load, so a saved theme needs a real reload. */
        reload() {
            sessionStorage.setItem(SAVED_FLAG, '1');
            window.location.reload();
        },

        showTab(tab) {
            this.tab = tab;

            const url = new URL(window.location.href);
            tab === 'overview' ? url.searchParams.delete('tab') : url.searchParams.set('tab', tab);
            window.history.replaceState(window.history.state, '', url);
        },

        // ---- preview --------------------------------------------------------------------------------------

        variables() {
            const { draft } = this;
            const { presets: tables, buttons, overrides, sidebarColors, fonts, palettes: all } = this.catalog;
            const light = {};
            const dark = {};

            for (const [setting, options] of Object.entries(tables)) Object.assign(light, options[draft[setting]] ?? {});

            for (const kind of ['primary', 'gray']) {
                for (const [shade, hex] of Object.entries(this.shades(kind))) light[`--${kind}-${shade}`] = channels(hex);
            }

            const palette = all.primary[draft['color-palette']] ?? all.primary.aura;
            for (const [name, shade] of Object.entries(palette.sidebar)) light[sidebarColors[name]] = `var(--primary-${shade})`;

            const button = buttons[draft['button-color']] ?? buttons.primary;
            for (const [name, value] of Object.entries(button.light)) light[`--aura-button-${name}`] = value;
            for (const [name, value] of Object.entries(button.dark)) dark[`--aura-button-${name}`] = value;

            if (fonts[draft['font-family']]) light['--aura-font-sans'] = fonts[draft['font-family']].family;

            if (this.expert) {
                for (const [slug, variable] of Object.entries(overrides)) {
                    const pixels = parseInt(draft[slug], 10);
                    if (pixels >= 0 && pixels <= 96) light[variable] = `${pixels}px`;
                }

                for (const [name, variable] of Object.entries(sidebarColors)) {
                    if (isHex(draft[`expert-light-sidebar-${name}`])) light[variable] = channels(draft[`expert-light-sidebar-${name}`]);
                    if (isHex(draft[`expert-dark-sidebar-${name}`])) dark[variable] = channels(draft[`expert-dark-sidebar-${name}`]);
                }
            }

            return { light, dark };
        },

        preview() {
            if (!this.changed) {
                this.stop();

                return;
            }

            const css = (variables) => Object.entries(variables).map(([name, value]) => `${name}: ${value};`).join('');
            const { light, dark } = this.variables();
            const style = document.getElementById(STYLE_ID) ?? document.head.appendChild(Object.assign(document.createElement('style'), { id: STYLE_ID }));
            style.textContent = `:root{${css(light)}}.dark{${css(dark)}}`;

            const stylesheet = this.catalog.fonts[this.draft['font-family']]?.stylesheet;
            if (stylesheet && !document.querySelector(`link[href="${stylesheet}"]`)) {
                document.head.appendChild(Object.assign(document.createElement('link'), { rel: 'stylesheet', href: stylesheet }));
            }

            this.previewShell(this.draft);
        },

        /** Dark mode and the sidebar style are classes, not variables. */
        previewShell(settings) {
            const mode = settings['darkmode-type'];
            const dark = mode === 'dark' || (mode === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);

            for (const sidebar of document.querySelectorAll('.aura-sidebar')) {
                for (const name of [...sidebar.classList]) {
                    if (/^aura-(sidebar-size|sidebar-type|sidebar-darkmode-type|darkmode-type)-/.test(name)) sidebar.classList.remove(name);
                }

                sidebar.classList.add(
                    `aura-sidebar-size-${settings['sidebar-size']}`,
                    `aura-sidebar-type-${settings['sidebar-type']}`,
                    `aura-sidebar-darkmode-type-${settings['sidebar-darkmode-type']}`,
                    `aura-darkmode-type-${mode}`,
                );
                sidebar.classList.toggle('light', settings['sidebar-type'] === 'light');
            }
        },
    }));
}

export const brand = {
    name: 'JFitness Gym',
    color: {
        orange: '#FF961C',
        canvas: '#0D0D0D',
        surface: '#1C1C1C',
        text: '#FFFFFF',
        textMuted: '#B8B8B8',
        border: '#343434',
    },
    radius: { control: 4, panel: 6 },
    spacing: { unit: 4, control: 12, panel: 24, section: 80 },
    typography: { display: 'Barlow Condensed', interface: 'Instrument Sans' },
    assets: {
        logo: '/brand/logo.webp',
        mark: '/brand/logo-mark.png',
        favicon: '/brand/favicon.png',
        appIcon: '/brand/app-icon.png',
    },
} as const;

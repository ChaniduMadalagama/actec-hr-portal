<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
        corePlugins: { preflight: false },
        theme: {
            extend: {
                colors: {
                    primary: '#2451bf', secondary: '#2451bf',
                    'secondary-fixed': '#2451bf', 'secondary-fixed-dim': '#2451bf',
                    'primary-fixed': '#edf2ff', 'primary-fixed-dim': '#2451bf',
                    'on-primary': '#ffffff', 'on-secondary': '#ffffff',
                    'on-primary-container': '#18233b', 'primary-container': '#edf2ff',
                    error: '#913b30', surface: '#ffffff', 'surface-container': '#f5f7fa',
                    'surface-container-low': '#f6f8fc', 'surface-container-high': '#e7ecf4',
                    'on-surface': '#18233b', 'on-surface-variant': '#53627a',
                    outline: '#53627a', 'outline-variant': '#dce3ed',
                },
                spacing: { xs: '4px', sm: '8px', base: '12px', md: '16px', lg: '24px' },
                fontSize: {
                    'headline-sm': ['16px', '22px'], 'headline-md': ['18px', '24px'],
                    'headline-lg': ['28px', '34px'], 'headline-xl': ['26px', '32px'],
                    'body-sm': ['13px', '19px'], 'body-md': ['14px', '21px'],
                    'label-caps': ['12px', '17px'],
                },
            },
        },
    };
</script>

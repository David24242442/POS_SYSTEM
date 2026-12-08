/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./src/**/*.{html,ts}'],
  theme: {
    extend: {
      colors: {
        brand: {
          50: 'rgb(var(--brand-50) / <alpha-value>)',
          100: 'rgb(var(--brand-100) / <alpha-value>)',
          200: 'rgb(var(--brand-200) / <alpha-value>)',
          500: 'rgb(var(--brand-500) / <alpha-value>)',
          600: 'rgb(var(--brand-600) / <alpha-value>)',
          700: 'rgb(var(--brand-700) / <alpha-value>)',
        },
        adom: {
          navy: '#0D2137',
          'navy-soft': '#163454',
          gold: '#E9AB2D',
          teal: '#157A75',
          coral: '#C94B2A',
          canvas: '#F5F7FB',
        },
        zyra: {
          base: '#f5f7fb',
          surface: '#ffffff',
          subtle: '#f0f5f7',
          lavender: '#e6f4f3',
          border: '#e2e8f0',
          ink: '#0d2137',
          secondary: '#52637a',
          muted: '#8c9bb0',
        },
      },
      fontFamily: {
        sans: ['Inter', '"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
        heading: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        zyra: '0 2px 6px rgba(13, 33, 55, 0.04), 0 8px 24px rgba(13, 33, 55, 0.06)',
        'zyra-md': '0 4px 12px rgba(13, 33, 55, 0.06), 0 12px 32px rgba(21, 122, 117, 0.09)',
        'zyra-lg': '0 10px 28px rgba(13, 33, 55, 0.12), 0 20px 50px rgba(13, 33, 55, 0.10)',
      },
    },
  },
  plugins: [],
};

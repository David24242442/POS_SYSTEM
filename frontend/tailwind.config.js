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
        zyra: {
          base: '#f8f7fc',
          surface: '#ffffff',
          subtle: '#f3f0ff',
          lavender: '#ede9fe',
          border: '#e9e5f5',
          ink: '#18181b',
          secondary: '#64748b',
          muted: '#94a3b8',
        },
      },
      fontFamily: {
        sans: ['Inter', '"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
        heading: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        zyra: '0 1px 2px rgba(109, 40, 217, 0.04), 0 4px 16px rgba(109, 40, 217, 0.05)',
        'zyra-md': '0 2px 8px rgba(109, 40, 217, 0.06), 0 8px 28px rgba(109, 40, 217, 0.09)',
        'zyra-lg': '0 6px 20px rgba(109, 40, 217, 0.1), 0 16px 44px rgba(15, 23, 42, 0.12)',
      },
    },
  },
  plugins: [],
};

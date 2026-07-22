/** @type {import('tailwindcss').Config} */
export default {
  darkMode: 'class',
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {
      colors: {
        // Warehouse-floor neutral scale — cooler and darker than a generic SaaS
        // gray, meant to read like painted steel/concrete rather than "light mode #2".
        floor: {
          50: '#F5F6F4',
          100: '#E9EBE7',
          200: '#D2D6CF',
          300: '#AEB4A9',
          400: '#7D847A',
          500: '#5A605A',
          600: '#43473F',
          700: '#2F332C',
          800: '#1D2019',
          900: '#14170F',
          950: '#0B0D08',
        },
        // Safety-amber: the one accent color, used only for primary actions and
        // active/scan states — echoes warehouse hazard signage, not a generic blue.
        amber: {
          400: '#F0B94E',
          500: '#E8A33D',
          600: '#C9832A',
        },
        steel: { 500: '#3C6E8F', 600: '#2E5872' },
        brick: { 500: '#C1443C', 600: '#A6362F' },
        moss: { 500: '#4C8B5D', 600: '#3C7049' },
      },
      fontFamily: {
        display: ['"IBM Plex Sans"', 'system-ui', 'sans-serif'],
        body: ['Inter', 'system-ui', 'sans-serif'],
        mono: ['"IBM Plex Mono"', 'ui-monospace', 'monospace'],
      },
      borderRadius: {
        DEFAULT: '3px', // deliberately tight — industrial, not soft SaaS rounding
        sm: '2px',
        md: '4px',
        lg: '6px',
      },
    },
  },
  plugins: [],
};

import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Institutional design tokens for Casa Ramos Sucre.
 *
 * Official brand palette:
 *   institutional / coffee  #295458   deep teal
 *   sage                    #d0cfca   muted institutional neutral
 *   carbon / ink            #0A0A0A   primary text
 *   stone / line            #D9D0C6   warm stone
 *   surface-muted           #ede9dc   muted interactive/table background
 *   stone-soft              #faf7ef   light neutral account/panel surface
 *
 * Neutral paper surfaces are retained only for readable operational layouts.
 * Semantic aliases (coffee, primary, ink, muted, line) keep existing Blade
 * classes stable while the whole interface consumes the official palette.
 *
 *   paper          #f7f5f0   neutral page canvas
 *   parchment      #faf7ef   light elevated surface
 *   guest-parchment #D9D0C6  institutional stone surface
 *   ink            #0A0A0A   primary text and headings
 *   muted          #295458   secondary text and metadata
 *   coffee         #295458   links, focus and institutional accents
 *   primary        #295458   primary action
 *   primary-hover  #0A0A0A   primary action hover
 *   primary-active #0A0A0A   primary action active
 *   line           #D9D0C6   borders and separators
 *   line-strong    #d0cfca   inputs, tables and active outlines
 *   input          #ffffff   form control surface
 *   placeholder    #295458   accessible placeholder text
 *
 * States retain their existing semantic colors.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                paper: '#f7f5f0',
                parchment: '#faf7ef',
                'guest-parchment': '#D9D0C6',
                ink: '#0A0A0A',
                muted: '#295458',
                coffee: '#295458',
                primary: {
                    DEFAULT: '#295458',
                    hover: '#0A0A0A',
                    active: '#0A0A0A',
                },
                line: {
                    DEFAULT: '#D9D0C6',
                    strong: '#d0cfca',
                },
                input: '#ffffff',
                placeholder: '#295458',
                institutional: '#295458',
                sage: '#d0cfca',
                carbon: '#0A0A0A',
                stone: '#D9D0C6',
                'surface-muted': '#ede9dc',
                'stone-soft': '#faf7ef',
                success: {
                    DEFAULT: '#2d5227',
                    soft: '#e7f0e3',
                    line: '#b8d8b0',
                    dot: '#2d5227',
                },
                warning: {
                    DEFAULT: '#78350f',
                    soft: '#fef3c7',
                    line: '#f59e0b',
                    dot: '#d97706',
                },
                danger: {
                    DEFAULT: '#7f1d1d',
                    soft: '#fde8e8',
                    line: '#f5b5b5',
                    dot: '#7f1d1d',
                    solid: '#dc2626',
                    'solid-hover': '#ef4444',
                    'solid-active': '#b91c1c',
                },
                info: {
                    DEFAULT: '#1e40af',
                    soft: '#dbeafe',
                    line: '#93c5fd',
                    dot: '#1e40af',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                serif: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
        },
    },

    plugins: [forms],
};

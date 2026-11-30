import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Semantic design tokens (identidad "papel envejecido" de la Casa Ramos Sucre).
 * Los nombres son de uso, no de color: permiten cambiar el tono sin tocar las vistas.
 *
 *   paper          #f7f5f0   fondo principal de página
 *   parchment      #faf6ee   tarjetas, navbar, superficies elevadas
 *   guest-parchment #f3edd9  pergamino de layouts invitado (login/registro)
 *   ink            #373222   texto primario y titulares
 *   muted          #6b634b   texto secundario, metadatos, placeholders
 *   coffee         #5c3e21   enlaces, foco y acentos marrón café
 *   primary        #4a432e   botón primario
 *   primary-hover  #373222   botón primario :hover
 *   primary-active #2c281d   botón primario :active
 *   line           #e2dcce   bordes de tarjetas, separadores suaves
 *   line-strong    #d1c9b8   bordes de inputs y tablas
 *   input          #fcfbfa   superficie de campos de formulario
 *   placeholder    #a39a83   texto de ayuda dentro de los campos
 *
 * Estados semánticos (cada uno expone DEFAULT = texto/señal, soft = fondo,
 * line = borde, dot = punto indicador):
 *
 *   success        #2d5227 / #e7f0e3 / #b8d8b0
 *   warning        #78350f / #fef3c7 / #f59e0b (dot #d97706)
 *   danger         #7f1d1d / #fde8e8 / #f5b5b5
 *                  + solid #dc2626, solid-hover #ef4444, solid-active #b91c1c
 *                    para botones destructivos
 *   info           #1e40af / #dbeafe / #93c5fd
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
                parchment: '#faf6ee',
                'guest-parchment': '#f3edd9',
                ink: '#373222',
                muted: '#6b634b',
                coffee: '#5c3e21',
                primary: {
                    DEFAULT: '#4a432e',
                    hover: '#373222',
                    active: '#2c281d',
                },
                line: {
                    DEFAULT: '#e2dcce',
                    strong: '#d1c9b8',
                },
                input: '#fcfbfa',
                placeholder: '#a39a83',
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

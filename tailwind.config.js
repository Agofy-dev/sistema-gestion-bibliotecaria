import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Semantic design tokens (identidad "papel envejecido" de la Casa Ramos Sucre).
 * Los nombres son de uso, no de color: permiten cambiar el tono sin tocar las vistas.
 *
 *   paper          #f7f5f0   fondo principal de página
 *   parchment      #faf6ee   tarjetas, navbar, superficies elevadas
 *   guest-parchment#f3edd9   pergamino de layouts invitado (login/registro)
 *   ink            #373222   texto primario y titulares
 *   muted          #6b634b   texto secundario, metadatos, placeholders
 *   coffee         #5c3e21   enlaces, foco y acentos marrón café
 *   primary        #4a432e   botón primario
 *   primary-hover  #373222   botón primario :hover
 *   primary-active #2c281d   botón primario :active
 *   line           #e2dcce   bordes de tarjetas, separadores suaves
 *   line-strong    #d1c9b8   bordes de inputs y tablas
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
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                serif: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
        },
    },

    plugins: [forms],
};

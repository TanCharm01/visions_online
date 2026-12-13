/*
 * CS442 Task 1.4 - AI Declaration
 * File: tailwind.config.js
 * AI Contribution: 55% AI-Assisted | 45% Independent Work
 * Note: this file started as Laravel/Breeze scaffolding. The split above covers only the
 *   custom changes; the untouched scaffolding is 0% AI / 100% Laravel Framework.
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Tailwind config structure added to the scaffold file.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the brand colours and fonts (Jost, Cormorant Garamond,
 *     Pinyon Script) from my prototype. I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** Brand tokens from the prototype (prototype/index.html). */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                cream: { DEFAULT: '#FAF6F0', 100: '#F4EADC', 200: '#EFE4D6', 300: '#E8DCCB', 400: '#DCCBB6' },
                espresso: { DEFAULT: '#2A1C15', 700: '#4A342A', 600: '#5A4538', 500: '#6B5649' },
                coral: { DEFAULT: '#C4533E', dark: '#A8412E', light: '#D9654F', soft: '#F4B7A3' },
                peach: { DEFAULT: '#F6D9C9', light: '#FDF0E8' },
            },
            fontFamily: {
                sans: ['Jost', ...defaultTheme.fontFamily.sans],
                serif: ['"Cormorant Garamond"', 'Georgia', ...defaultTheme.fontFamily.serif],
                script: ['"Pinyon Script"', 'cursive'],
            },
        },
    },

    // 'class' strategy so the forms plugin never overrides the prototype's own .in/.sel/.ta styles
    plugins: [forms({ strategy: 'class' })],
};

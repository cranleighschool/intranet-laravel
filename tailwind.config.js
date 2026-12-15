import { colors } from '@cranleighschool/tailwind/colors.js';

/**
 * @cranleighschool/tailwind 1.0.9 is Tailwind 3 only: its preset exports nothing under Node 22+ and its
 * label plugin calls the e() helper that Tailwind 4 removed. We use its colour palette directly.
 */
export default {
    theme: {
        extend: {
            colors,
        },
    },
};

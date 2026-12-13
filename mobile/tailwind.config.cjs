const colors = require('./src/theme/colors.json');

module.exports = {
    content: ['./src/**/*.{ts,tsx}'],
    presets: [require('nativewind/preset')],
    theme: {
        extend: {
            colors,
            fontFamily: { display: ['BarlowCondensedExtraBold'] },
        },
    },
};

import type { ExpoConfig } from 'expo/config';
import colors from './src/theme/colors.json';

const allowDevelopmentHttp =
    process.env.JFITNESS_ALLOW_ANDROID_HTTP === '1' &&
    (!process.env.EAS_BUILD_PROFILE ||
        process.env.EAS_BUILD_PROFILE === 'development');

function appLinkHost() {
    try {
        const url = new URL(process.env.EXPO_PUBLIC_API_URL ?? '');
        if (
            url.protocol === 'https:' &&
            !url.port &&
            !url.username &&
            !url.password
        )
            return url.hostname;
    } catch {
        return undefined;
    }
}

const recoveryHost = appLinkHost();

const config: ExpoConfig = {
    name: 'JFitness',
    slug: 'jfitness-mobile',
    version: '1.0.0',
    orientation: 'portrait',
    scheme: 'jfitness',
    userInterfaceStyle: 'dark',
    backgroundColor: colors.canvas,
    platforms: ['android', 'web'],
    icon: './assets/brand/app-icon.png',
    android: {
        package: 'com.jfitnessgym.mobile',
        versionCode: 1,
        permissions: ['CAMERA'],
        intentFilters: recoveryHost
            ? [
                  {
                      action: 'VIEW',
                      autoVerify: true,
                      category: ['BROWSABLE', 'DEFAULT'],
                      data: [
                          {
                              scheme: 'https',
                              host: recoveryHost,
                              pathPrefix: '/reset-password/',
                          },
                      ],
                  },
              ]
            : undefined,
        adaptiveIcon: {
            foregroundImage: './assets/brand/app-icon.png',
            backgroundColor: '#000000',
        },
    },
    web: {
        bundler: 'metro',
        favicon: './assets/brand/favicon.png',
    },
    plugins: [
        'expo-router',
        'expo-secure-store',
        'expo-sharing',
        ['expo-camera', { recordAudioAndroid: false }],
        [
            'expo-splash-screen',
            {
                backgroundColor: '#000000',
                image: './assets/brand/logo-original.png',
                imageWidth: 144,
                resizeMode: 'contain',
            },
        ],
        [
            'expo-build-properties',
            { android: { usesCleartextTraffic: allowDevelopmentHttp } },
        ],
    ],
    experiments: { typedRoutes: true },
};

export default config;

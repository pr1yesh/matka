import type { CapacitorConfig } from '@capacitor/cli';

const backendUrl = process.env.MATKA_WEB_URL;
const backendHost = backendUrl ? new URL(backendUrl).hostname : undefined;

const config: CapacitorConfig = {
  appId: 'com.matkaplatform.app',
  appName: 'Matka Platform',
  webDir: 'dist',
  plugins: {
    SplashScreen: {
      launchShowDuration: 1200,
      backgroundColor: '#080d18',
      showSpinner: false,
    },
    StatusBar: {
      backgroundColor: '#080d18',
      style: 'LIGHT',
    },
  },
  ...(backendUrl
    ? {
        server: {
          url: backendUrl,
          cleartext: false,
          allowNavigation: [backendHost!],
        },
      }
    : {}),
};

export default config;

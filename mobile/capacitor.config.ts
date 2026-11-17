import { existsSync, readFileSync } from 'fs';
import { join } from 'path';
import type { CapacitorConfig } from '@capacitor/cli';

/**
 * ASR Android shell (ADR-125): the WebView loads the platform from `server.url`.
 *
 * Environment (read at `cap sync` time, see docs/mobile.md):
 *   ASR_SERVER_URL  platform URL (default production host; the debug build uses http://10.0.2.2:8000)
 *   ASR_APP_ID      application id (default dz.univghardaia.asr)
 *   ASR_DEV         "1" enables WebView remote debugging (debug builds only)
 */
const serverUrl = (process.env.ASR_SERVER_URL ?? 'https://asr.univ-ghardaia.dz').replace(/\/+$/, '');
const host = new URL(serverUrl).hostname;
const isDev = process.env.ASR_DEV === '1';
const version: string = JSON.parse(readFileSync(join(__dirname, 'package.json'), 'utf8')).version;
const pushEnabled = existsSync(join(__dirname, 'android', 'app', 'google-services.json'));

const config: CapacitorConfig = {
    appId: process.env.ASR_APP_ID ?? 'dz.univghardaia.asr',
    appName: 'المسؤولية الاجتماعية',
    webDir: 'www',
    appendUserAgent: `ASRApp/${version} (push=${pushEnabled ? 1 : 0})`,
    server: {
        url: serverUrl,
        cleartext: serverUrl.startsWith('http:'),
        androidScheme: 'https',
        errorPath: 'offline.html',
        allowNavigation: [host],
    },
    android: {
        allowMixedContent: false,
        captureInput: false,
        webContentsDebuggingEnabled: isDev,
    },
    plugins: {
        SplashScreen: {
            launchShowDuration: 1500,
            launchAutoHide: true,
            backgroundColor: '#0E7C86',
            showSpinner: false,
            androidScaleType: 'CENTER_CROP',
        },
        StatusBar: {
            style: 'DARK',
            backgroundColor: '#0E7C86',
            overlaysWebView: false,
        },
        PushNotifications: {
            presentationOptions: ['badge', 'sound', 'alert'],
        },
    },
};

export default config;

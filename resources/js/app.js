/*
 * Shared scripts for every page, bundled by Vite (loaded by <x-head>).
 * Module scripts run after the HTML is parsed, so the DOM is ready here.
 */
import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';

import { initTheme } from './theme';
import { initLayout } from './layout';
import { initChatWidget } from './components/chat-widget';
import { initQrScan } from './components/qr-scan';

// Page scripts use Bootstrap's JS API (modals, alerts), and Alpine for small
// interactions such as the graduate's "Copy verification link" button.
window.bootstrap = bootstrap;
window.Alpine = Alpine;
Alpine.start();

initTheme();
initLayout();
initChatWidget();
initQrScan();

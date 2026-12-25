import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import './certificate-renderer';
import { initCustomSelects } from './custom-select';
import { initCustomDatePickers } from './custom-datepicker';
import { initHimatifSplashScreen } from './splash-assembly';

window.Alpine = Alpine;
window.QRCode = QRCode;
Alpine.start();

const bootCustomControls = () => {
    initHimatifSplashScreen();
    initCustomSelects();
    initCustomDatePickers();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootCustomControls);
} else {
    bootCustomControls();
}

import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import './certificate-renderer';
import { initCustomSelects } from './custom-select';

window.Alpine = Alpine;
window.QRCode = QRCode;
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCustomSelects);
} else {
    initCustomSelects();
}

import Modal from 'bootstrap/js/dist/modal';
import Offcanvas from 'bootstrap/js/dist/offcanvas';
import { downloadExcelCsv } from './admin-exports.js';

window.PetroFleetAdminModal = Modal;
window.PetroFleetAdminOffcanvas = Offcanvas;
window.PetroFleetAdminExport = { downloadExcelCsv };

const sidebar = document.getElementById('admin-sidebar');
document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => {
    Offcanvas.getOrCreateInstance(sidebar).hide();
});

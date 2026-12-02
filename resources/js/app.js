import './bootstrap';
import { initSidebar } from './modules/sidebar';
import { initModals } from './modules/modal';
import { initConfirmations } from './modules/confirm';
import { initToasts } from './modules/toast';
import { initLiveClock } from './modules/clock';
import { initAutoSubmitFilters, initTableFilter } from './modules/filter';
import { initDivisionRoleGuard, initPositionCascade } from './modules/position-filter';

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initModals();
    initConfirmations();
    initToasts();
    initLiveClock();
    initTableFilter();
    initAutoSubmitFilters();
    initPositionCascade();
    initDivisionRoleGuard();
});

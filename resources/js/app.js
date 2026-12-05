import './bootstrap';
import { initSidebar } from './modules/sidebar';
import { initModals } from './modules/modal';
import { initConfirmations } from './modules/confirm';
import { initToasts } from './modules/toast';
import { initLiveClock } from './modules/clock';
import { initAutoSubmitFilters, initCardSearch, initTableFilter } from './modules/filter';
import { initFilePreview } from './modules/file-preview';
import { initEmptyGuides } from './modules/empty-guide';
import { initTooltips } from './modules/tooltip';
import { initDivisionRoleGuard, initPositionCascade } from './modules/position-filter';
import { initLeaveForm } from './modules/leave-form';

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initModals();
    initConfirmations();
    initToasts();
    initLiveClock();
    initTableFilter();
    initCardSearch();
    initAutoSubmitFilters();
    initFilePreview();
    initTooltips();
    initEmptyGuides();
    initPositionCascade();
    initDivisionRoleGuard();
    initLeaveForm();
});

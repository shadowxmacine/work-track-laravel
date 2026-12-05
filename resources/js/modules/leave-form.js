export function initLeaveForm() {
    document.querySelectorAll('[data-leave-form]').forEach((form) => {
        const typeSelect = form.querySelector('[name="leave_type"]');
        const annualBox = form.querySelector('[data-leave-annual-box]');
        const annualSelect = form.querySelector('[data-leave-annual-select]');
        const specialBox = form.querySelector('[data-leave-special-box]');
        const specialSelect = form.querySelector('[data-leave-special-select]');
        const sickNotice = form.querySelector('[data-leave-sick-notice]');
        const noteBox = form.querySelector('[data-leave-special-note-box]');
        const noteInput = form.querySelector('[name="special_note"]');
        const limitWarning = form.querySelector('[data-leave-limit-warning]');
        const startInput = form.querySelector('[name="start_date"]');
        const endInput = form.querySelector('[name="end_date"]');

        if (!typeSelect) return;

        const holidayDetails = [
            'Cuti Hari Raya Lebaran',
            'Cuti Hari Raya Imlek',
            'Hari Raya Natal',
            'Hari Raya Waisak',
            'Hari Raya Nyepi',
            'Cuti Hari Raya',
        ];

        const syncDetailBoxes = () => {
            const type = typeSelect.value;
            const isAnnual = type === 'Cuti Tahunan';
            const isSick = type === 'Izin Sakit';
            const isSpecial = type === 'Cuti Khusus';

            if (annualBox && annualSelect) {
                annualBox.classList.toggle('hidden', !isAnnual);
                annualSelect.disabled = !isAnnual;
                annualSelect.required = isAnnual;
                annualSelect.name = isAnnual ? 'leave_detail' : 'leave_detail_annual_unused';
            }

            if (specialBox && specialSelect) {
                specialBox.classList.toggle('hidden', !isSpecial);
                specialSelect.disabled = !isSpecial;
                specialSelect.required = isSpecial;
                specialSelect.name = isSpecial ? 'leave_detail' : 'leave_detail_special_unused';
            }

            if (sickNotice) {
                sickNotice.classList.toggle('hidden', !isSick);
            }

            const specialVal = specialSelect?.value || '';
            if (noteBox && noteInput) {
                const showSpecialNote = isSpecial;
                noteBox.classList.toggle('hidden', !showSpecialNote);
                noteInput.required = isSpecial && specialVal === 'Other';
            }

            syncDurationWarning();
        };

        const syncDurationWarning = () => {
            if (!limitWarning || !startInput?.value || !endInput?.value) {
                limitWarning?.classList.add('hidden');
                return;
            }

            const start = new Date(startInput.value);
            const end = new Date(endInput.value);
            if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) {
                limitWarning.classList.add('hidden');
                return;
            }

            const days = Math.floor((end - start) / 86400000) + 1;
            const type = typeSelect.value;
            const activeDetail = type === 'Cuti Tahunan' ? annualSelect?.value : (type === 'Cuti Khusus' ? specialSelect?.value : '');
            const isDirector = form.dataset.isDirector === '1';

            const hitsSevenDayLimit = (type === 'Izin Sakit' && days > 7)
                || (holidayDetails.includes(activeDetail) && days > 7);

            limitWarning.classList.toggle('hidden', isDirector || !hitsSevenDayLimit);
        };

        typeSelect.addEventListener('change', syncDetailBoxes);
        annualSelect?.addEventListener('change', syncDurationWarning);
        specialSelect?.addEventListener('change', syncDetailBoxes);
        startInput?.addEventListener('change', syncDurationWarning);
        endInput?.addEventListener('change', syncDurationWarning);

        syncDetailBoxes();
    });
}

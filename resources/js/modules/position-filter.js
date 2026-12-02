export function initPositionCascade() {
    document.querySelectorAll('[data-position-cascade]').forEach((form) => {
        const roleSelect = form.querySelector('[data-role-select]');
        const divisionSelect = form.querySelector('[data-division-select]');
        const positionSelect = form.querySelector('[data-position-select]');
        if (!roleSelect || !divisionSelect || !positionSelect) return;

        const sync = (preserveSelection = false) => {
            const role = roleSelect.value;
            const divisionId = divisionSelect.value;

            if (!divisionId || !role) {
                positionSelect.value = '';
                positionSelect.disabled = true;
                return;
            }

            positionSelect.disabled = false;
            let firstVisible = '';

            Array.from(positionSelect.options).forEach((opt) => {
                if (!opt.value) return;
                const match = opt.dataset.role === role && opt.dataset.division === divisionId;
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && !firstVisible) firstVisible = opt.value;
            });

            const currentOpt = positionSelect.options[positionSelect.selectedIndex];
            if (!preserveSelection || !currentOpt || currentOpt.hidden || currentOpt.disabled) {
                positionSelect.value = firstVisible;
            }
        };

        roleSelect.addEventListener('change', () => sync(false));
        divisionSelect.addEventListener('change', () => sync(false));

        const modal = form.closest('.modal-overlay');
        modal?.addEventListener('modal:opened', () => sync(true));

        sync(true);
    });
}

export function initDivisionRoleGuard() {
    document.querySelectorAll('[data-division-role-guard]').forEach((form) => {
        const divisionSelect = form.querySelector('[data-division-select]');
        const roleSelect = form.querySelector('[data-role-select]');
        const levelSelect = form.querySelector('[data-level-select]');
        if (!divisionSelect || !roleSelect) return;

        const syncLevels = () => {
            if (!levelSelect) return;
            const role = roleSelect.value;
            const levelMap = {
                magang: ['level_1'],
                karyawan: ['level_2'],
                supervisor: ['level_3'],
                manajer: ['level_4'],
                general_manager: ['level_5'],
                direksi: ['level_6'],
                owner: ['level_7'],
            };
            const allowed = levelMap[role] || [];
            let firstAllowed = '';

            Array.from(levelSelect.options).forEach((opt) => {
                if (!opt.value) return;
                const match = !role || allowed.includes(opt.value);
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && !firstAllowed) firstAllowed = opt.value;
            });

            const currentOpt = levelSelect.options[levelSelect.selectedIndex];
            if (!currentOpt || currentOpt.hidden || currentOpt.disabled) {
                levelSelect.value = firstAllowed;
            }
        };

        const sync = () => {
            const hasDivision = Boolean(divisionSelect.value);
            roleSelect.disabled = !hasDivision;
            if (levelSelect) levelSelect.disabled = !hasDivision;

            if (!hasDivision) {
                roleSelect.value = '';
                if (levelSelect) levelSelect.value = '';
                return;
            }

            syncLevels();
        };

        divisionSelect.addEventListener('change', sync);
        roleSelect.addEventListener('change', syncLevels);

        const modal = form.closest('.modal-overlay');
        modal?.addEventListener('modal:opened', sync);

        sync();
    });
}

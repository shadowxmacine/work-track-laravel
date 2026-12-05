export function initPositionCascade() {
    document.querySelectorAll('[data-position-cascade]').forEach((form) => {
        const roleSelect = form.querySelector('[data-role-select]');
        const divisionSelect = form.querySelector('[data-division-select]');
        const positionSelect = form.querySelector('[data-position-select]');
        if (!roleSelect || !divisionSelect || !positionSelect) return;

        const scopeRoles = {
            operational: ['manajer', 'supervisor', 'karyawan', 'magang'],
            management_hr: ['general_manager', 'hrd', 'manajer', 'supervisor', 'karyawan', 'magang'],
            direksi: ['direksi'],
            owner: ['owner'],
        };

        const filterDivisionsByRole = () => {
            const role = roleSelect.value;
            let firstValidDivision = '';

            Array.from(divisionSelect.options).forEach((opt) => {
                if (!opt.value) return;
                const scope = opt.dataset.divisionScope || 'operational';
                const allowed = !role || (scopeRoles[scope] || []).includes(role);
                opt.hidden = !allowed;
                opt.disabled = !allowed;
                if (allowed && !firstValidDivision) firstValidDivision = opt.value;
            });

            const currentDivOpt = divisionSelect.options[divisionSelect.selectedIndex];
            if (!currentDivOpt || currentDivOpt.hidden || currentDivOpt.disabled) {
                divisionSelect.value = firstValidDivision;
            }
        };

        const sync = (preservePosition = false) => {
            filterDivisionsByRole();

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
            if (!preservePosition || !currentOpt || currentOpt.hidden || currentOpt.disabled) {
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

        const scopeRoles = {
            operational: ['manajer', 'supervisor', 'karyawan', 'magang'],
            management_hr: ['general_manager', 'hrd', 'manajer', 'supervisor', 'karyawan', 'magang'],
            direksi: ['direksi'],
            owner: ['owner'],
        };

        const levelMap = {
            magang: ['level_1'],
            karyawan: ['level_2'],
            supervisor: ['level_3'],
            manajer: ['level_4'],
            general_manager: ['level_5'],
            hrd: ['level_5'],
            direksi: ['level_6'],
            owner: ['level_7'],
        };

        const syncRolesForScope = () => {
            const divOpt = divisionSelect.options[divisionSelect.selectedIndex];
            const scope = divOpt?.dataset?.divisionScope || 'operational';
            const allowedRoles = scopeRoles[scope] || [];
            let firstAllowed = '';

            Array.from(roleSelect.options).forEach((opt) => {
                if (!opt.value) return;
                const match = allowedRoles.includes(opt.value);
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && !firstAllowed) firstAllowed = opt.value;
            });

            const currentOpt = roleSelect.options[roleSelect.selectedIndex];
            if (!currentOpt || currentOpt.hidden || currentOpt.disabled) {
                roleSelect.value = firstAllowed;
            }
        };

        const syncLevels = () => {
            if (!levelSelect) return;
            const role = roleSelect.value;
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

            syncRolesForScope();
            syncLevels();
        };

        divisionSelect.addEventListener('change', sync);
        roleSelect.addEventListener('change', syncLevels);

        const modal = form.closest('.modal-overlay');
        modal?.addEventListener('modal:opened', sync);

        sync();
    });
}

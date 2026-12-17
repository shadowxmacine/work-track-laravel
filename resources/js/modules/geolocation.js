export function initGeolocation() {
    document.querySelectorAll('[data-geo-form]').forEach((form) => {
        const btn = form.querySelector('[data-geo-btn]');
        const statusEl = form.querySelector('[data-geo-status]');
        const latInput = form.querySelector('[name="latitude"]');
        const lngInput = form.querySelector('[name="longitude"]');
        const labelInput = form.querySelector('[name="location_label"]');
        if (!btn) return;

        btn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                if (statusEl) statusEl.textContent = 'Browser tidak mendukung GPS.';
                return;
            }

            if (statusEl) statusEl.textContent = 'Mengambil koordinat...';
            btn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    if (latInput) latInput.value = lat;
                    if (lngInput) lngInput.value = lng;
                    if (labelInput && !labelInput.value) {
                        labelInput.value = `GPS (${lat}, ${lng})`;
                    }
                    if (statusEl) statusEl.textContent = `Koordinat aktif: ${lat}, ${lng}`;
                    btn.disabled = false;
                },
                () => {
                    if (statusEl) statusEl.textContent = 'Izin lokasi ditolak / tidak tersedia (opsional).';
                    btn.disabled = false;
                },
                { enableHighAccuracy: false, timeout: 6000 }
            );
        });
    });
}

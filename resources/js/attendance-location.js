const locate = () => new Promise((resolve, reject) => {
    if (!window.isSecureContext || !navigator.geolocation) {
        reject(new Error('Location capture requires HTTPS or localhost and a browser that supports location.'));
        return;
    }
    navigator.geolocation.getCurrentPosition(resolve, (error) => {
        reject(new Error(error.code === 1 ? 'Allow location access in your browser, then try again.' : 'Location is unavailable. Check your GPS or connection and try again.'));
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 });
});

document.addEventListener('DOMContentLoaded', () => {
    let punching = false;
    window.addEventListener('pageshow', () => {
        punching = false;
        document.querySelectorAll('[data-location-punch] button').forEach((button) => { button.disabled = false; });
    });
    document.querySelectorAll('[data-location-punch]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (punching) return;
            punching = true;
            const buttons = document.querySelectorAll('[data-location-punch] button');
            const status = document.querySelector('[data-location-status]');
            buttons.forEach((button) => { button.disabled = true; });
            status.textContent = 'Getting your location…';
            try {
                const position = await locate();
                const values = { latitude: position.coords.latitude, longitude: position.coords.longitude, accuracy: position.coords.accuracy, captured_at: Math.floor(position.timestamp / 1000) };
                Object.entries(values).forEach(([name, value]) => {
                    let input = form.querySelector(`input[name="${name}"]`);
                    if (!input) {
                        input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = name;
                        form.append(input);
                    }
                    input.value = value;
                });
                status.textContent = 'Location captured. Recording attendance…';
                HTMLFormElement.prototype.submit.call(form);
            } catch (error) {
                status.textContent = error.message;
                punching = false;
                buttons.forEach((button) => { button.disabled = false; });
            }
        });
    });
    document.querySelectorAll('[data-use-office-location]').forEach((button) => {
        button.addEventListener('click', async () => {
            const form = button.closest('form');
            const status = form.querySelector('[data-office-status]');
            button.disabled = true;
            status.textContent = 'Getting your location…';
            try {
                const position = await locate();
                form.elements.latitude.value = position.coords.latitude.toFixed(7);
                form.elements.longitude.value = position.coords.longitude.toFixed(7);
                status.textContent = `Location filled (accuracy ±${Math.round(position.coords.accuracy)} m). Review the coordinates and radius, then save.`;
            } catch (error) {
                status.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        });
    });
});

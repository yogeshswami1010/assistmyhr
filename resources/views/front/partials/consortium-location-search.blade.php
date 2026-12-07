<script>
    (() => {
        const street = document.getElementById('registration-street');
        const city = document.getElementById('registration-city');
        const status = document.getElementById('registration-location-status');
        const unavailable = 'Google Maps suggestions are unavailable. Please try again.';
        const selectSuggestion = 'Select a location from the Google Maps suggestions.';

        function showFieldError(field, message = '') {
            const error = document.getElementById(`${field.id}-error`);
            error.textContent = message;
            error.hidden = !message;
            if (message) field.setAttribute('aria-invalid', 'true');
            else field.removeAttribute('aria-invalid');
        }

        function showSelectionError(field) {
            if (!field.readOnly && field.value.trim() && !field.dataset.locationLookupPending
                && field.getAttribute('aria-invalid') !== 'true') {
                showFieldError(field, selectSuggestion);
            }
        }

        function chooseLocation(field, value) {
            field.value = value;
            field.readOnly = true;
            field.setCustomValidity('');
            showFieldError(field);
            document.getElementById(`change-${field.id}`).hidden = false;
        }

        for (const field of [street, city]) {
            const change = document.getElementById(`change-${field.id}`);
            field.setAttribute('aria-describedby', `${field.id}-error ${status.id}`);
            if (field.value) chooseLocation(field, field.value);
            field.addEventListener('input', () => {
                field.setCustomValidity(field.value.trim() ? selectSuggestion : '');
                showFieldError(field);
            });
            field.addEventListener('blur', () => showSelectionError(field));
            field.addEventListener('invalid', () => showSelectionError(field));
            change.addEventListener('click', () => {
                field.readOnly = false;
                field.value = '';
                change.hidden = true;
                field.dispatchEvent(new Event('input'));
                field.focus();
            });
        }

        street.form.addEventListener('submit', () => {
            for (const field of [street, city]) {
                if (!field.readOnly) field.setCustomValidity(field.value.trim() ? selectSuggestion : '');
            }
        }, { capture: true });

        function showStatus(message) {
            status.textContent = message;
            status.hidden = !message;
        }

        function connect(field, AutocompleteSuggestion, AutocompleteSessionToken) {
            const list = document.createElement('datalist');
            list.id = `${field.id}-suggestions`;
            field.after(list);
            field.setAttribute('list', list.id);

            const predictions = new Map();
            let timer;
            let revision = 0;
            let sessionToken;

            field.addEventListener('input', () => {
                clearTimeout(timer);
                const request = ++revision;
                delete field.dataset.locationLookupPending;
                const input = field.value.trim();
                const selected = predictions.get(input);
                predictions.clear();
                list.replaceChildren();
                showStatus('');

                if (selected) {
                    sessionToken = undefined;
                    fillAddress(selected, request);
                } else if (input.length >= 3) {
                    timer = setTimeout(async () => {
                        try {
                            sessionToken ??= new AutocompleteSessionToken();
                            const options = { input, sessionToken };
                            if (field === city) options.includedPrimaryTypes = ['(cities)'];
                            const { suggestions } = await AutocompleteSuggestion.fetchAutocompleteSuggestions(options);
                            if (request !== revision || field.value.trim() !== input) return;

                            for (const { placePrediction } of suggestions) {
                                if (!placePrediction) continue;
                                const label = placePrediction.text.toString();
                                if (label.length > field.maxLength || predictions.has(label)) continue;
                                predictions.set(label, placePrediction);
                                const option = document.createElement('option');
                                option.value = label;
                                list.append(option);
                            }
                            if (predictions.size) showStatus('Google Maps suggestions');
                            else showFieldError(field, 'No matching location found in Google Maps. Check the spelling and select a suggestion.');
                        } catch {
                            if (request === revision) showStatus(unavailable);
                        }
                    }, 250);
                } else {
                    sessionToken = undefined;
                }
            });

            async function fillAddress(prediction, request) {
                const selectedValue = field.value;
                const previousCity = city.value;
                field.dataset.locationLookupPending = 'true';
                showStatus('Reading address from Google Maps…');
                try {
                    const place = prediction.toPlace();
                    await place.fetchFields({ fields: ['addressComponents'] });
                    if (request !== revision || field.value !== selectedValue) return;

                    const component = type => place.addressComponents?.find(item => item.types.includes(type))?.longText;
                    const municipality = component('locality') ?? component('postal_town') ?? component('sublocality_level_1');
                    if (field === street) {
                        const route = component('route');
                        const address = [component('street_number'), route].filter(Boolean).join(' ');
                        chooseLocation(street, route && address.length <= street.maxLength ? address : selectedValue);
                    }
                    if (municipality && municipality.length <= city.maxLength && city.value === previousCity) {
                        chooseLocation(city, municipality);
                    } else if (field === city) {
                        chooseLocation(city, selectedValue);
                    }
                    showStatus('');
                } catch {
                    if (request === revision) {
                        showStatus(unavailable);
                        showFieldError(field, selectSuggestion);
                    }
                } finally {
                    if (request === revision) delete field.dataset.locationLookupPending;
                }
            }
        }

        window.initConsortiumLocationSearch = async () => {
            try {
                const { AutocompleteSuggestion, AutocompleteSessionToken } = await google.maps.importLibrary('places');
                for (const field of [street, city]) connect(field, AutocompleteSuggestion, AutocompleteSessionToken);
            } catch {
                showStatus(unavailable);
            }
        };

        window.gm_authFailure = () => showStatus(unavailable);
        const script = document.createElement('script');
        const url = new URL('https://maps.googleapis.com/maps/api/js');
        url.search = new URLSearchParams({
            key: @json(config('services.google_maps.key')),
            loading: 'async',
            callback: 'initConsortiumLocationSearch',
        });
        script.src = url;
        script.async = true;
        script.onerror = () => showStatus(unavailable);
        document.head.append(script);
    })();
</script>

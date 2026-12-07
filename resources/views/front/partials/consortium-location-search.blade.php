<script>
    (() => {
        const street = document.getElementById('registration-street');
        const city = document.getElementById('registration-city');
        const status = document.getElementById('registration-location-status');
        const unavailable = 'Google Maps suggestions are unavailable. You can enter your address manually.';

        function showStatus(message) {
            status.textContent = message;
            status.hidden = !message;
        }

        function connect(field, AutocompleteSuggestion, AutocompleteSessionToken) {
            const list = document.createElement('datalist');
            list.id = `${field.id}-suggestions`;
            field.after(list);
            field.setAttribute('list', list.id);
            field.setAttribute('aria-describedby', status.id);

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
                        if (route && address.length <= street.maxLength) street.value = address;
                    }
                    if (municipality && municipality.length <= city.maxLength && city.value === previousCity) {
                        city.value = municipality;
                    }
                    showStatus('');
                } catch {
                    if (request === revision) showStatus(unavailable);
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

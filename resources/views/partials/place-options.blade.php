{{-- The Philippine cities and municipalities a city field accepts (App\Support\PhilippinePlaces). Include once per
     page; a city input points at it with list="ph-places", and the server saves the listed name. The label repeats
     the name because some browsers show only the label. --}}
<datalist id="ph-places">
@foreach (\App\Support\PhilippinePlaces::all() as [$placeName, $placeProvince])
<option value="{{ $placeName }}">{{ $placeName }}, {{ $placeProvince }}</option>
@endforeach
</datalist>
{{-- When a city field is left, it takes the listed name ("davao" becomes "Davao City"), matched the same way as
     PhilippinePlaces::find, so the sign-up review steps show what will be saved. Unlisted text is left alone for
     the server to refuse. --}}
<script nonce="{{ Vite::cspNonce() }}" data-place-names>
    (function () {
        if (window.blPlaceNames) {
            return;
        }
        window.blPlaceNames = true;

        function tidy(place) {
            return place.replace(/\s+/g, ' ').trim();
        }

        function key(place) {
            return tidy(place).toLowerCase()
                .replace(/\s*\(capital\)$/, '')
                .replace(/^(?:.*\s)?city of\s+/, '')
                .replace(/\s+city$/, '')
                .trim()
                .replace(/ñ/g, 'n');
        }

        var byKey = null;

        function listedName(typed) {
            if (byKey === null) {
                byKey = {};
                var options = document.querySelectorAll('#ph-places option');
                // An exact name wins over a looser match, as on the server.
                options.forEach(function (option) {
                    var exact = '=' + option.value.toLowerCase();
                    if (!(exact in byKey)) { byKey[exact] = option.value; }
                });
                options.forEach(function (option) {
                    var loose = key(option.value);
                    if (!(loose in byKey)) { byKey[loose] = option.value; }
                });
            }
            var text = tidy(typed);
            if (text === '') {
                return null;
            }
            return byKey['=' + text.toLowerCase()] || byKey[key(text)] || null;
        }

        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input.matches || !input.matches('input[list="ph-places"]')) {
                return;
            }
            var name = listedName(input.value);
            if (name && name !== input.value) {
                input.value = name;
            }
        });
    })();
</script>

{{-- The Philippine cities and municipalities a city field accepts (App\Support\PhilippinePlaces). Include once per
     page; a city input points at it with list="ph-places", and the server saves the listed name. The label repeats
     the name because some browsers show only the label. --}}
<datalist id="ph-places">
@foreach (\App\Support\PhilippinePlaces::all() as [$placeName, $placeProvince])
<option value="{{ $placeName }}">{{ $placeName }}, {{ $placeProvince }}</option>
@endforeach
</datalist>

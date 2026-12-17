@props(['eremua'])
@error($eremua)
    <p class="err" id="{{ str_replace(['.', '*'], ['-', 'x'], $eremua) }}-e">{{ $message }}</p>
@enderror

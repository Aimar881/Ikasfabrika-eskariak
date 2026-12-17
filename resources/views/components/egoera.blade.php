@props(['egoera'])
<span {{ $attributes->class(['st', $egoera->klasea()]) }}><x-ik :izena="$egoera === \App\Enums\Egoera::Ezeztatuta ? 'x' : $egoera->klasea()" />{{ $egoera->izena() }}</span>

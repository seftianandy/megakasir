@php($record = $getRecord())

@if ($record->tipe === 'video')
    <video src="{{ $record->url }}" class="h-14 w-20 rounded object-cover bg-gray-900" muted></video>
@else
    <img src="{{ $record->url }}" class="h-14 w-20 rounded object-cover" alt="Preview iklan">
@endif

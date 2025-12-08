<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>JEXU - Jackpot Room #{{ $roomId }}</title>
        @vite(['resources/css/app.css', 'resources/js/jackpot-room.js'])
    </head>
    <body class="bg-gray-900">
        <div id="jackpot-room-app" data-room-id="{{ $roomId }}"></div>
    </body>
</html>

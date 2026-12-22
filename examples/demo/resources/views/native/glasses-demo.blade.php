<native:scroll-view class="w-full h-full">
    <native:column class="w-full gap-2 p-4 safe-area">
        <native:text class="text-xl font-bold">nativephp-meta-glasses</native:text>

        @unless ($supported)
            <native:text class="text-red-700">Solo funciona dentro de la app (php artisan native:run).</native:text>
        @endunless

        <native:column class="w-full gap-1 p-3 bg-zinc-100 rounded-lg">
            <native:text class="{{ ($status['ready'] ?? false) ? 'text-green-700' : 'text-amber-700' }} font-bold">
                {{ ($status['ready'] ?? false) ? 'LISTO' : 'FALTA ALGO' }}{{ ($status['mock'] ?? false) ? ' · SIMULADOS' : '' }}
            </native:text>
            @foreach ($rows as [$label, $value])
                <native:row class="w-full justify-between">
                    <native:text class="text-sm text-zinc-500">{{ $label }}</native:text>
                    <native:text class="text-sm font-bold text-zinc-900">{{ $value }}</native:text>
                </native:row>
            @endforeach
            <native:text class="text-sm text-zinc-600">{{ $status['detail'] ?? '' }}</native:text>
        </native:column>

        @if ($busy !== '')
            <native:row class="gap-2">
                <native:activity-indicator />
                <native:text class="text-blue-700">{{ $busy }}…</native:text>
            </native:row>
        @endif

        <native:text class="text-sm font-bold text-zinc-500 mt-2">1 · Autorizar</native:text>
        <native:button class="w-full" label="Conectar con Meta AI" :disabled="$busy !== '' || ! $supported" @tap="register" />
        <native:button class="w-full" label="Permiso de cámara" :disabled="$busy !== '' || ! $supported" @tap="permission" />

        <native:text class="text-sm font-bold text-zinc-500 mt-2">2 · Usar</native:text>
        <native:button class="w-full" label="Tomar foto" :disabled="$busy !== '' || ! $supported" @tap="takePhoto" />
        <native:button class="w-full" label="Medir 5 fotos" :disabled="$busy !== '' || ! $supported" @tap="benchmark" />
        <native:button class="w-full" label="Ruta de audio" :disabled="$busy !== '' || ! $supported" @tap="audio" />
        <native:button class="w-full" label="{{ $previewing ? 'Detener vista en vivo' : 'Vista en vivo' }}" :disabled="$busy !== '' || ! $supported" @tap="togglePreview" />
        @if ($previewing && $frame)
            <native:image src="{{ $frame['uri'] }}" class="w-full h-64" fit="contain" />
            <native:text class="text-xs text-zinc-500">
                {{ $frame['width'] }}×{{ $frame['height'] }} · {{ intdiv($frame['bytes'], 1024) }} KB · {{ number_format(count($frameTimes) / 2, 1) }} fps · #{{ $frame['seq'] }}
            </native:text>
        @endif

        <native:text class="text-sm font-bold text-zinc-500 mt-2">3 · Cerrar</native:text>
        <native:button class="w-full" label="Cerrar cámara" :disabled="$busy !== '' || ! $supported" @tap="stopCamera" />
        <native:button class="w-full" label="Desconectar" :disabled="$busy !== '' || ! $supported" @tap="disconnect" />
        <native:button class="w-full" label="Quitar autorización" :disabled="$busy !== '' || ! $supported" @tap="unregister" />

        <native:text class="text-sm font-bold text-zinc-500 mt-2">Sin lentes (solo debug)</native:text>
        <native:button
            class="w-full"
            label="{{ ($status['mock'] ?? false) ? 'Apagar lentes simulados' : 'Usar lentes simulados' }}"
            :disabled="$busy !== '' || ! $supported"
            @tap="toggleMock"
        />

        @if ($photo)
            <native:image src="{{ $photo['uri'] }}" class="w-full h-64" fit="contain" />
            <native:text class="text-sm text-zinc-600">
                {{ $photo['width'] }}×{{ $photo['height'] }} (original {{ $photo['originalWidth'] }}×{{ $photo['originalHeight'] }}) · {{ $photo['latencyMs'] }} ms
            </native:text>
        @endif

        <native:text class="text-sm font-bold text-zinc-500 mt-2">Registro</native:text>
        @foreach ($log as $entry)
            <native:text class="font-mono text-xs {{ $entry['ok'] ? '' : 'text-red-700' }}">{{ $entry['text'] }}</native:text>
        @endforeach
    </native:column>
</native:scroll-view>

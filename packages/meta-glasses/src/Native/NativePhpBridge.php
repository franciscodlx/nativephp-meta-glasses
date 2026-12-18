<?php

namespace Franciscodlxdev\MetaGlasses\Native;

final class NativePhpBridge implements GlassesBridge
{
    public function isAvailable(): bool
    {
        return function_exists('nativephp_call');
    }

    public function call(string $id, string $method, array $args): ?array
    {
        $response = $this->invoke('MetaGlasses.Call', ['id' => $id, 'method' => $method, 'args' => (object) $args]);
        if ($response === null) {
            return ['code' => 'NOT_SUPPORTED', 'message' => 'Los lentes solo funcionan dentro de una app de NativePHP (iOS o Android).'];
        }
        if (($response['status'] ?? null) === 'error') {
            $code = $response['data']['code'] ?? $response['code'] ?? 'UNKNOWN';

            return ['code' => (string) $code, 'message' => (string) ($response['message'] ?? 'No se pudo iniciar la llamada.')];
        }

        return null;
    }

    public function status(): ?array
    {
        $response = $this->invoke('MetaGlasses.GetStatus', []);
        $snapshot = $response['snapshot'] ?? null;

        return is_array($snapshot) ? $snapshot : null;
    }

    /** @return array<string, mixed>|null */
    private function invoke(string $method, array $params): ?array
    {
        if (! $this->isAvailable()) {
            return null;
        }
        $result = nativephp_call($method, json_encode($params));
        $decoded = is_string($result) ? json_decode($result, true) : null;
        if (! is_array($decoded)) {
            return [];
        }

        // Successful calls come back bare, or wrapped as { data: {...} } (with or without
        // status: success) depending on the version.
        $wrapped = isset($decoded['data']) && is_array($decoded['data'])
            && (! isset($decoded['status']) || $decoded['status'] === 'success');

        return $wrapped ? $decoded['data'] : $decoded;
    }
}

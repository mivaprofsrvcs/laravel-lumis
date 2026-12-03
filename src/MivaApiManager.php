<?php

namespace MVPS\Lumis;

use Illuminate\Support\Manager;
use InvalidArgumentException;
use MVPS\Lumis\Services\ApiClientService;
use MVPS\Lumis\Services\StoreService;
use pdeans\Miva\Api\Client as MivaApiClient;

/**
 * @property \Illuminate\Foundation\Application $container
 * @mixin \MVPS\Lumis\Services\ApiClientService
 */
class MivaApiManager extends Manager
{
    /**
     * Default Guzzle request timeout, in seconds, when http_client does not set one.
     */
    public const DEFAULT_HTTP_TIMEOUT = 300;

    /**
     * Seconds the default Guzzle timeout stays above a configured Miva timeout.
     */
    public const HTTP_TIMEOUT_MARGIN = 60;

    /**
     * {@inheritdoc}
     */
    public function getDefaultDriver()
    {
        return (string) $this->container['config']->get('miva.default', 'default');
    }

    /**
     * Get a connection by name.
     *
     * Alias of `driver()` method.
     */
    public function connection(?string $name = null): ApiClientService
    {
        return $this->driver($name);
    }

    /**
     * Create the client service for a named connection.
     */
    protected function createDriver($name): ApiClientService
    {
        $config = (array) $this->container['config']->get("miva.connections.$name", []);

        if ($config === []) {
            throw new InvalidArgumentException("Miva store connection [$name] is not configured.");
        }

        $api = (array) ($config['api'] ?? []);
        $store = (array) ($config['store'] ?? []);

        $storeService = new StoreService(
            code: (string) ($store['code'] ?? ''),
            url: (string) ($store['url'] ?? ''),
            graphicsPath: (string) ($store['graphics_path'] ?? 'graphics/00000001/'),
            rootPath: (string) ($store['root_path'] ?? '/mm5/'),
            auth: (array) ($store['auth'] ?? []),
        );

        $headers = [
            'Cache-Control' => 'no-cache',
        ];

        $authHeader = $storeService->authHeader();

        if (! empty($authHeader)) {
            $headers = array_merge($headers, $authHeader);
        }

        $clientOptions = [
            'url' => (string) ($api['url'] ?? ''),
            'store_code' => $storeService->code(),
            'access_token' => (string) ($api['token'] ?? ''),
            'private_key' => (string) ($api['key'] ?? ''),
            'http_headers' => $headers,
            'http_client' => $this->httpClientOptions($api),
        ];

        if (isset($api['hmac'])) {
            $clientOptions['hmac'] = (string) $api['hmac'];
        }

        if (isset($api['timestamp'])) {
            $clientOptions['timestamp'] = (bool) $api['timestamp'];
        }

        if (isset($api['timeout'])) {
            $clientOptions['timeout'] = (int) $api['timeout'];
        }

        if (isset($api['binary_encoding'])) {
            $clientOptions['binary_encoding'] = (string) $api['binary_encoding'];
        }

        if (isset($api['range'])) {
            $clientOptions['range'] = (string) $api['range'];
        }

        if (! empty($api['ssh_auth']) && is_array($api['ssh_auth'])) {
            $sshAuth = $api['ssh_auth'];

            if (! empty($sshAuth['username']) && ! empty($sshAuth['private_key'])) {
                $clientOptions['ssh_auth'] = [
                    'username' => (string) $sshAuth['username'],
                    'private_key' => (string) $sshAuth['private_key'],
                    'algorithm' => (string) ($sshAuth['algorithm'] ?? 'sha256'),
                ];
            }
        }

        $client = new MivaApiClient($clientOptions);

        return new ApiClientService($client);
    }

    /**
     * Build the Guzzle options for a connection, adding a default request timeout.
     *
     * A Guzzle client instance, or options that already set `timeout`, are returned unchanged.
     *
     * @param  array<string, mixed>  $api
     */
    protected function httpClientOptions(array $api): mixed
    {
        $httpClient = $api['http_client'] ?? ['verify' => (bool) ($api['verify_ssl'] ?? false)];

        if (! is_array($httpClient) || array_key_exists('timeout', $httpClient)) {
            return $httpClient;
        }

        $httpClient['timeout'] = max(
            self::DEFAULT_HTTP_TIMEOUT,
            (int) ($api['timeout'] ?? 0) + self::HTTP_TIMEOUT_MARGIN
        );

        return $httpClient;
    }
}

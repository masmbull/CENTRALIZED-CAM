<?php

namespace App\Adapters;

use App\Contracts\DeviceIntegration;
use App\Models\Camera;
use App\Models\Device;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class DahuaAdapter implements DeviceIntegration
{
    protected int $timeout = 10;

    public function testConnection(Device $device, array $credentials): array
    {
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 80;

        $url = "http://{$host}:{$port}/cgi-bin/configManager.cgi?action=getConfig&name=Network";

        try {
            $client = new Client(['timeout' => $this->timeout, 'auth' => [$username, $password]]);
            $start = microtime(true);

            $response = $client->get($url);
            $latencyMs = (int) ((microtime(true) - $start) * 1000);

            if ($response->getStatusCode() === 200) {
                $body = $response->getBody()->getContents();
                $isDahua = str_contains($body, 'NetInterface') || str_contains($body, 'dahua', true);

                return [
                    'ok' => $isDahua,
                    'latency_ms' => $latencyMs,
                    'details' => $isDahua ? ['manufacturer' => 'Dahua'] : [],
                ];
            }

            return ['ok' => false, 'error' => 'Unexpected response: ' . $response->getStatusCode()];
        } catch (RequestException $e) {
            Log::warning('Dahua test connection failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::warning('Dahua test connection failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function discoverChannels(Device $device, array $credentials): array
    {
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 80;

        $baseUrl = "http://{$host}:{$port}";

        try {
            $client = new Client(['timeout' => $this->timeout, 'auth' => [$username, $password]]);

            // Get video channel config via Dahua CGI
            $configUrl = "{$baseUrl}/cgi-bin/configManager.cgi?action=getConfig&name=VideoChannel";

            $response = $client->get($configUrl);

            if ($response->getStatusCode() !== 200) {
                return ['ok' => false, 'channels' => [], 'error' => 'Failed to get video channels'];
            }

            $body = $response->getBody()->getContents();
            $channels = $this->parseDahuaVideoChannelConfig($body);

            if (empty($channels)) {
                // Fallback: try to discover up to 16 channels with standard RTSP paths
                for ($ch = 1; $ch <= 16; $ch++) {
                    $channels[] = [
                        'channel' => $ch,
                        'name' => "Channel {$ch}",
                        'mainstream_url_ref' => "rtsp://{$username}:{$password}@{$host}:554/cam/realmonitor?channel={$ch}&subtype=0",
                        'substream_url_ref' => "rtsp://{$username}:{$password}@{$host}:554/cam/realmonitor?channel={$ch}&subtype=1",
                        'supported_protocols' => ['rtsp'],
                    ];
                }
            }

            return ['ok' => true, 'channels' => $channels];
        } catch (RequestException $e) {
            Log::warning('Dahua discover channels failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'channels' => [], 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::warning('Dahua discover channels failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'channels' => [], 'error' => $e->getMessage()];
        }
    }

    public function searchRecordings(Camera $camera, Carbon $start, Carbon $end, array $credentials): array
    {
        $device = $camera->device;
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 80;

        $baseUrl = "http://{$host}:{$port}";

        try {
            $client = new Client(['timeout' => $this->timeout, 'auth' => [$username, $password]]);

            // Dahua recording search via CGI
            $startStr = $start->format('Y-m-d H:i:s');
            $endStr = $end->format('Y-m-d H:i:s');

            $searchUrl = "{$baseUrl}/cgi-bin/configManager.cgi?action=searchRecord&channel={$camera->channel}&starttime={$startStr}&endtime={$endStr}";

            $response = $client->get($searchUrl);

            if ($response->getStatusCode() !== 200) {
                return [
                    'ok' => false,
                    'segments' => [],
                    'error' => 'Recording search failed: ' . $response->getStatusCode(),
                    'unsupported' => true,
                ];
            }

            $body = $response->getBody()->getContents();
            $segments = $this->parseDahuaRecordingSearch($body);

            return ['ok' => true, 'segments' => $segments];
        } catch (RequestException $e) {
            Log::warning('Dahua search recordings failed', [
                'camera_id' => $camera->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'segments' => [],
                'error' => $e->getMessage(),
                'unsupported' => true,
            ];
        } catch (\Throwable $e) {
            Log::warning('Dahua search recordings failed', [
                'camera_id' => $camera->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'segments' => [],
                'error' => $e->getMessage(),
                'unsupported' => true,
            ];
        }
    }

    public function getPlaybackUrl(Camera $camera, string $segmentIdOrTime, array $credentials): array
    {
        $device = $camera->device;
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 80;

        $baseUrl = "http://{$host}:{$port}";

        // Dahua playback URL via RTSP with time parameter
        $rtspUrl = "rtsp://{$username}:{$password}@{$host}:554/cam/playback?channel={$camera->channel}&starttime={$segmentIdOrTime}";

        return ['ok' => true, 'url' => $rtspUrl];
    }

    public function supportsRecording(): bool
    {
        return true;
    }

    protected function parseDahuaVideoChannelConfig(string $body): array
    {
        $channels = [];
        $channelNum = 1;

        // Dahua CGI returns name=value pairs, potentially multiple blocks
        preg_match_all('/VideoChannel\.(\d+)\.Enabled=(true|false)/i', $body, $enabledMatches, PREG_SET_ORDER);

        foreach ($enabledMatches as $match) {
            $chIndex = (int) $match[1];
            $isEnabled = $match[2] === 'true';

            if (!$isEnabled) {
                continue;
            }

            // Look for channel name
            $name = null;
            if (preg_match("/VideoChannel\.{$chIndex}\.Name=([^\r\n]+)/i", $body, $nameMatch)) {
                $name = urldecode(trim($nameMatch[1]));
            }

            $channels[] = [
                'channel' => $chIndex,
                'name' => $name ?: "Channel {$chIndex}",
                'mainstream_url_ref' => null,
                'substream_url_ref' => null,
                'supported_protocols' => ['rtsp'],
            ];

            $channelNum = $chIndex + 1;
        }

        return $channels;
    }

    protected function parseDahuaRecordingSearch(string $body): array
    {
        $segments = [];

        // Dahua search returns structured data; parse basic entries
        // Format may vary by firmware; this is a best-effort parser
        preg_match_all('/starttime=([^\r\n&]+)/i', $body, $startMatches);
        preg_match_all('/endtime=([^\r\n&]+)/i', $body, $endMatches);

        $count = max(count($startMatches[1]), count($endMatches[1]));

        for ($i = 0; $i < $count; $i++) {
            $segments[] = [
                'id' => 'dahua_' . ($i + 1),
                'start' => $startMatches[1][$i] ?? null,
                'end' => $endMatches[1][$i] ?? null,
                'url' => null,
                'duration_sec' => null,
            ];
        }

        return $segments;
    }
}

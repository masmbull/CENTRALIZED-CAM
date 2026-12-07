<?php

namespace App\Adapters;

use App\Contracts\DeviceIntegration;
use App\Models\Camera;
use App\Models\Device;
use App\Support\DigestHttpClient;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

class HikvisionAdapter implements DeviceIntegration
{
    protected int $timeout = 10;

    public function testConnection(Device $device, array $credentials): array
    {
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 80;

        $url = "http://{$host}:{$port}/ISAPI/System/deviceInfo";

        try {
            $client = new Client(['timeout' => $this->timeout]);
            $start = microtime(true);

            $response = DigestHttpClient::request($client, 'GET', $url, [], $username, $password);
            $latencyMs = (int) ((microtime(true) - $start) * 1000);

            if ($response->getStatusCode() === 200) {
                $body = $response->getBody()->getContents();
                $isHikvision = str_contains($body, 'Hikvision') || str_contains($body, 'hikvision', true);

                return [
                    'ok' => $isHikvision,
                    'latency_ms' => $latencyMs,
                    'details' => $isHikvision ? ['manufacturer' => 'Hikvision'] : [],
                ];
            }

            return [
                'ok' => false,
                'http_status' => $response->getStatusCode(),
                'error' => 'Unexpected response: ' . $response->getStatusCode(),
            ];
        } catch (RequestException $e) {
            Log::warning('Hikvision test connection failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'http_status' => $e->getResponse()?->getStatusCode(),
                'error' => $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            Log::warning('Hikvision test connection failed', [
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
            $client = new Client(['timeout' => $this->timeout]);

            // Get channels via ISAPI
            $channelsUrl = "{$baseUrl}/ISAPI/Streaming/channels";

            $response = DigestHttpClient::request($client, 'GET', $channelsUrl, [], $username, $password);

            if ($response->getStatusCode() !== 200) {
                return ['ok' => false, 'channels' => [], 'error' => 'Failed to get channels'];
            }

            $body = $response->getBody()->getContents();
            $channels = $this->parseHikvisionChannels($body);

            if (empty($channels)) {
                // Fallback: try up to 16 channels with standard RTSP paths
                for ($ch = 1; $ch <= 16; $ch++) {
                    $channels[] = [
                        'channel' => $ch,
                        'name' => "Channel {$ch}",
                        'mainstream_url_ref' => "rtsp://{$host}:554/Streaming/Channels/{$ch}01",
                        'substream_url_ref' => "rtsp://{$host}:554/Streaming/Channels/{$ch}02",
                        'supported_protocols' => ['rtsp'],
                    ];
                }
            }

            return ['ok' => true, 'channels' => $channels];
        } catch (RequestException $e) {
            Log::warning('Hikvision discover channels failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'channels' => [], 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::warning('Hikvision discover channels failed', [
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
            $client = new Client(['timeout' => $this->timeout]);

            // Hikvision recording search via ISAPI ContentMgmt/search
            $searchUrl = "{$baseUrl}/ISAPI/ContentMgmt/search";

            $startStr = $start->format('Y-m-d\TH:i:s\Z');
            $endStr = $end->format('Y-m-d\TH:i:s\Z');

            $xmlBody = <<<XML
<CMSearchDescription>
    <searchID>search_{$camera->id}</searchID>
    <trackList><trackID>{$camera->channel}</trackID></trackList>
    <timeSpanList>
        <timeSpan>
            <startTime>{$startStr}</startTime>
            <endTime>{$endStr}</endTime>
        </timeSpan>
    </timeSpanList>
    <maxResults>100</maxResults>
    <searchResultPosition>0</searchResultPosition>
    <metadataList><metadataDescriptor>//recordtype.com.mPEG4</metadataDescriptor></metadataList>
</CMSearchDescription>
XML;

            $response = DigestHttpClient::request($client, 'POST', $searchUrl, [
                'body' => $xmlBody,
                'headers' => [
                    'Content-Type' => 'application/xml',
                ],
            ], $username, $password);

            if ($response->getStatusCode() !== 200) {
                return [
                    'ok' => false,
                    'segments' => [],
                    'error' => 'Recording search failed: ' . $response->getStatusCode(),
                    'unsupported' => true,
                ];
            }

            $body = $response->getBody()->getContents();
            $segments = $this->parseHikvisionRecordingSearch($body);

            return ['ok' => true, 'segments' => $segments];
        } catch (RequestException $e) {
            Log::warning('Hikvision search recordings failed', [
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
            Log::warning('Hikvision search recordings failed', [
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

        // Hikvision playback via RTSP
        $rtspUrl = "rtsp://{$username}:{$password}@{$host}:554/Streaming/Channels/{$camera->channel}01";

        return ['ok' => true, 'url' => $rtspUrl];
    }

    public function supportsRecording(): bool
    {
        return true;
    }

    protected function parseHikvisionChannels(string $body): array
    {
        $channels = [];

        try {
            $xml = new SimpleXMLElement($body);
            $streamingChannelList = $xml->StreamingChannelList ?? null;

            if ($streamingChannelList) {
                foreach ($streamingChannelList->StreamingChannel as $channel) {
                    $id = (string) $channel->id;
                    $name = (string) ($channel->rtspAddress ?? $channel->name ?? '');

                    $channels[] = [
                        'channel' => (int) $id,
                        'name' => $name ?: "Channel {$id}",
                        'mainstream_url_ref' => null,
                        'substream_url_ref' => null,
                        'supported_protocols' => ['rtsp'],
                    ];
                }
            }
        } catch (\Throwable $e) {
            // XML parse failed, return empty
        }

        return $channels;
    }

    protected function parseHikvisionRecordingSearch(string $body): array
    {
        $segments = [];

        try {
            $xml = new SimpleXMLElement($body);
            $trackList = $xml->TrackList ?? null;

            if ($trackList) {
                foreach ($trackList->Track as $track) {
                    $segments[] = [
                        'id' => (string) ($track->playbackURI ?? 'hikvision_' . uniqid()),
                        'start' => (string) ($track->startTime ?? null),
                        'end' => (string) ($track->endTime ?? null),
                        'url' => (string) ($track->playbackURI ?? null),
                        'duration_sec' => null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            // XML parse failed
        }

        return $segments;
    }
}

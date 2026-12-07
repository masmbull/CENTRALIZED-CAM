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

class OnvifAdapter implements DeviceIntegration
{
    protected int $timeout = 10;

    public function testConnection(Device $device, array $credentials): array
    {
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 80;

        $url = "http://{$host}:{$port}/onvif/device_service";

        try {
            $client = new Client(['timeout' => $this->timeout]);
            $start = microtime(true);

            $response = DigestHttpClient::request($client, 'POST', $url, [
                'body' => $this->soapEnvelope('GetDeviceInformation'),
                'headers' => [
                    'Content-Type' => 'application/soap+xml; charset=utf-8',
                ],
            ], $username, $password);

            $latencyMs = (int) ((microtime(true) - $start) * 1000);

            if ($response->getStatusCode() === 200) {
                $xml = new SimpleXMLElement($response->getBody()->getContents());
                $namespaces = $xml->getNamespaces(true);
                $body = $xml->children($namespaces['soapenv'] ?? 'http://www.w3.org/2003/05/soap-envelope')->Body ?? null;
                $resp = $body ? $body->children($namespaces['tds'] ?? 'http://www.onvif.org/ver10/device/wsdl')->GetDeviceInformationResponse ?? null : null;

                if ($resp) {
                    return [
                        'ok' => true,
                        'latency_ms' => $latencyMs,
                        'details' => [
                            'manufacturer' => (string) ($resp->Manufacturer ?? ''),
                            'model' => (string) ($resp->Model ?? ''),
                            'firmware' => (string) ($resp->FirmwareVersion ?? ''),
                        ],
                    ];
                }

                return ['ok' => true, 'latency_ms' => $latencyMs];
            }

            return [
                'ok' => false,
                'http_status' => $response->getStatusCode(),
                'error' => 'Unexpected ONVIF response.',
            ];
        } catch (RequestException $e) {
            Log::warning('ONVIF test connection failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'http_status' => $e->getResponse()?->getStatusCode(),
                'error' => $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            Log::warning('ONVIF test connection failed', [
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

            // Get profiles from media service
            $mediaUrl = "{$baseUrl}/onvif/media_service";
            $profilesResponse = DigestHttpClient::request($client, 'POST', $mediaUrl, [
                'body' => $this->soapEnvelope('GetProfiles'),
                'headers' => [
                    'Content-Type' => 'application/soap+xml; charset=utf-8',
                ],
            ], $username, $password);

            if ($profilesResponse->getStatusCode() !== 200) {
                return ['ok' => false, 'channels' => [], 'error' => 'Failed to get profiles'];
            }

            $profilesXml = new SimpleXMLElement($profilesResponse->getBody()->getContents());
            $namespaces = $profilesXml->getNamespaces(true);
            $mediaNs = $namespaces['trt'] ?? 'http://www.onvif.org/ver10/media/wsdl';

            $profiles = [];
            $body = $profilesXml->children($namespaces['soapenv'] ?? 'http://www.w3.org/2003/05/soap-envelope')->Body ?? null;
            if ($body) {
                $resp = $body->children($mediaNs)->GetProfilesResponse ?? null;
                if ($resp) {
                    foreach ($resp->Profiles as $profile) {
                        $profiles[] = [
                            'token' => (string) $profile['token'],
                            'name' => (string) ($profile->Name ?? ''),
                        ];
                    }
                }
            }

            $channels = [];
            $channelNum = 1;

            foreach ($profiles as $profile) {
                // Get stream URI for each profile
                $streamUriResponse = DigestHttpClient::request($client, 'POST', $mediaUrl, [
                    'body' => $this->soapEnvelope('GetStreamUri', [
                        'ProfileToken' => $profile['token'],
                        'StreamSetup' => [
                            'Stream' => 'RTP-Unicast',
                            'Transport' => [
                                'Protocol' => 'RTSP',
                            ],
                        ],
                    ]),
                    'headers' => [
                        'Content-Type' => 'application/soap+xml; charset=utf-8',
                    ],
                ], $username, $password);

                $rtspUrl = null;
                if ($streamUriResponse->getStatusCode() === 200) {
                    $streamXml = new SimpleXMLElement($streamUriResponse->getBody()->getContents());
                    $streamNs = $streamXml->getNamespaces(true);
                    $sBody = $streamXml->children($streamNs['soapenv'] ?? 'http://www.w3.org/2003/05/soap-envelope')->Body ?? null;
                    if ($sBody) {
                        $resp = $sBody->children($mediaNs)->GetStreamUriResponse ?? null;
                        if ($resp) {
                            $rtspUrl = (string) ($resp->MediaUri->Uri ?? '');
                        }
                    }
                }

                $channels[] = [
                    'channel' => $channelNum++,
                    'name' => $profile['name'] ?: "Channel {$channelNum}",
                    'mainstream_url_ref' => $rtspUrl ?: null,
                    'substream_url_ref' => null,
                    'supported_protocols' => ['rtsp', 'onvif'],
                ];
            }

            return ['ok' => true, 'channels' => $channels];
        } catch (RequestException $e) {
            Log::warning('ONVIF discover channels failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'channels' => [], 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::warning('ONVIF discover channels failed', [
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

            // ONVIF Profile G recording search via RecordingControl service
            $recordingUrl = "{$baseUrl}/onvif/recording_service";

            $response = DigestHttpClient::request($client, 'POST', $recordingUrl, [
                'body' => $this->soapEnvelope('GetRecordings', [
                    'SourceToken' => $camera->id . '_' . $camera->channel,
                    'StartTime' => $start->toISOString(),
                    'EndTime' => $end->toISOString(),
                ]),
                'headers' => [
                    'Content-Type' => 'application/soap+xml; charset=utf-8',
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

            $xml = new SimpleXMLElement($response->getBody()->getContents());
            $namespaces = $xml->getNamespaces(true);
            $trcNs = $namespaces['trc'] ?? 'http://www.onvif.org/ver10/recording/wsdl';

            $segments = [];
            $body = $xml->children($namespaces['soapenv'] ?? 'http://www.w3.org/2003/05/soap-envelope')->Body ?? null;
            if ($body) {
                $resp = $body->children($trcNs)->GetRecordingsResponse ?? null;
                if ($resp) {
                    foreach ($resp->RecordingInformation as $recording) {
                        $segments[] = [
                            'id' => (string) ($recording->RecordingToken ?? ''),
                            'start' => (string) ($recording->StartTime ?? $start->toISOString()),
                            'end' => (string) ($recording->StopTime ?? $end->toISOString()),
                            'url' => null,
                            'duration_sec' => null,
                        ];
                    }
                }
            }

            return ['ok' => true, 'segments' => $segments];
        } catch (RequestException $e) {
            Log::warning('ONVIF search recordings failed', [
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
            Log::warning('ONVIF search recordings failed', [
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

        try {
            $client = new Client(['timeout' => $this->timeout]);

            $replayUrl = "{$baseUrl}/onvif/replay_service";

            $response = DigestHttpClient::request($client, 'POST', $replayUrl, [
                'body' => $this->soapEnvelope('GetReplayUri', [
                    'RecordingToken' => $segmentIdOrTime,
                    'Time' => now()->toISOString(),
                ]),
                'headers' => [
                    'Content-Type' => 'application/soap+xml; charset=utf-8',
                ],
            ], $username, $password);

            if ($response->getStatusCode() !== 200) {
                return [
                    'ok' => false,
                    'error' => 'Failed to get replay URI: ' . $response->getStatusCode(),
                    'unsupported' => true,
                ];
            }

            $xml = new SimpleXMLElement($response->getBody()->getContents());
            $namespaces = $xml->getNamespaces(true);
            $trtNs = $namespaces['trt'] ?? 'http://www.onvif.org/ver10/media/wsdl';

            $body = $xml->children($namespaces['soapenv'] ?? 'http://www.w3.org/2003/05/soap-envelope')->Body ?? null;
            if ($body) {
                $resp = $body->children($trtNs)->GetReplayUriResponse ?? null;
                if ($resp) {
                    $uri = (string) ($resp->MediaUri->Uri ?? '');
                    if ($uri) {
                        return ['ok' => true, 'url' => $uri];
                    }
                }
            }

            return ['ok' => false, 'error' => 'No replay URI returned', 'unsupported' => true];
        } catch (RequestException $e) {
            Log::warning('ONVIF get playback URL failed', [
                'camera_id' => $camera->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage(), 'unsupported' => true];
        } catch (\Throwable $e) {
            Log::warning('ONVIF get playback URL failed', [
                'camera_id' => $camera->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage(), 'unsupported' => true];
        }
    }

    public function supportsRecording(): bool
    {
        return true;
    }

    protected function soapEnvelope(string $action, array $params = []): string
    {
        $paramXml = '';
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $childXml = '';
                foreach ($value as $childKey => $childValue) {
                    $childXml .= "<{$childKey}>{$childValue}</{$childKey}>";
                }
                $paramXml .= "<{$key}>{$childXml}</{$key}>";
            } else {
                $paramXml .= "<{$key}>{$value}</{$key}>";
            }
        }

        return <<<XML
<soapenv:Envelope xmlns:soapenv="http://www.w3.org/2003/05/soap-envelope" xmlns:tds="http://www.onvif.org/ver10/device/wsdl" xmlns:trt="http://www.onvif.org/ver10/media/wsdl" xmlns:trc="http://www.onvif.org/ver10/recording/wsdl">
    <soapenv:Header/>
    <soapenv:Body>
        <tds:{$action}>
            {$paramXml}
        </tds:{$action}>
    </soapenv:Body>
</soapenv:Envelope>
XML;
    }
}

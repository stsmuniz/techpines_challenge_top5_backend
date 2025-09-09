<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\YouTubeService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeServiceTest extends TestCase
{
    protected YouTubeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new YouTubeService();
    }

    public function testExtractYouTubeIdWithValidUrls()
    {
        $testCases = [
            'https://youtube.com/watch?v=abc123def45' => 'abc123def45',
            'https://www.youtube.com/watch?v=def456ghi78' => 'def456ghi78',
            'https://youtu.be/ghi789jkl01' => 'ghi789jkl01',
            'https://youtube.com/embed/jkl012mno34' => 'jkl012mno34',
            'https://youtube.com/v/mno345pqr67' => 'mno345pqr67',
            'https://youtube.com/live/pqr678stu90' => 'pqr678stu90',
        ];

        foreach ($testCases as $url => $expectedId) {
            $this->assertEquals($expectedId, $this->service->extractYouTubeId($url));
        }
    }

    public function testExtractYouTubeIdWithInvalidUrlReturnsNull()
    {
        $this->assertNull($this->service->extractYouTubeId('invalid-url'));
        $this->assertNull($this->service->extractYouTubeId('https://example.com/video'));
    }

    public function testGetFromApiSuccess()
    {
        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [
                    [
                        'snippet' => [
                            'title' => 'Test Video',
                            'description' => 'Test Description',
                            'thumbnails' => ['high' => ['url' => 'https://test.jpg']],
                            'publishedAt' => '2023-01-01T00:00:00Z'
                        ],
                        'statistics' => ['viewCount' => '1000', 'likeCount' => '50'],
                        'contentDetails' => ['duration' => 'PT1H30M15S']
                    ]
                ]
            ])
        ]);

        config(['services.youtube.apiKey' => 'test-key']);

        $result = $this->service->getVideoInfo('abc123');

        $this->assertEquals('Test Video', $result['title']);
        $this->assertEquals(5415, $result['duration']); // 1*3600 + 30*60 + 15
    }

    public function testGetFromApiWithEmptyApiKey()
    {
        config(['services.youtube.apiKey' => '']);

        $result = $this->reflector()->getFromApi('abc123');

        $this->assertNull($result);
    }

    public function testGetFromApiWithFailedResponse()
    {
        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([], 500)
        ]);
        config(['services.youtube.apiKey' => 'test-key']);

        $result = $this->reflector()->getFromApi('abc123');

        $this->assertNull($result);
    }

    public function testGetFromApiWithEmptyItems()
    {
        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => []])
        ]);
        config(['services.youtube.apiKey' => 'test-key']);

        $result = $this->reflector()->getFromApi('abc123');

        $this->assertNull($result);
    }

    public function testGetFromOEmbedSuccess()
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([
                'title' => 'OEmbed Title',
                'thumbnail_url' => 'https://thumbnail.jpg'
            ])
        ]);

        $result = $this->reflector()->getFromOEmbed('abc123');

        $this->assertEquals('OEmbed Title', $result['title']);
        $this->assertEquals('oembed', $result['source']);
    }

    public function testGetFromOEmbedFailure()
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => Http::response([], 404)
        ]);

        $result = $this->reflector()->getFromOEmbed('abc123');

        $this->assertNull($result);
    }

    public function testGetFallbackInfo()
    {
        $result = $this->reflector()->getFallbackInfo('abc123');

        $this->assertEquals('Video - abc123', $result['title']);
        $this->assertEquals('fallback', $result['source']);
    }

    public function testParseDurationValid()
    {
        $result = $this->reflector()->parseDuration('PT1H30M15S');
        $this->assertEquals(5415, $result); // 3600 + 1800 + 15
    }

    public function testParseDurationInvalid()
    {
        $result = $this->reflector()->parseDuration('invalid');
        $this->assertEquals(0, $result);
    }

    public function testValidateVideoIdWithValidId()
    {
        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => [['snippet' => ['title' => 'Test']]]])
        ]);
        config(['services.youtube.apiKey' => 'test-key']);

        $result = $this->service->validateVideoId('abc123');
        $this->assertTrue($result);
    }

    public function testValidateVideoIdWithInvalidId()
    {
        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response(['items' => []])
        ]);
        config(['services.youtube.apiKey' => 'test-key']);

        $this->assertTrue($this->service->validateVideoId('any-id'));
        $this->assertTrue($this->service->validateVideoId('invalid-id'));
        $this->assertTrue($this->service->validateVideoId(''));
    }

    public function testGetVideoInfoLogsWarningWhenApiFails()
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('YouTube API failed, using fallback for video: abc123');

        Log::shouldReceive('error')
            ->once()
            ->withSomeOfArgs('YouTube API exception'); // ← Corrigido para "exception"

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([], 500)
        ]);
        config(['services.youtube.apiKey' => 'test-key']);

        $result = $this->service->getVideoInfo('abc123');

        $this->assertNotNull($result);
        $this->assertEquals('fallback', $result['source']);
    }

    public function testGetFromApiLogsException()
    {
        Log::shouldReceive('error')
            ->once()
            ->with('YouTube API exception', \Mockery::on(function ($context) {
                return isset($context['video_id']) && $context['video_id'] === 'abc123' &&
                    isset($context['error']);
            }));

        Http::fake([
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([], 500)
        ]);
        config(['services.youtube.apiKey' => 'test-key']);

        $result = $this->reflector()->getFromApi('abc123');

        $this->assertNull($result);
    }

    public function testGetFallbackInfoLogsExceptionWhenFallbackFails()
    {
        Log::shouldReceive('error')
            ->once()
            ->with('YouTube fallback failed', \Mockery::on(function ($context) {
                return isset($context['video_id']) && $context['video_id'] === 'abc123' &&
                    isset($context['error']);
            }));

        // Forçar uma exceção no getFromOEmbed e também no fallback
        $mock = $this->getMockBuilder(YouTubeService::class)
            ->onlyMethods(['getFromOEmbed'])
            ->getMock();

        $mock->method('getFromOEmbed')->willThrowException(new \Exception('OEmbed failed'));

        $reflection = new \ReflectionClass($mock);
        $method = $reflection->getMethod('getFallbackInfo');
        $method->setAccessible(true);

        $result = $method->invoke($mock, 'abc123');

        $this->assertNull($result);
    }

    public function testGetFromOEmbedLogsException()
    {
        Http::fake([
            'https://www.youtube.com/oembed*' => function () {
                throw new \Exception('OEmbed failed');
            }
        ]);

        $result = $this->reflector()->getFromOEmbed('abc123');

        $this->assertNull($result);
    }

    // Helper para acessar métodos protegidos
    private function reflector()
    {
        return new class($this->service) {
            private $service;

            public function __construct($service)
            {
                $this->service = $service;
            }

            public function __call($name, $args)
            {
                $reflection = new \ReflectionClass($this->service);
                $method = $reflection->getMethod($name);
                $method->setAccessible(true);
                return $method->invokeArgs($this->service, $args);
            }
        };
    }
}

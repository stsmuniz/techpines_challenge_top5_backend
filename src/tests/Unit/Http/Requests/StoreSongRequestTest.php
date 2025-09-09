<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\StoreSongRequest;
use Tests\TestCase;

class StoreSongRequestTest extends TestCase
{
    public function testAuthorizesAlways()
    {
        $request = new StoreSongRequest();
        $this->assertTrue($request->authorize());
    }

    public function testHasCorrectValidationRules()
    {
        $request = new StoreSongRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('youtube_url', $rules);
    }

    public function testHasCustomMessages()
    {
        $request = new StoreSongRequest();
        $messages = $request->messages();

        $this->assertArrayHasKey('youtube_url.required', $messages);
        $this->assertArrayHasKey('youtube_url.url', $messages);
    }
}

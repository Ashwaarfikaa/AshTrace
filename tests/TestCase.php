<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must not need `npm run build`, and must never call real external APIs.
        $this->withoutVite();
        Http::preventStrayRequests();
    }
}

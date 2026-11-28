<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The data a Blade page was given, checked the way the Inertia tests checked page props (LW-D6).
        TestResponse::macro('assertPage', function (callable $callback): TestResponse {
            /** @var TestResponse<Response> $this */
            $data = json_decode((string) json_encode($this->original->getData()), true);
            $callback(AssertableJson::fromArray(is_array($data) ? $data : []));

            return $this;
        });
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}

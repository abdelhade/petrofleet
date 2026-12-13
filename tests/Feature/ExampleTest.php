<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('تطبيق المدير')
            ->assertSee('تطبيق العامل')
            ->assertSee('تطبيق مدير الشركة')
            ->assertSee('/downloads/petrofleet-manager.apk', false)
            ->assertSee('/downloads/petrofleet-worker.apk', false)
            ->assertSee('/downloads/petrofleet-company.apk', false);
    }
}

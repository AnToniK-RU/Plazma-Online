<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // В тестах manifest Vite не нужен: проверяем логику и HTML, а не сборку.
        $this->withoutVite();
    }
}
<?php

namespace Tests\Feature;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerOrdersFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_without_filters_all_orders_are_shown(): void
    {
        $this->get(route('demo.manager.orders'))
            ->assertOk()
            ->assertSee('Показано: 4 из 4')
            ->assertSee('№853933')
            ->assertSee('№853934')
            ->assertSee('№853935')
            ->assertSee('№853936');
    }

    public function test_filter_by_processing_status(): void
    {
        $this->get(route('demo.manager.orders', ['processing' => 'processing']))
            ->assertOk()
            ->assertSee('Показано: 1 из 4')
            ->assertSee('№853933')
            ->assertDontSee('№853934')
            ->assertDontSee('№853935')
            ->assertDontSee('№853936');
    }

    public function test_filter_by_payment_status(): void
    {
        $this->get(route('demo.manager.orders', ['payment' => 'paid']))
            ->assertOk()
            ->assertSee('Показано: 1 из 4')
            ->assertSee('№853936')
            ->assertDontSee('№853933');
    }

    public function test_filters_combine_and_empty_result_has_message(): void
    {
        $this->get(route('demo.manager.orders', ['processing' => 'offer_ready', 'payment' => 'unpaid']))
            ->assertOk()
            ->assertSee('№853934')
            ->assertDontSee('№853933');

        $this->get(route('demo.manager.orders', ['processing' => 'offer_ready', 'payment' => 'paid']))
            ->assertOk()
            ->assertSee('Показано: 0 из 4')
            ->assertSee('Нет заказов с выбранными статусами.');
    }

    public function test_unknown_filter_values_are_ignored(): void
    {
        $this->get(route('demo.manager.orders', ['processing' => 'hacked', 'payment' => ['x']]))
            ->assertOk()
            ->assertSee('Показано: 4 из 4');
    }
}
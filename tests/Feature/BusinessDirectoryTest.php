<?php

namespace Tests\Feature;

use App\Livewire\BusinessDirectory;
use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_directory_page_can_be_rendered(): void
    {
        $business = Business::factory()->create([
            'name' => 'Mahakal Heritage Hotel',
            'status' => 'claimed',
            'lat' => 23.1765,
            'lng' => 75.7885,
        ]);

        $response = $this->get('/directory');

        $response->assertStatus(200);
        $response->assertSee('Mahakal Heritage Hotel');
        $response->assertSee('Ujjain Directory');
    }

    public function test_single_business_page_can_be_rendered(): void
    {
        $business = Business::factory()->create([
            'name' => 'N Tier Technologies',
            'slug' => 'n-tier-technologies',
            'status' => 'claimed',
            'phone' => '+916006257942',
            'address' => '152, Shivaji Park Colony, Ujjain',
            'lat' => 23.1765,
            'lng' => 75.7885,
        ]);

        $response = $this->get('/directory/n-tier-technologies');

        $response->assertStatus(200);
        $response->assertSee('N Tier Technologies');
        $response->assertSee('WhatsApp');
        $response->assertSee('Call Now');
        $response->assertSee('Verified Business');
        $response->assertSee('152, Shivaji Park Colony, Ujjain');
    }

    public function test_business_directory_search_filter(): void
    {
        Business::factory()->create([
            'name' => 'Ujjain Poha Center',
            'status' => 'claimed',
            'lat' => 23.1765,
            'lng' => 75.7885,
        ]);

        Business::factory()->create([
            'name' => 'Indore Cloth Market',
            'status' => 'claimed',
            'lat' => 23.1765,
            'lng' => 75.7885,
        ]);

        Livewire::test(BusinessDirectory::class)
            ->set('search', 'Poha')
            ->assertSee('Ujjain Poha Center')
            ->assertDontSee('Indore Cloth Market');
    }
}

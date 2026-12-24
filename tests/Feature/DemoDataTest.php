<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Handover;
use App\Models\StaffRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The demo data is built around today, so it has to work on any day of the year. */
class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public static function days(): array
    {
        return ['before New Year' => ['2026-12-24'], 'the last day of a year' => ['2026-12-31'], 'the end of February' => ['2027-02-28']];
    }

    #[Test]
    #[DataProvider('days')]
    public function the_demo_company_can_be_created_on(string $day): void
    {
        Storage::fake('local');
        $this->travelTo("{$day} 12:00:00");

        $this->seed();

        $this->assertSame(16, Employee::whereNull('left_on')->count());
        $this->assertSame(2, Handover::toCollect()->count()); // so the home page has something to say about equipment
        $this->assertGreaterThan(0, StaffRequest::where('status', 'pending')->count());
    }
}

<?php

namespace Tests\Feature;

use App\Support\Pdf;
use PHPUnit\Framework\Attributes\Test;

/** The letter that confirms what somebody earns. */
class SalaryCertificateTest extends HrTestCase
{
    #[Test]
    public function hr_downloads_it_as_a_pdf_in_both_languages(): void
    {
        foreach (['en', 'ar'] as $language) {
            $file = $this->as($this->hr)->get($this->url(), ['Accept-Language' => $language])
                ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();

            $this->assertStringStartsWith('%PDF-', $file);
        }
    }

    #[Test]
    public function it_holds_the_salary_of_today_and_who_it_is_for(): void
    {
        $this->worker->salaries()->create(['from_month' => '2026-03', 'basic' => 100000, 'allowances' => 5050]);
        $this->worker->salaries()->create(['from_month' => '2026-06', 'basic' => 999900, 'allowances' => 0]); // a raise that has not started

        // The text of a PDF is compressed, so look at the page it is made from.
        $this->mock(Pdf::class)->shouldReceive('render')->once()->andReturnUsing(fn (string $view, array $data) => view($view, $data)->render());
        $page = $this->as($this->hr)->get($this->url('?addressed_to=Demo+Bank'), ['Accept-Language' => 'en'])->assertOk()->getContent();

        foreach (['Demo Bank', $this->worker->name, '1,000.00', '50.50', '1,050.50'] as $text) {
            $this->assertStringContainsString(e($text), $page);
        }
        $this->assertStringNotContainsString('9,999.00', $page);
    }

    #[Test]
    public function only_hr_makes_one(): void
    {
        foreach ([$this->worker, $this->manager] as $person) {
            $this->as($person)->getJson($this->url())->assertForbidden();
        }
    }

    private function url(string $query = ''): string
    {
        return "/api/employees/{$this->worker->id}/salary-certificate{$query}";
    }
}

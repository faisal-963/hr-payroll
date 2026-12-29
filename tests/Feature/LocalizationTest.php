<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Payslip;
use App\Models\User;
use App\Models\Vacancy;
use App\Support\Bidi;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/** The API answers in the language of Accept-Language; stored data and codes stay as they are. */
class LocalizationTest extends HrTestCase
{
    #[Test]
    public function validation_messages_follow_the_requested_language(): void
    {
        $this->as($this->hr)->arabic()->postJson('/api/holidays', ['date' => '1/1/2026'])->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'حقل الاسم مطلوب.')
            ->assertJsonPath('errors.date.0', 'يجب إدخال التاريخ بالصيغة Y-m-d.');
        $this->withHeader('Accept-Language', 'en')->postJson('/api/shifts', [])->assertUnprocessable()
            ->assertJsonPath('errors.work_days.0', 'The working days field is required.');
    }

    /** Whatever a form sends wrong, no message may fall back to English. */
    #[Test]
    public function every_rule_and_every_field_has_an_arabic_text(): void
    {
        $this->as($this->hr)->arabic();
        $wrong = fn (array $fields, mixed $value) => array_fill_keys($fields, $value);
        $this->withoutMiddleware(ThrottleRequests::class);
        $id = $this->worker->id;
        $vacancy = Vacancy::create(['position_id' => $this->worker->position_id, 'openings' => 1])->id;
        $equipment = Equipment::create(['name' => 'Laptop', 'kind' => 'computer'])->id;
        $forms = [
            ['POST', '/api/employees', ['code', 'name', 'email', 'phone', 'position_id', 'manager_id', 'shift_id', 'work_mode', 'hired_on', 'left_on', 'annual_leave_days', 'bank_name', 'bank_account', 'notes', 'basic', 'allowances']],
            ['PUT', "/api/employees/{$id}/salary", ['from_month', 'basic', 'allowances']],
            ['PUT', "/api/employees/{$id}/account", ['email', 'password', 'role', 'is_active']],
            ['POST', "/api/employees/{$id}/documents", ['document_type_id', 'number', 'expires_on', 'file']],
            ['POST', '/api/document-types', ['name', 'is_required']],
            ['POST', '/api/policies', ['title', 'body']],
            ['POST', '/api/equipment', ['name', 'kind', 'serial', 'notes']],
            ['POST', "/api/equipment/{$equipment}/hand-over", ['employee_id', 'given_on', 'note']],
            ['POST', "/api/equipment/{$equipment}/take-back", ['returned_on', 'note']],
            ['PUT', '/api/payrolls/2026-02/paid', ['paid_on']],
            ['POST', '/api/departments', ['name', 'parent_id']],
            ['POST', '/api/positions', ['department_id', 'title', 'headcount']],
            ['POST', '/api/shifts', ['name', 'starts_at', 'ends_at', 'break_minutes', 'grace_minutes', 'work_days', 'is_flexible', 'late_steps']],
            ['POST', '/api/shifts', [], ['late_steps' => [['after' => 'x', 'minutes' => -1], []]]],
            ['POST', '/api/shift-assignments', ['shift_id', 'employee_ids', 'starts_on', 'ends_on']],
            ['POST', '/api/holidays', ['date', 'last_date', 'name']],
            ['POST', '/api/punches', ['employee_id', 'punched_at']],
            ['POST', '/api/punch-imports', ['file', 'month_first']],
            ['POST', '/api/adjustments', ['employee_id', 'month', 'kind', 'amount', 'minutes', 'reason']],
            ['POST', '/api/vacancies', ['position_id', 'openings', 'is_open', 'description']],
            ['POST', "/api/careers/{$vacancy}", ['name', 'phone', 'email', 'city', 'expected_salary', 'available_from', 'message', 'education', 'experience', 'cv']],
            ['POST', "/api/careers/{$vacancy}", [], ['education' => [['year' => 'x'], []], 'experience' => [['from' => 1, 'to' => 'x', 'company' => ['x']]]]],
            ['PUT', '/api/settings', ['company_name', 'currency', 'first_month', 'days_per_month', 'overtime_rate', 'rest_overtime_rate', 'insurance_percent', 'advance_limit', 'carry_over_days', 'alert_days']],
            ['POST', '/api/requests', ['kind', 'reason']],
            ...array_map(fn (string $kind) => ['POST', '/api/requests', ['leave_type', 'starts_on', 'ends_on', 'from_time', 'to_time', 'is_paid', 'minutes', 'amount', 'instalments', 'first_month'], ['kind' => $kind]], ['leave', 'permission', 'overtime', 'advance', 'punch']),
        ];

        foreach ($forms as $form) {
            [$method, $url, $fields] = $form;
            foreach ([null, 'x', -1, '99999999999.999', ['x'], '2020-01-01', str_repeat('x', 6000)] as $value) {
                foreach ($this->json($method, $url, ($form[3] ?? []) + $wrong($fields, $value))->json('errors') ?? [] as $field => $messages) {
                    foreach ($messages as $message) {
                        // Only formats, dates and file types may be written in Latin letters.
                        $rest = str_replace(['Y-m-d\TH:i', 'Y-m-d', 'H:i', 'dat, txt, csv, xlsx', 'pdf, jpg, jpeg, png, webp', 'pdf', 'today', 'CSV', 'Excel (.xlsx)', 'now', '2026-03'], '', $message);
                        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $rest, "{$url} {$field}: {$message}");
                    }
                }
            }
        }
    }

    #[Test]
    public function refusals_follow_the_requested_language(): void
    {
        $this->punch($this->worker, '2026-03-16 09:00');
        $this->as($this->hr)->arabic()->deleteJson("/api/employees/{$this->stranger->id}")->assertNoContent();
        $this->arabic()->deleteJson("/api/shifts/{$this->worker->shift_id}")->assertConflict()->assertJsonPath('message', 'لا تزال الوردية Morning مسندة إلى موظفين.');
    }

    #[Test]
    public function login_errors_follow_the_requested_language(): void
    {
        $this->arabic()->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.');

        User::factory()->create(['email' => 'left@example.com', 'password' => Hash::make('secret123'), 'is_active' => false]);
        $this->arabic()->postJson('/api/login', ['email' => 'left@example.com', 'password' => 'secret123'])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'تم إيقاف هذا الحساب.');
    }

    /** @return iterable<string, array{string}> */
    public static function otherLanguages(): iterable
    {
        yield 'a language we do not have' => ['fr-FR,fr;q=0.9'];
        yield 'nonsense' => ['???'];
        yield 'nothing' => [''];
    }

    #[Test, DataProvider('otherLanguages')]
    public function an_unknown_language_falls_back_to_english(string $header): void
    {
        $this->as($this->hr)->withHeader('Accept-Language', $header)->postJson('/api/holidays', [])->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'The name field is required.');
    }

    #[Test]
    public function browser_language_lists_are_understood(): void
    {
        $this->as($this->hr)->withHeader('Accept-Language', 'ar-SY,ar;q=0.9,en;q=0.8')->postJson('/api/holidays', [])
            ->assertJsonPath('errors.name.0', 'حقل الاسم مطلوب.');
    }

    #[Test]
    public function both_languages_have_exactly_the_same_messages_and_placeholders(): void
    {
        [$en, $ar] = array_map(fn (string $locale) => Arr::dot(require lang_path("{$locale}/messages.php")), ['en', 'ar']);

        $this->assertSame(array_keys($en), array_keys($ar));

        foreach ($en as $key => $text) {
            // Unique, because Arabic has more plural forms than English, each with its own :count.
            $placeholders = fn (string $text) => tap(preg_match_all('/:[a-z_]+/', $text, $m) ? array_unique($m[0]) : [], sort(...));
            $this->assertSame($placeholders($text), $placeholders($ar[$key]), $key);
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $ar[$key], $key);
        }
    }

    #[Test]
    public function days_are_counted_as_each_language_does(): void
    {
        $this->assertSame(['1 day', '2 days'], [trans_choice('messages.pdf.days', 1), trans_choice('messages.pdf.days', 2)]);

        $this->app->setLocale('ar');
        $this->assertSame(['يوم واحد', 'يومان', '5 أيام', '14 يوماً'], array_map(fn (int $n) => trans_choice('messages.pdf.days', $n), [1, 2, 5, 14]));
    }

    #[Test]
    public function codes_in_the_api_do_not_depend_on_the_language(): void
    {
        $url = "/api/employees/{$this->worker->id}/attendance";
        $english = $this->as($this->hr)->getJson($url)->assertOk()->json();

        $this->assertSame($english, $this->arabic()->getJson($url)->assertOk()->json());
    }

    #[Test]
    public function the_payslip_follows_the_requested_language(): void
    {
        $this->workedFebruary($this->manager, $this->worker, $this->helper, $this->stranger);
        $this->worker->update(['name' => 'رنا خوري']);
        $this->approved($this->worker, ['kind' => 'overtime', 'starts_on' => '2026-02-02', 'minutes' => 60]);
        $this->postJson('/api/adjustments', ['employee_id' => $this->worker->id, 'month' => '2026-02', 'kind' => 'bonus', 'amount' => '50', 'reason' => 'Target'])->assertCreated();
        $this->postJson('/api/payrolls/2026-02/close')->assertOk();
        $payslip = Payslip::where('employee_id', $this->worker->id)->with('payroll')->firstOrFail();

        foreach (['en', 'ar'] as $locale) {
            $response = $this->as($this->worker)->withHeader('Accept-Language', $locale)->get("/api/payslips/{$payslip->id}/pdf")
                ->assertOk()->assertHeader('content-type', 'application/pdf')->assertDownload('payslip-2026-02-11.pdf');

            // The text itself is compressed, but the document title is not. It is written in UTF-16, with brackets escaped (the last byte of "ة" is one).
            $title = "\xFE\xFF".addcslashes(mb_convert_encoding(__('messages.pdf.payslip', locale: $locale), 'UTF-16BE', 'UTF-8'), '()\\');
            $this->assertStringContainsString($title, $response->getContent());
            $this->assertLessThan(60_000, strlen($response->getContent())); // only the characters used are embedded
        }

        app()->setLocale('ar');
        $this->view('pdf.payslip', ['payslip' => $payslip])
            ->assertSeeInOrder(['قسيمة راتب', 'فبراير 2026', 'رنا خوري', 'المستحقات', 'الراتب الأساسي', '900.00', 'مكافأة', 'Target', '50.00', 'الحسومات', 'لا يوجد', 'صافي الراتب', '950.00'])
            ->assertDontSee('messages.pdf');
    }

    #[Test]
    public function brackets_and_full_stops_stay_on_their_side_in_mixed_text(): void
    {
        [$ltr, $rtl] = ["\u{200E}", "\u{200F}"];

        $this->assertSame("{$ltr}Demo Co.{$ltr}", Bidi::text('Demo Co.'));
        $this->assertSame("{$rtl}مكتب Desk (160 cm){$ltr} أبيض{$rtl}", Bidi::text('مكتب Desk (160 cm) أبيض'));
        $this->assertSame("{$ltr}Chair لارا (أسود){$rtl} XL{$ltr}", Bidi::text('Chair لارا (أسود) XL'));
        $this->assertSame($ltr.$ltr, Bidi::text(null));
    }

    private function arabic(): static
    {
        return $this->withHeader('Accept-Language', 'ar');
    }
}

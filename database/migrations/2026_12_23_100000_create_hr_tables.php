<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money is stored in whole cents. Months are "2026-12", so they sort and compare as text. */
return new class extends Migration
{
    public function up(): void
    {
        // ---- Structure
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('headcount')->default(1); // how many people the plan allows
            $table->timestamps();
            $table->unique(['department_id', 'title']);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('starts_at', 5); // "09:00"
            $table->string('ends_at', 5); // before or equal to starts_at: ends on the next day
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->unsignedSmallInteger('grace_minutes')->default(0);
            $table->json('work_days'); // 0 = Sunday … 6 = Saturday
            $table->boolean('is_flexible')->default(false); // only the hours worked count, not when
            $table->json('late_steps')->nullable(); // [{after, minutes}]: later than `after` costs `minutes`
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // also the person's number on the fingerprint device
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('work_mode', 20)->default('on_site');
            $table->date('hired_on');
            $table->date('left_on')->nullable(); // the last working day
            $table->unsignedSmallInteger('annual_leave_days')->default(21);
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // A raise is a new row, so an earlier month can still be calculated with the salary of its time.
        Schema::create('salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('from_month', 7);
            $table->unsignedBigInteger('basic');
            $table->unsignedBigInteger('allowances')->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'from_month']);
        });

        // The papers the company keeps of its people. A required one that is missing shows up on the documents page.
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_required')->default(false);
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->string('number', 100)->nullable();
            $table->date('expires_on')->nullable()->index();
            $table->string('file_path')->nullable(); // the scan, on the private disk
            $table->string('file_name')->nullable();
            $table->timestamps();
        });

        // ---- Time
        Schema::create('shift_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
            $table->index(['employee_id', 'starts_on']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('punch_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('filename');
            $table->unsignedInteger('added');
            $table->unsignedInteger('duplicates');
            $table->unsignedInteger('skipped');
            $table->date('first_day');
            $table->date('last_day');
            $table->timestamps();
        });

        Schema::create('punches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('punch_import_id')->nullable()->constrained()->cascadeOnDelete(); // null: added by hand
            $table->dateTime('punched_at'); // the device's own clock
            $table->timestamps();
            // The same file can be imported twice without counting anything twice.
            $table->unique(['employee_id', 'punched_at']);
        });

        // ---- Requests: leave, permission, overtime, advances and missed fingerprints share one approval, so they share one table.
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('status', 20)->default('pending');
            $table->string('leave_type', 20)->nullable();
            $table->date('starts_on'); // the day itself for a permission or overtime, the first month for an advance
            $table->date('ends_on');
            $table->unsignedSmallInteger('days')->nullable(); // leave: working days only
            $table->string('from_time', 5)->nullable(); // permission, or the time of the missed fingerprint
            $table->string('to_time', 5)->nullable();
            $table->boolean('is_paid')->default(true); // permission
            $table->unsignedSmallInteger('minutes')->nullable(); // permission and overtime
            $table->unsignedBigInteger('amount')->nullable(); // advance
            $table->unsignedTinyInteger('instalments')->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'kind', 'status']);
            $table->index(['status', 'starts_on']);
        });

        // ---- Payroll
        Schema::create('adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('month', 7)->index();
            $table->string('kind', 20); // bonus or deduction
            // One of the two. Working time gets its price from the salary of the month.
            $table->unsignedBigInteger('amount')->nullable();
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->string('reason');
            $table->timestamps();
        });

        // Only closed months have rows here. An open month is calculated each time it is looked at.
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('paid_on')->nullable();
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('gross');
            $table->unsignedBigInteger('deductions');
            $table->unsignedBigInteger('net');
            $table->json('lines');
            $table->json('attendance');
            $table->json('profile'); // name, position and department as they were that month
            $table->timestamps();
            $table->unique(['payroll_id', 'employee_id']);
        });

        Schema::create('advance_instalments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7)->index();
            $table->unsignedBigInteger('amount');
            $table->foreignId('payslip_id')->nullable()->constrained()->nullOnDelete(); // set once it was held back
            $table->timestamps();
        });

        // ---- Recruitment
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('openings')->default(1);
            $table->boolean('is_open')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('source', 100)->nullable();
            $table->string('stage', 20)->default('applied');
            $table->dateTime('interview_at')->nullable();
            $table->unsignedBigInteger('expected_salary')->nullable();
            $table->text('notes')->nullable();
            // What the person wrote in the application form.
            $table->string('city', 100)->nullable();
            $table->date('available_from')->nullable();
            $table->text('message')->nullable();
            $table->json('education')->nullable(); // [{degree, school, year}]
            $table->json('experience')->nullable(); // [{company, title, from, to}]
            $table->string('cv_path')->nullable();
            $table->string('cv_name')->nullable();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete(); // once hired
            $table->timestamps();
        });

        // ---- The company's own rules, for everybody to read.
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach ([
            'settings', 'policies', 'candidates', 'vacancies', 'advance_instalments', 'payslips', 'payrolls', 'adjustments', 'requests', 'punches',
            'punch_imports', 'holidays', 'shift_assignments', 'documents', 'document_types', 'salaries', 'employees', 'shifts', 'positions', 'departments',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

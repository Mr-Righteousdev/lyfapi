<?php

use App\Actions\AddProperty;
use App\Actions\AddTenant;
use App\Actions\AddUnit;
use App\Actions\AddUtilityBill;
use App\Actions\MarkUtilityChecked;
use App\Actions\RecordRentPayment;
use App\Actions\RentStatus;
use App\Models\Task;

beforeEach(function () {
    $this->travelTo('2026-12-15 10:00:00');
    $property = app(AddProperty::class)->run(['name' => 'Ntinda']);
    $this->room = app(AddUnit::class)->run(['property_id' => $property->id, 'label' => 'Room 3', 'monthly_rent' => 300_000]);
    $this->tenant = app(AddTenant::class)->run(['unit_id' => $this->room->id, 'name' => 'Sarah', 'move_in_on' => '2026-10-01', 'rent_due_day' => 15]);
});

it('shows paid, partial and owing with arrears since move-in', function () {
    app(RecordRentPayment::class)->run(['tenant_id' => $this->tenant->id, 'amount_paid' => 300_000, 'period' => '2026-10']);
    app(RecordRentPayment::class)->run(['tenant_id' => $this->tenant->id, 'amount_paid' => 100_000, 'period' => '2026-12']);

    $row = app(RentStatus::class)->run([])['tenants'][0];

    expect($row)->toMatchArray(['status' => 'partial', 'paid' => 100_000, 'arrears' => 500_000, 'due_on' => '2026-12-15']);
});

it('creates a collect-rent task on the due day, once, unless paid', function () {
    $this->artisan('rent:tasks')->assertSuccessful();
    $this->artisan('rent:tasks')->assertSuccessful();

    expect(Task::count())->toBe(1)
        ->and(Task::first())->title->toBe('Collect rent from Sarah')->source->toBe('mum')->related_id->toBe($this->tenant->id);

    Task::query()->delete();
    app(RecordRentPayment::class)->run(['tenant_id' => $this->tenant->id, 'amount_paid' => 300_000]);
    $this->artisan('rent:tasks');
    expect(Task::count())->toBe(0);
});

it('counts unchecked utility bills', function () {
    $water = app(AddUtilityBill::class)->run(['unit_id' => $this->room->id, 'type' => 'water']);
    app(AddUtilityBill::class)->run(['unit_id' => $this->room->id, 'type' => 'power']);
    app(MarkUtilityChecked::class)->run(['id' => $water->id, 'amount' => 25_000]);

    expect(app(RentStatus::class)->run([])['unchecked_utilities'])->toBe(1)
        ->and($water->fresh())->status->toBe('checked')->amount->toBe(25_000);
});

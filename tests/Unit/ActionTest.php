<?php

use App\Actions\Action;
use App\Actions\Ping;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('validates then handles', function () {
    expect((new Ping)->run(['message' => 'hi']))->toBe(['pong' => 'hi']);
});

it('rejects invalid input', function () {
    (new Ping)->run([]);
})->throws(ValidationException::class);

it('discovers actions by kebab name', function () {
    expect(Action::all())->toHaveKey('ping', Ping::class)
        ->not->toHaveKey('action');
});

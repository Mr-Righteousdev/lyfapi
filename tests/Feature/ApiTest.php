<?php

use App\Actions\Ping;
use App\Mcp\Servers\LifeServer;
use App\Mcp\Tools\ActionTool;
use App\Models\User;

it('seeds the owner from config and logs in for a token', function () {
    config(['lifeos.owner' => ['name' => 'JM', 'email' => 'me@example.com', 'password' => 'secret123']]);
    $this->seed();
    $this->seed(); // idempotent

    expect(User::count())->toBe(1);

    $this->postJson('/api/login', ['email' => 'me@example.com', 'password' => 'secret123', 'device_name' => 'phone'])
        ->assertOk()->assertJsonStructure(['token']);

    $this->postJson('/api/login', ['email' => 'me@example.com', 'password' => 'nope', 'device_name' => 'phone'])
        ->assertUnprocessable();
});

it('runs an action over REST', function () {
    $this->postJson('/api/actions/ping', ['message' => 'hi'])->assertUnauthorized();

    $this->actingAs(User::factory()->create());

    $this->postJson('/api/actions/ping', ['message' => 'hi'])->assertOk()->assertJson(['data' => ['pong' => 'hi']]);
    $this->postJson('/api/actions/ping', [])->assertUnprocessable()->assertJsonValidationErrors('message');
    $this->postJson('/api/actions/nope', [])->assertNotFound();
});

it('serves meta from config without the owner block', function () {
    config(['lifeos.assistant_name' => 'Zara']);

    $this->getJson('/api/meta')->assertOk()
        ->assertJson(['assistant_name' => 'Zara', 'currency' => 'UGX', 'timezone' => 'Africa/Kampala'])
        ->assertJsonMissingPath('owner');
});

it('exposes every action as an MCP tool', function () {
    $tools = (fn () => $this->items)->call(LifeServer::tools());
    $ping = collect($tools)->firstWhere('name', 'ping');

    expect($ping['description'])->toContain('Echo')
        ->and($ping['inputSchema']['required'])->toBe(['message']);

    $ping = new ActionTool(new Ping);

    LifeServer::tool($ping, ['message' => 'hi'])->assertOk()->assertStructuredContent(['pong' => 'hi']);
    LifeServer::tool($ping, [])->assertHasErrors();
});

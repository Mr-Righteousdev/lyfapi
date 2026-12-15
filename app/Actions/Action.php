<?php

namespace App\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * One class per thing the app can do. REST, MCP (Nia) and the scheduler all call run().
 */
abstract class Action
{
    /** @return array<string, mixed> Laravel validation rules; also drive the MCP tool schema. */
    abstract public function rules(): array;

    /** @param array<string, mixed> $input already validated */
    abstract public function handle(array $input): mixed;

    abstract public function toolDescription(): string;

    /** Edits/deletes/money changes return a confirm card to Nia instead of running (N-04). */
    public bool $requiresConfirmation = false;

    /** @param array<string, mixed> $input */
    public function run(array $input): mixed
    {
        $validated = Validator::make($input, $this->rules())->validate();

        return DB::transaction(fn () => $this->handle($validated));
    }

    /** @return array<string, string> optional per-field hints for Nia, e.g. ['amount' => 'Whole UGX'] */
    public function descriptions(): array
    {
        return [];
    }

    /** kebab-case name used in the URL and as the MCP tool name, e.g. "add-expense". */
    public static function name(): string
    {
        return Str::kebab(class_basename(static::class));
    }

    /** @return array<string, class-string<Action>> every concrete Action in app/Actions, keyed by name() */
    public static function all(): array
    {
        $actions = [];

        foreach (glob(__DIR__.'/*.php') ?: [] as $file) {
            $class = __NAMESPACE__.'\\'.basename($file, '.php');

            if (is_subclass_of($class, self::class) && ! (new \ReflectionClass($class))->isAbstract()) {
                $actions[$class::name()] = $class;
            }
        }

        return $actions;
    }
}

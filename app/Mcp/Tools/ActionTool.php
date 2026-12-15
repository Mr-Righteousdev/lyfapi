<?php

namespace App\Mcp\Tools;

use App\Actions\Action;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/** Wraps any Action as an MCP tool; schema is derived from the Action's validation rules. */
class ActionTool extends Tool
{
    public function __construct(private Action $action) {}

    public function name(): string
    {
        return $this->action::name();
    }

    public function description(): string
    {
        return $this->action->toolDescription();
    }

    public function schema(JsonSchema $schema): array
    {
        $properties = [];

        foreach ($this->action->rules() as $field => $rules) {
            // ponytail: top-level fields + common types only; nested "items.*" rules map to a plain array. Extend when a real Action needs it.
            if (str_contains($field, '.')) {
                continue;
            }

            $rules = is_string($rules) ? explode('|', $rules) : $rules;
            $names = array_filter($rules, 'is_string');

            $property = match (true) {
                in_array('integer', $names) => $schema->integer(),
                in_array('numeric', $names) => $schema->number(),
                in_array('boolean', $names) => $schema->boolean(),
                in_array('array', $names) => $schema->array(),
                default => $schema->string(),
            };

            foreach ($names as $rule) {
                if (str_starts_with($rule, 'in:')) {
                    $property = $property->enum(explode(',', substr($rule, 3)));
                }
            }

            if ($description = $this->action->descriptions()[$field] ?? null) {
                $property = $property->description($description);
            }

            $properties[$field] = in_array('required', $names) ? $property->required() : $property;
        }

        return $properties;
    }

    public function handle(Request $request): ResponseFactory
    {
        // Models, collections and scalars → plain JSON; MCP structured content must be an object.
        $data = json_decode((string) json_encode($this->action->run($request->all())), true);

        return Response::structured(is_array($data) && ! array_is_list($data) ? $data : ['result' => $data]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Actions\Action;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ActionController extends Controller
{
    /** POST /api/actions/{name} → runs the Action; 422 on validation, 404 if unknown. */
    public function __invoke(Request $request, string $name): mixed
    {
        $class = Action::all()[$name] ?? abort(404, "Unknown action [$name].");

        return ['data' => app($class)->run($request->all())];
    }
}

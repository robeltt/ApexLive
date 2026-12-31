<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

abstract class BaseController
{
    protected function ok(mixed $data, int $status = 200): Response
    {
        return Response::json(['data' => $data], $status);
    }

    protected function idParam(Request $request, string $name = 'id'): int
    {
        $id = filter_var($request->param($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new HttpException(400, "The $name in the URL must be a positive whole number.");
        }

        return $id;
    }
}
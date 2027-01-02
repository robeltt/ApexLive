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

    protected function cached(Request $request, Response $response, int $maxAge = 0): Response
    {
        $etag = 'W/"' . hash('xxh128', (string) $response->body()) . '"';
        $cacheControl = $maxAge > 0 ? 'public, max-age=' . $maxAge : 'public, no-cache';
        $sent = str_replace('-gzip"', '"', $request->header('If-None-Match') ?? '');
        $known = array_map('trim', explode(',', $sent));
        $result = in_array($etag, $known, true) ? new Response(304) : $response;

        return $result->withHeader('ETag', $etag)->withHeader('Cache-Control', $cacheControl);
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

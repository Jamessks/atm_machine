<?php

use Core\Response;

function ddp($value)
{
    echo "<pre>";
    print_r($value);
    echo "</pre>";

    die();
}

function abort($code = Response::NOT_FOUND)
{
    http_response_code($code);

    require base_path("views/{$code}.php");

    die();
}

function base_path($path)
{
    return BASE_PATH . $path;
}

function view($path, $attributes = [])
{
    extract($attributes);

    require base_path('views/' . $path);
}

function jsonBody()
{
    $raw = file_get_contents('php://input');

    return json_decode($raw, true);
}

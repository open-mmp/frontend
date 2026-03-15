<?php

use App\TwigHandling\PageBuilder;

require_once __DIR__ . '/../vendor/autoload.php';

try
{
    PageBuilder::render(
        template : '/Pages/dashboard.html.twig',
        variables: [
        ]
    );

}
catch(Exception $e)
{
    PageBuilder::render_internal_system_error($e);
}

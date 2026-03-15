<?php

namespace App\Utilities;

use Symfony\Component\Yaml\Yaml;

class ConfigurationUtilities
{
    public static function get_dynamic_yaml(string $path): array
    {
        $filePath = __DIR__ . "/../../Configuration/System$path.yaml";
        return Yaml::parse(file_get_contents($filePath));
    }
}

<?php

namespace App\TwigHandling\Extensions;

use App\Utilities\LocalisationUtilities;
use App\Utilities\UUIDUtilities;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;


class CommonFilters extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('translate',    [$this, 'translate'],    ['is_safe' => ['html']]),
            new TwigFilter('is_uuid',      [$this, 'isUuid']),
            new TwigFilter('base64_encode',[$this, 'base64Encode']),
            new TwigFilter('base64_decode',[$this, 'base64Decode']),
            new TwigFilter('hex2bin',      [$this, 'hex2bin']),
            new TwigFilter('role_label',   [$this, 'roleLabel']),
            new TwigFilter('role_colour',  [$this, 'roleColour']),
        ];
    }

    public function translate(?string $string, array $substitutions = []): ?string
    {
        if ($string === null)
        {
            return null;
        }
        return LocalisationUtilities::translate($string, $substitutions);
    }

    public function isUuid(string|array|null $string): bool
    {
        if (is_string($string))
        {
            return UUIDUtilities::is_valid($string);
        }
        return false;
    }

    public function base64Encode($string): string { return base64_encode($string); }
    public function base64Decode($string): string { return base64_decode($string); }
    public function hex2bin($string): string        { return hex2bin($string); }

    public function roleLabel(string $role): string
    {
        return match ($role) {
            'admin'    => 'Administrator',
            'operator' => 'Operator',
            'viewer'   => 'Viewer',
            default    => ucfirst($role),
        };
    }

    public function roleColour(string $role): string
    {
        return match ($role) {
            'admin'    => 'var(--accent)',
            'operator' => 'var(--amber)',
            'viewer'   => 'var(--text-muted)',
            default    => 'var(--text-muted)',
        };
    }
}

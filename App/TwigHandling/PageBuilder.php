<?php

namespace App\TwigHandling;

use App\Enumerators\CookieKeyEnum;
use App\TwigHandling\Extensions\CommonFilters;
use App\TwigHandling\Extensions\CommonFunctions;
use App\Utilities\ApiUtilities;
use App\Utilities\ConfigurationUtilities;
use App\Utilities\CookieUtilities;
use App\Utilities\HttpUtilities;
use JetBrains\PhpStorm\NoReturn;
use Throwable;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class PageBuilder
{
    private Environment $twig;

    public function __construct(bool $useAuth)
    {
        $loader = new FilesystemLoader(__DIR__ . '/../../Templates/');
        $this->twig = new Environment($loader, [
            'debug' => true,
            'cache' => false,
        ]);

        $this->twig->addGlobal('_SIDE_BAR_', ConfigurationUtilities::get_dynamic_yaml(path: '/SideMenu'));

        $this->twig->addGlobal('_CURRENT_URL_', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
        $this->twig->addGlobal('_CURRENT_USER_', $useAuth ? ApiUtilities::get_current_user() : null);

        $this->twig->addExtension(new CommonFilters());
        $this->twig->addExtension(new CommonFunctions());
    }

    #[NoReturn]
    public static function render(string $template, array $variables = [], bool $useAuth = true): void
    {
        if ($useAuth && CookieUtilities::get_cookie(key: CookieKeyEnum::ACCESS) === null)
        {
            $redirect = urlencode($_SERVER['REQUEST_URI']);
            HttpUtilities::redirect("/login?redirect={$redirect}");
        }

        $builder = new self($useAuth);
        echo $builder->twig->render($template, $variables);
        exit();
    }

    #[NoReturn]
    public static function render_internal_system_error(Throwable $ex): void
    {
        http_response_code(500);

        $technicalDetails = sprintf(
            "Exception Type:\n    %s\nMessage:\n    %s\nURI:\n    %s%s",
            get_class($ex),
            $ex->getMessage(),
            $_SERVER['HTTP_HOST'],
            $_SERVER['REQUEST_URI']
        );

        self::render(
            template: '/ErrorPages/InternalSystemError.html.twig',
            variables: ['TechnicalDetails' => $technicalDetails],
            useAuth: false
        );
    }
}

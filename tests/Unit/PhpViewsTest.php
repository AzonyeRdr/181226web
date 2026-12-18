<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\Engine;
use PHPUnit\Framework\TestCase;

class PhpViewsTest extends TestCase
{
    public function testWelcomeAndPostIndexViewsRenderInPhp(): void
    {
        $views = [
            [
                'welcome',
                [
                    'base_url' => '/',
                    'csp_nonce' => 'test-nonce',
                    'message' => 'Hello',
                    'env' => 'testing',
                    'debug' => true,
                ],
                'Welcome to FlightPHP',
            ],
            [
                'posts/index',
                [
                    'base_url' => '/',
                    'csp_nonce' => 'test-nonce',
                    'posts' => [(object) ['id' => 7, 'title' => 'A post', 'created_at' => null]],
                ],
                'A post',
            ],
        ];

        foreach ($views as [$template, $data, $expected]) {
            $app = new Engine();
            $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
            $app->set('flight.views.extension', '.php');
            $app->set('flight.views.restrict_to_path', true);

            ob_start();
            $app->render($template, $data);
            $output = (string) ob_get_clean();

            $this->assertStringContainsString($expected, $output);
        }
    }

    public function testPostViewUsesPhpAndEscapesDynamicHtml(): void
    {
        $app = new Engine();
        $app->set('flight.views.path', dirname(__DIR__, 2) . '/app/views');
        $app->set('flight.views.extension', '.php');
        $app->set('flight.views.restrict_to_path', true);

        ob_start();
        $app->render('posts/show', [
            'base_url' => '/app/',
            'csp_nonce' => 'test-nonce',
            'post' => (object) [
                'title' => '<script>alert("x")</script>',
                'content' => '<b>untrusted</b>',
                'created_at' => null,
            ],
        ]);
        $output = (string) ob_get_clean();

        $this->assertStringContainsString('app/posts', $output);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', $output);
        $this->assertStringContainsString('&lt;b&gt;untrusted&lt;/b&gt;', $output);
        $this->assertStringNotContainsString('<script>alert("x")</script>', $output);
    }
}
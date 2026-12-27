<?php

namespace TryHackX\AdvancedPages\Renderer;

use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Illuminate\Contracts\Container\Container;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\PageTree;
use TryHackX\AdvancedPages\PhpPagesLock;

class PhpRenderer implements RendererInterface
{
    public function __construct(
        protected LoggerInterface $logger,
        protected SettingsRepositoryInterface $settings,
        protected Container $container,
        protected TranslatorInterface $translator,
        protected PhpPagesLock $lock
    ) {
    }

    public function supports(string $contentType): bool
    {
        return $contentType === 'php';
    }

    public function render(Page $page, ?User $actor = null, ?string $csrfToken = null, ?ServerRequestInterface $request = null): string
    {
        return '<div class="AdvancedPages-phpContent">'.($this->lock->canRun() ? $this->run($page, $actor, $csrfToken) : $this->notice('php_disabled')).'</div>';
    }

    protected function run(Page $page, ?User $actor, ?string $csrfToken): string
    {
        $level = ob_get_level();
        ob_start();

        set_error_handler(function (int $severity, string $message, string $file, int $line) use ($page): bool {
            if (! (error_reporting() & $severity)) {
                return false;
            }

            $this->logger->warning('AdvancedPages PHP render error', ['page_id' => $page->id, 'severity' => $severity, 'message' => $message, 'file' => $file, 'line' => $line]);

            return true;
        });

        try {
            $this->execute($page, $actor, $csrfToken);

            while (ob_get_level() > $level + 1) {
                ob_end_flush();
            }

            return ob_get_level() > $level ? (string) ob_get_clean() : '';
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            $this->logger->warning('AdvancedPages PHP render exception', ['page_id' => $page->id, 'exception' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);

            return $this->notice('render_error');
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Runs the PHP of the page with eval(). This is by design: it is what the PHP page type is for, and it is NOT a sandbox.
     * The code has all rights of the web server process, so publishing a PHP page equals putting a .php file on the server.
     * Only administrators write PHP pages, unless an administrator gives the permission `advancedPages.create.php` to another
     * group: the panel warns and asks to confirm it (CodePermissionDropdown.js), the console needs --force (PermissionCommand).
     * `'advancedPages' => ['php' => 'locked']` in config.php closes the writing of PHP pages for everybody (see PhpPagesLock).
     */
    protected function execute(Page $page, ?User $actor, ?string $csrfToken): void
    {
        $scope = [$page, $actor, $this->settings, $csrfToken, $this->container->make(PageTree::class, ['actor' => $actor])];

        (static function () use ($scope): void {
            [$page, $actor, $settings, $csrfToken, $pages] = $scope;
            unset($scope);

            eval('?>'.$page->content);
        })();
    }

    protected function notice(string $key): string
    {
        return '<div class="AdvancedPages-renderError">'
            .htmlspecialchars($this->translator->trans("tryhackx-advanced-pages.forum.page.$key"), ENT_QUOTES, 'UTF-8')
            .'</div>';
    }
}

<?php

declare(strict_types=1);

namespace BlooLab\Blootrue\Backend;

use BlooLab\Blootrue\Connect\Client;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Site Management > BlooTrue (admins): connect or disconnect the account,
 * like the WordPress plugin. start sends the owner to /connect/typo3 with a
 * one-time state (backend user session); BlooTrue sends the browser back to
 * return with a code, traded server to server for a widget-list token.
 */
final class ConnectController
{
    private function uri(string $route, bool $absolute = false): string
    {
        return (string)GeneralUtility::makeInstance(UriBuilder::class)->buildUriFromRoute($route, [], $absolute ? UriBuilder::ABSOLUTE_URL : UriBuilder::ABSOLUTE_PATH);
    }

    private function flash(string $text, ContextualFeedbackSeverity $severity): void
    {
        GeneralUtility::makeInstance(FlashMessageService::class)->getMessageQueueByIdentifier()
            ->enqueue(new FlashMessage($text, '', $severity, true));
    }

    private function formToken(ServerRequestInterface $request): string
    {
        return GeneralUtility::makeInstance(FormProtectionFactory::class)->createFromRequest($request)->generateToken('blootrue', 'connect');
    }

    private function validToken(ServerRequestInterface $request): bool
    {
        $token = (string)(($request->getParsedBody()['formToken'] ?? ''));
        return GeneralUtility::makeInstance(FormProtectionFactory::class)->createFromRequest($request)->validateToken($token, 'blootrue', 'connect');
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $view = GeneralUtility::makeInstance(ModuleTemplateFactory::class)->create($request);
        $conn = Client::connection();
        $view->assignMultiple([
            'connected' => $conn !== null,
            'name' => $conn['name'] ?? '',
            'plan' => $conn['plan'] ?? '',
            'widgets' => $conn ? Client::widgets() : [],
            'formToken' => $this->formToken($request),
            'startUri' => $this->uri('blootrue_connect.start'),
            'disconnectUri' => $this->uri('blootrue_connect.disconnect'),
            'refreshUri' => $this->uri('blootrue_connect.refresh'),
        ]);
        return $view->renderResponse('Connect/Index');
    }

    public function start(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->validToken($request)) {
            return new RedirectResponse($this->uri('blootrue_connect'));
        }
        $state = bin2hex(random_bytes(16));
        $GLOBALS['BE_USER']->setAndSaveSessionData('blootrue_state', ['v' => $state, 'exp' => time() + 1800]);
        $site = $request->getAttribute('normalizedParams')->getSiteUrl();
        return new RedirectResponse(Client::app() . '/connect/' . Client::PLATFORM . '?' . http_build_query([
            'site' => $site,
            'return' => $this->uri('blootrue_connect.return', true),
            'state' => $state,
            'utm_source' => 'typo3',
            'utm_medium' => 'extension',
            'utm_campaign' => 'connect',
        ]));
    }

    public function return(ServerRequestInterface $request): ResponseInterface
    {
        $saved = $GLOBALS['BE_USER']->getSessionData('blootrue_state');
        $GLOBALS['BE_USER']->setAndSaveSessionData('blootrue_state', null);
        $q = $request->getQueryParams();
        $state = (string)($q['state'] ?? '');
        // The state is a secret only this admin's session holds: a forged link can't connect another account.
        if (!is_array($saved) || empty($saved['v']) || (int)$saved['exp'] < time() || !hash_equals((string)$saved['v'], $state)) {
            $this->flash('That connect attempt expired. Click Connect BlooTrue again.', ContextualFeedbackSeverity::ERROR);
        } elseif (!empty($q['error'])) {
            $this->flash('Connecting was cancelled.', ContextualFeedbackSeverity::WARNING);
        } else {
            $out = Client::exchange((string)($q['code'] ?? ''), $request->getAttribute('normalizedParams')->getSiteUrl());
            $this->flash($out['ok'] ? 'Connected. Pick your widget in a "BlooTrue widget" content element.' : $out['message'], $out['ok'] ? ContextualFeedbackSeverity::OK : ContextualFeedbackSeverity::ERROR);
        }
        return new RedirectResponse($this->uri('blootrue_connect'));
    }

    public function disconnect(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->validToken($request)) {
            Client::disconnect();
            $this->flash('Disconnected. Widgets already on your pages keep showing.', ContextualFeedbackSeverity::OK);
        }
        return new RedirectResponse($this->uri('blootrue_connect'));
    }

    public function refresh(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->validToken($request)) {
            Client::widgets(true);
            $this->flash('Widget list refreshed.', ContextualFeedbackSeverity::OK);
        }
        return new RedirectResponse($this->uri('blootrue_connect'));
    }
}

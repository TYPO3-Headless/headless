<?php

/*
 * This file is part of the "headless" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

declare(strict_types=1);

namespace FriendsOfTYPO3\Headless\Event\Listener;

use FriendsOfTYPO3\Headless\Json\JsonEncoderInterface;
use FriendsOfTYPO3\Headless\Seo\MetaHandlerInterface;
use FriendsOfTYPO3\Headless\Utility\HeadlessModeInterface;
use FriendsOfTYPO3\Headless\Utility\HeadlessUserInt;
use Throwable;

use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

use function json_decode;

use const JSON_THROW_ON_ERROR;

class AfterCacheableContentIsGeneratedListener
{
    public function __construct(
        private readonly JsonEncoderInterface $encoder,
        private readonly MetaHandlerInterface $metaHandler,
        private readonly HeadlessUserInt $headlessUserInt,
        private readonly HeadlessModeInterface $headlessMode,
    ) {}

    public function __invoke(AfterCacheableContentIsGeneratedEvent $event)
    {
        try {
            if (!$this->headlessMode->withRequest($event->getRequest())->isEnabled()) {
                return;
            }

            $content = json_decode($event->getController()->content, true, 512, JSON_THROW_ON_ERROR);

            if (($content['seo']['title'] ?? null) === null) {
                return;
            }

            if ($this->headlessUserInt->hasNonCacheableContent($event->getController()->content)) {
                // Cache the providers' titles before TYPO3 stores the page. UserIntMiddleware
                // still renders the final metadata after the dynamic content is resolved.
                if ($event->isCachingEnabled()) {
                    $event->getController()->generatePageTitle($event->getRequest());
                }
                return;
            }

            $content = $this->metaHandler->process($event->getRequest(), $event->getController(), $content);

            $event->getController()->content = $this->encoder->encode($content);
        } catch (Throwable $e) {
            return;
        }
    }
}

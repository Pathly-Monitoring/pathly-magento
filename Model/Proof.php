<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Model;

use Magento\Framework\App\Cache\TypeListInterface;
use Pathly\Monitoring\Model\Api\ApiException;
use Pathly\Monitoring\Model\Api\ClientFactory;

/**
 * Proof of ownership in one click: a meta tag in the head of every page.
 *
 * When the administrator saves an API key, Pathly gives a verification tag.
 * The module prints it in the head: no file to upload, no DNS record to change.
 * The tag is asked only after a key was saved.
 */
class Proof
{
    public const DEFAULT_NAME = 'pathly-verification';
    public const RETRY_SEC = 3600;

    /**
     * @param ClientFactory $clients
     * @param Config $config
     * @param State $state
     * @param TypeListInterface $cacheTypes
     */
    public function __construct(
        private readonly ClientFactory $clients,
        private readonly Config $config,
        private readonly State $state,
        private readonly TypeListInterface $cacheTypes
    ) {
    }

    /**
     * Keep only a harmless tag: letters, digits, dash and underscore.
     *
     * @param mixed $answer Answer of `GET /v1/sites/{site}/ownership-proof`
     * @return array{name: string, content: string}|null
     */
    public function sanitize(mixed $answer): ?array
    {
        if (!is_array($answer)) {
            return null;
        }
        // Real answer of the API: `metaValue` (the token) and `metaTag` (the whole tag).
        // `content` and `name` are old shapes.
        $content = $answer['metaValue'] ?? ($answer['content'] ?? null);
        if (!is_string($content)) {
            return null;
        }
        $name = self::DEFAULT_NAME;
        if (isset($answer['metaTag']) && is_string($answer['metaTag'])
            && preg_match('/name="([^"]*)"/', $answer['metaTag'], $found) === 1
        ) {
            $name = $found[1];
        } elseif (isset($answer['name']) && is_string($answer['name'])) {
            $name = $answer['name'];
        }
        if (!preg_match('/^[A-Za-z0-9_\-]{16,128}$/', $content) || !preg_match('/^[a-z0-9\-]{3,64}$/', $name)) {
            return null;
        }
        return ['name' => $name, 'content' => $content];
    }

    /**
     * Ask Pathly for the tag and remember it. A route not deployed yet (404) leaves no tag.
     *
     * @return bool True when a tag is now printed
     */
    public function sync(): bool
    {
        $tag = null;
        try {
            $site = $this->config->getSiteHost();
            if ($site !== '') {
                $tag = $this->sanitize($this->clients->create()->getOwnershipProof($site));
            }
        } catch (ApiException | \InvalidArgumentException $e) {
            $tag = null;
        }
        $this->state->set(['proof' => $tag, 'proofAttemptAt' => time()]);
        $this->cacheTypes->invalidate('full_page');
        return $tag !== null;
    }

    /**
     * Retry from the cron, at most once an hour, while the shop is connected and has no tag.
     *
     * @return bool
     */
    public function retry(): bool
    {
        if ($this->tag() !== null || time() - (int) $this->state->get('proofAttemptAt', 0) < self::RETRY_SEC) {
            return false;
        }
        return $this->sync();
    }

    /**
     * The tag saved, only on a connected shop.
     *
     * @return array{name: string, content: string}|null
     */
    public function tag(): ?array
    {
        return $this->config->isConnected() ? $this->sanitize($this->state->get('proof')) : null;
    }
}

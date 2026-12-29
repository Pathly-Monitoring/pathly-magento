<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Model;

use Pathly\Monitoring\Model\Api\ApiException;
use Pathly\Monitoring\Model\Api\ClientFactory;
use Pathly\Monitoring\Model\Dashboard\StatusProvider;

/**
 * Signal "I updated" sent to Pathly: it replays the tests and compares.
 *
 * Sent by the update hooks (setup:upgrade, change of the installed versions)
 * and by the button of the panel. It carries the domain of the shop and the
 * cause. Nothing else.
 */
class DeploySignal
{
    public const REASONS = ['setup_upgrade', 'update_magento', 'update_module', 'manual'];

    /**
     * @param ClientFactory $clients
     * @param Config $config
     * @param State $state
     * @param ErrorMessage $errors
     * @param StatusProvider $status
     */
    public function __construct(
        private readonly ClientFactory $clients,
        private readonly Config $config,
        private readonly State $state,
        private readonly ErrorMessage $errors,
        private readonly StatusProvider $status
    ) {
    }

    /**
     * Send the signal. A route not deployed yet (404) is not an error for the administrator.
     *
     * @param string $reason One of REASONS
     * @return bool True when Pathly took the signal
     */
    public function send(string $reason): bool
    {
        $site = $this->config->getSiteHost();
        if (!$this->config->isConnected() || $site === '') {
            return false;
        }
        $reason = in_array($reason, self::REASONS, true) ? $reason : 'manual';
        $sent = false;
        $error = null;
        try {
            $this->clients->create()->signalDeployed($site, $reason);
            $sent = true;
        } catch (ApiException $e) {
            $error = $e->getStatus() === 404 ? null : $this->errors->from($e);
        } catch (\InvalidArgumentException $e) {
            $error = null;
        }
        $this->state->set(['deployAt' => time(), 'deployReason' => $reason, 'deployError' => $error]);
        $this->status->clean();
        return $sent;
    }
}

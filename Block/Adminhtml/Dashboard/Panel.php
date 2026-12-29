<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Block\Adminhtml\Dashboard;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Pathly\Monitoring\Model\Config;
use Pathly\Monitoring\Model\Dashboard\StatusProvider;

/**
 * Pathly panel of the admin dashboard.
 */
class Panel extends Template
{
    public const ACL = 'Pathly_Monitoring::dashboard';

    /** @var string */
    protected $_template = 'Pathly_Monitoring::dashboard/panel.phtml';

    /**
     * @param Context $context
     * @param StatusProvider $status
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly StatusProvider $status,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Data of the panel.
     *
     * @return array
     */
    public function getPanel(): array
    {
        return $this->status->get();
    }

    /**
     * Settings of the module.
     *
     * @return string
     */
    public function getSettingsUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'pathly_monitoring']);
    }

    /**
     * Link to create a free account.
     *
     * @return string
     */
    public function getSignupUrl(): string
    {
        return Config::SIGNUP_URL;
    }

    /**
     * Web app of Pathly.
     *
     * @return string
     */
    public function getAppUrl(): string
    {
        return Config::APP_URL . '/dashboard';
    }

    /**
     * The sentence read in two seconds, and its CSS class.
     *
     * @param array $panel
     * @return array{0: string, 1: string}
     */
    public function headline(array $panel): array
    {
        $problems = (int) ($panel['problems'] ?? 0);
        if ($problems > 0) {
            $text = $problems === 1
                ? __('%1 problem on your cart', $problems)
                : __('%1 problems on your cart', $problems);
            return [(string) $text, 'pathly-fail'];
        }
        $known = ($panel['ping']['status'] ?? null) !== null;
        foreach ($panel['flows'] ?? [] as $flow) {
            $known = $known || $flow['status'] !== null;
        }
        return $known
            ? [(string) __('All good'), 'pathly-ok']
            : [(string) __('Waiting for the first tests'), 'pathly-pending'];
    }

    /**
     * Tests passed and proposals waiting, on one line.
     *
     * @param array $panel
     * @return string
     */
    public function counts(array $panel): string
    {
        $passed = (int) ($panel['passed'] ?? 0);
        $proposals = (int) ($panel['proposals'] ?? 0);
        $tests = $passed === 1 ? __('%1 test passed', $passed) : __('%1 tests passed', $passed);
        $offers = $proposals === 1 ? __('%1 proposal', $proposals) : __('%1 proposals', $proposals);
        return $tests . ' · ' . $offers;
    }

    /**
     * Action of the button "I just updated".
     *
     * @return string
     */
    public function getDeployedUrl(): string
    {
        return $this->getUrl('pathly/deployed/send');
    }

    /**
     * Label of a state.
     *
     * @param string|null $status
     * @return string
     */
    public function statusLabel(?string $status): string
    {
        $labels = [
            'ok' => __('OK'),
            'fail' => __('Failing'),
            'error' => __('Failing'),
            'degraded' => __('Slow'),
        ];
        return (string) ($status === null ? __('Not run yet') : ($labels[$status] ?? __('Failing')));
    }

    /**
     * CSS class of a state.
     *
     * @param string|null $status
     * @return string
     */
    public function statusClass(?string $status): string
    {
        if ($status === null) {
            return 'pathly-pending';
        }
        return $status === 'ok' ? 'pathly-ok' : ($status === 'degraded' ? 'pathly-slow' : 'pathly-fail');
    }

    /**
     * Quota as "used / limit", the limit being "unlimited" when the plan has none.
     *
     * @param array $quota
     * @return string
     */
    public function quotaLabel(array $quota): string
    {
        $limit = $quota['limit'] ?? null;
        return (int) ($quota['used'] ?? 0) . ' / ' . ($limit === null ? (string) __('unlimited') : (int) $limit);
    }

    /**
     * Name of a quota.
     *
     * @param string $name
     * @return string
     */
    public function quotaName(string $name): string
    {
        $names = [
            'ping' => __('Ping'),
            'flow' => __('Flow'),
            'runs' => __('Flow minutes this month'),
            'assistantTrials' => __('Agent trials today'),
        ];
        return (string) ($names[$name] ?? $name);
    }

    /**
     * Render only for roles allowed to see it.
     *
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->_authorization->isAllowed(self::ACL)) {
            return '';
        }
        return parent::_toHtml();
    }
}

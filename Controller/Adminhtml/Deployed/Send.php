<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Controller\Adminhtml\Deployed;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Pathly\Monitoring\Model\DeploySignal;

/**
 * Button "I just updated": sends the signal at once. POST only, form key checked by Magento.
 */
class Send extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Pathly_Monitoring::dashboard';

    /**
     * @param Context $context
     * @param DeploySignal $signal
     */
    public function __construct(Context $context, private readonly DeploySignal $signal)
    {
        parent::__construct($context);
    }

    /**
     * Send the signal, then go back to the dashboard.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        if ($this->signal->send('manual')) {
            $this->messageManager->addSuccessMessage(
                __('Pathly was told that your shop changed. It replays the tests now.')
            );
        } else {
            $this->messageManager->addNoticeMessage(
                __('The signal could not be sent now. Pathly will still see the change at its next check.')
            );
        }
        return $this->resultRedirectFactory->create()->setPath('admin/dashboard');
    }
}

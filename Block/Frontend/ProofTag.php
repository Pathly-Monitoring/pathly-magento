<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Block\Frontend;

use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use Pathly\Monitoring\Model\Proof;

/**
 * Prints the verification tag of Pathly in the head. Nothing before the connection.
 */
class ProofTag extends AbstractBlock
{
    /**
     * @param Context $context
     * @param Proof $proof
     * @param array $data
     */
    public function __construct(Context $context, private readonly Proof $proof, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        $tag = $this->proof->tag();
        if ($tag === null) {
            return '';
        }
        return '<meta name="' . $this->escapeHtmlAttr($tag['name']) . '" content="'
            . $this->escapeHtmlAttr($tag['content']) . '"/>' . "\n";
    }
}

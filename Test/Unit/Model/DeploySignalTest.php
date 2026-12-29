<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Test\Unit\Model;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Pathly\Monitoring\Controller\Adminhtml\Deployed\Send;
use Pathly\Monitoring\Model\Api\ApiException;
use Pathly\Monitoring\Model\Api\Client;
use Pathly\Monitoring\Model\Api\ClientFactory;
use Pathly\Monitoring\Model\Config;
use Pathly\Monitoring\Model\Dashboard\StatusProvider;
use Pathly\Monitoring\Model\DeploySignal;
use Pathly\Monitoring\Model\ErrorMessage;
use Pathly\Monitoring\Test\Unit\Helper;
use PHPUnit\Framework\TestCase;

class DeploySignalTest extends TestCase
{
    use Helper;

    private bool $connected = true;
    private string $host = 'shop.example';
    private Client $client;

    private function signal(): DeploySignal
    {
        $config = $this->createMock(Config::class);
        $config->method('isConnected')->willReturnCallback(fn () => $this->connected);
        $config->method('getSiteHost')->willReturnCallback(fn () => $this->host);
        $this->client = $this->createMock(Client::class);
        $clients = $this->createMock(ClientFactory::class);
        $clients->method('create')->willReturn($this->client);
        return new DeploySignal(
            $clients,
            $config,
            $this->memoryState(),
            new ErrorMessage(),
            $this->createMock(StatusProvider::class)
        );
    }

    public function testSignalIsSentWithItsReason(): void
    {
        $signal = $this->signal();
        $this->client->expects($this->once())->method('signalDeployed')->with('shop.example', 'update_module');
        $this->assertTrue($signal->send('update_module'));
        $this->assertSame('update_module', $this->flag['deployReason']);
        $this->assertNull($this->flag['deployError'] ?? null);
    }

    public function testUnknownReasonBecomesManual(): void
    {
        $signal = $this->signal();
        $this->client->expects($this->once())->method('signalDeployed')->with('shop.example', 'manual');
        $signal->send('anything');
    }

    public function testNothingBeforeTheConnection(): void
    {
        $this->connected = false;
        $signal = $this->signal();
        $this->client->expects($this->never())->method('signalDeployed');
        $this->assertFalse($signal->send('manual'));
    }

    public function testRouteNotDeployedYetIsNotAnError(): void
    {
        $signal = $this->signal();
        $this->client->method('signalDeployed')->willThrowException(new ApiException('Not found', 404));
        $this->assertFalse($signal->send('manual'));
        $this->assertArrayNotHasKey('deployError', $this->flag);
    }

    public function testOtherErrorIsKept(): void
    {
        $signal = $this->signal();
        $this->client->method('signalDeployed')->willThrowException(new ApiException('No', 401));
        $this->assertFalse($signal->send('manual'));
        $this->assertStringContainsString('refused the API key', $this->flag['deployError']);
    }

    public function testButtonSendsTheSignalAndComesBack(): void
    {
        $this->installObjectManager();
        foreach ([true, false] as $sent) {
            $signal = $this->createMock(DeploySignal::class);
            $signal->expects($this->once())->method('send')->with('manual')->willReturn($sent);
            $messages = $this->createMock(ManagerInterface::class);
            $messages->expects($sent ? $this->once() : $this->never())->method('addSuccessMessage');
            $messages->expects($sent ? $this->never() : $this->once())->method('addNoticeMessage');
            $redirect = $this->createMock(Redirect::class);
            $redirect->expects($this->once())->method('setPath')->with('admin/dashboard')->willReturnSelf();
            $factory = $this->createMock(RedirectFactory::class);
            $factory->method('create')->willReturn($redirect);
            $context = $this->createMock(Context::class);
            $context->method('getMessageManager')->willReturn($messages);
            $context->method('getResultRedirectFactory')->willReturn($factory);
            $this->assertSame($redirect, (new Send($context, $signal))->execute());
        }
    }

    public function testInvalidAddressIsNotAnError(): void
    {
        $signal = $this->signal();
        $this->client->method('signalDeployed')->willThrowException(new \InvalidArgumentException('Unexpected address.'));
        $this->assertFalse($signal->send('manual'));
        $this->assertArrayNotHasKey('deployError', $this->flag);
    }
}

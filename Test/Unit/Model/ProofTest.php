<?php
/**
 * Copyright © Pathly. All rights reserved.
 * See LICENSE.txt for license details (OSL-3.0).
 */
declare(strict_types=1);

namespace Pathly\Monitoring\Test\Unit\Model;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\View\Element\Context as ViewContext;
use Pathly\Monitoring\Block\Frontend\ProofTag;
use Pathly\Monitoring\Model\Api\ApiException;
use Pathly\Monitoring\Model\Api\Client;
use Pathly\Monitoring\Model\Api\ClientFactory;
use Pathly\Monitoring\Model\Config;
use Pathly\Monitoring\Model\Proof;
use Pathly\Monitoring\Test\Unit\Helper;
use PHPUnit\Framework\TestCase;

class ProofTest extends TestCase
{
    use Helper;

    private const TOKEN = 'mockTokenAbcDef0123456789';

    private bool $connected = true;
    private string $host = 'shop.example';
    private Client $client;
    private TypeListInterface $cacheTypes;

    private function proof(array $state = []): Proof
    {
        $config = $this->createMock(Config::class);
        $config->method('isConnected')->willReturnCallback(fn () => $this->connected);
        $config->method('getSiteHost')->willReturnCallback(fn () => $this->host);
        $this->client = $this->createMock(Client::class);
        $clients = $this->createMock(ClientFactory::class);
        $clients->method('create')->willReturn($this->client);
        $this->cacheTypes = $this->createMock(TypeListInterface::class);
        return new Proof($clients, $config, $this->memoryState($state), $this->cacheTypes);
    }

    public function testSyncKeepsTheTagAndFlushesThePageCache(): void
    {
        $proof = $this->proof();
        $this->client->expects($this->once())->method('getOwnershipProof')->with('shop.example')
            ->willReturn(['content' => self::TOKEN]);
        $this->cacheTypes->expects($this->once())->method('invalidate')->with('full_page');
        $this->assertTrue($proof->sync());
        $this->assertSame(['name' => 'pathly-verification', 'content' => self::TOKEN], $proof->tag());
    }

    public function testRouteNotDeployedYetLeavesNoTag(): void
    {
        $proof = $this->proof();
        $this->client->method('getOwnershipProof')->willThrowException(new ApiException('Not found', 404));
        $this->assertFalse($proof->sync());
        $this->assertNull($proof->tag());
    }

    public function testNothingWithoutADomain(): void
    {
        $this->host = '';
        $proof = $this->proof();
        $this->client->expects($this->never())->method('getOwnershipProof');
        $this->assertFalse($proof->sync());
    }

    /**
     * @dataProvider harmful
     */
    public function testHarmfulAnswersAreDropped(mixed $answer): void
    {
        $this->assertNull($this->proof()->sanitize($answer));
    }

    public static function harmful(): array
    {
        return [
            'not an array' => ['x'],
            'no content' => [['name' => 'pathly-verification']],
            'content is not a string' => [['content' => 12]],
            'quote in the token' => [['content' => 'abcdefghijklmnop"><script>']],
            'token too short' => [['content' => 'short']],
            'bad name' => [['name' => 'Bad Name"', 'content' => 'abcdefghijklmnop0123']],
        ];
    }

    public function testNameGivenByPathlyIsUsed(): void
    {
        $this->assertSame(
            ['name' => 'pathly-verif', 'content' => self::TOKEN],
            $this->proof()->sanitize(['name' => 'pathly-verif', 'content' => self::TOKEN])
        );
    }

    public function testNoTagBeforeTheConnection(): void
    {
        $this->connected = false;
        $this->assertNull($this->proof(['proof' => ['name' => 'pathly-verification', 'content' => self::TOKEN]])->tag());
    }

    public function testRetryOnceAnHourWhileThereIsNoTag(): void
    {
        $proof = $this->proof(['proofAttemptAt' => time() - 10]);
        $this->client->expects($this->never())->method('getOwnershipProof');
        $this->assertFalse($proof->retry());

        $proof = $this->proof(['proofAttemptAt' => time() - 4000]);
        $this->client->expects($this->once())->method('getOwnershipProof')->willReturn(['content' => self::TOKEN]);
        $this->assertTrue($proof->retry());
        $this->assertFalse($proof->retry());
    }

    public function testHeadBlockPrintsTheEscapedTag(): void
    {
        $proof = $this->proof(['proof' => ['name' => 'pathly-verification', 'content' => self::TOKEN]]);
        $block = new ProofTag($this->blockContext(ViewContext::class), $proof);
        $method = new \ReflectionMethod(ProofTag::class, '_toHtml');
        $this->assertSame(
            '<meta name="pathly-verification" content="' . self::TOKEN . '"/>' . "\n",
            $method->invoke($block)
        );
    }

    public function testHeadBlockIsEmptyWithoutTag(): void
    {
        $block = new ProofTag($this->blockContext(ViewContext::class), $this->proof());
        $method = new \ReflectionMethod(ProofTag::class, '_toHtml');
        $this->assertSame('', $method->invoke($block));
    }

    public function testNameThatIsNotAStringFallsBackToTheDefault(): void
    {
        $this->assertSame(
            ['name' => 'pathly-verification', 'content' => self::TOKEN],
            $this->proof()->sanitize(['name' => 12, 'content' => self::TOKEN])
        );
    }

    public function testInvalidAddressLeavesNoTag(): void
    {
        $proof = $this->proof();
        $this->client->method('getOwnershipProof')->willThrowException(new \InvalidArgumentException('Unexpected address.'));
        $this->assertFalse($proof->sync());
    }

    public function testNoRetryWhenTheTagIsAlreadyThere(): void
    {
        $proof = $this->proof(['proof' => ['name' => 'pathly-verification', 'content' => self::TOKEN], 'proofAttemptAt' => time() - 4000]);
        $this->client->expects($this->never())->method('getOwnershipProof');
        $this->assertFalse($proof->retry());
    }

    public function testTheRealAnswerOfTheApiGivesTheTag(): void
    {
        $answer = [
            'site' => 'shop.example',
            'verified' => false,
            'verifiedAt' => null,
            'method' => null,
            'metaTag' => '<meta name="pathly-verification" content="mockTokenAbcDef0123456789">',
            'metaValue' => 'mockTokenAbcDef0123456789',
            'instructions' => [],
        ];
        $this->assertSame(['name' => 'pathly-verification', 'content' => self::TOKEN], $this->proof()->sanitize($answer));
        $answer['metaTag'] = '<meta name="pathly-check" content="mockTokenAbcDef0123456789">';
        $this->assertSame(['name' => 'pathly-check', 'content' => self::TOKEN], $this->proof()->sanitize($answer));
    }
}

<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Test\Unit\Model\Config\Backend;

use ChatLab\Chatbot\Model\Config\Backend\ApiKey;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class ApiKeyTest extends TestCase
{
    /**
     * @var ApiKey
     */
    private $apiKey;

    protected function setUp(): void
    {
        $this->apiKey = (new ObjectManager($this))->getObject(ApiKey::class);
    }

    public function testKeepsChatLabKeyWithoutSurroundingSpaces(): void
    {
        $this->apiKey->setValue('  3a7cbe41-c0fc-473d-b276-133be8a99e11 ');

        $this->apiKey->beforeSave();

        $this->assertSame('3a7cbe41-c0fc-473d-b276-133be8a99e11', $this->apiKey->getValue());
    }

    public function testAcceptsEmptyKey(): void
    {
        $this->apiKey->setValue('   ');

        $this->apiKey->beforeSave();

        $this->assertSame('', $this->apiKey->getValue());
    }

    public function testRefusesValueThatIsNotChatLabKey(): void
    {
        $this->apiKey->setValue('<script>alert(1)</script>');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage(
            'The Chatbot API key is not valid. Copy it from Test & Deploy of your chatbot in ChatLab.'
        );

        $this->apiKey->beforeSave();
    }

    public function testRefusesKeyWithExtraCharacters(): void
    {
        $this->apiKey->setValue('3a7cbe41-c0fc-473d-b276-133be8a99e11x');

        $this->expectException(LocalizedException::class);

        $this->apiKey->beforeSave();
    }
}

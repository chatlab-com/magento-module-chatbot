<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Test\Unit\Plugin;

use ChatLab\Chatbot\Api\CustomerTokenVerifierInterface;
use ChatLab\Chatbot\Plugin\NoStoreCustomerVerification;
use Magento\Framework\Webapi\Rest\Response;
use PHPUnit\Framework\TestCase;

class NoStoreCustomerVerificationTest extends TestCase
{
    public function testAnswerIsNeverCached(): void
    {
        $response = $this->createMock(Response::class);
        $response->expects($this->once())->method('setHeader')->with('Cache-Control', 'no-store, private', true);

        $arguments = (new NoStoreCustomerVerification($response))
            ->beforeVerify($this->createStub(CustomerTokenVerifierInterface::class));

        $this->assertNull($arguments);
    }
}

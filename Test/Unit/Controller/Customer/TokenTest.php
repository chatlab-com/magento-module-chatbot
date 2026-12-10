<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Test\Unit\Controller\Customer;

use ChatLab\Chatbot\Controller\Customer\Token;
use ChatLab\Chatbot\Model\CustomerTokenStorage;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class TokenTest extends TestCase
{
    private const SESSION_ID = 'cs_7f3a9c21-4b0e';
    private const TOKEN = '9b2f0c6e1d4a8b7c3e5f60718293a4b5c6d7e8f9012345678abcdef012345678';

    /**
     * @var RequestInterface&Stub
     */
    private $request;

    /**
     * @var CustomerSession&Stub
     */
    private $customerSession;

    /**
     * @var CustomerTokenStorage&MockObject
     */
    private $tokenStorage;

    /**
     * @var array
     */
    private $headers = [];

    /**
     * @var array|null
     */
    private $data;

    /**
     * @var int
     */
    private $status = 200;

    /**
     * @var Token
     */
    private $controller;

    protected function setUp(): void
    {
        $this->request = $this->createStub(RequestInterface::class);
        $this->customerSession = $this->createStub(CustomerSession::class);
        $this->tokenStorage = $this->getMockBuilder(CustomerTokenStorage::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['issue'])
            ->getMock();
        $result = $this->createStub(Json::class);
        $result->method('setHeader')->willReturnCallback(function (string $name, string $value) use ($result) {
            $this->headers[$name] = $value;
            return $result;
        });
        $result->method('setData')->willReturnCallback(function (array $data) use ($result) {
            $this->data = $data;
            return $result;
        });
        $result->method('setHttpResponseCode')->willReturnCallback(function (int $status) use ($result) {
            $this->status = $status;
            return $result;
        });
        $jsonFactory = $this->createStub(JsonFactory::class);
        $jsonFactory->method('create')->willReturn($result);
        $this->controller = new Token($this->request, $jsonFactory, $this->customerSession, $this->tokenStorage);
    }

    public function testIssuesTokenForSignedInCustomer(): void
    {
        $this->sessionIdParam(self::SESSION_ID);
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn('42');
        $this->tokenStorage->expects($this->once())->method('issue')->with(42, self::SESSION_ID)
            ->willReturn(self::TOKEN);

        $this->controller->execute();

        $this->assertSame(200, $this->status);
        $this->assertSame(['loggedIn' => true, 'token' => self::TOKEN, 'expiresIn' => 900], $this->data);
    }

    public function testGuestGetsNoToken(): void
    {
        $this->sessionIdParam(self::SESSION_ID);
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->tokenStorage->expects($this->never())->method('issue');

        $this->controller->execute();

        $this->assertSame(200, $this->status);
        $this->assertSame(['loggedIn' => false], $this->data);
    }

    public function testInvalidSessionIdIsBadRequest(): void
    {
        $this->sessionIdParam('bad id');
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->tokenStorage->expects($this->never())->method('issue');

        $this->controller->execute();

        $this->assertSame(400, $this->status);
        $this->assertSame(['loggedIn' => false], $this->data);
    }

    public function testMissingSessionIdIsBadRequest(): void
    {
        $this->sessionIdParam(null);
        $this->tokenStorage->expects($this->never())->method('issue');

        $this->controller->execute();

        $this->assertSame(400, $this->status);
    }

    public function testSessionIdAsArrayIsBadRequest(): void
    {
        $this->sessionIdParam([self::SESSION_ID]);
        $this->tokenStorage->expects($this->never())->method('issue');

        $this->controller->execute();

        $this->assertSame(400, $this->status);
    }

    public function testAnswerIsNeverCached(): void
    {
        $this->sessionIdParam(self::SESSION_ID);
        $this->customerSession->method('isLoggedIn')->willReturn(false);

        $this->controller->execute();

        $this->assertSame(['Cache-Control' => 'no-store, private, max-age=0', 'Pragma' => 'no-cache'], $this->headers);
    }

    /**
     * @param mixed $value
     */
    private function sessionIdParam($value): void
    {
        $this->request->method('getParam')->willReturnMap([['sessionId', null, $value]]);
    }
}

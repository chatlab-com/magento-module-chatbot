<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Test\Unit\Model;

use ChatLab\Chatbot\Model\CustomerTokenStorage;
use ChatLab\Chatbot\Model\CustomerTokenVerifier;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class CustomerTokenVerifierTest extends TestCase
{
    private const SESSION_ID = 'cs_7f3a9c21-4b0e';
    private const TOKEN = '9b2f0c6e1d4a8b7c3e5f60718293a4b5c6d7e8f9012345678abcdef012345678';

    /**
     * @var CustomerTokenStorage&Stub
     */
    private $tokenStorage;

    /**
     * @var CustomerRepositoryInterface&MockObject
     */
    private $customerRepository;

    /**
     * @var CustomerNameGenerationInterface&Stub
     */
    private $customerNameGeneration;

    /**
     * @var CustomerTokenVerifier
     */
    private $verifier;

    protected function setUp(): void
    {
        $this->tokenStorage = $this->createStub(CustomerTokenStorage::class);
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->customerNameGeneration = $this->createStub(CustomerNameGenerationInterface::class);
        $this->verifier = new CustomerTokenVerifier(
            $this->tokenStorage,
            $this->customerRepository,
            $this->customerNameGeneration
        );
    }

    public function testReturnsCustomerOfValidToken(): void
    {
        $this->tokenStorage->method('findCustomerId')->willReturnMap([[self::TOKEN, self::SESSION_ID, 42]]);
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getId')->willReturn('42');
        $customer->method('getEmail')->willReturn('jane.doe@shop.test');
        $customer->method('getFirstname')->willReturn(' Jane ');
        $customer->method('getLastname')->willReturn('Doe');
        $this->customerRepository->method('getById')->with(42)->willReturn($customer);
        $this->customerNameGeneration->method('getCustomerName')->willReturn('Dr. Jane Q. Doe ');

        $verified = $this->verifier->verify(self::TOKEN, self::SESSION_ID);

        $this->assertSame(
            [42, 'jane.doe@shop.test', 'Jane', 'Doe', 'Dr. Jane Q. Doe'],
            [
                $verified->getCustomerId(),
                $verified->getEmail(),
                $verified->getFirstName(),
                $verified->getLastName(),
                $verified->getDisplayName(),
            ]
        );
    }

    public function testUnknownTokenIsNotFound(): void
    {
        $this->tokenStorage->method('findCustomerId')->willReturn(null);
        $this->customerRepository->expects($this->never())->method('getById');

        $this->expectException(NoSuchEntityException::class);

        $this->verifier->verify(self::TOKEN, self::SESSION_ID);
    }

    public function testDeletedCustomerIsNotFound(): void
    {
        $this->tokenStorage->method('findCustomerId')->willReturn(42);
        $this->customerRepository->method('getById')->willThrowException(new NoSuchEntityException());

        $this->expectException(NoSuchEntityException::class);

        $this->verifier->verify(self::TOKEN, self::SESSION_ID);
    }
}

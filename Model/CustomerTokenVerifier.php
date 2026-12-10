<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Model;

use ChatLab\Chatbot\Api\CustomerTokenVerifierInterface;
use ChatLab\Chatbot\Api\Data\VerifiedCustomerInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class CustomerTokenVerifier implements CustomerTokenVerifierInterface
{
    /**
     * @var CustomerTokenStorage
     */
    private $tokenStorage;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var CustomerNameGenerationInterface
     */
    private $customerNameGeneration;

    /**
     * @param CustomerTokenStorage $tokenStorage
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerNameGenerationInterface $customerNameGeneration
     */
    public function __construct(
        CustomerTokenStorage $tokenStorage,
        CustomerRepositoryInterface $customerRepository,
        CustomerNameGenerationInterface $customerNameGeneration
    ) {
        $this->tokenStorage = $tokenStorage;
        $this->customerRepository = $customerRepository;
        $this->customerNameGeneration = $customerNameGeneration;
    }

    /**
     * @inheritdoc
     */
    public function verify(string $token, string $sessionId): VerifiedCustomerInterface
    {
        $customerId = $this->tokenStorage->findCustomerId($token, $sessionId);
        if ($customerId === null) {
            throw new NoSuchEntityException(__('The customer token is not valid for this chat session.'));
        }
        $customer = $this->customerRepository->getById($customerId);
        return new VerifiedCustomer(
            (int) $customer->getId(),
            (string) $customer->getEmail(),
            trim((string) $customer->getFirstname()),
            trim((string) $customer->getLastname()),
            trim($this->customerNameGeneration->getCustomerName($customer))
        );
    }
}

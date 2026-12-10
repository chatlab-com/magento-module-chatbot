<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Api;

interface CustomerTokenVerifierInterface
{
    /**
     * Store customer who received the token for this chat session on the storefront.
     *
     * @param string $token
     * @param string $sessionId
     * @return \ChatLab\Chatbot\Api\Data\VerifiedCustomerInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function verify(string $token, string $sessionId): Data\VerifiedCustomerInterface;
}

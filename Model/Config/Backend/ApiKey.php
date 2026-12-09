<?php
declare(strict_types=1);

namespace ChatLab\Chatbot\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class ApiKey extends Value
{
    private const PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * Trim the key and refuse anything that is not a ChatLab chatbot API key.
     *
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = trim((string) $this->getValue());
        if ($value !== '' && !preg_match(self::PATTERN, $value)) {
            throw new LocalizedException(
                __('The Chatbot API key is not valid. Copy it from Test & Deploy of your chatbot in ChatLab.')
            );
        }
        $this->setValue($value);
        return parent::beforeSave();
    }
}

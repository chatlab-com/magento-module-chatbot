# ChatLab AI Chatbot for Magento 2

Adds the [ChatLab](https://www.chatlab.com) AI chatbot to the storefront of Magento Open Source, Adobe Commerce and Mage-OS. The chatbot answers customer questions, finds products and adds them to the cart.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 to 2.4.9, or Mage-OS
- PHP 8.1 to 8.4
- A ChatLab account and a chatbot ([sign up](https://www.chatlab.com))

Works with the Luma theme and with Hyvä, and with Full Page Cache on.

## Installation

```
composer require chatlab/module-chatbot
bin/magento module:enable ChatLab_Chatbot
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## Configuration

1. In ChatLab open your chatbot, go to **Test & Deploy** and copy its API key.
2. In the Magento admin open **Stores > Configuration > ChatLab > AI Chatbot > Chat widget**.
3. Set **Enabled** to Yes, paste the key into **Chatbot API key** and save.

Both fields can be set per website and per store view, so each store view can show a different chatbot.

Product search, Add to cart and order status use the Magento connection in your ChatLab panel (Integrations > Magento). See [Integration with Magento](https://www.chatlab.com/help/integration-with-magento/).

## What the module does

- Adds the ChatLab loader script to the `<head>` of storefront pages; nothing is added to the admin panel.
- On a product page it describes the product shown (ID, SKU, name, final price, currency, URL) in `window.aichatbotPageContext`, so the chatbot knows what the customer is looking at.
- Lets the chatbot recognise a signed-in customer: the page only says whether a customer is signed in (`window.aichatbotStoreCustomer`, read from Magento private content, so Full Page Cache stays on), the ChatLab script asks `chatlab/customer/token` for a token valid 15 minutes for its chat session, and ChatLab confirms it with `GET /V1/chatlab/customer/verify` through the Magento integration (Sales resource) to get the customer's ID, e-mail and name. Tokens are stored only as SHA-256 hashes in the `chatlab_customer_token` table.
- Adds the ChatLab addresses to the Content Security Policy allowlist and renders its inline script with the CSP nonce.
- Sends no data to ChatLab by itself and changes no products, customers or orders.

## Uninstall

```
bin/magento module:disable ChatLab_Chatbot
composer remove chatlab/module-chatbot
bin/magento setup:upgrade
```

## Tests

Unit tests are in `Test/Unit`. Run them with the PHPUnit of a Magento installation that has the module installed:

```
vendor/bin/phpunit -c vendor/chatlab/module-chatbot/phpunit.xml.dist vendor/chatlab/module-chatbot/Test/Unit
```

## Support

[contact@chatlab.com](mailto:contact@chatlab.com)

## License

MIT, see [LICENSE](LICENSE).

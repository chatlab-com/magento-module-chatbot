# Changelog

## 1.1.0 - 2026-12-09

- Signed-in store customer recognised by the chatbot: `window.aichatbotStoreCustomer`, a short-lived token from `chatlab/customer/token` and its check through `GET /V1/chatlab/customer/verify` (Sales resource of the Magento integration).

## 1.0.0

- Chat widget on the storefront, switched on and keyed per website and store view in Stores > Configuration > ChatLab.
- Product page context for the chatbot (`window.aichatbotPageContext`).
- Content Security Policy allowlist for ChatLab and the CSP nonce on the inline script.
- Luma and Hyvä.

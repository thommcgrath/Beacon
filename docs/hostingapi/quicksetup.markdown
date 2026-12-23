---
title: One Click Setup
has_children: false
parent: Beacon Open Hosting API
nav_order: 0
---
# {{page.title}}

It is possible to offer your users a one-click option to add your service to their Beacon account. This is done by redirecting the user to `https://usebeacon.app/account/hostsetup?callback={url}&verifier={verifier}`. If the user is not logged into their Beacon account, they will be asked to log in. No other action is needed on the user's part.

As visible in the URL, the request requires 2 parameters:

| Parameter | Purpose |
| -- | -- |
| `callback` | Instead of sending sensitive information via a GET request, which could be logged by proxy servers, Beacon will contact your server at this address to retrieve the setup details. |
| `verifier` | Generate a unique key and use it to create an HMAC-SHA-256 hash of the callback URL. Then, encode the hash using Base64URL. Since many HMAC implementations return hex-encoded responses, be sure to decode the hex before encoding it with Base64URL. |

## Response

Your server should respond with a JSON object containing the following keys: `token`, `name`, `endpoint`, and `secret`. The first three keys should contain the same values that the user would enter manually. It is recommended that you use your service name for the `name` value. The `secret` is the value used to generate the `verifier` value previously sent and encoded in Base64URL.

## Security Considerations

To defend against replay attacks, consider adding a [nonce](https://csrc.nist.gov/glossary/term/nonce) or timestamp to the callback URL. Verify these values on your server before responding successfully. One way to secure this process is to generate a UUID and HMAC key. Store the key in your database or cache and embed the UUID in your callback URL. When your server receives the request, look up the HMAC key using the UUID and delete the record. This guarantees that the redirect URL is for one-time use only. As an added bonus, the record referenced by the UUID can store the user information necessary to generate a proper response.

Your callback URL must support fully-validated TLS/SSL. Insecure URLs are only allowed when using IP addresses. IP addresses must be public.

| URL | Status |
| -- | -- |
| https://example.com | Good |
| http://example.com | Rejected |
| https://152.206.249.199 | Rejected |
| http://152.206.249.199 | Good
| http://127.0.0.1 | Rejected |
| file:///etc/passwd | Rejected |
| ftp://user:password@example.com | Rejected |

## Example Exchange

Redirect URL: `https://usebeacon.app/account/hostsetup?callback=https%3A%2F%2Fexample.com%2Fusers%2Fralph%2Fbeaconsetup&verifier=BZlGkCA7tvLuTq5vAq5i8WBZu4-lVwGcJhF7iARxwTY`

Response from `https://example.com/users/ralph/beaconsetup`:

```json
{
  "token": "this is a token",
  "endpoint": "https://example.com/discover",
  "name": "My Hosting Service",
  "secret": "f7COR1-Vl63-e-w-Evov_CtnJJmJPO1egsn2Cpr2AsY"
}
```

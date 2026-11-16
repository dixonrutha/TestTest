# Uganda SMS API

Send SMS to Ugandan mobile numbers.

## Base URL

```
https://YOUR-DOMAIN.com/api/v1
```

## Authentication

Every request must include your API key in the `X-API-Key` header.

```
X-API-Key: YOUR_API_KEY
```

Keep this key secret. A request without a valid key gets `401 Unauthorized`.

---

## Send SMS

`POST /sms/send`

### Headers

| Header         | Value              |
|----------------|--------------------|
| `Content-Type` | `application/json` |
| `X-API-Key`    | your API key       |

### Body

| Field     | Type               | Required | Description |
|-----------|--------------------|----------|-------------|
| `phone`   | string or string[] | yes      | Ugandan mobile number(s). Up to 100 per request. |
| `message` | string             | yes      | Text to send. Max 918 characters. |

Accepted phone formats (all become `2567XXXXXXXX`):
`0772123456`, `772123456`, `256772123456`, `+256 772 123 456`

### Example — single number

```bash
curl -X POST https://YOUR-DOMAIN.com/api/v1/sms/send \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_API_KEY" \
  -d '{"phone": "0772123456", "message": "Hello from Ecowater"}'
```

### Example — several numbers

```json
{
  "phone": ["0772123456", "0701234567"],
  "message": "Your water bill is ready."
}
```

### Example — PHP

```php
$ch = curl_init('https://YOUR-DOMAIN.com/api/v1/sms/send');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-API-Key: YOUR_API_KEY',
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'phone'   => '0772123456',
        'message' => 'Hello from Ecowater',
    ]),
]);
$response = json_decode(curl_exec($ch), true);
curl_close($ch);
```

### Example — JavaScript

```js
const res = await fetch("https://YOUR-DOMAIN.com/api/v1/sms/send", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    "X-API-Key": "YOUR_API_KEY",
  },
  body: JSON.stringify({ phone: "0772123456", message: "Hello from Ecowater" }),
});
const data = await res.json();
```

---

## Responses

### 200 — sent

```json
{
  "status": "success",
  "message": "SMS submitted successfully",
  "recipients": ["256772123456"],
  "gateway": { "Status": "OK", "...": "..." }
}
```

### 400 — validation error

```json
{
  "status": 400,
  "error": 400,
  "messages": { "phone": "Invalid Ugandan mobile number(s): 12345" }
}
```

### 401 — bad or missing API key

```json
{ "status": "error", "message": "Unauthorized: missing or invalid API key" }
```

### 502 — SMS provider failed

```json
{ "status": "error", "message": "Insufficient balance", "gateway": { "...": "..." } }
```

| Code | Meaning |
|------|---------|
| 200  | Message accepted by the SMS provider |
| 400  | Missing or invalid `phone` / `message` |
| 401  | Missing or invalid API key |
| 502  | SMS provider rejected the request or could not be reached |

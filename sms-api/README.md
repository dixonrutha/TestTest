# Uganda SMS API — setup (for you, the owner)

`API.md` is the document to give to people who will call the API.
This file explains how to install it in your CodeIgniter 4 project.

## Files

| File | Copy to |
|------|---------|
| `app/Controllers/Api/SmsController.php` | `app/Controllers/Api/SmsController.php` |
| `app/Filters/ApiKeyFilter.php` | `app/Filters/ApiKeyFilter.php` |
| `app/Helpers/sms_helper.php` | `app/Helpers/sms_helper.php` (or merge `normalize_ug_number` and the new `send_egosms` into your existing helper) |
| `app/Config/INSTALL-snippets.php` | Paste its snippets into `Filters.php` and `Routes.php`. Don't copy the file itself. |
| `env.example` | Copy its lines into your `.env` and fill in the real values |

## Steps

1. Copy the files as listed above.
2. Register the filter alias and the route (see `INSTALL-snippets.php`).
3. Put your EgoSMS credentials in `.env`, and **remove the hard-coded username, password and ClickSMS token from your old helper.**
4. Generate one API key per client:
   ```bash
   php -r "echo bin2hex(random_bytes(32));"
   ```
   Add the keys to `SMS_API_KEYS` (comma-separated). To cut off a client, remove their key.
5. Test:
   ```bash
   curl -X POST http://localhost:8080/api/v1/sms/send \
     -H "Content-Type: application/json" \
     -H "X-API-Key: YOUR_KEY" \
     -d '{"phone":"0772123456","message":"Test"}'
   ```

## Notes

- Every request is still logged to `eco_test`, with the EgoSMS password replaced by `***`.
- The new `send_egosms` returns `['success', 'gateway_response', 'error']`. If other code uses the old return value (the raw EgoSMS array), update it or keep the old function under a different name.
- Only Ugandan mobile numbers (`2567XXXXXXXX`) are accepted.

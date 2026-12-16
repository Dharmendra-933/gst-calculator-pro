# API Documentation (v1)

Base path: `/api/v1` (prefixed by the subdirectory, if installed in one).

**Authentication:** the logged-in browser session (cookie). There are no API keys yet.
**CSRF:** every non-GET request must send the header `X-CSRF-Token`, taken from `<meta name="csrf-token">` on any app page.
**Format:** JSON request bodies (`Content-Type: application/json`), JSON responses.
**Numbers:** send and receive amounts as **strings** (for example `"1180.50"`) to avoid floating-point errors. Commas are stripped.

## Responses
```json
{ "ok": true,  "result": { ... } }
{ "ok": false, "error": "Please correct the highlighted fields.", "errors": { "amount": "Cannot be negative." } }
```
| Status | Meaning |
|---|---|
| 200 / 201 | success / created |
| 401 | not logged in |
| 403 | logged in but missing permission, or no company selected |
| 404 | not found (also returned for another company's records) |
| 419 | missing or invalid CSRF token |
| 422 | validation errors (`errors` object) |
| 429 | rate limited |

## GST

### GET `/gst/rates` (permission `calculator.use`)
Active rates: `[{ "rate": "18", "label": "18% (standard rate)", "is_legacy": false }, ...]`

### GET `/gst/states`
`[{ "code": "27", "name": "Maharashtra", "utgst": false }, ...]`

### POST `/gst/calculate`
| Field | Type | Default | Notes |
|---|---|---|---|
| amount | decimal string | required | unit price (exclusive or inclusive per `price_mode`) |
| rate | decimal | required | GST %, 0-100 |
| quantity | decimal | 1 | > 0 |
| price_mode | `exclusive`/`inclusive` | exclusive | |
| supply_type | `intra`/`inter` | intra | |
| ut | bool | false | UTGST label for UTs without legislature |
| cess_rate | decimal | 0 | ad-valorem cess % |
| cess_per_unit | decimal | 0 | specific cess per unit |
| discount_type | `none`/`percent`/`amount` | none | applied before tax |
| discount_value | decimal | 0 | |

Result keys: `gross_amount, discount, taxable_value, gst_rate, cgst_rate, sgst_rate, igst_rate, cess_rate, cgst, sgst, igst, cess, gst_amount, total_tax, total, state_tax_label, price_mode, supply_type, quantity, unit_price`.

Example: `{"amount":"1180","rate":"18","price_mode":"inclusive","supply_type":"inter"}` gives `taxable_value "1000.00"`, `igst "180.00"`, `total "1180.00"`.

### POST `/gst/calculate-invoice`
`{ "supply_type": "intra", "ut": false, "round_off": true, "items": [ {line fields as above + "description", "hsn"} ] }` (1-500 items).
Returns `lines[]`, `rate_summary[]`, `totals {gross_amount, discount, taxable_value, cgst, sgst, igst, cess, total_tax, total, round_off, grand_total}`, `amount_in_words`.

### POST `/gst/reverse`
`{ "gst_amount": "180", "rate": "18" }` returns `{ "taxable_value": "1000.00", "total": "1180.00", ... }`

### POST `/gst/supply-type`
`{ "supplier_state": "27", "place_of_supply": "29", "sez_or_export": false }` returns `{ "supply_type": "inter", "ut": false }`

### GET `/gst/gstin/{gstin}`
Offline structure and checksum check: `{ "valid": true, "state_code": "27", "state": "Maharashtra", "pan": "AAPFU0939F", "message": "..." }`.
It does **not** confirm registration status.

## Calculation history

### GET `/history?page=1&per_page=20&type=gst_line&q=text` (`calculator.history`)
`{ "rows": [...], "total": 42, "page": 1, "per_page": 20 }`. Results are limited to the active company.

### POST `/history` (`calculator.history`)
`{ "type": "gst_line" | "gst_invoice" | "gst_reverse", "title": "optional", "input": { ...same input as the matching calculate endpoint... } }`
The server **recomputes** the result from `input`. Client-supplied results are never stored. Returns `201 { "id": 12, "result": {...} }`.

### DELETE `/history/{id}` (`calculator.history_delete`)
Deletes the record and writes an audit entry.

## Non-API endpoints (HTML forms, CSRF field `_csrf`)
`/login`, `/logout`, `/forgot-password`, `/reset-password/{token}`, `/account/password`, `/company/switch`, `/history/export.csv`, `/history/{id}/delete`.

## Public API (no login)
Base `/api/public`. There is no session and no CSRF token, and nothing is stored. Limit: 120 requests per minute per IP (HTTP 429 above that).

- `POST /gst/calculate` with `{ "amount": "1000", "rate": "18", "price_mode": "exclusive" | "inclusive" }` returns `{ actual_amount, gst_amount, total_amount, gst_rate, half_rate, cgst, sgst, igst, igst_actual_amount, igst_total_amount }`
- `POST /gst/reverse` with `{ "gst_amount": "180", "rate": "18" }`
- `GET /gst/gstin/{gstin}`

### Free tools
- `POST /tools/{slug}`: field values as defined by the tool (see `app/Services/Tools/*`). Returns `{ highlights: [[label, value]], rows: [[label, value]], tables: [{title, columns, rows}], notes: [] }` with values already formatted.
- `POST /doc/{slug}`: `{ sections: { key: [row...] }, numbers: {}, supplier_state, place_of_supply, round_off }`. Returns `{ sections: { key: [computed per row] }, totals: [{label, value, strong}], words, supply? }`.

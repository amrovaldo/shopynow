# Commerce readiness (preview only)

No live checkout, supplier commitments or paid services are authorized.

## Supplier onboarding
- Require verified supplier identity, product SKU mapping, stock, image rights, destination eligibility, return terms and landed cost before marking a product sellable.
- Keep unknown values unset; never infer stock or shipping prices from AI output.

## Shipping and checkout acceptance
- Reject unverified destinations and unavailable products; do not quote invented rates.
- Use sandbox credentials only, server-side; never collect real card details in preview.
- Test success, decline, cancellation, duplicate callback and invalid signature before launch.
- Verify totals, currency, shipping and tax server-side before creating a payment session.

## Launch gates
- Preserve every existing product ID and image reference during catalog edits.
- Validate Arabic/English navigation and mobile layout; measure performance on the deployed URL.
- Keep preview clearly labeled; publish sitemap and enable indexing only after public launch readiness is approved.
- Prepare organic marketing drafts; no paid campaigns or unverified claims.
- Require explicit approval before live payments, paid services or supplier commitments.

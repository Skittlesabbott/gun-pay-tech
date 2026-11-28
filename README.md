# Gun Pay Tech website

Plain HTML/CSS/JS site, ready to drop into a Laravel app and deploy on Laravel Cloud.

## What's in here

```
public/
  index.html            Home
  payments.html         Payment Solutions
  defender-pos.html     Defender POS (with the hardware calculator)
  payroll.html          Payroll & PEO
  payroll-quote.html    Payroll Quote form
  who-we-serve.html     Who We Serve
  about.html            About
  contact.html          Free Comparison form
  css/site.css          Shared styles
  js/defender.js        Calculator + button sound on the Defender page
  images/               14 images (PLACEHOLDERS — see below)
routes/
  web.php               Serves index.html at "/" and clean URLs (/payments etc.)
```

## Step 1 — Swap in the real images

The files in `public/images/` are gray placeholders with the right names.
Save each real image from the design canvas (right-click → Save image as…) and
replace the placeholder **using the exact same file name**:

| File name | Where it appears |
|---|---|
| logo.png | Gun Pay Tech logo, top-left of every page |
| home-1911-pistol.png | Home hero — nickel 1911 with Psalm 144:1 |
| home-frustrated-owner.jpg | Home — owner frowning at his statement |
| payments-tap-to-pay.jpg | Payment Solutions hero — phone tap at terminal |
| payments-cash-discount-sign.jpg | Payment Solutions — "Pay with cash and save" sign |
| defender-logo.png | Defender POS — Defender logo above the headline |
| defender-hero.jpg | Defender POS hero — owner ringing up a sale |
| defender-a-series.jpg | Defender POS — A Series Suite card |
| defender-m-series.jpg | Defender POS — M Series handheld card |
| defender-happy-owner.jpg | Defender POS — "Pull the trigger now!" card |
| payroll-paperwork.jpg | Payroll hero — owner over payroll paperwork |
| payroll-done.jpg | Payroll — "Payroll done" note |
| contact-cash-door.jpg | Free Comparison hero — cash blowing out the door |
| about-dave-herren.jpg | About — Dave Herren headshot |

(If a photo saves as .png or .webp, just rename it to the name above — browsers
display it fine either way.)

## Step 2 — Put it in the Laravel app on GitHub

1. In Laravel Cloud, create a new application from the **Laravel starter**
   (it creates the GitHub repo for you), or use an existing Laravel repo.
2. In that repo on GitHub: **Add file → Upload files**, then drag in the
   `public` and `routes` folders from this package. GitHub merges them into the
   existing folders; `routes/web.php` replaces the default one.
3. Commit. Laravel Cloud deploys automatically on push.

Don't delete the repo's existing `public/index.php` — Laravel needs it.

## Before launch

- **Forms don't send yet.** The Free Comparison and Payroll Quote forms are
  designed to go to RFP@gunpaytech.com but have no backend. They need a form
  service or a Laravel route + mail setup.
- **Fill in placeholders:** `[sponsor bank]` (footer, all pages),
  `[provider name]` (footer on Payroll pages), and `$[X]` (Defender monthly
  subscription, Defender POS page).
- The Defender POS demo/trial buttons play a short ricochet sound on first click
  (that was in the original design). Remove the `js-ricochet` class from a
  button to turn it off.
